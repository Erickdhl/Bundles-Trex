# Deteccion de scraping (sin bloqueo)

## Objetivo
Detectar patrones de scraping en el API externo sin bloquear automaticamente. Solo registrar incidencias para revision manual.

## Datos a registrar por request
- IP
- User-Agent
- route_id
- place_id
- month
- year
- timestamp
- tiempo desde la ultima request de la misma IP (delta)

## Reglas de deteccion (incidencia)
1. Barrido ordenado de rutas
   - Misma IP consulta route_id 1..N en orden (o casi en orden) dentro de una ventana corta (ej. 5–15 minutos).

2. Cobertura masiva en poco tiempo
   - Misma IP consulta mas de X rutas distintas en menos de Y minutos (ej. >8 rutas en 10 min).

3. Patron horario repetitivo
   - Misma IP repite un barrido completo a la misma hora cada dia.

4. Frecuencia constante anomala
   - Requests cada 30–60 segundos durante periodos largos.

## Acciones al detectar
- Registrar incidencia con:
  - IP, User-Agent, ventana de tiempo, rutas/places consultadas, regla disparada.
- Marcar IP como "sospechosa" (sin bloqueo).
- Enviar alerta o mostrar en dashboard.

## Uso posterior
- Revisar incidencias.
- Si una IP es claramente scraping, bloquear manualmente o aplicar rate limit estricto solo a esa IP.
