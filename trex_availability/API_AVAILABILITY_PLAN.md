# Estado actual: flujo directo (frontend -> API externo)

## Objetivo
Mantener configuracion global del modulo y usar peticion directa desde el frontend al API externo (sin proxy Drupal).

## Flujo actual
- El bloque imprime `data-api` y `data-public-key` usando configuracion global.
- El frontend hace fetch directo al API externo y envia `X-Public-Key`.
- No existe endpoint `/api/availability` en Drupal.

## Configuracion
- Global (admin/config): `api_url`, `public_key`, `enabled`.
- Por bloque: `route_id`, `place_id`, textos, alignment, umbrales, `end_year`, `default_availability`.

## Notas
- Se expone `public_key` al frontend (como en el flujo original).
- Si se requiere ocultar la key, se debe volver al proxy Drupal.
