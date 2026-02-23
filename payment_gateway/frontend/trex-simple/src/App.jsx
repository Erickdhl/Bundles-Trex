import { useEffect, useMemo, useState } from 'react';
import Step1 from './components/Step1/Step1.jsx';
import Step2 from './components/Step2/Step2.jsx';
import Step3 from './components/Step3.jsx';
import SidebarSummary from './components/SidebarSummary/SidebarSummary.jsx';
import CheckoutStepper from './components/CheckoutStepper/CheckoutStepper.jsx';
import { I18nProvider } from './i18n.jsx';
import { fetchPaises, fetchTiposDocumento, fetchGeneros } from './lib/api.js';
import './App.css'; // ← CSS puro

// ---- LÓGICA (helpers compartidos) ----
function readConfig() {
  const el = document.getElementById('config');
  if (!el) return {};
  try { return JSON.parse(el.textContent || '{}'); } catch { return {}; }
}

function App() {
  const config = useMemo(readConfig, []);
  const [step, setStep] = useState(1);

  // ======= ESTADOS “FUENTE DE VERDAD” =======
  const [tourData, setTourData] = useState({
    ntour_cod: null,
    ctour: (config?.title || ''),
    cdificultad: '',
    ndias: 0,
    nnoches: 0,
    curl_img: (config?.image || ''),
    cshort_cod: '',
    ncons_val_tipo_tour: null,
    ctipo_tour: '',
    ctoken: '',
    bclasico: null,
    npaquete_cod: null,
    cpaquete: ''
  });

  const [periodos, setPeriodos] = useState([]);

  const [disponibilidadByMonth, setDisponibilidadByMonth] = useState(() => new Map());
  function setDisponibilidadCache(year, month, dataArray) {
    setDisponibilidadByMonth(prev => {
      const next = new Map(prev);
      next.set(`${year}-${month}`, Array.isArray(dataArray) ? dataArray : []);
      return next;
    });
  }
  function getDisponibilidadCache(year, month) {
    return disponibilidadByMonth.get(`${year}-${month}`) || null;
  }

  const [paises, setPaises] = useState([]);
  const [tiposDocumento, setTiposDocumento] = useState([]);
  const [generos, setGeneros] = useState([]);

  const [formData, setFormData] = useState({
    nombre: '',
    email: '',
    fecha: '',
    personas: 0,
    notas: ''
  });

  const [open, setOpen] = useState(false);

  const lang = (config?.idioma || '').slice(0, 2) === 'es' ? 'es' : 'en';
  const versionBadge = config?.bundleVersion || 'V 1.0.6(18092025)';

  useEffect(() => {
    const prev = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => setOpen(true));
    return () => { document.body.style.overflow = prev; };
  }, []);

  function handleNext() { setStep(s => Math.min(3, s + 1)); }
  function handleFinish() {
    console.log('SUBMIT', { formData, config, tourData, periodos, paises, tiposDocumento, generos });
  }

  function handleJumpTo(targetStep) {
    setStep((current) => {
      if (targetStep >= current) return current;
      setPeriodos([]);
      setDisponibilidadByMonth(new Map());
      // setFormData(f => ({ ...f, fecha: '' })); // opcional
      return targetStep;
    });
  }

  // === Habilitación del botón en Sidebar por paso ===
  const canProceed =
    step === 1
      ? Boolean(formData.fecha) && Number(formData.personas || 0) > 0
      : step === 2
        ? true
        : step === 3
          ? true
          : false;

  useEffect(() => {
    let cancel = false;
    async function loadCatalogs() {
      if (!config?.apiUrl || !config?.keymerchant || !config?.idioma) return;
      try {
        if (paises.length === 0) {
          const data = await fetchPaises({ apiUrl: config.apiUrl, keymerchant: config.keymerchant, idioma: config.idioma });
          if (!cancel && Array.isArray(data)) setPaises(data);
        }
        if (tiposDocumento.length === 0) {
          const data = await fetchTiposDocumento({ apiUrl: config.apiUrl, keymerchant: config.keymerchant, idioma: config.idioma });
          if (!cancel && Array.isArray(data)) setTiposDocumento(data);
        }
        if (generos.length === 0) {
          const data = await fetchGeneros({ apiUrl: config.apiUrl, keymerchant: config.keymerchant, idioma: config.idioma });
          if (!cancel && Array.isArray(data)) setGeneros(data);
        }
      } catch (e) {
        console.error('Error loading catalogs:', e);
      }
    }
    loadCatalogs();
    return () => { cancel = true; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [config?.apiUrl, config?.keymerchant, config?.idioma]);

  // ---- SOLO JSX EN EL RETURN ----
  return (
    <I18nProvider lang={lang}>
      <div className="app-overlay">
        <div className={`app-panel ${open ? 'open' : ''}`}>
          {/* ===== SCROLL CONTAINER ===== */}
          <div className="scroll-container">
            {/* Header (scrolleable) */}
            <header>
              <div className="header-bar">
                <div className="header-inner">
                  <div className="header-row">
                    {/* Logo */}
                    <a aria-label="brand-logo" href="/" className="brand-link">
                      <img
                        src="https://ultimatetrekking.com/sites/default/files/logo-ultimate-trekking.png"
                        alt="Logo Ultimate trekking Peru"
                        title="Logo Ultimate trekking Peru"
                        width="336"
                        height="83"
                        className="brand-logo"
                      />
                    </a>

                    {/* Secure Payment */}
                    <div className="secure-payment">
                      <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24"
                        fill="currentColor"
                        width="24"
                        height="24"
                        className="secure-payment-icon"
                      >
                        <path
                          fillRule="evenodd"
                          d="M12 1.5a5.25 5.25 0 0 0-5.25 5.25v3a3 3 0 0 0-3 3v6.75a3 3 0 0 0 3 3h10.5a3 3 0 0 0 3-3v-6.75a3 3 0 0 0-3-3v-3c0-2.9-2.35-5.25-5.25-5.25Zm3.75 8.25v-3a3.75 3.75 0 1 0-7.5 0v3h7.5Z"
                          clipRule="evenodd"
                        />
                      </svg>
                      <span className="secure-payment-text">Secure Payment</span>
                    </div>
                  </div>
                </div>
              </div>

              {/* Segunda línea (link home) */}
              <div className="home-link-bar">
                <div className="home-link-right">
                  <a href="/" className="home-link">Go to homepage →</a>
                </div>
              </div>
            </header>

            {/* ===== CONTENIDO + SIDEBAR ===== */}
            <div className="content-wrap">
              {/* Stepper SIEMPRE arriba del contenido */}
              <CheckoutStepper
                current={step}
                labels={[
                  'Select Date and Travelers',
                  'Traveler Details',
                  'Payment Details'
                ]}
                onJumpTo={handleJumpTo}
              />

              {/* Solo el contenido de cada paso hace flex con el sidebar */}
              <div className="content-row">
                {/* Columna izquierda: contenido del paso */}
                <div className="content-left">
                  {step === 1 && (
                    <Step1
                      formData={formData}
                      setFormData={setFormData}
                      onNext={handleNext}
                      config={config}
                      tourData={tourData}
                      setTourData={setTourData}
                      periodos={periodos}
                      setPeriodos={setPeriodos}
                      getDisponibilidadCache={getDisponibilidadCache}
                      setDisponibilidadCache={setDisponibilidadCache}
                      paises={paises}
                      tiposDocumento={tiposDocumento}
                      generos={generos}
                      useSidebarActions
                    />
                  )}

                  {step === 2 && (
                    <Step2
                      formData={formData}
                      setFormData={setFormData}
                      onNext={handleNext}
                      useSidebarActions
                    />
                  )}

                  {step === 3 && (
                    <Step3
                      formData={formData}
                      setFormData={setFormData}
                      onFinish={handleFinish}
                      useSidebarActions
                    />
                  )}
                </div>

                {/* Columna derecha: sidebar persistente con botón de avance */}
                <SidebarSummary
                  formData={formData}
                  tourData={tourData}
                  config={config}
                  lang={lang}
                  step={step}
                  onNext={handleNext}
                  onFinish={handleFinish}
                  canProceed={canProceed}
                />
              </div>
            </div>

            {/* Footer (scrolleable) */}
            <footer>
              <div className="footer-bar">
                <div className="footer-inner">
                  <div className="footer-copy">
                    {'Copyright © 2025 TreXperience S.A.C. '}
                    <span className="version-badge">
                      [V 1.0.6(18092025)]
                      {/* O podrías usar {versionBadge} si quieres que sea dinámico */}
                    </span>
                  </div>
                </div>
              </div>
            </footer>
          </div>
          {/* ===== /SCROLL CONTAINER ===== */}
        </div>
      </div>
    </I18nProvider>
  );
}

export default App;
