// src/components/SidebarSummary.jsx
import { useMemo, useState } from 'react';
import { useI18n } from '../../i18n.jsx';
import './SidebarSummary.css'; // ← estilos puros

// ---- helpers (lógica) ----
function formatDate(dateStr, lang = 'en') {
  if (!dateStr) return '—';
  const d = new Date(dateStr + 'T00:00:00');
  if (Number.isNaN(d.getTime())) return '—';
  return new Intl.DateTimeFormat(lang, {
    weekday: 'long', year: 'numeric', month: 'long', day: 'numeric'
  }).format(d);
}

function addDays(dateStr, days) {
  const d = new Date(dateStr + 'T00:00:00');
  if (Number.isNaN(d.getTime())) return '';
  d.setDate(d.getDate() + days);
  return d.toISOString().slice(0, 10);
}

function SidebarSummary({
  formData,
  tourData,
  config,
  lang = 'en',
  // Control de flujo desde el sidebar:
  step = 1,
  onNext,
  onFinish,
  canProceed = false
}) {
  const { t } = useI18n();
  const [openMobile, setOpenMobile] = useState(true);

  const startsOn = useMemo(
    () => formatDate(formData.fecha, lang),
    [formData.fecha, lang]
  );

  const endsOn = useMemo(() => {
    const nights = Math.max(0, Number(tourData?.ndias || 1) - 1);
    const end = addDays(formData.fecha, nights);
    return formatDate(end, lang);
  }, [formData.fecha, tourData?.ndias, lang]);

  const title = tourData?.ctour || '';
  const durationText = useMemo(() => {
    const d = Number(tourData?.ndias || 0);
    const n = Number(tourData?.nnoches || 0);
    const nightsLabel = t('nights', 'night') + ((n || 0) !== 1 ? 's' : '');
    return `${d || 0} ${t('days', 'days')} / ${n || 0} ${nightsLabel}`;
  }, [tourData?.ndias, tourData?.nnoches, t]);

  const serviceType = config?.servicio || 'Group';
  const imgSrc = tourData?.curl_img || '';

  // Viajeros y precios (por defecto en 0.00)
  const travelers = Math.max(0, Number(formData?.personas || 0));
  const unit = Number(formData?.precioUnit || 0);
  const lineSubtotal = unit * travelers;
  const total = lineSubtotal;     // por ahora total = subtotal
  const deposit = 0;              // por ahora fijo en 0.00
  const currency = 'USD';

  // Texto del botón según paso
  const primaryLabel =
    step === 1
      ? t('next', 'Next')
      : step === 2
      ? t('next', 'Next')
      : step === 3
      ? t('confirmBooking', 'Confirm Booking')
      : t('next', 'Next');

  // Handler unificado
  function handlePrimary() {
    if (step === 3) onFinish?.();
    else onNext?.();
  }

  // ---- JSX ----
  return (
    <aside className="sside">
      <div className={`ssheet ${openMobile ? 'open' : ''}`}>
        {/* Toggler (solo mobile) */}
        <div
          className="ssheet__toggle"
          role="button"
          aria-expanded={openMobile}
          onClick={() => setOpenMobile(o => !o)}
        >
          <div className="ssheet__toggle-left">
            <span className="ssheet__toggle-title">
              {t('bookingDetails', 'Booking Details')}
            </span>
          </div>
          <svg
            className="ssheet__chev"
            xmlns="http://www.w3.org/2000/svg"
            viewBox="0 0 24 24"
            width="18"
            height="18"
            fill="currentColor"
            aria-hidden="true"
          >
            <path
              fillRule="evenodd"
              d="M12.53 16.28a.75.75 0 0 1-1.06 0l-7.5-7.5a.75.75 0 0 1 1.06-1.06L12 14.69l6.97-6.97a.75.75 0 1 1 1.06 1.06l-7.5 7.5Z"
              clipRule="evenodd"
            />
          </svg>
        </div>

        <div className="ssheet__content">
          <div className="scard">
            {/* Header */}
            <div className="scard__header">
              <div className="scard__header-left">
                <div className="scard__header-texts">
                  <span className="scard__title">
                    {t('bookingDetails', 'Booking Details')}
                  </span>
                </div>
              </div>
            </div>
            {/* Body */}  
            <div className="scard__body">
              {/* Imagen */}
              {imgSrc && (
                <div>
                  <img
                    className="scard__img"
                    src={imgSrc}
                    alt={title || 'Tour image'}
                  />
                </div>
              )}

              {/* Título */}
              {!!title && (
                <div>
                  <span className="scard__tourtitle">{title}</span>
                </div>
              )}

              {/* Duración */}
              <div className="srow">
                <span className="slabel">{t('duration', 'Duration')}</span>
                <span className="svalue">: {durationText}</span>
              </div>

              {/* Starts on */}
              <div className="srow">
                <span className="slabel">{t('startsOn', 'Starts on')}</span>
                <span className="svalue">: {startsOn}</span>
              </div>

              {/* Ends on */}
              <div className="srow">
                <span className="slabel">{t('endsOn', 'Ends on')}</span>
                <span className="svalue">: {endsOn}</span>
              </div>

              {/* Travelers */}
              <div className="srow">
                <span className="slabel">{t('nroTravelers', 'No. of travelers')}</span>
                <span className="svalue">: {travelers}</span>
              </div>

              {/* Servicio */}
              <div className="srow">
                <span className="slabel">{t('serviceType', 'Service type')}</span>
                <span className="svalue">: {serviceType}</span>
              </div>
            </div>
          </div>
          <div className="scard">
            <div className="scard__header">
              {/* Price Details */}
              <div className="price">
                <div className="price__head">
                  <span className="price__title">{t('priceDetails', 'Price Details')}</span>
                </div>
              </div>
            </div>

            
            <div className="scard__body">
                <div className="price__items">
                  <div className="price__subtitle">{t('mainTour', 'main tour')}</div>
                  <div className="sdivider" />
                  <div className="srow srow--price">
                    <div className="svalue-adult">
                      {t('adult', 'Adult')}: {travelers} x {currency} {unit.toFixed(2)}
                    </div>
                    <div className="svalue-adult">
                      {currency} {lineSubtotal.toFixed(2)}
                    </div>
                  </div>
                </div>

                <div className="total">
                  <span className="total__label">{t('totalPrice', 'Total Price')}</span>
                  <span className="total__value">{currency} {total.toFixed(2)}</span>
                </div>

                {/* Depósito (por ahora 0.00 fijo) */}
                <hr className="hrline" />
                <div className="deposit">
                  <span className="deposit__label">{t('depositPrice', 'Deposit Price')}</span>
                  <span className="deposit__value">{currency} {deposit.toFixed(2)}</span>
                </div>
              </div>
            </div>
          </div>  

            {/* Barra de acciones persistente */}
          <div className="scard">  
            
              <button
                type="button"
                onClick={handlePrimary}
                disabled={!canProceed}
                className="primaryBtn"
                aria-disabled={!canProceed}
              >
                {primaryLabel}
              </button>
            
          </div>
        </div>
    </aside>
  );
}

export default SidebarSummary;
