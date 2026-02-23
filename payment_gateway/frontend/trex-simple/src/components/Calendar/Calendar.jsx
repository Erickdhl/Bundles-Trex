import React, { useEffect, useMemo, useState } from 'react';
import { useI18n } from '../../i18n.jsx';
import './Calendar.css';

function pad2(n) { return n < 10 ? `0${n}` : `${n}`; }

function Calendar({
  initialYear,
  initialMonth,           // 1..12
  onSelectDate,           // (yyyy-mm-dd, meta) => void
  getMonthData,           // async (y, m) => []
  selectedDate,           // 'YYYY-MM-DD'
  getMonthLabel           // opcional: (y, m) => 'October 2025'
}) {
  const { t } = useI18n();

  const today = useMemo(() => {
    const d = new Date();
    return { y: d.getFullYear(), m: d.getMonth() + 1, d: d.getDate() };
  }, []);

  const [view, setView] = useState({
    y: initialYear || today.y,
    m: initialMonth || today.m
  });

  const [daysMeta, setDaysMeta] = useState(new Map());
  const [loading, setLoading] = useState(false);

  const englishMonths = [
    'January','February','March','April','May','June',
    'July','August','September','October','November','December'
  ];
  const englishDays = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];

  const defaultTitle = `${t(englishMonths[view.m - 1], englishMonths[view.m - 1])} ${view.y}`;
  const title = typeof getMonthLabel === 'function' ? (getMonthLabel(view.y, view.m) || defaultTitle) : defaultTitle;

  // carga del mes (disponibilidad)
  useEffect(() => {
    let cancel = false;
    async function load() {
      setLoading(true);
      try {
        const data = await getMonthData(view.y, view.m);
        if (cancel) return;
        const map = new Map();
        for (const row of data || []) {
          if (row.nanio === view.y && row.nmes === view.m) {
            map.set(row.ndia, row);
          }
        }
        setDaysMeta(map);
      } finally {
        if (!cancel) setLoading(false);
      }
    }
    load();
    return () => { cancel = true; };
  }, [view.y, view.m, getMonthData]);

  // utilidades
  const jsFirstDow = new Date(view.y, view.m - 1, 1).getDay(); // 0..6 (Sun..Sat)
  const firstWeekday = jsFirstDow === 0 ? 7 : jsFirstDow;       // 1..7 (Mon..Sun)
  const daysInMonth = new Date(view.y, view.m, 0).getDate();

  function prevMonth() {
    setView(v => {
      const m = v.m - 1;
      return m < 1 ? { y: v.y - 1, m: 12 } : { y: v.y, m };
    });
  }
  function nextMonth() {
    setView(v => {
      const m = v.m + 1;
      return m > 12 ? { y: v.y + 1, m: 1 } : { y: v.y, m };
    });
  }

  function handlePick(day) {
    const ymd = `${view.y}-${pad2(view.m)}-${pad2(day)}`;
    const meta = daysMeta.get(day);
    onSelectDate?.(ymd, meta);
  }

  function isSelected(day) {
    if (!selectedDate) return false;
    return selectedDate === `${view.y}-${pad2(view.m)}-${pad2(day)}`;
  }

  function SvgChevronLeft() {
  return (
    <svg xmlns="http://www.w3.org/2000/svg" height="20" width="20" fill="none" viewBox="0 0 24 24" strokeWidth="2" stroke="currentColor">
      <path strokeLinecap="round" strokeLinejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"></path>
    </svg>
  );
}
function SvgChevronRight() {
  return (
    <svg xmlns="http://www.w3.org/2000/svg" height="20" width="20" fill="none" viewBox="0 0 24 24" strokeWidth="2" stroke="currentColor">
      <path strokeLinecap="round" strokeLinejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"></path>
    </svg>
  );
}

  return (
    <div className="cal">
      {/* Head */}
      <div className="cal__head">
        <button
          type="button"
          className="cal__head__btn__nav"
          onClick={prevMonth}
          aria-label="Previous month"
        >
          <SvgChevronLeft />
        </button>
        <div className="cal__head__title">{title}</div>
        <button
          type="button"
          className="cal__head__btn__nav"
          onClick={nextMonth}
          aria-label="Next month"
        >
          <SvgChevronRight />
        </button>
      </div>

      {/* Body */}
      <div className="cal__body">
        {/* Week names */}
        <div className="cal-week">
          {englishDays.map((dKey) => (
            <span key={dKey} className="day-name">{t(dKey.toLowerCase(), dKey)}</span>
          ))}
        </div>

        {/* Month grid */}
        <div className="cal-month">
          {Array.from({ length: firstWeekday - 1 }).map((_, i) => (
            <div key={`blank-${i}`} className="cal-day is-disabled">
              <span className="cal-day__number">&nbsp;</span>
              <span className="cal-day__availability">&nbsp;</span>
            </div>
          ))}

          {Array.from({ length: daysInMonth }).map((_, idx) => {
            const day = idx + 1;
            const meta = daysMeta.get(day);

            // disponible si ndisponible > 0; si no viene, usar bactivo
            const disponible = (typeof meta?.ndisponible === 'number')
              ? meta.ndisponible > 0
              : !!meta?.bactivo;

            const active = !!disponible;

            const price = (typeof meta?.nprecio_grupal === 'number' && meta.nprecio_grupal) ||
                          (typeof meta?.nprecio_privado === 'number' && meta.nprecio_privado) || null;

            const isSel = isSelected(day);

            const cellClass = [
              'cal-day',
              active ? '' : 'is-disabled',
              isSel ? 'is-selected' : ''
            ].filter(Boolean).join(' ');

            // title solo para activos; en deshabilitados no mostramos “Not available”
            const title = active
              ? (meta?.ndisponible != null
                  ? `${meta.ndisponible} ${t('travelers', 'travelers')}${price ? ` • USD ${price}` : ''}`
                  : (price ? `USD ${price}` : t('chooseDate', 'Choose a date')))
              : undefined;

            return (
              <div
                key={day}
                className={cellClass}
                onClick={active ? () => handlePick(day) : undefined}
                role={active ? 'button' : undefined}
                tabIndex={active ? 0 : -1}
                aria-disabled={!active}
                title={title}
              >
                {isSel && <div className="cal-day__point" />}
                <span className={`cal-day__number${active ? ' mt-4' : ''}`}>{day}</span>

                <span className={`cal-day__availability${active ? '' : ' muted'}`}>
                  {active
                    ? (price ? `\$ ${price}` : '\u00A0')
                    : '\u00A0' /* vacío para no mostrar "Not available" */
                  }
                </span>
              </div>
            );
          })}
        </div>

        <div className="cal__legend">
          <div className="cal__legend__row">
            <svg viewBox="0 0 6 6" aria-hidden="true" width="6" height="6" className="cal__legend__dot">
              <circle cx="3" cy="3" r="3" />
            </svg>
            <span className="cal__legend__text">{t('availableTickets', 'Available tickets')}</span>
          </div>
        </div>
      </div>

      {loading && (
        <div className="cal__loading">
          Loading…
        </div>
      )}
    </div>
  );
}



export default Calendar;
