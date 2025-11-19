// src/mpc/Calendar.jsx
import React, { useEffect, useRef, useState } from 'react';

// i18n
const WEEK_ES_MON = ['Lun','Mar','Mie','Jue','Vie','Sab','Dom'];
const WEEK_EN_MON = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
const MONTHS_ES = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','setiembre','octubre','noviembre','diciembre'];
const MONTHS_EN = ['January','February','March','April','May','June','July','August','September','October','November','December'];

// utils
function pad2(n){ n = parseInt(n,10); return (n<10 ? '0'+n : ''+n); }
const warn  = (...a) => console.warn('[trex:Calendar]', ...a);
const error = (...a) => console.error('[trex:Calendar]', ...a);

// nombre por idioma
function pickName(obj, lang) {
  if (!obj) return '';
  if (lang === 'es') return obj.NameEs || obj.Name || '';
  if (lang === 'en') return obj.NameEn || obj.Name || '';
  return obj.Name || '';
}

// Normaliza respuesta API → soporta modo "timed" y "unique". Deduce times[] cuando es "timed".
function normalize(json) {
  const out = { mode: 'unique', map: {}, uniq: {}, times: [], error: false };
  const data = Array.isArray(json?.data) ? json.data : [];

  if (data.length > 0 && data[0] && typeof data[0] === 'object' && 'time' in data[0]) {
    out.mode = 'timed';
    const set = new Set();

    for (const slot of data) {
      const time = slot?.time ? String(slot.time) : '';
      if (time) set.add(time);

      const items = Array.isArray(slot?.items) ? slot.items : [];
      for (const it of items) {
        const date = it?.date || '';
        const val = (typeof it?.available === 'number') ? it.available : null;
        if (!date) continue;
        if (!out.map[date]) out.map[date] = {};
        out.map[date][time] = val;
      }
    }

    // Ordena por hora real (AM/PM); si falla parse, ordena alfabético.
    out.times = Array.from(set).sort((a, b) => {
      const pa = Date.parse(`1970-01-01 ${a}`);
      const pb = Date.parse(`1970-01-01 ${b}`);
      return (isNaN(pa) || isNaN(pb)) ? a.localeCompare(b) : pa - pb;
    });
  } else {
    out.mode = 'unique';
    for (const d of data) {
      const date2 = d?.date || '';
      const val2 = (typeof d?.available === 'number') ? d.available : null;
      if (!date2) continue;
      out.uniq[date2] = val2;
    }
  }
  return out;
}
function normalizeEmpty(errFlag) {
  return { mode: 'unique', map: {}, uniq: {}, times: [], error: !!errFlag };
}

export default function Calendar({ dataset = {}, drupalSettings = {} }) {
  // Contenedores (coinciden con tu Twig)
  const mountEl = typeof document !== 'undefined' ? document.getElementById('mpc-calendar') : null;
  const scopeEl = mountEl?.closest('.mpc-card') || document;

  // Dataset normalizado
  const DATASET = {
    api:       (dataset.api ?? '').toString().trim(),
    publicKey: (dataset.publicKey ?? dataset['public-key'] ?? '').toString().trim(),
    year:       dataset.year ?? '',
    month:      dataset.month ?? '',
    placeDataUrl: (dataset.placeDataUrl ?? '').toString().trim(),
  };

  // Estado base (usa dataset o fecha actual)
  const initialYear = parseInt(DATASET.year || new Date().getFullYear(), 10);
  const initialMonth = parseInt(DATASET.month || (new Date().getMonth()+1), 10);

  const [year, setYear] = useState(initialYear);
  const [month, setMonth] = useState(initialMonth);
  const [selectedTime, setSelectedTime] = useState(null);
  const [normData, setNormData] = useState({ mode: 'unique', map: {}, uniq: {}, times: [], error: false });
  const [loading, setLoading] = useState(false);
  const [ready, setReady] = useState(false);
  const [dataError, setDataError] = useState(false); // ⬅️ registra si hubo error de datos (place/availability)

  // Cache de horarios para meses FUTUROS cuando data=[]
  const lastKnownTimesRef = useRef([]);

  // Límite inferior de navegación: mes/año iniciales
  const minYearRef = useRef(initialYear);
  const minMonthRef = useRef(initialMonth);

  // Config global (sin startYear)
  const lang = ((drupalSettings?.path?.currentLanguage) || 'en').indexOf('es') === 0 ? 'es' : 'en';
  const conf = (drupalSettings.trexAvailabilityMachupicchu
               || drupalSettings.trexAvailability
               || drupalSettings.machupicchuAvailability
               || {});
  const ds = {
    low: (typeof conf.low === 'number') ? conf.low : 20,
    mid: (typeof conf.mid === 'number') ? conf.mid : 80,
    defaultAvailability: (typeof conf.defaultAvailability === 'number') ? conf.defaultAvailability : 0,
    endYear: (typeof conf.endYear === 'number') ? conf.endYear : initialYear
  };

  // helpers
  function monthTitle(y, m) {
    const arr = (lang === 'es') ? MONTHS_ES : MONTHS_EN;
    const name = arr[m-1];
    return (lang === 'es') ? (name.charAt(0).toUpperCase()+name.slice(1)) + ' ' + y : name + ' ' + y;
  }
  function isFutureMonth(y, m) {
    const today = new Date();
    const cy = today.getFullYear();
    const cm = today.getMonth()+1;
    return (y>cy) || (y===cy && m>cm);
  }
  function statusClass(v) {
    if (v === null || typeof v === 'undefined') return 'unknown';
    if (v <= 0) return 'soldout';
    if (v <= ds.low) return 'low';
    if (v <= ds.mid) return 'mid';
    return 'high';
  }

  // Navegación limitada (bloquea volver antes del mes/año inicial)
  function canPrev(y, m) {
    const minY = minYearRef.current;
    const minM = minMonthRef.current;
    return (y > minY) || (y === minY && m > minM);
  }
  function canNext(y, m) { return !(y === ds.endYear && m === 12); }

  // UNIQUE_MODE según datos actuales
  const UNIQUE_MODE = !(normData.mode === 'timed' && Array.isArray(normData.times) && normData.times.length > 0);

  // Selectores DOM
  const selCircuitEl = scopeEl.querySelector('#mpc-circuit-select');
  const selRouteEl   = scopeEl.querySelector('#mpc-route-select');
  const PLACE_DATA_URL = DATASET.placeDataUrl;

  // Place / circuits / routes
  const [placeInfo, setPlaceInfo] = useState(null);
  const placeInfoRef = useRef(null);
  const [circuits, setCircuits] = useState([]);
  const circuitsRef = useRef([]);
  const [selectedCircuitId, setSelectedCircuitId] = useState(null);
  // selectedRouteId guarda **IDRoute**
  const [selectedRouteId, setSelectedRouteId]     = useState(null);

  // Elegir SIEMPRE el menor horario (por ruta o cambio de times)
  const prevRouteIdRef = useRef(null);
  useEffect(() => {
    const isUnique = !(normData.mode === 'timed' && Array.isArray(normData.times) && normData.times.length > 0);
    if (isUnique) {
      setSelectedTime(null);
      prevRouteIdRef.current = selectedRouteId;
      return;
    }
    const times = normData.times || [];
    the_min:
    {
      const min = times[0] || null; // ya ordenado en normalize()
      if (prevRouteIdRef.current !== selectedRouteId) {
        prevRouteIdRef.current = selectedRouteId;
        if (selectedTime !== min) setSelectedTime(min);
        break the_min;
      }
      if (selectedTime !== min) setSelectedTime(min);
    }
  }, [selectedRouteId, normData.times]); // eslint-disable-line react-hooks/exhaustive-deps

  // Clamp solo superior (el inferior es el inicial)
  useEffect(() => {
    const maxY = Number.isFinite(ds.endYear) ? ds.endYear : minYearRef.current;
    setYear(prev => Math.min(prev, maxY));
  }, [ds.endYear]);

  // FETCH disponibilidad (usa place_id = IDPlace, route_id = IDRoute)
  async function fetchMonth(y, m) {
    const API = DATASET.api;
    const placeId = placeInfoRef.current?.IDPlace || placeInfoRef.current?.IdPlace || placeInfoRef.current?.idPlace;
    const routeId = selectedRouteId;

    // Silencioso si faltan datos: no log, no warning
    if (!API || !placeId || !routeId) { return { data: [] }; }

    const sep = API.indexOf('?') === -1 ? '?' : '&';
    const url = `${API}${sep}route_id=${encodeURIComponent(String(routeId))}&place_id=${encodeURIComponent(String(placeId))}&month=${encodeURIComponent(String(m))}&year=${encodeURIComponent(String(y))}`;
    const headers = DATASET.publicKey ? { 'X-Public-Key': DATASET.publicKey } : {};
    const res = await fetch(url, { headers });
    if (!res.ok) throw new Error('HTTP '+res.status);
    return res.json();
  }

  // Toggle clase loading (para estilos globales, si los usas)
  useEffect(() => {
    if (!mountEl) return;
    if (loading) mountEl.classList.add('loading');
    else mountEl.classList.remove('loading');
  }, [mountEl, loading]);

  // Título + cabecera semana
  useEffect(() => {
    const titleEl = scopeEl.querySelector('.mpc-month-title');
    if (titleEl) titleEl.textContent = monthTitle(year, month);

    const headEl = scopeEl.querySelector('.mpc-week-head');
    if (headEl) {
      const labels = (lang === 'es') ? WEEK_ES_MON : WEEK_EN_MON;
      headEl.innerHTML = labels.map(lbl => `<div class="cell head">${lbl}</div>`).join('');
    }
  }, [scopeEl, year, month, lang]);

  // Prev/Next (respetan rango y loading) — con bloqueo de meses anteriores al inicial
  useEffect(() => {
    const btnPrev = scopeEl.querySelector('.mpc-prev');
    const btnNext = scopeEl.querySelector('.mpc-next');

    const prevEnabled = !loading && canPrev(year, month);
    const nextEnabled = !loading && canNext(year, month);
    if (btnPrev) btnPrev.disabled = !prevEnabled;
    if (btnNext) btnNext.disabled = !nextEnabled;

    function onPrev() {
      if (!canPrev(year, month) || loading) return;
      const minY = minYearRef.current;
      const minM = minMonthRef.current;

      if (month > 1) {
        const newM = month - 1;
        if (year === minY && newM < minM) return; // no cruzar el mínimo
        setMonth(newM);
      } else {
        if (year - 1 < minY) return;
        setYear(y => y - 1);
        setMonth(12);
      }
    }

    function onNext() {
      if (!canNext(year, month) || loading) return;
      if (month < 12) setMonth(m => m + 1);
      else { setYear(y => Math.min(ds.endYear, y + 1)); setMonth(1); }
    }

    btnPrev?.addEventListener('click', onPrev);
    btnNext?.addEventListener('click', onNext);
    return () => {
      btnPrev?.removeEventListener('click', onPrev);
      btnNext?.removeEventListener('click', onNext);
    };
  }, [scopeEl, year, month, ds.endYear, loading]); // eslint-disable-line react-hooks/exhaustive-deps

  // Switch de horarios (renderiza horarios deducidos o cacheados)
  useEffect(() => {
    const switchEl = scopeEl.querySelector('.mpc-time-switch');
    if (!switchEl) return;
    const isUnique = !(normData.mode === 'timed' && Array.isArray(normData.times) && normData.times.length > 0);
    if (isUnique) { switchEl.innerHTML = ''; return; }

    const timesToShow = Array.isArray(normData?.times) ? normData.times : [];
    const html = timesToShow.map(t =>
      `<button type="button" class="mpc-time-btn${t===selectedTime?' is-active':''}" data-time="${t}" aria-pressed="${t===selectedTime?'true':'false'}">${t}</button>`
    ).join('');
    switchEl.innerHTML = html;

    function onClick(e) {
      const btn = e.target?.closest?.('.mpc-time-btn') || null;
      if (!btn) return;
      const v = btn.getAttribute('data-time');
      if (!v) return;
      setSelectedTime(v);
    }
    switchEl.addEventListener('click', onClick);
    return () => switchEl.removeEventListener('click', onClick);
  }, [scopeEl, normData.times, selectedTime]);

  // ====== Carga de PLACE/CIRCUITS/ROUTES ======
  useEffect(() => {
    let mounted = true;

    // ⛑️ si no hay URL, no intentamos cargar place
    if (!PLACE_DATA_URL) {
      warn('[place] PLACE_DATA_URL vacío → no se cargarán circuitos/rutas.');
      return () => { mounted = false; };
    }

    (async () => {
      try {
        const headers = DATASET.publicKey ? { 'X-Public-Key': DATASET.publicKey } : {};
        const res = await fetch(PLACE_DATA_URL, { headers });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const json = await res.json();
        if (!mounted) return;

        setDataError(false); // ⬅️ éxito al cargar place: limpiar error

        const place = json && json.data ? json.data : null;
        const circuitsArr = (place && Array.isArray(place.Circuits)) ? place.Circuits.slice() : [];

        setPlaceInfo(place);
        placeInfoRef.current = place;
        setCircuits(circuitsArr);
        circuitsRef.current = circuitsArr;

        // Poblar selects si existen en el DOM
        const selCircuit = selCircuitEl;
        const selRoute = selRouteEl;

        if (selCircuit) {
          selCircuit.innerHTML = '';
          circuitsArr.forEach(c => {
            const opt = document.createElement('option');
            opt.value = String(c.ID);
            opt.textContent = pickName(c, lang);
            selCircuit.appendChild(opt);
          });
          selCircuit.disabled = circuitsArr.length === 0;
        }
        if (selRoute) {
          selRoute.innerHTML = '';
          selRoute.disabled = true;
        }

        // Autoselección por defecto: primer circuito + primera ruta
        if (circuitsArr.length > 0) {
          const firstC = circuitsArr[0];
          const routes = Array.isArray(firstC.Routes) ? firstC.Routes : [];
          if (selCircuit) selCircuit.value = String(firstC.ID);
          setSelectedCircuitId(firstC.ID);

          if (routes.length > 0) {
            if (selRoute) selRoute.disabled = false;
            const firstRoute = routes[0];
            if (selRoute) {
              selRoute.innerHTML = '';
              routes.forEach(r => {
                const opt = document.createElement('option');
                opt.value = String(r.IDRoute); // value = IDRoute
                opt.textContent = pickName(r, lang);
                selRoute.appendChild(opt);
              });
              selRoute.value = String(firstRoute.IDRoute);
            }
            setSelectedRouteId(firstRoute.IDRoute);
          }
        }
      } catch (e) {
        error('[place] fetch error:', e?.message || e);
        setDataError(true); // ⬅️ fallo al cargar place: marcar error
      }
    })();

    function onCircuitChange() {
      const selCircuit = selCircuitEl;
      const selRoute = selRouteEl;
      const val = selCircuit?.value || '';
      const circuitId = val ? parseInt(val, 10) : null;
      setSelectedCircuitId(circuitId);

      const found = (circuitsRef.current || []).find(c => Number(c.ID) === Number(circuitId));
      const routes = found && Array.isArray(found.Routes) ? found.Routes : [];

      if (selRoute) {
        selRoute.innerHTML = '';
        routes.forEach(r => {
          const opt = document.createElement('option');
          opt.value = String(r.IDRoute);
          opt.textContent = pickName(r, lang);
          selRoute.appendChild(opt);
        });
        selRoute.disabled = routes.length === 0;
      }

      if (routes.length > 0) {
        const firstR = routes[0];
        if (selRoute) selRoute.value = String(firstR.IDRoute);
        setSelectedRouteId(firstR.IDRoute);
      } else {
        setSelectedRouteId(null);
      }

      // Reset a mes/año iniciales
      setYear(initialYear);
      setMonth(initialMonth);
    }

    function onRouteChange() {
      const selRoute = selRouteEl;
      const val = selRoute?.value || '';
      const idRoute = val ? parseInt(val, 10) : null;
      setSelectedRouteId(idRoute);

      // Reset a mes/año iniciales
      setYear(initialYear);
      setMonth(initialMonth);
    }

    selCircuitEl?.addEventListener('change', onCircuitChange);
    selRouteEl?.addEventListener('change', onRouteChange);

    return () => {
      mounted = false;
      selCircuitEl?.removeEventListener('change', onCircuitChange);
      selRouteEl?.removeEventListener('change', onRouteChange);
    };
  // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [DATASET.publicKey, PLACE_DATA_URL, lang]);

  // FETCH disponibilidad (silencioso si faltan IDs)
  useEffect(() => {
    let mounted = true;
    setReady(false);

    const ac = new AbortController();

    // ⛔ No intentes fetch hasta tener API, placeId y routeId
    const placeId =
      placeInfoRef.current?.IDPlace ||
      placeInfoRef.current?.IdPlace ||
      placeInfoRef.current?.idPlace;

    if (!DATASET.api || !placeId || !selectedRouteId) {
      // Si hubo error previo (place), bloquea fallback marcando error=true
      setNormData(normalizeEmpty(dataError));
      setReady(true);
      setLoading(false);
      return () => { mounted = false; ac.abort(); };
    }

    (async () => {
      setLoading(true);
      try {
        const json = await fetchMonth(year, month);
        if (!mounted) return;

        const n0 = normalize(json);

        if (n0.mode === 'timed' && Array.isArray(n0.times) && n0.times.length > 0) {
          lastKnownTimesRef.current = n0.times.slice();
        }

        let n = n0;

        const isEmpty = Array.isArray(json?.data) && json.data.length === 0;
        if (isEmpty && isFutureMonth(year, month) && lastKnownTimesRef.current.length > 0) {
          n = {
            mode: 'timed',
            map: {},
            uniq: {},
            times: lastKnownTimesRef.current.slice(),
            error: false
          };
        }

        setNormData(n);
        setReady(true);
      } catch (e) {
        if (!mounted) return;
        if (e?.name !== 'AbortError') {
          error('fetch error:', e?.message || e);
          setNormData(normalizeEmpty(true)); // error=true → NO defaultAvailability
          setReady(true);
        }
      } finally {
        if (mounted) setLoading(false);
      }
    })();

    return () => { mounted = false; ac.abort(); };
  // 👉 Re-fetch cuando cambian year, month, route o place
  }, [year, month, DATASET.api, DATASET.publicKey, selectedRouteId, placeInfoRef.current?.IDPlace, dataError]); // ⬅️ dependemos de dataError

  // Construcción de celdas
  const y = year, m = month;
  const first = new Date(y, m-1, 1);
  const days = new Date(y, m, 0).getDate();
  let startIdx = first.getDay(); // 0=Dom..6=Sab
  startIdx = (startIdx === 0) ? 6 : (startIdx - 1);

  const future = isFutureMonth(y, m);
  const cells = [];
  for (let e=0; e<startIdx; e++) cells.push({ type: 'empty', key: `e-${e}` });

  for (let d=1; d<=days; d++) {
    const dateStr = `${y}-${pad2(m)}-${pad2(d)}`;
    let cellVal = null;

    if (
      normData.mode === 'timed' &&
      Array.isArray(normData.times) &&
      normData.times.length > 0 &&
      selectedTime &&
      normData.map[dateStr] &&
      (selectedTime in normData.map[dateStr])
    ) {
      cellVal = normData.map[dateStr][selectedTime];
    } else if (normData.mode === 'unique' && normData.uniq && (dateStr in normData.uniq)) {
      cellVal = normData.uniq[dateStr];
    }

    // Fallback SOLO si NO hubo error de fetch
    if (ready && cellVal === null && future && ds.defaultAvailability > 0 && !normData.error) {
      cellVal = ds.defaultAvailability;
    } else if (ready && cellVal === null && normData.error) {
      // Mostrar 0 explícito cuando hay error de datos
      cellVal = 0;
    }

    const cls = statusClass(cellVal);
    const clickable = ready && (typeof cellVal === 'number' && cellVal > 0);
    cells.push({ type: 'day', key: `d-${d}`, date: dateStr, num: d, val: cellVal, cls, clickable });
  }

  // Render (agregamos el wrapper y la overlay)
  return (
    <>
      <div
        className="mpc-grid-wrap"
        aria-busy={loading ? 'true' : 'false'}
      >
        {/* Overlay que tapa solo la grilla de días */}
        {loading && (
          <div className="mpc-grid__overlay" aria-hidden="true">
            <div className="mpc-spinner" role="status" aria-label="Loading"></div>
          </div>
        )}

        <div className="mpc-grid">
          {cells.map(cell => {
            if (cell.type === 'empty') return <div className="cell empty" key={cell.key} />;
            return (
              <button
                type="button"
                className={`cell day ${cell.cls}${cell.clickable ? ' can-go' : ''}`}
                data-date={cell.date}
                key={cell.key}
                disabled={!cell.clickable || loading /* bloqueo clicks mientras carga */}
                aria-disabled={!cell.clickable || loading}
                aria-label={`${cell.date} – ${ready && cell.val !== null ? String(cell.val) : '—'}`}
                onClick={() => {
                  if (!cell.clickable || loading) return;
                  const evt = new CustomEvent('trex:mpc-day-click', {
                    detail: {
                      date: cell.date,
                      time: selectedTime,
                      availability: cell.val,
                      routeId: selectedRouteId,
                      placeId: placeInfoRef.current?.IDPlace
                    }
                  });
                  mountEl?.dispatchEvent(evt);
                }}
              >
                <div className="num">{cell.num}</div>
                <div className="val">{(ready && cell.val !== null) ? String(cell.val) : '—'}</div>
              </button>
            );
          })}
        </div>
      </div>
    </>
  );
}
