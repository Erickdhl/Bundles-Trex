import React from 'react';
import { createRoot } from 'react-dom/client';
import App from './mpc/App.jsx';
import './mpc/styles.css';

/**
 * Utilidad de log con prefijo.
 */
function log(...args) {
  // usa console.log normal pero con prefijo para buscar rápido
  console.log('[trex-dev]', ...args);
}
function warn(...args) {
  console.warn('[trex-dev]', ...args);
}
function error(...args) {
  console.error('[trex-dev]', ...args);
}

/**
 * DEV local (sin Drupal):
 * - Monta en #mpc-calendar si existe y NO hay window.Drupal.
 * - Pasa dataset (data-*) y drupalSettings simulados (si existen).
 * - Emite logs detallados para depurar.
 */
(() => {
  const el = document.getElementById('mpc-calendar');
  const hasDrupal = typeof window !== 'undefined' && !!window.Drupal;

  // log('INIT DEV CHECK → el:', !!el, 'hasDrupal:', hasDrupal);

  if (el && !hasDrupal) {
    const dataset = { ...el.dataset };
    const drupalSettings = window.drupalSettings || {};

    // Logs de diagnóstico
    // log('dataset leído de #mpc-calendar:', dataset);
    // log('drupalSettings (dev):', drupalSettings);

    // Validaciones mínimas
    if (!dataset.api || dataset.api.trim() === '') {
      warn(
        'Falta data-api en el contenedor. Sin API no habrá fetch. ' +
        'Asegúrate de tener <div id="mpc-calendar" data-api="..."> en index.html'
      );
    }
    if (!dataset.routeId && !dataset['route-id']) {
      warn('Falta data-route-id en el contenedor.');
    }
    if (!dataset.placeId && !dataset['place-id']) {
      warn('Falta data-place-id en el contenedor.');
    }
    if (!dataset.year || !dataset.month) {
      warn('Faltan data-year o data-month en el contenedor (se usarán valores por defecto).');
    }

    try {
      const root = createRoot(el);
      root.render(<App dataset={dataset} drupalSettings={drupalSettings} />);
      //log('React renderizado en DEV sobre #mpc-calendar');
      // Exponer para inspección rápida desde consola
      window.__trex_debug = { dataset, drupalSettings };
      //log('Puedes inspeccionar window.__trex_debug para ver los valores pasados a React.');
    } catch (e) {
      error('Error al renderizar App en DEV:', e);
    }
  } else if (!el) {
    warn('No se encontró #mpc-calendar en el DOM. Verifica el id del contenedor en index.html.');
  }
})();

/**
 * Producción Drupal:
 * - Registra behavior y monta/desmonta en #mpc-calendar.
 * - También emite logs cuando monta/desmonta.
 */
(function drupalBridge() {
  if (typeof window === 'undefined') return;

  const Drupal = window.Drupal;
  const drupalSettings = window.drupalSettings;

  if (!Drupal) {
    //log('Drupal no detectado → modo DEV ya manejado arriba.');
    return;
  }

  const roots = new WeakMap();
  Drupal.behaviors = Drupal.behaviors || {};

  Drupal.behaviors.trexAvailabilityReact = {
    attach(context) {
      const container = (context || document).querySelector('#mpc-calendar');
      //log('Drupal.attach → container exists:', !!container);
      if (!container || container.dataset.reactMounted === '1') return;

      const props = {
        dataset: { ...container.dataset },
        drupalSettings: drupalSettings || {}
      };

      // Logs de diagnóstico en Drupal
      //log('dataset (Drupal):', props.dataset);
      //log('drupalSettings (Drupal):', props.drupalSettings);

      const root = createRoot(container);
      roots.set(container, root);
      root.render(<App {...props} />);
      container.dataset.reactMounted = '1';
      //log('React renderizado en Drupal sobre #mpc-calendar');
    },
    detach(context, _settings, trigger) {
      //log('Drupal.detach → trigger:', trigger);
      if (trigger !== 'unload') return;

      const container = (context || document).querySelector('#mpc-calendar');
      if (!container) return;

      const root = roots.get(container);
      if (root) {
        root.unmount();
        roots.delete(container);
        delete container.dataset.reactMounted;
        //log('React desmontado de #mpc-calendar');
      }
    }
  };
})();
