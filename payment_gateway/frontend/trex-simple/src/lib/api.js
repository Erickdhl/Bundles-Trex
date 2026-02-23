// src/lib/api.js

// Helper de fetch SIN credenciales y con manejo de errores
async function jfetch(url) {
  const res = await fetch(url, {
    cache: 'no-store',
    credentials: 'omit', // <- clave para no romper CORS cuando el server usa ACAO: *
  });
  if (!res.ok) throw new Error(`${res.status} ${res.statusText}`);
  return res.json();
}

// Normaliza base URL (quita slashes al final)
function normBase(apiUrl) {
  return (apiUrl || '').replace(/\/+$/, '');
}

/**
 * GET /web/v1.0/info-paquete-tour/{keymerchant}/{cshort_cod}/{idioma}
 * Devuelve array; nos interesa ntour_cod
 */
export async function fetchTourInfo({ apiUrl, keymerchant, tourShortCode, idioma }) {
  const base = normBase(apiUrl);
  const url = `${base}/web/v1.0/info-paquete-tour/${encodeURIComponent(keymerchant)}/${encodeURIComponent(tourShortCode)}/${encodeURIComponent(idioma)}`;
  try {
    const arr = await jfetch(url);
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    console.error('[api] info-paquete-tour error:', e);
    return [];
  }
}

/**
 * GET /web/v1.0/periodos/{keymerchant}/{ntour_cod}/{idioma}
 * [{ nanio, nmes, cmes_abr, cmes }, ...]
 */
export async function fetchPeriodos({ apiUrl, keymerchant, ntour_cod, idioma }) {
  const base = normBase(apiUrl);
  const url = `${base}/web/v1.0/periodos/${encodeURIComponent(keymerchant)}/${encodeURIComponent(ntour_cod)}/${encodeURIComponent(idioma)}`;
  try {
    const arr = await jfetch(url);
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    console.error('[api] periodos error:', e);
    return [];
  }
}

/**
 * GET /web/v1.0/disponibilidad/{ntour_cod}/{year}/{month}
 * Devuelve array de días:
 * { nanio, nmes, ndia, nnrodia, ndisponible, nprecio_grupal, nprecio_privado, bactivo, ... }
 */
export async function fetchDisponibilidad({ apiUrl, ntour_cod, year, month }) {
  const base = normBase(apiUrl);
  const url = `${base}/web/v1.0/disponibilidad/${encodeURIComponent(ntour_cod)}/${encodeURIComponent(year)}/${encodeURIComponent(month)}`;
  try {
    const arr = await jfetch(url);
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    console.error('[api] disponibilidad error:', e);
    return [];
  }
}

/**
 * GET /web/v1.0/pais/{keymerchant}/{idioma}
 * Devuelve array largo de países
 */
export async function fetchPaises({ apiUrl, keymerchant, idioma }) {
  const base = normBase(apiUrl);
  const url = `${base}/web/v1.0/pais/${encodeURIComponent(keymerchant)}/${encodeURIComponent(idioma)}`;
  try {
    const arr = await jfetch(url); // <- sin credentials
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    console.error('[api] pais error:', e);
    return [];
  }
}

/**
 * GET /web/v1.0/tiposdocumento/{keymerchant}/{idioma}
 * Array [{ ncons_val, cabrev, ctipo_documento }]
 */
export async function fetchTiposDocumento({ apiUrl, keymerchant, idioma }) {
  const base = normBase(apiUrl);
  const url = `${base}/web/v1.0/tiposdocumento/${encodeURIComponent(keymerchant)}/${encodeURIComponent(idioma)}`;
  try {
    const arr = await jfetch(url); // <- sin credentials
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    console.error('[api] tiposdocumento error:', e);
    return [];
  }
}

/**
 * GET /web/v1.0/generos/{keymerchant}/{idioma}
 * Array [{ ncons_val, cabrev, cgenero }]
 */
export async function fetchGeneros({ apiUrl, keymerchant, idioma }) {
  const base = normBase(apiUrl);
  const url = `${base}/web/v1.0/generos/${encodeURIComponent(keymerchant)}/${encodeURIComponent(idioma)}`;
  try {
    const arr = await jfetch(url); // <- sin credentials
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    console.error('[api] generos error:', e);
    return [];
  }
}

// src/lib/api.js

// ... (todo lo existente se mantiene igual)

/**
 * GET /web/v1.0/tarifas-paquete-tour/{keymerchant}/{npaquete_cod}/{ntour_cod}/{yyyymmdd}/{categoria}/{idioma}
 * Devuelve array de tarifas por rangos y por tipo (group/private), p.ej. Adult / Student / Child.
 * categoria suele ser 'a' (adult), pero lo dejamos paramétrico.
 */
export async function fetchTarifasPaqueteTour({
  apiUrl,
  keymerchant,
  npaquete_cod = 0,
  ntour_cod,
  yyyymmdd,         // 'YYYYMMDD'
  categoria = 'a',  // 'a' por defecto (Adult)
  idioma = 'en',
}) {
  const base = normBase(apiUrl);
  const url = `${base}/web/v1.0/tarifas-paquete-tour/${encodeURIComponent(keymerchant)}/${encodeURIComponent(npaquete_cod)}/${encodeURIComponent(ntour_cod)}/${encodeURIComponent(yyyymmdd)}/${encodeURIComponent(categoria)}/${encodeURIComponent(idioma)}`;
  try {
    const arr = await jfetch(url);
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    console.error('[api] tarifas-paquete-tour error:', e);
    return [];
  }
}

/**
 * GET /web/v1.0/extensiones-paquete-tour/{keymerchant}/{npaquete_cod}/{ntour_cod}/{yyyymmdd}/{idioma}
 * Devuelve extensiones / add-ons (checkbox, opcionales, etc.)
 */
export async function fetchExtensionesPaqueteTour({
  apiUrl,
  keymerchant,
  npaquete_cod = 0,
  ntour_cod,
  yyyymmdd, // 'YYYYMMDD'
  idioma = 'en',
}) {
  const base = normBase(apiUrl);
  const url = `${base}/web/v1.0/extensiones-paquete-tour/${encodeURIComponent(keymerchant)}/${encodeURIComponent(npaquete_cod)}/${encodeURIComponent(ntour_cod)}/${encodeURIComponent(yyyymmdd)}/${encodeURIComponent(idioma)}`;
  try {
    const arr = await jfetch(url);
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    console.error('[api] extensiones-paquete-tour error:', e);
    return [];
  }
}

/**
 * GET /web/v1.0/alojamientos-paquete-tour/{keymerchant}/{npaquete_cod}/{ntour_cod}/{yyyymmdd}/{idioma}
 * Por ahora retorna un arreglo (vacío en tu entorno), lo dejamos listo.
 */
export async function fetchAlojamientosPaqueteTour({
  apiUrl,
  keymerchant,
  npaquete_cod = 0,
  ntour_cod,
  yyyymmdd, // 'YYYYMMDD'
  idioma = 'en',
}) {
  const base = normBase(apiUrl);
  const url = `${base}/web/v1.0/alojamientos-paquete-tour/${encodeURIComponent(keymerchant)}/${encodeURIComponent(npaquete_cod)}/${encodeURIComponent(ntour_cod)}/${encodeURIComponent(yyyymmdd)}/${encodeURIComponent(idioma)}`;
  try {
    const arr = await jfetch(url);
    return Array.isArray(arr) ? arr : [];
  } catch (e) {
    console.error('[api] alojamientos-paquete-tour error:', e);
    return [];
  }
}

