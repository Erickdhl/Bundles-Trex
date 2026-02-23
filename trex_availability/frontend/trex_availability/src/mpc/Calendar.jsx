// src/mpc/Calendar.jsx
import React, { useEffect, useMemo, useRef, useState } from 'react';

const WEEK_ES_MON = ['Lun','Mar','Mie','Jue','Vie','Sab','Dom'];
const WEEK_EN_MON = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
const MONTHS_ES = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','setiembre','octubre','noviembre','diciembre'];
const MONTHS_EN = ['January','February','March','April','May','June','July','August','September','October','November','December'];

function pad2(n){ n = parseInt(n,10); return (n<10 ? '0'+n : ''+n); }
const warn  = (...a) => console.warn('[trex-dev:Calendar]', ...a);
const error = (...a) => console.error('[trex-dev:Calendar]', ...a);

function pickName(obj, lang) {
  if (!obj) return '';
  if (lang === 'es') return obj.NameEs || obj.Name || '';
  if (lang === 'en') return obj.NameEn || obj.Name || '';
  return obj.Name || '';
}

export default function Calendar({ dataset = {}, drupalSettings = {} }) {
  const mountEl = typeof document !== 'undefined' ? document.getElementById('mpc-calendar') : null;
  const scopeEl = mountEl?.closest('.mpc-card') || document;

  const DATASET = {
    api:       (dataset.api ?? '').toString().trim(),
    publicKey: (dataset.publicKey ?? dataset['public-key'] ?? '').toString().trim(),
    routeId:   (dataset.routeId ?? dataset['route-id'] ?? '').toString().trim(),
    placeId:   (dataset.placeId ?? dataset['place-id'] ?? '').toString().trim(),
    year:       dataset.year ?? '',
    month:      dataset.month ?? '',
    placeDataUrl: (dataset.placeDataUrl ?? dataset['place-data-url'] ?? '').toString().trim(),
    useSelectors: dataset.useSelectors ?? dataset['use-selectors']
  };

  const initialYear = parseInt(DATASET.year || new Date().getFullYear(), 10);
  const initialMonth = parseInt(DATASET.month || (new Date().getMonth()+1), 10);

  const lang = ((drupalSettings?.path?.currentLanguage) || 'en').indexOf('es') === 0 ? 'es' : 'en';
  const conf = drupalSettings.trexAvailability || drupalSettings.trexAvailabilityMachupicchu || drupalSettings.machupicchuAvailability || {};
  const useSelectors = useMemo(() => {
    const v = (typeof conf.useSelectors !== 'undefined') ? conf.useSelectors : DATASET.useSelectors;
    return v === true || v === 'true' || v === 1 || v === '1';
  }, [conf.useSelectors, DATASET.useSelectors]);
  if (useSelectors && (!DATASET.placeDataUrl || DATASET.placeDataUrl === '')) {
    warn('useSelectors activo pero falta data-place-data-url');
  }
  if (useSelectors) {
    const hasCircuit = typeof document !== 'undefined' && !!document.getElementById('mpc-circuit-select');
    const hasRoute = typeof document !== 'undefined' && !!document.getElementById('mpc-route-select');
    if (!hasCircuit || !hasRoute) {
      warn('useSelectors activo pero no se encontraron selectores en el DOM');
    }
  }

  const ds = {
    low: (typeof conf.low === 'number') ? conf.low : 20,
    mid: (typeof conf.mid === 'number') ? conf.mid : 80,
    defaultAvailability: (typeof conf.defaultAvailability === 'number') ? conf.defaultAvailability : 0,
    endYear: (typeof conf.endYear === 'number') ? conf.endYear : initialYear,
  };

  const [year, setYear] = useState(initialYear);
  const [month, setMonth] = useState(initialMonth);
  const [selectedTime, setSelectedTime] = useState(null);
  const [normData, setNormData] = useState({ mode: 'unique', map: {}, uniq: {}, times: [], error: false });
  const [loading, setLoading] = useState(false);
  const [ready, setReady] = useState(false);
  const [dataError, setDataError] = useState(false);

  const lastKnownTimesRef = useRef([]);
  const minYearRef = useRef(initialYear);
  const minMonthRef = useRef(initialMonth);

  const selCircuitEl = useSelectors ? scopeEl.querySelector('#mpc-circuit-select') : null;
  const selRouteEl   = useSelectors ? scopeEl.querySelector('#mpc-route-select') : null;
  const PLACE_DATA_URL = DATASET.placeDataUrl;

  const [placeInfo, setPlaceInfo] = useState(null);
  const placeInfoRef = useRef(null);
  const [circuits, setCircuits] = useState([]);
  const circuitsRef = useRef([]);
  const [selectedCircuitId, setSelectedCircuitId] = useState(null);
  const [selectedRouteId, setSelectedRouteId] = useState(() => (useSelectors ? null : (DATASET.routeId || null)));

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
  function canPrev(y, m) {
    const minY = minYearRef.current;
    const minM = minMonthRef.current;
    return (y > minY) || (y === minY && m > minM);
  }
  function canNext(y, m) {
    return !(y === ds.endYear && m === 12);
  }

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

  const UNIQUE_MODE = !(normData.mode === 'timed' && Array.isArray(normData.times) && normData.times.length > 0);

  const prevRouteIdRef = useRef(null);
  useEffect(() => {
    if (UNIQUE_MODE) {
      setSelectedTime(null);
      prevRouteIdRef.current = selectedRouteId;
      return;
    }
    const timesArr = Array.isArray(normData.times) ? normData.times : [];
    if (timesArr.length === 0) {
      setSelectedTime(null);
      prevRouteIdRef.current = selectedRouteId;
      return;
    }
    setSelectedTime(prev => {
      if (prevRouteIdRef.current !== selectedRouteId) {
        prevRouteIdRef.current = selectedRouteId;
        return timesArr[0] || null;
      }
      if (prev && timesArr.includes(prev)) return prev;
      return timesArr[0] || null;
    });
  }, [UNIQUE_MODE, normData.times, selectedRouteId]);

  useEffect(() => {
    if (Number.isFinite(ds.endYear) && year > ds.endYear) {
      setYear(ds.endYear);
    }
  }, [ds.endYear, year]);

  useEffect(() => {
    if (year < minYearRef.current || (year === minYearRef.current && month < minMonthRef.current)) {
      setYear(minYearRef.current);
      setMonth(minMonthRef.current);
    }
  }, [year, month]);

  useEffect(() => {
    if (!mountEl) return;
    if (loading) mountEl.classList.add('loading');
    else mountEl.classList.remove('loading');
  }, [mountEl, loading]);

  useEffect(() => {
    const titleEl = scopeEl.querySelector('.mpc-month-title');
    if (titleEl) titleEl.textContent = monthTitle(year, month);

    const headEl = scopeEl.querySelector('.mpc-week-head');
    if (headEl) {
      const labels = (lang === 'es') ? WEEK_ES_MON : WEEK_EN_MON;
      headEl.innerHTML = labels.map(lbl => `<div class="cell head">${lbl}</div>`).join('');
    }
  }, [scopeEl, year, month, lang]);

  useEffect(() => {
    const btnPrev = scopeEl.querySelector('.mpc-prev');
    const btnNext = scopeEl.querySelector('.mpc-next');

    const prevEnabled = !loading && canPrev(year, month);
    const nextEnabled = !loading && canNext(year, month);
    if (btnPrev) btnPrev.disabled = !prevEnabled;
    if (btnNext) btnNext.disabled = !nextEnabled;

    function onPrev() {
      if (!canPrev(year, month) || loading) return;
      if (month > 1) {
        setMonth(m => m - 1);
      } else {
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
  }, [scopeEl, year, month, ds.endYear, loading]);

  useEffect(() => {
    const switchEl = scopeEl.querySelector('.mpc-time-switch');
    if (!switchEl) return;

    const isUnique = !(normData.mode === 'timed' && Array.isArray(normData.times) && normData.times.length > 0);
    if (isUnique) {
      switchEl.innerHTML = '';
      return;
    }

    const timesToShow = Array.isArray(normData.times) ? normData.times : [];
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
  }, [scopeEl, normData.mode, normData.times, selectedTime]);

  useEffect(() => {
    let mounted = true;

    if (!useSelectors) return () => { mounted = false; };

    if (!PLACE_DATA_URL) {
      warn('[place] PLACE_DATA_URL vacio -> no se cargan circuitos/rutas.');
      setDataError(true);
      return () => { mounted = false; };
    }

    (async () => {
      try {
        const headers = DATASET.publicKey ? { 'X-Public-Key': DATASET.publicKey } : {};
        const res = await fetch(PLACE_DATA_URL, { headers });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const json = await res.json();
        if (!mounted) return;

        setDataError(false);

        const place = json && json.data ? json.data : null;
        const circuitsArr = (place && Array.isArray(place.Circuits)) ? place.Circuits.slice() : [];

        setPlaceInfo(place);
        placeInfoRef.current = place;
        setCircuits(circuitsArr);
        circuitsRef.current = circuitsArr;

        if (selCircuitEl) {
          selCircuitEl.innerHTML = '';
          circuitsArr.forEach(c => {
            const opt = document.createElement('option');
            opt.value = String(c.ID);
            opt.textContent = pickName(c, lang);
            selCircuitEl.appendChild(opt);
          });
          selCircuitEl.disabled = circuitsArr.length === 0;
        }
        if (selRouteEl) {
          selRouteEl.innerHTML = '';
          selRouteEl.disabled = true;
        }

        if (circuitsArr.length > 0) {
          const firstC = circuitsArr[0];
          const routes = Array.isArray(firstC.Routes) ? firstC.Routes : [];
          if (selCircuitEl) selCircuitEl.value = String(firstC.ID);
          setSelectedCircuitId(firstC.ID);

          if (routes.length > 0) {
            if (selRouteEl) selRouteEl.disabled = false;
            const firstRoute = routes[0];
            if (selRouteEl) {
              selRouteEl.innerHTML = '';
              routes.forEach(r => {
                const opt = document.createElement('option');
                opt.value = String(r.IDRoute);
                opt.textContent = pickName(r, lang);
                selRouteEl.appendChild(opt);
              });
              selRouteEl.value = String(firstRoute.IDRoute);
            }
            setSelectedRouteId(firstRoute.IDRoute);
          }
        }
      } catch (e) {
        error('[place] fetch error:', e?.message || e);
        setDataError(true);
      }
    })();

    function onCircuitChange() {
      const val = selCircuitEl?.value || '';
      const circuitId = val ? parseInt(val, 10) : null;
      setSelectedCircuitId(circuitId);

      const found = (circuitsRef.current || []).find(c => Number(c.ID) === Number(circuitId));
      const routes = found && Array.isArray(found.Routes) ? found.Routes : [];

      if (selRouteEl) {
        selRouteEl.innerHTML = '';
        routes.forEach(r => {
          const opt = document.createElement('option');
          opt.value = String(r.IDRoute);
          opt.textContent = pickName(r, lang);
          selRouteEl.appendChild(opt);
        });
        selRouteEl.disabled = routes.length === 0;
      }

      if (routes.length > 0) {
        const firstR = routes[0];
        if (selRouteEl) selRouteEl.value = String(firstR.IDRoute);
        setSelectedRouteId(firstR.IDRoute);
      } else {
        setSelectedRouteId(null);
      }

      setYear(initialYear);
      setMonth(initialMonth);
    }

    function onRouteChange() {
      const val = selRouteEl?.value || '';
      const idRoute = val ? parseInt(val, 10) : null;
      setSelectedRouteId(idRoute);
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
  }, [useSelectors, DATASET.publicKey, PLACE_DATA_URL, lang]);

  async function fetchMonth(y, m) {
    const API = DATASET.api;
    let placeId = DATASET.placeId;
    let routeId = DATASET.routeId;

    if (useSelectors) {
      placeId = placeInfoRef.current?.IDPlace || placeInfoRef.current?.IdPlace || placeInfoRef.current?.idPlace;
      routeId = selectedRouteId;
    }

    if (!API || !placeId || !routeId) { return { data: [] }; }

    const sep = API.indexOf('?') === -1 ? '?' : '&';
    const url = `${API}${sep}route_id=${encodeURIComponent(String(routeId))}&place_id=${encodeURIComponent(String(placeId))}&month=${encodeURIComponent(String(m))}&year=${encodeURIComponent(String(y))}`;
    const headers = DATASET.publicKey ? { 'X-Public-Key': DATASET.publicKey } : {};
    const res = await fetch(url, { headers });
    if (!res.ok) throw new Error('HTTP '+res.status);
    return res.json();
  }

  useEffect(() => {
    let mounted = true;
    setReady(false);

    const placeId = useSelectors
      ? (placeInfo?.IDPlace || placeInfo?.IdPlace || placeInfo?.idPlace)
      : (DATASET.placeId || null);
    const routeId = useSelectors ? selectedRouteId : (DATASET.routeId || null);

    if (!DATASET.api || !placeId || !routeId) {
      setNormData(normalizeEmpty(dataError));
      setReady(true);
      setLoading(false);
      return () => { mounted = false; };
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
        error('fetch error:', e?.message || e);
        if (!mounted) return;
        setNormData(normalizeEmpty(true));
        setReady(true);
      } finally {
        if (mounted) setLoading(false);
      }
    })();
    return () => { mounted = false; };
  }, [year, month, DATASET.api, DATASET.publicKey, DATASET.routeId, DATASET.placeId, selectedRouteId, placeInfo, dataError, useSelectors]);

  const y = year, m = month;
  const first = new Date(y, m-1, 1);
  const days = new Date(y, m, 0).getDate();
  let startIdx = first.getDay();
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

    if (ready && cellVal === null && future && ds.defaultAvailability > 0 && !normData.error) {
      cellVal = ds.defaultAvailability;
    } else if (ready && cellVal === null && normData.error) {
      cellVal = 0;
    }

    const cls = statusClass(cellVal);
    const clickable = ready && (typeof cellVal === 'number' && cellVal > 0);
    cells.push({ type: 'day', key: `d-${d}`, date: dateStr, num: d, val: cellVal, cls, clickable });
  }

  return (
    <>
      <div className="mpc-grid-wrap" aria-busy={loading ? 'true' : 'false'}>
        <div className="mpc-grid">
          {cells.map(cell => {
            if (cell.type === 'empty') return <div className="cell empty" key={cell.key} />;
            return (
              <button
                type="button"
                className={`cell day ${cell.cls}${cell.clickable ? ' can-go' : ''}`}
                data-date={cell.date}
                key={cell.key}
                disabled={!cell.clickable || loading}
                aria-disabled={!cell.clickable || loading}
                onClick={() => {
                  if (!cell.clickable || loading) return;
                  const evt = new CustomEvent('trex:mpc-day-click', {
                    detail: {
                      date: cell.date,
                      time: selectedTime,
                      availability: cell.val,
                      routeId: useSelectors ? selectedRouteId : DATASET.routeId,
                      placeId: useSelectors
                        ? (placeInfoRef.current?.IDPlace || placeInfoRef.current?.IdPlace || placeInfoRef.current?.idPlace)
                        : DATASET.placeId
                    }
                  });
                  mountEl?.dispatchEvent(evt);
                }}
              >
                <div className="num">{cell.num}</div>
                <div className="val">{(ready && cell.val !== null) ? String(cell.val) : '-'}</div>
              </button>
            );
          })}
        </div>
      </div>
    </>
  );
}
