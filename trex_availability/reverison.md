# Reversion: Volver a peticion directa desde el frontend

## Objetivo
Mantener la configuracion global del modulo, pero revertir el flujo de peticion para que el frontend llame directamente al API externo (como antes), sin pasar por el endpoint de Drupal.

## Se mantiene
- Configuracion global: `trex_availability.settings` (api_url, public_key, enabled).
- Pagina de configuracion global en `Administracion > Configuracion > Trex Availability`.

## Se revierte
- El calendario deja de usar `/api/availability`.
- El frontend vuelve a enviar `X-Public-Key` directamente al API externo.
- Twig vuelve a imprimir `data-public-key`.

## Cambios necesarios (con motivo)
1. Eliminar endpoint `/api/availability` (controller + ruta)
   - Por que: ya no se usa si el frontend llama directo al API externo y solo agrega confusion.

2. Ajustar configuracion global
   - Eliminar `cache_ttl_backend`, `cache_ttl_browser`, `origin` de config, schema y formulario.
   - Por que: esos campos solo aplican al proxy Drupal y en flujo directo no se usan.

3. Bloque (`src/Plugin/Block/TrexAvailabilityBlock.php`)
   - En `build()`, leer `api_url` y `public_key` desde config global.
   - Pasar `#api` y `#public_key` a Twig.
   - Por que: el frontend necesita esos valores para llamar directo al API externo.

4. Twig (`templates/trex-availability.html.twig`)
   - Restaurar `data-public-key="{{ public_key }}`.
   - Por que: el frontend usa ese valor para enviar `X-Public-Key`.

5. Frontend fuente (`frontend/trex_availability/src/mpc/Calendar.jsx`)
   - Volver a leer `publicKey` desde `data-public-key`.
   - En `fetch`, enviar header `X-Public-Key`.
   - Por que: el API externo lo requiere.

6. Actualizar documentacion
   - `AGENTS.md`: reflejar flujo directo y configuracion global correcta.
   - `API_AVAILABILITY_PLAN.md`: marcar plan del proxy como revertido o historico.
   - Por que: evitar confusion futura.

7. Build frontend
   - Ejecutar `npm run build` en `frontend/trex_availability`.
   - Copiar `dist/trex-availability.js` a `js/trex-availability.js`.
   - Copiar `dist/trex-availability.css` a `css/trex-availability.css`.
   - Por que: Drupal usa los assets compilados.
## Consideraciones
- Volver al flujo directo implica exponer la `public_key` en el frontend.
- Si se desea proteger la key, debe mantenerse el proxy en Drupal.

## Ajuste de configuracion global
- Eliminar cache_ttl_backend y cache_ttl_browser del config global, porque solo aplican al proxy de Drupal (al volver al flujo directo no se usan).
- Eliminar origin del config global, porque el navegador ya envia Origin y no hay proxy Drupal.




