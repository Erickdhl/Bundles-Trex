// src/mpc/Calendar.jsx
import React, { useEffect, useMemo, useState } from 'react';

const WEEK_ES_MON = ['Lun','Mar','Mie','Jue','Vie','Sab','Dom'];
const WEEK_EN_MON = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
const MONTHS_ES = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','setiembre','octubre','noviembre','diciembre'];
const MONTHS_EN = ['January','February','March','April','May','June','July','August','September','October','November','December'];

function pad2(n){ n = parseInt(n,10); return (n<10 ? '0'+n : ''+n); }
const warn  = (...a) => console.warn('[trex-dev:Calendar]', ...a);
const error = (...a) => console.error('[trex-dev:Calendar]', ...a);

export default function Calendar({ dataset = {}, drupalSettings = {} }) {
  // Contenedor real (igual que en Twig)
  const mountEl = typeof document !== 'undefined' ? document.getElementById('mpc-calendar') : null;
  const scopeEl = mountEl?.closest('.mpc-card') || document;

  // Dataset normalizado
  const DATASET = {
    api:       (dataset.api ?? '').toString().trim(),
    publicKey: (dataset.publicKey ?? dataset['public-key'] ?? '').toString().trim(),
    routeId:   (dataset.routeId ?? dataset['route-id'] ?? '').toString().trim(),
    placeId:   (dataset.placeId ?? dataset['place-id'] ?? '').toString().trim(),
    year:       dataset.year ?? '',
    month:      dataset.month ?? '',
  };

  // Límite inferior (mínimo): par año/mes inicial que envía Drupal.
  const MIN_YEAR  = useMemo(() => parseInt(DATASET.year || new Date().getFullYear(), 10), [DATASET.year]);
  const MIN_MONTH = useMemo(() => parseInt(DATASET.month || (new Date().getMonth()+1), 10), [DATASET.month]);

  // Estado base
  const [year, setYear] = useState(() => parseInt(DATASET.year || new Date().getFullYear(), 10));
  const [month, setMonth] = useState(() => parseInt(DATASET.month || (new Date().getMonth()+1), 10));
  const [selectedTime, setSelectedTime] = useState(null);
  const [normData, setNormData] = useState({ mode: 'unique', map: {}, uniq: {}, error: false });
  const [loading, setLoading] = useState(false);
  const [ready, setReady] = useState(false); // evita pintar valores hasta tener respuesta

  // Config global
  const lang = ((drupalSettings?.path?.currentLanguage) || 'en').indexOf('es') === 0 ? 'es' : 'en';
  const conf = drupalSettings.trexAvailability || drupalSettings.machupicchuAvailability || {};
  const times = Array.isArray(conf.times) ? Array.from(new Set(conf.times.map(String))) : [];
  const ds = {
    low: (typeof conf.low === 'number') ? conf.low : 20,
    mid: (typeof conf.mid === 'number') ? conf.mid : 80,
    defaultAvailability: (typeof conf.defaultAvailability === 'number') ? conf.defaultAvailability : 0,
    // startYear eliminado: usamos (MIN_YEAR, MIN_MONTH) como límite inferior
    endYear: (typeof conf.endYear === 'number') ? conf.endYear : year,
    times
  };
  const UNIQUE_MODE = ds.times.length === 0;

  // Selección de horario
  useEffect(() => {
    if (!UNIQUE_MODE) {
      setSelectedTime(prev => prev || (ds.times.includes('07:00 AM') ? '07:00 AM' : ds.times[0]));
    } else {
      setSelectedTime(null);
    }
  }, [UNIQUE_MODE, ds.times]);

  // Clamp superior por endYear (solo año)
  useEffect(() => {
    if (Number.isFinite(ds.endYear) && year > ds.endYear) {
      setYear(ds.endYear);
    }
  }, [ds.endYear, year]);

  // Clamp inferior por (MIN_YEAR, MIN_MONTH)
  useEffect(() => {
    if (year < MIN_YEAR || (year === MIN_YEAR && month < MIN_MONTH)) {
      setYear(MIN_YEAR);
      setMonth(MIN_MONTH);
    }
  }, [year, month, MIN_YEAR, MIN_MONTH]);

  // Helpers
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
    // No permitir navegar a meses < (MIN_YEAR, MIN_MONTH)
    return (y > MIN_YEAR) || (y === MIN_YEAR && m > MIN_MONTH);
  }
  function canNext(y, m) {
    return !(y === ds.endYear && m === 12);
  }

  function normalize(json) {
    const out = { mode: 'unique', map: {}, uniq: {}, error: false };
    const data = Array.isArray(json?.data) ? json.data : [];
    if (data.length > 0 && data[0] && typeof data[0] === 'object' && 'time' in data[0]) {
      out.mode = 'timed';
      for (const slot of data) {
        const time = slot?.time ? String(slot.time) : '';
        const items = Array.isArray(slot?.items) ? slot.items : [];
        for (const it of items) {
          const date = it?.date || '';
          const val = (typeof it?.available === 'number') ? it.available : null;
          if (!date) continue;
          if (!out.map[date]) out.map[date] = {};
          out.map[date][time] = val;
        }
      }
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
    return { mode: (UNIQUE_MODE ? 'unique' : 'timed'), map: {}, uniq: {}, error: !!errFlag };
  }

  async function fetchMonth(y, m) {
    const API = DATASET.api;
    if (!API) { warn('API vacío → no fetch'); return { data: [] }; }
    const sep = API.indexOf('?') === -1 ? '?' : '&';
    const url = `${API}${sep}route_id=${encodeURIComponent(DATASET.routeId)}&place_id=${encodeURIComponent(DATASET.placeId)}&month=${encodeURIComponent(String(m))}&year=${encodeURIComponent(String(y))}`;
    const headers = DATASET.publicKey ? { 'X-Public-Key': DATASET.publicKey } : {};
    const res = await fetch(url, { headers });
    if (!res.ok) throw new Error('HTTP '+res.status);
    return res.json();
  }

  // Toggle clase loading en contenedor real
  useEffect(() => {
    if (!mountEl) return;
    if (loading) mountEl.classList.add('loading');
    else mountEl.classList.remove('loading');
  }, [mountEl, loading]);

  // Título y cabecera de semana
  useEffect(() => {
    const titleEl = scopeEl.querySelector('.mpc-month-title');
    if (titleEl) titleEl.textContent = monthTitle(year, month);

    const headEl = scopeEl.querySelector('.mpc-week-head');
    if (headEl) {
      const labels = (lang === 'es') ? WEEK_ES_MON : WEEK_EN_MON;
      headEl.innerHTML = labels.map(lbl => `<div class="cell head">${lbl}</div>`).join('');
    }
  }, [scopeEl, year, month, lang]);

  // Prev/Next (deshabilitados fuera de rango o mientras carga)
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
        // canPrev ya impide bajar por debajo del mínimo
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
  }, [scopeEl, year, month, ds.endYear, loading, MIN_YEAR, MIN_MONTH]); // eslint-disable-line react-hooks/exhaustive-deps

  // Switch de horarios
  useEffect(() => {
    const switchEl = scopeEl.querySelector('.mpc-time-switch');
    if (!switchEl) return;
    if (UNIQUE_MODE) { switchEl.innerHTML = ''; return; }
    const html = ds.times.map(t => (
      `<button type="button" class="mpc-time-btn${t===selectedTime?' is-active':''}" data-time="${t}">${t}</button>`
    )).join('');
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
  }, [scopeEl, ds.times, UNIQUE_MODE, selectedTime]);

  // FETCH (sin parpadeo de default antes de terminar)
  useEffect(() => {
    let mounted = true;
    setReady(false); // evita pintar valores hasta recibir respuesta
    (async () => {
      setLoading(true);
      try {
        const json = await fetchMonth(year, month);
        if (!mounted) return;
        const n = normalize(json);
        setNormData(n);
        setReady(true);  // ya se pueden mostrar valores y default (si aplica)
      } catch (e) {
        error('fetch error:', e?.message || e);
        if (!mounted) return;
        setNormData(normalizeEmpty(true)); // error=true → no aplicar default
        setReady(true);
      } finally {
        if (mounted) setLoading(false);
      }
    })();
    return () => { mounted = false; };
  }, [year, month, DATASET.api, DATASET.publicKey, DATASET.routeId, DATASET.placeId, UNIQUE_MODE]); // eslint-disable-line react-hooks/exhaustive-deps

  // Construcción de celdas (default solo cuando ready && futuro && sin error)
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

    if (normData.mode === 'timed' && ds.times.length > 0 && selectedTime && normData.map[dateStr] && (selectedTime in normData.map[dateStr])) {
      cellVal = normData.map[dateStr][selectedTime];
    } else if (normData.mode === 'unique' && normData.uniq && (dateStr in normData.uniq)) {
      cellVal = normData.uniq[dateStr];
    }

    // ✅ Fallback SOLO si NO hubo error de fetch
    if (ready && cellVal === null && future && ds.defaultAvailability > 0 && !normData.error) {
      cellVal = ds.defaultAvailability;
    } else if (ready && cellVal === null && normData.error) {
      // ✅ Cuando hubo error, mostrar 0 en lugar de “—”
      cellVal = 0;
    }

    const cls = statusClass(cellVal);
    const clickable = ready && (typeof cellVal === 'number' && cellVal > 0);
    cells.push({ type: 'day', key: `d-${d}`, date: dateStr, num: d, val: cellVal, cls, clickable });
  }

  // Render: mientras !ready, muestra ‘—’ y no permite click
  return (
    <>
      {/* Wrapper para spinner: usa tu CSS .mpc-grid-wrap[aria-busy="true"] */}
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
                disabled={!cell.clickable}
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
