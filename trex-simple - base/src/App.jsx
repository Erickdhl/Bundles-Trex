import { useEffect, useState } from 'react';
import Step1 from './components/Step1.jsx';
import Step2 from './components/Step2.jsx';
import Step3 from './components/Step3.jsx';

export default function App({ config, root }) {
  const [step, setStep] = useState(1);
  const [formData, setFormData] = useState({
    nombre: '',
    email: '',
    fecha: '',
    personas: 1,
    notas: ''
  });
  const [open, setOpen] = useState(false);
  const versionBadge = config?.bundleVersion || 'V 1.0.6(18092025)';

  useEffect(() => {
    const prev = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => setOpen(true));
    return () => { document.body.style.overflow = prev; };
  }, []);

  function handleNext() { setStep(s => Math.min(3, s + 1)); }
  function handleFinish() {
    console.log('SUBMIT', { formData, config });
  }

  return (
    <div
      style={{
        position: 'fixed',
        top: 0, left: 0, right: 0,
        zIndex: 2147483647,
        pointerEvents: 'none'
      }}
    >
      <div
        style={{
          pointerEvents: 'auto',
          width: '100%',
          background: '#fff',
          boxShadow: '0 10px 25px rgba(0,0,0,.10)',
          transform: open ? 'translateY(0)' : 'translateY(-105%)',
          transition: 'transform 200ms ease'
        }}
      >
        {/* ===== HEADER ===== */}
        <header>
          <div
            style={{
              padding: '18px 0',
              borderBottom: '1px solid #e5e7eb',
              background: '#fff'
            }}
          >
            <div
              style={{
                maxWidth: 1200,
                margin: '0 auto',
                padding: '0 16px'
              }}
            >
              <div
                style={{
                  display: 'flex',
                  justifyContent: 'space-between',
                  alignItems: 'center',
                  gap: 32
                }}
              >
                {/* Logo */}
                <a
                  aria-label="brand-logo"
                  href="/"
                  style={{
                    display: 'inline-block',
                    maxWidth: 220,
                    flexShrink: 0,
                    cursor: 'pointer'
                  }}
                >
                  <img
                    src="https://trexperienceperu.com/sites/default/files/logo-new.png"
                    alt="Logo Inca Trail Tours Trexperience Peru"
                    title="Logo Inca Trail Tours Trexperience Peru"
                    width="336"
                    height="83"
                    style={{ width: '100%', height: 'auto' }}
                  />
                </a>

                {/* Secure Payment */}
                <div
                  style={{
                    display: 'flex',
                    alignItems: 'center',
                    gap: 8,
                    color: '#16a34a',
                    fontWeight: 700,
                    whiteSpace: 'nowrap',
                    flexShrink: 0
                  }}
                >
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    width="24"
                    height="24"
                  >
                    <path
                      fillRule="evenodd"
                      d="M12 1.5a5.25 5.25 0 0 0-5.25 5.25v3a3 3 0 0 0-3 3v6.75a3 3 0 0 0 3 3h10.5a3 3 0 0 0 3-3v-6.75a3 3 0 0 0-3-3v-3c0-2.9-2.35-5.25-5.25-5.25Zm3.75 8.25v-3a3.75 3.75 0 1 0-7.5 0v3h7.5Z"
                      clipRule="evenodd"
                    />
                  </svg>
                  <span style={{ fontSize: 17, lineHeight: 1 }}>
                    Secure Payment
                  </span>
                </div>
              </div>
            </div>
          </div>

          {/* Segunda línea (link home) */}
          <div
            style={{
              maxWidth: 1200,
              margin: '0 auto',
              padding: '12px 16px 0'
            }}
          >
            <div style={{ textAlign: 'right' }}>
              <a
                href="/"
                style={{
                  fontSize: 14,
                  fontWeight: 600,
                  textDecoration: 'underline',
                  textUnderlineOffset: 4,
                  color: 'inherit'
                }}
              >
                Go to homepage →
              </a>
            </div>
          </div>
        </header>

        {/* ===== CONTENIDO ===== */}
        <div
          style={{
            padding: '18px 16px 16px',
            maxWidth: 1200,
            margin: '0 auto'
          }}
        >
          <Header step={step} />

          {step === 1 && (
            <Step1 formData={formData} setFormData={setFormData} onNext={handleNext} />
          )}
          {step === 2 && (
            <Step2 formData={formData} setFormData={setFormData} onNext={handleNext} />
          )}
          {step === 3 && (
            <Step3 formData={formData} setFormData={setFormData} onFinish={handleFinish} />
          )}
        </div>

        {/* ===== FOOTER ===== */}
        <footer>
          <div
            style={{
              padding: '14px 0',
              borderTop: '1px solid #e5e7eb',
              background: '#fff'
            }}
          >
            <div
              style={{
                maxWidth: 1200,
                margin: '0 auto',
                padding: '0 16px'
              }}
            >
              <div
                style={{
                  fontSize: 12,
                  fontWeight: 700,
                  textAlign: 'center',
                  color: '#111'
                }}
              >
                {'Copyright © 2025 TreXperience S.A.C. '}
                <span
                  style={{
                    borderRadius: 8,
                    padding: '2px 8px',
                    fontWeight: 700,
                    background: 'rgba(59,130,246,0.10)',
                    color: '#1d4ed8'
                  }}
                >
                  [{versionBadge}]
                </span>
              </div>
            </div>
          </div>
        </footer>
      </div>
    </div>
  );
}

/* Subcomponentes (sin cambios) */
function Header({ step }) {
  return (
    <div style={{ display: 'flex', alignItems: 'center', gap: 10, marginBottom: 12 }}>
      <div
        style={{
          width: 36, height: 36, borderRadius: 10, background: '#16a34a',
          display: 'flex', alignItems: 'center', justifyContent: 'center',
          color: '#fff', fontWeight: 700
        }}
      >
        {step}
      </div>
      <div style={{ flex: 1 }}>
        <h3 style={{ margin: 0, fontSize: 18, fontWeight: 700 }}>
          {step === 1 && 'Formulario 1'}
          {step === 2 && 'Formulario 2'}
          {step === 3 && 'Formulario 3'}
        </h3>
        <p style={{ margin: '4px 0 0', color: '#6b7280', fontSize: 12 }}>
          Paso {step} de 3
        </p>
      </div>
    </div>
  );
}
