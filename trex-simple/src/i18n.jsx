import React, { createContext, useContext, useMemo, useState, useEffect } from 'react';

const I18nContext = createContext({ t: (k) => k, dict: {}, lang: 'en', loading: false });

function getAssetsBase() {
  // Detecta el <script src=".../assets/bundle.js"> para soportar subdirectorios tipo /foodntours
  const scripts = Array.from(document.scripts || []);
  const hit = scripts.find(s => typeof s.src === 'string' && /\/assets\/bundle\.js(\?|$)/.test(s.src));
  if (hit) {
    const u = new URL(hit.src, window.location.href);
    const parts = u.pathname.split('/');
    parts.pop(); // bundle.js
    return (parts.join('/') + '/'); // .../assets/
  }
  // Fallback a ruta Drupal conocida
  return '/modules/custom/trexperience_booking/assets/';
}

export function I18nProvider({ lang = 'en', children }) {
  const [dict, setDict] = useState({});
  const [loadedLang, setLoadedLang] = useState(lang);
  const [loading, setLoading] = useState(true);
  const assetsBase = getAssetsBase(); // termina en "/assets/"

  async function fetchJson(url) {
    const res = await fetch(url, { cache: 'no-store' });
    if (!res.ok) throw new Error('i18n not found: ' + url);
    return res.json();
  }

  useEffect(() => {
    let cancelled = false;
    async function load() {
      setLoading(true);
      try {
        const url = `${assetsBase}i18n/${lang}.json`;
        const d = await fetchJson(url);
        if (!cancelled) { setDict(d); setLoadedLang(lang); }
      } catch {
        try {
          const dEn = await fetchJson(`${assetsBase}i18n/en.json`);
          if (!cancelled) { setDict(dEn); setLoadedLang('en'); }
        } catch {
          if (!cancelled) { setDict({}); setLoadedLang('en'); }
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    }
    load();
    return () => { cancelled = true; };
  }, [lang, assetsBase]);

  const t = useMemo(() => (key, fb = null) => {
    if (!key) return '';
    // Soporta claves anidadas (p.ej. "traveler.firstName")
    const parts = key.split('.');
    let cur = dict;
    for (const p of parts) {
      if (cur && Object.prototype.hasOwnProperty.call(cur, p)) cur = cur[p];
      else { cur = undefined; break; }
    }
    return typeof cur === 'string' ? cur : (fb ?? key);
  }, [dict]);

  const value = useMemo(() => ({ t, dict, lang: loadedLang, loading }), [t, dict, loadedLang, loading]);

  return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>;
}

export function useI18n() { return useContext(I18nContext); }
