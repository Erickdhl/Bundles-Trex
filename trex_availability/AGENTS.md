# Trex Availability Agent

## Resumen
Este modulo de Drupal agrega un bloque "Trex Availability" que muestra un calendario de disponibilidad en tiempo real. El bloque renderiza un contenedor con data-* y carga un bundle React que consulta un API y pinta los dias con niveles de disponibilidad.

## Flujo principal
- `src/Plugin/Block/TrexAvailabilityBlock.php` define el bloque, su formulario de configuracion y los valores que se pasan a Twig y a `drupalSettings`.
- `templates/trex-availability.html.twig` imprime la estructura HTML (heading, descripcion, nav, legend) y el contenedor `#mpc-calendar` con `data-*`.
- `trex_availability.libraries.yml` adjunta `js/trex-availability.js` y `css/trex-availability.css`.
- `frontend/trex_availability/src/main.jsx` monta React en `#mpc-calendar` usando Drupal behaviors o modo DEV sin Drupal.
- `frontend/trex_availability/src/mpc/Calendar.jsx` maneja la logica de calendario, fetch al API y estados de disponibilidad.

## Datos y API
- El fetch usa `data-api`, `data-route-id`, `data-place-id`, `data-year`, `data-month`.
- Envia `X-Public-Key` si existe `data-public-key`.
- Query string: `route_id`, `place_id`, `month`, `year`.
- Respuesta esperada:
  - Modo "unique": `data[]` con `{ date, available }`.
  - Modo "timed": `data[]` con `{ time, items: [{ date, available }] }`.
- Si el mes es futuro y la respuesta esta vacia, puede aplicar `defaultAvailability`.

## Selectores (opcional)
- Si `use_selectors` esta activo, el bloque muestra selectores de circuitos/rutas en Twig.
- Los circuitos/rutas se cargan desde `place_data_url` (config global) y se usan para seleccionar `place_id` y `route_id` antes del fetch principal.

## Configuracion global (sitio)
- Formulario: `src/Form/TrexAvailabilitySettingsForm.php`.
- Campos: `enabled`, `api_url`, `public_key`, `place_data_url`.

## Configuracion del bloque (instancia)
- Campos: `heading_es`, `description_es`, `heading_en`, `description_en` (sin fallback entre idiomas).
- `alignment`: `none | left | center | right`.
- `end_year`, `default_availability`, `use_selectors`, `route_id`, `place_id`, `low`, `mid`.

## Build y assets
- Frontend React: `frontend/trex_availability` (Vite).
- Scripts: `npm run dev`, `npm run build`.
- Build genera `frontend/trex_availability/dist/trex-availability.js` y `frontend/trex_availability/dist/trex-availability.css`.
- El modulo usa `js/trex-availability.js` y `css/trex-availability.css`; mantenerlos sincronizados con el build.
- En produccion NO se despliega la carpeta `frontend/trex_availability`; solo se publican los assets compilados que referencia `trex_availability.libraries.yml`.

## Puntos de entrada
- Drupal: habilitar el modulo, agregar el bloque "Trex Availability" y configurar los parametros globales y del bloque.
- DEV local: usar `index.html` en `frontend/trex_availability` con un `div#mpc-calendar` y `data-*`.
