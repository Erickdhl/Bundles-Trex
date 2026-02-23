// src/components/Step1.jsx
import { useEffect, useState, useCallback, useRef } from 'react';
import { useI18n } from '../../i18n.jsx';
import Calendar from "../Calendar/Calendar.jsx";
import './Step1.css'; // ← estilos puros (nuevo)
import {
  fetchTourInfo,
  fetchPeriodos,
  fetchDisponibilidad,
  // catálogos removidos de aquí
  fetchTarifasPaqueteTour,
  fetchExtensionesPaqueteTour,
  fetchAlojamientosPaqueteTour
} from "../../lib/api.js";

function Step1({
  formData, setFormData, config,

  // estados/handlers centrales que vienen de App
  tourData, setTourData,
  periodos, setPeriodos,
  getDisponibilidadCache, setDisponibilidadCache,

  // catálogos (solo lectura, ya vienen de App)
  paises, tiposDocumento, generos
}) {
  const { t } = useI18n();

  // ✅ usa PRIMITIVAS de config (no el objeto entero) → deps estables
  const apiUrl = config?.apiUrl ?? '';
  const keymerchant = config?.keymerchant ?? '';
  const tour = config?.tour ?? '';
  const idioma = (config?.idioma ?? 'en').toString(); // e.g. 'en', 'es'
  const idioma2 = (idioma || 'en').slice(0, 2);       // para endpoints que esperan 2 letras

  const [currentYear, setCurrentYear] = useState(null);
  const [currentMonth, setCurrentMonth] = useState(null);
  const [loading, setLoading] = useState(false);

  // 🔒 guards para evitar dobles ejecuciones por remounts o behaviors
  const tourInfoOnceRef = useRef(false);
  const periodosOnceRef = useRef(false);

  // A) Cargar TOUR INFO una sola vez por cambio real de inputs
  useEffect(() => {
    if (!apiUrl || !keymerchant || !tour || !idioma) return;
    if (tourData?.ntour_cod) return;        // ya lo tenemos
    if (tourInfoOnceRef.current) return;    // evita repetición
    tourInfoOnceRef.current = true;

    let cancel = false;
    setLoading(true);
    (async () => {
      try {
        const info = await fetchTourInfo({ apiUrl, keymerchant, tourShortCode: tour, idioma });
        if (cancel) return;
        const first = Array.isArray(info) ? info[0] : null;
        if (first) {
          setTourData({
            ntour_cod: first.ntour_cod ?? null,
            ctour: first.ctour ?? '',
            cdificultad: first.cdificultad ?? '',
            ndias: first.ndias ?? 0,
            nnoches: first.nnoches ?? 0,
            curl_img: first.curl_img ?? '',
            cshort_cod: first.cshort_cod ?? '',
            ncons_val_tipo_tour: first.ncons_val_tipo_tour ?? null,
            ctipo_tour: first.ctipo_tour ?? '',
            ctoken: first.ctoken ?? '',
            bclasico: first.bclasico ?? null,
            npaquete_cod: first.npaquete_cod ?? 0,
            cpaquete: first.cpaquete ?? ''
          });
        }
      } finally {
        if (!cancel) setLoading(false);
      }
    })();

    return () => { cancel = true; };
  }, [apiUrl, keymerchant, tour, idioma, tourData?.ntour_cod, setTourData]);

  // B) Cargar PERIODOS cuando ya tengo ntour_cod (y solo una vez)
  useEffect(() => {
    const ntour = tourData?.ntour_cod;
    if (!apiUrl || !keymerchant || !idioma || !ntour) return;
    if (Array.isArray(periodos) && periodos.length > 0) return;
    if (periodosOnceRef.current) return;
    periodosOnceRef.current = true;

    let cancel = false;
    setLoading(true);
    (async () => {
      try {
        const per = await fetchPeriodos({ apiUrl, keymerchant, ntour_cod: ntour, idioma });
        if (cancel) return;
        if (Array.isArray(per)) {
          setPeriodos(per);
          const firstPer = per[0];
          if (firstPer) {
            setCurrentYear(firstPer.nanio);
            setCurrentMonth(firstPer.nmes);
          }
        }
      } finally {
        if (!cancel) setLoading(false);
      }
    })();

    return () => { cancel = true; };
  }, [apiUrl, keymerchant, idioma, tourData?.ntour_cod, periodos?.length, setPeriodos]);

  // (C) Carga de catálogos ELIMINADA: la hace App.jsx

  // Proveedor de datos al calendario con CACHÉ por mes (externo)
  const getMonthData = useCallback(async (year, month) => {
    const ntour = tourData?.ntour_cod;
    if (!ntour) return [];
    const cached = getDisponibilidadCache(year, month);
    if (cached) return cached;

    const rows = await fetchDisponibilidad({
      apiUrl,
      ntour_cod: ntour,
      year,
      month
    });

    setDisponibilidadCache(year, month, rows);
    return rows;
  }, [apiUrl, tourData?.ntour_cod, getDisponibilidadCache, setDisponibilidadCache]);

  // Etiqueta del mes (usar periodos -> "October 2025")
  const getMonthLabel = useCallback((y, m) => {
    if (!Array.isArray(periodos)) return '';
    const found = periodos.find(p => p.nanio === y && p.nmes === m);
    return found?.cmes ? `${found.cmes} ${y}` : '';
  }, [periodos]);

  // ---- NUEVO: al seleccionar fecha -> dispara 3 endpoints y guarda resultados
  async function loadDateDependentData(ymd /* 'YYYY-MM-DD' */) {
    const ntour = tourData?.ntour_cod;
    if (!apiUrl || !keymerchant || !ntour || !ymd) return;

    const yyyymmdd = ymd.replace(/-/g, ''); // 'YYYYMMDD'
    const npaquete = Number(tourData?.npaquete_cod ?? 0) || 0;

    try {
      const [tarifas, extensiones, alojamientos] = await Promise.all([
        fetchTarifasPaqueteTour({
          apiUrl,
          keymerchant,
          npaquete_cod: npaquete,
          ntour_cod: ntour,
          yyyymmdd,
          categoria: 'a',           // Adult por defecto (como tu ejemplo)
          idioma: idioma2
        }),
        fetchExtensionesPaqueteTour({
          apiUrl,
          keymerchant,
          npaquete_cod: npaquete,
          ntour_cod: ntour,
          yyyymmdd,
          idioma: idioma2
        }),
        fetchAlojamientosPaqueteTour({
          apiUrl,
          keymerchant,
          npaquete_cod: npaquete,
          ntour_cod: ntour,
          yyyymmdd,
          idioma: idioma2
        })
      ]);

      // Guardamos crudos en formData para usarlos después (Step2/Step3)
      setFormData(f => ({
        ...f,
        tarifas: Array.isArray(tarifas) ? tarifas : [],
        extensiones: Array.isArray(extensiones) ? extensiones : [],
        alojamientos: Array.isArray(alojamientos) ? alojamientos : []
      }));
    } catch (e) {
      console.error('loadDateDependentData error:', e);
      // en error, reseteamos a arrays vacíos
      setFormData(f => ({
        ...f,
        tarifas: [],
        extensiones: [],
        alojamientos: []
      }));
    }
  }

  // Fecha seleccionada
  function handleSelectDate(ymd /* 'YYYY-MM-DD' */) {
    setFormData(f => ({ ...f, fecha: ymd }));
    loadDateDependentData(ymd);
  }

  // Fallback: si no tenemos currentYear/Month aún, usa fecha actual (una vez)
  useEffect(() => {
    if (currentYear == null || currentMonth == null) {
      const now = new Date();
      setCurrentYear(now.getFullYear());
      setCurrentMonth(now.getMonth() + 1);
    }
  }, [currentYear, currentMonth]);

  // === Handlers de pasajeros ===
  function currentMinPeople() {
    const p = Number(formData.personas ?? 0);
    return p > 0 ? 1 : 0;
  }

  function decPeople() {
    setFormData(f => {
      const min = (Number(f.personas ?? 0) > 0) ? 1 : 0;
      return { ...f, personas: Math.max(min, Number(f.personas ?? 0) - 1) };
    });
  }

  function incPeople() {
    setFormData(f => {
      const next = Number(f.personas ?? 0) + 1;
      const out = { ...f, personas: next };
      if (!f.servicio && next >= 1) out.servicio = 'Group';
      return out;
    });
  }

  useEffect(() => {
    const p = Number(formData.personas ?? 0);
    if (p >= 1 && !formData.servicio) {
      setFormData(f => ({ ...f, servicio: 'Group' }));
    }
  }, [formData.personas, formData.servicio, setFormData]);

  function handleServicePick(value) {
    setFormData(f => ({ ...f, servicio: value }));
  }

  const viajeros = Number(formData.personas ?? 0);
  const minPeople = currentMinPeople();

  // ======= SOLO JSX EN EL RETURN =======
  return (
    <>
      {/* Tarjeta Paso 1: Calendario */}
      <div className="card">
        <div className="card-head">
          <span className="step-badge">1</span>
          <h4 className="card-title">{t('selectDate', 'Select a departure date')}</h4>
        </div>

        <div className="mt-12">
          {(currentYear && currentMonth) ? (
            <Calendar
              initialYear={currentYear}
              initialMonth={currentMonth}
              onSelectDate={handleSelectDate}
              getMonthData={getMonthData}
              getMonthLabel={getMonthLabel}
              selectedDate={formData.fecha}
            />
          ) : (
            <div className="muted">
              {loading ? 'Loading…' : 'No periods available'}
            </div>
          )}
        </div>
      </div>

      {/* Tarjeta Paso 2: Número de viajeros */}
      <div className="card">
        <div className="card-head">
          <span className="step-badge">2</span>
          <h4 className="card-title">
            {t('howManyTravelers', 'How many are traveling?')}
          </h4>
        </div>

        {formData.fecha && (
          <div className="mt-12">
            <div className="row-center">
              <button
                type="button"
                onClick={decPeople}
                aria-label="Decrease"
                title="Decrease"
                className="round-btn"
                disabled={Number(viajeros) <= minPeople}
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth="1.5" stroke="currentColor" width="20" height="20">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M5 12h14"></path>
                </svg>
              </button>

              <span className="num">
                {Number(viajeros)}
              </span>

              <button
                type="button"
                onClick={incPeople}
                aria-label="Increase"
                title="Increase"
                className="round-btn"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth="1.5" stroke="currentColor" width="20" height="20">
                  <path strokeLinecap="round" strokeLinejoin="round" d="M12 4.5v15m7.5-7.5h-15"></path>
                </svg>
              </button>
            </div>
          </div>
        )}
      </div>

      {/* Tarjeta Paso 3: Tipo de servicio */}
      <div className="card">
        <div className="card-head">
          <span className="step-badge">3</span>
          <h4 className="card-title">
            {t('selectServiceType', 'Select service type')}
          </h4>
        </div>

        {viajeros >= 1 && (
          <div className="service-grid">
            {/* Group */}
            <div
              onClick={() => handleServicePick('Group')}
              role="button"
              tabIndex={0}
              onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); handleServicePick('Group'); } }}
              className={`service-card ${formData.servicio === 'Group' ? 'selected' : ''}`}
              aria-pressed={formData.servicio === 'Group'}
            >
              <div className="service-left">
                <input
                  id="tipo_servicio_group"
                  name="tipo_servicio"
                  type="radio"
                  checked={formData.servicio === 'Group'}
                  onChange={() => handleServicePick('Group')}
                />
                <div className='service-divider'>
                  <span className="service-title">
                    {t('service.group', 'Group')}
                  </span>
                  <span className="service-sub">
                    {t('service.group_sub', '→ Group Tour (Shared Experience)')}
                  </span>
                </div>
              </div>

              <div className="service-right">
                <span className="price">USD 390.00</span>
                <span className="price-sub">{t('perPerson', 'per person')}</span>
              </div>
            </div>

            {/* Private */}
            <div
              onClick={() => handleServicePick('Private')}
              role="button"
              tabIndex={0}
              onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); handleServicePick('Private'); } }}
              className={`service-card ${formData.servicio === 'Private' ? 'selected' : ''}`}
              aria-pressed={formData.servicio === 'Private'}
            >
              <div className="service-left">
                <input
                  id="tipo_servicio_private"
                  name="tipo_servicio"
                  type="radio"
                  checked={formData.servicio === 'Private'}
                  onChange={() => handleServicePick('Private')}
                />
                <div className='service-divider'>
                  <span className="service-title">
                    {t('service.private', 'Private')}
                  </span>
                  <span className="service-sub">
                    {t('service.private_sub', '→ Private Tour (Exclusive Experience)')}
                  </span>
                </div>
              </div>

              <div className="service-right">
                <span className="price">USD 980.00</span>
                <span className="price-sub">{t('perPerson', 'per person')}</span>
              </div>
            </div>
          </div>
        )}
      </div>

      {/* Sin botones de avance: lo maneja el SidebarSummary */}
    </>
  );
}

export default Step1;
