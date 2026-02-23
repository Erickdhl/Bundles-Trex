// src/components/Step2.jsx
import { useEffect, useMemo } from 'react';
import { Row, Label, Input } from '../ui/ui.jsx';
import { useI18n } from '../../i18n.jsx';
import './Step2.css'; 

const DOC_TYPES = [
  { value: '1', label: 'Identity Document' },
  { value: '2', label: 'Immigration card' },
  { value: '3', label: 'Passport' },
  { value: '7', label: 'Foreign Identity Document' },
];

const GENDERS = [
  { value: '1', label: 'Male' },
  { value: '2', label: 'Female' },
];

const MONTHS = [
  { value: 1, label: 'January' },
  { value: 2, label: 'February' },
  { value: 3, label: 'March' },
  { value: 4, label: 'April' },
  { value: 5, label: 'May' },
  { value: 6, label: 'June' },
  { value: 7, label: 'July' },
  { value: 8, label: 'August' },
  { value: 9, label: 'September' },
  { value: 10, label: 'October' },
  { value: 11, label: 'November' },
  { value: 12, label: 'December' },
];

// Prefijos comunes (puedes extender esta lista o conectarla a tu API)
const PHONE_CODES = [
  { value: '+1', label: 'United States +1' },
  { value: '+44', label: 'United Kingdom +44' },
  { value: '+34', label: 'Spain +34' },
  { value: '+51', label: 'Peru +51' },
  { value: '+56', label: 'Chile +56' },
  { value: '+52', label: 'Mexico +52' },
  { value: '+39', label: 'Italy +39' },
  { value: '+33', label: 'France +33' },
  { value: '+49', label: 'Germany +49' },
  { value: '+81', label: 'Japan +81' },
];

function emptyTraveler() {
  return {
    firstName: '',
    lastName: '',
    docType: '3',         // Passport por defecto
    docNumber: '',
    nationality: '',
    gender: '',
    dob: { day: '', month: '', year: '' },
    email: '',
    hasFoodRestriction: false,
    restrictionDetails: '',
    extras: {},           // { [extraId]: boolean }
  };
}

function Step2({
  formData,
  setFormData,
  countryOptions,
  extrasOptions,
}) {
  const { t } = useI18n();

  // Fallbacks para no pasar listas enormes aquí.
  const countries = useMemo(
    () =>
      countryOptions ?? [
        { value: '172', label: 'Peru' },
        { value: '44', label: 'Chile' },
        { value: '231', label: 'United States' },
        { value: '204', label: 'Spain' },
        { value: '107', label: 'Italy' },
      ],
    [countryOptions]
  );

  const extras = useMemo(
    () =>
      extrasOptions ?? [
        { id: 'trekking_poles', label: 'Trekking Poles', priceLabel: 'USD 10.00', perPerson: true },
      ],
    [extrasOptions]
  );

  // Asegura que el array travelers tenga el tamaño de `personas`
  useEffect(() => {
    setFormData((f) => {
      const personas = Math.max(1, Number(f.personas || 1));
      const current = f.travelers ?? [];
      let next = current.slice(0, personas);
      while (next.length < personas) next.push(emptyTraveler());
      return { ...f, personas, travelers: next };
    });
  }, [setFormData, formData.personas]);

  const travelers = formData.travelers ?? [];

  const updateTraveler = (idx, patch) => {
    setFormData((f) => {
      const copy = [...(f.travelers ?? [])];
      copy[idx] = { ...copy[idx], ...patch };
      return { ...f, travelers: copy };
    });
  };

  const updateTravelerNested = (idx, path, value) => {
    setFormData((f) => {
      const copy = [...(f.travelers ?? [])];
      const t0 = copy[idx] ?? emptyTraveler();
      let next = { ...t0 };
      if (path[0] === 'dob') {
        next.dob = { ...t0.dob, [path[1]]: value };
      } else if (path[0] === 'extras') {
        next.extras = { ...t0.extras, [path[1]]: value };
      }
      copy[idx] = next;
      return { ...f, travelers: copy };
    });
  };

  // -------- Contact details state helpers --------
  const contact = formData.contact ?? {
    who: 'other',          // 'other' o índice de traveler (0..n-1)
    email: '',
    phoneCode: '',
    phoneNumber: '',
    info: '',
  };

  const handleContactWho = (val) => {
    setFormData((f) => {
      const next = { ...(f.contact ?? {}) };
      next.who = val;
      const idx = Number.isInteger(Number(val)) ? Number(val) : null;
      if (idx != null && f.travelers?.[idx]?.email) {
        next.email = f.travelers[idx].email;
      }
      return { ...f, contact: next };
    });
  };

  const handleContactChange = (patch) => {
    setFormData((f) => ({ ...f, contact: { ...(f.contact ?? {}), ...patch } }));
  };

  const travelerOptions = useMemo(() => {
    const opts = travelers.map((t, i) => {
      const name = [t.firstName, t.lastName].filter(Boolean).join(' ').trim() || `Traveler #${i + 1}`;
      return { value: String(i), label: name };
    });
    opts.push({ value: 'other', label: 'Another' });
    return opts;
  }, [travelers]);

  // === JSX (sin estilos inline / sin Tailwind) ===
  return (
    <>
      {/* === Alerta al inicio (compacta) === */}
      <div role="alert" className="alert">
        <svg
          viewBox="0 0 20 20"
          fill="currentColor"
          aria-hidden="true"
          width="16"
          height="16"
          className="alert-icon"
        >
          <path
            fillRule="evenodd"
            d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"
            clipRule="evenodd"
          />
        </svg>

        <div>
          <h3 className="alert-title">Attention needed</h3>
          <p className="alert-text">
            Please enter your personal information exactly as it appears on your identification document.
            Do not use nicknames or shortened names.
          </p>
        </div>
      </div>

      {/* === Traveler forms === */}
      <div className="stack-24">
        {travelers.map((trav, idx) => (
          <div key={idx} className="traveler-card">
            <div className="traveler-header">
              <span className="badge">{idx + 1}</span>
              <h4 className="h4">
                {t('addTravelerDetails', 'Add Traveler details')} — {t('travelerN', 'Traveler')} #{idx + 1}
              </h4>
            </div>

            {/* Grid simple 2 cols */}
            <div className="grid-2">
              <Row>
                <Label required>First name</Label>
                <Input
                  value={trav.firstName}
                  onChange={(e) => updateTraveler(idx, { firstName: e.target.value })}
                />
              </Row>

              <Row>
                <Label required>Last name</Label>
                <Input
                  value={trav.lastName}
                  onChange={(e) => updateTraveler(idx, { lastName: e.target.value })}
                />
              </Row>

              <Row>
                <Label required>Document type</Label>
                <select
                  value={trav.docType}
                  onChange={(e) => updateTraveler(idx, { docType: e.target.value })}
                >
                  {DOC_TYPES.map((opt) => (
                    <option key={opt.value} value={opt.value}>{opt.label}</option>
                  ))}
                </select>
              </Row>

              <Row>
                <Label required>Document number</Label>
                <Input
                  value={trav.docNumber}
                  onChange={(e) => updateTraveler(idx, { docNumber: e.target.value })}
                />
              </Row>

              <Row>
                <Label required>Nationality</Label>
                <select
                  value={trav.nationality}
                  onChange={(e) => updateTraveler(idx, { nationality: e.target.value })}
                >
                  <option value="" disabled>
                    {t('selectCountry', 'Select a country')}
                  </option>
                  {countries.map((c) => (
                    <option key={c.value} value={c.value}>{c.label}</option>
                  ))}
                </select>
              </Row>

              <Row>
                <Label required>Gender</Label>
                <select
                  value={trav.gender}
                  onChange={(e) => updateTraveler(idx, { gender: e.target.value })}
                >
                  <option value="" disabled>{t('selectGender', 'Select…')}</option>
                  {GENDERS.map((g) => (
                    <option key={g.value} value={g.value}>{g.label}</option>
                  ))}
                </select>
              </Row>

              {/* Date of birth: 3 campos */}
              <div className="dob full-width">
                <Label required>Date of Birth</Label>
                <div className="dob-grid">
                  <Input
                    type="number"
                    placeholder="Day"
                    min={1}
                    max={31}
                    value={trav.dob.day}
                    onChange={(e) =>
                      updateTravelerNested(idx, ['dob', 'day'], e.target.value.replace(/\D/g, '').slice(0, 2))
                    }
                  />
                  <select
                    value={trav.dob.month || ''}
                    onChange={(e) => updateTravelerNested(idx, ['dob', 'month'], Number(e.target.value))}
                  >
                    <option value="" disabled>{t('month', 'Month')}</option>
                    {MONTHS.map((m) => (
                      <option key={m.value} value={m.value}>{m.label}</option>
                    ))}
                  </select>
                  <Input
                    type="number"
                    placeholder="Year"
                    min={1905}
                    max={new Date().getFullYear()}
                    value={trav.dob.year}
                    onChange={(e) =>
                      updateTravelerNested(idx, ['dob', 'year'], e.target.value.replace(/\D/g, '').slice(0, 4))
                    }
                  />
                </div>
              </div>

              <Row>
                <Label required>Email</Label>
                <Input
                  type="email"
                  value={trav.email}
                  onChange={(e) => updateTraveler(idx, { email: e.target.value })}
                />
              </Row>

              {/* Food restriction */}
              <div className="food full-width">
                <Label>Food restriction or allergies?</Label>
                <div className="radio-row">
                  <label className="radio-item">
                    <input
                      type="radio"
                      checked={!trav.hasFoodRestriction}
                      onChange={() => updateTraveler(idx, { hasFoodRestriction: false, restrictionDetails: '' })}
                    />
                    <span>No</span>
                  </label>
                  <label className="radio-item">
                    <input
                      type="radio"
                      checked={!!trav.hasFoodRestriction}
                      onChange={() => updateTraveler(idx, { hasFoodRestriction: true })}
                    />
                    <span>Yes</span>
                  </label>
                </div>
                {trav.hasFoodRestriction && (
                  <div className="food-details">
                    <Input
                      placeholder={t('restrictionDetails', 'Please describe (e.g., nuts, gluten)')}
                      value={trav.restrictionDetails}
                      onChange={(e) => updateTraveler(idx, { restrictionDetails: e.target.value })}
                    />
                  </div>
                )}
              </div>

              {/* Extras por persona */}
              {extras.length > 0 && (
                <div className="extras-section full-width">
                  <h5 className="h5">{t('availableForRent', 'Available for rent')}</h5>
                  <div className="extras-list">
                    {extras.map((ex) => (
                      <label key={ex.id} className="extras-item">
                        <span className="extras-left">
                          <input
                            type="checkbox"
                            checked={!!trav.extras[ex.id]}
                            onChange={(e) =>
                              updateTravelerNested(idx, ['extras', ex.id], e.target.checked)
                            }
                          />
                          <span className="text-sm">{ex.label}</span>
                        </span>
                        <span className="extras-price text-sm">
                          + {ex.priceLabel}{' '}
                          {ex.perPerson && <span className="muted">{t('perPerson', 'per person')}</span>}
                        </span>
                      </label>
                    ))}
                  </div>
                </div>
              )}
            </div>
          </div>
        ))}
      </div>

      {/* === Contact details (debajo del formulario de viajeros) === */}
      <div className="contact-card">
        <div className="section-header">
          <span className="badge">5</span>
          <h4 className="h4">Contact details</h4>
        </div>

        <p className="muted-p">We'll send your booking confirmation to this address.</p>

        <div className="grid-2-wide">
          {/* Travelers (contacto) */}
          <div className="field-block">
            <Label required>Travelers</Label>
            <select
              id="ccontacto"
              name="ccontacto"
              value={String(contact.who)}
              onChange={(e) => handleContactWho(e.target.value)}
            >
              {travelerOptions.map((o) => (
                <option key={o.value} value={o.value}>{o.label}</option>
              ))}
            </select>
          </div>

          {/* Email de contacto */}
          <div className="field-block">
            <Label required>Email</Label>
            <Input
              id="cemail"
              type="email"
              value={contact.email}
              onChange={(e) => handleContactChange({ email: e.target.value })}
            />
          </div>

          {/* Código + Teléfono */}
          <div className="code-phone-row">
            <div className="code-select">
              <Label required>Code</Label>
              <select
                id="pasajero_pais"
                name="pasajero_pais"
                value={contact.phoneCode}
                onChange={(e) => handleContactChange({ phoneCode: e.target.value })}
              >
                <option value="" disabled>Select</option>
                {PHONE_CODES.map((c) => (
                  <option key={c.value} value={c.value}>{c.label}</option>
                ))}
              </select>
            </div>

            <div className="phone-input">
              <Label required>Phone Number</Label>
              <Input
                id="pasajero-telefono"
                name="pasajero-telefono"
                placeholder="1234567890"
                minLength={4}
                maxLength={12}
                value={contact.phoneNumber}
                onChange={(e) => {
                  const onlyDigits = e.target.value.replace(/\D/g, '').slice(0, 12);
                  handleContactChange({ phoneNumber: onlyDigits });
                }}
              />
            </div>
          </div>

          {/* Información adicional */}
          <div className="full-width">
            <Label>Additional Information</Label>
            <textarea
              id="cinformacion_adicional"
              rows={3}
              placeholder="Additional Information / Group Reference"
              className="textarea"
              value={contact.info}
              onChange={(e) => handleContactChange({ info: e.target.value })}
            />
          </div>
        </div>
      </div>

      {/* Sin botones: SidebarSummary controla "Next" */}
    </>
  );
}

export default Step2;
