---
tags: [kelor, qa]
---

# QA - texto de vigencia del enlace en el checkout de WhatsApp

Proyecto: [[KOC]]

- Ámbito: frontend, worktree `frontend-pedidos`, rama `feature/pedidos-acceso-por-cuenta` (PR #242), sin commit. Flujo /devfix.
- Contexto: `Fixes/Fix - vigencia-enlace-whatsapp.md` (secciones 7 y 8) y ADR 017 (sección 14).
- Fecha: 2026-11-03.

## Veredicto: APROBADO

No hay hallazgos Bloqueantes ni Mayores. Hay 3 Menores y 2 Sugerencias.

## Cifras

| Comprobación | Resultado |
|---|---|
| `npm run lint` | 0 errores, 2 avisos previos en archivos no tocados (`__tests__/components/MenuItemsNavRegression.test.tsx:92`, `components/catalog/CatalogPageServer.tsx:8`) |
| `npm run typecheck` | sin errores |
| `npm run test:ci` | 131 suites y 970 tests, todos en verde (coincide con lo dicho por el dev) |
| `npm run build` | correcto |
| Tests nuevos | 11 casos en `__tests__/lib/cart-link-validity-copy.test.ts` |
| Archivos tocados | 3 modificados, 2 nuevos; `git status` limpio de otros cambios |

## Verificación

| Punto | Test o prueba | Resultado |
|---|---|---|
| 1. Misma regla que el correo (registro + N) | test ES/EN con fecha; sonda propia | OK |
| 1. Mismo desfase (hora local del registro) | test de cruce de mes/año/medianoche | OK |
| 1. Mismo formato de hora (H:MM AM/PM, 12 AM/12 PM) | test `12:00 AM`, `11:30 PM`, `2:05 PM` | OK |
| 2. Campo real del backend | lectura de `ClienteController.cs:2619` | OK |
| 3. Sin fecha / fecha inválida | test `it.each` (6 valores) | OK |
| 3. Sin desfase, `Z` | sonda propia; sin test | OK en sonda, FALLA de cobertura (M-1) |
| 3. N=1 | test singular ES/EN | OK |
| 3. N fuera de rango | sonda propia; sin test | Comportamiento distinto al backend (M-2) |
| 3. Cambio de mes y de año | test (31 dic a 1 ene) y sonda (bisiesto) | OK |
| 4. Sin XSS | `CartCheckoutView.tsx:9010` `{whatsappFeedback.message}` | OK |

### 1. Coincidencia con el correo del backend

Comparado con `ClienteController.BuildWhatsappLinkValidityText` (`:4116`) y `SharedCartStatusPolicy.TextoVigenciaEnlace` (`:70`).

- Regla: ambos usan `FECHA_REGISTRO` + N días (el backend con `registro.AddDays(dias)`, el front con instante + N × 24 h).
- Desfase: el backend convierte a la zona horaria del horario de atención. La respuesta del registro trae `CONTACTO_FECHA_REGISTRO_LOCAL` convertida a esa misma zona (`:2574-2577`). El front aplica ese desfase y no el del navegador, así que el resultado no depende de la zona del cliente.
- Formato: día sin cero inicial, mes en minúsculas, año, `H:MM` en 12 horas con `AM`/`PM`, 0 h como 12 AM. Idéntico en las dos implementaciones.
- Texto: igual salvo las tildes ("días" en la web, "dias" en el correo, que no usa tildes), lo cual es aceptable y coherente con cada canal.
- Diferencia teórica: el front reutiliza el desfase del registro para el vencimiento y el backend usa el desfase vigente al vencer. Solo diverge si la zona tiene cambio de hora (DST) dentro de los N días. La zona por defecto (America/Santo_Domingo) no lo tiene, así que hoy no hay diferencia. Ver S-1.
- Ejemplo comprobado: registro `2026-11-03T14:05:09.1234567-04:00` y N=2 da "5 de noviembre de 2026 a las 2:05 PM".

### 2. El campo `CONTACTO_FECHA_REGISTRO_LOCAL`

Es real. `ClienteController.cs:2555-2581` busca el contacto por código de carrito, toma `FECHA_REGISTRO`, lo convierte a la zona del horario de atención y lo devuelve con `ToString("o")` (`:2619`), es decir `yyyy-MM-ddTHH:mm:ss.fffffff±HH:mm`. Si no hay contacto o falla, devuelve cadena vacía (el front cae al texto sin fecha). La regex del front admite 7 decimales y `Z`/`±HH:mm`. La respuesta pasa por `postLegacyJson` sin filtrar campos, y el tipo en `src/services/api.ts:873` es correcto.

### 3. Casos borde (sonda ejecutada sobre el módulo real)

| Entrada | Resultado |
|---|---|
| `...14:05:09Z`, N=2 | "5 de noviembre ... " (hora UTC) |
| sin desfase (`...14:05:09`) | texto sin fecha (solo N días) |
| 7 decimales y `-04:00` | correcto |
| `+05:30` | correcto |
| 28 feb 2028, N=1 | 29 de febrero (bisiesto) |
| 31 dic 2026 23:30, N=1 | 1 de enero de 2027, 11:30 PM |
| `2026-02-31T10:00:00-04:00` | acepta y desborda a 5 de marzo (ver M-3) |
| `-25:99` | texto sin fecha |
| N = 0, -3, "abc", 2.9, "2" | 2, 2, 2, 2, 2 |
| N = 99 | "99 días ... hasta el 10 de febrero" (ver M-2) |
| N = 1e12 | "1000000000000 días", sin fecha |

### 4. XSS

El texto se arma como cadena y se pinta como hijo de texto de React en `components/cart/CartCheckoutView.tsx:9010`. No hay `dangerouslySetInnerHTML` en el archivo. Además, la salida solo contiene el número normalizado, nombres de mes de una lista fija y la fecha ya parseada por regex estricta; ningún dato libre del servidor llega al texto.

## Hallazgos

### Bloqueantes
Ninguno.

### Mayores
Ninguno.

### Menores

- **M-1 Cobertura de casos borde que el dev declara.** `__tests__/lib/cart-link-validity-copy.test.ts` no cubre `Z`, ausencia de desfase con hora (solo `"2026-11-03"` sin hora), N fuera de rango, ni el fin de febrero bisiesto. Las pruebas del dev solo prueban `days: undefined` como inválido (`:39-41`). Sugerencia: añadir 3 casos (`Z`, `...T14:05:09` sin desfase, N=0/99).
- **M-2 N fuera de rango no se ajusta a 1-30 como el backend.** `src/lib/cart-link-validity-copy.ts:31-34` (`normalizeCartLinkDays`) cambia a 2 los valores menores que 1 y deja pasar los mayores que 30. El backend (`SharedCartStatusPolicy.ResolverVigenciaDias`, `:55-58`) ajusta 0 a 1 y 99 a 30. Hoy no se manifiesta porque el servidor ya manda `CART_LIFETIME_DAYS` ajustado (`ReadCartLifetimeDays`); solo puede aparecer con el respaldo `cartLifetimeDays` de `publicConfig` (`CartCheckoutView.tsx:6435`, `:6440`). Sugerencia: ajustar con `Math.min(30, Math.max(1, days))`.
- **M-3 Fecha de calendario imposible se acepta.** `src/lib/cart-link-validity-copy.ts:14` y `:25`: `2026-02-31` pasa la regex y `Date.parse` la desborda a marzo. El backend nunca emite eso, así que el impacto es nulo; es solo robustez.

### Sugerencias

- **S-1 DST.** `src/lib/cart-link-validity-copy.ts:66`: el desfase del registro se reutiliza para el vencimiento. Si algún día se configura una zona con DST, el front podría diferir en 1 hora del correo. Dejar un comentario o usar el desfase del vencimiento si esa zona se vuelve configurable.
- **S-2 Calidad (duplicación y coherencia).**
  - `components/cart/CartCheckoutView.tsx:6432-6441`: la conversión `(response as { CART_LIFETIME_DAYS?: unknown })...` y la nueva `(response as { CONTACTO_FECHA_REGISTRO_LOCAL?: unknown })...` se repiten en las dos ramas del ternario. Basta calcular `const lifetimeCopy = buildCartLifetimeCopy(...)` una vez antes de `setWhatsappFeedback`. La respuesta ya está tipada en `api.ts`, así que los casts podrían omitirse.
  - `src/lib/cart-link-validity-copy.ts:31`: `normalizeCartLinkDays` está exportada pero solo se usa dentro del archivo; quitar `export` o usarla.
  - `CartCheckoutView.tsx:5703`: ahora se pasa `String(locale)` y el módulo usa `startsWith("en")`, mientras el resto del archivo compara `=== "en"` (por ejemplo `:6430`). `"en-US"` ahora da inglés en este texto pero español en el resto. Es más correcto, pero conviene alinear.
  - Legibilidad: el módulo es corto y claro, con comentarios útiles. Las listas de meses en ES/EN son deliberadas (determinismo entre servidor y navegador).

## Cobertura de criterios

Todos los criterios pedidos tienen cobertura (test o sonda) salvo los que se señalan en M-1, que no cuentan como FALLA del comportamiento porque se verificaron con una sonda propia y el resultado fue correcto.

## Documentación

El `README.md` ya incluye la entrada de "Vigencia del enlace de WhatsApp (checkout)" con la función y su ubicación; no hizo falta tocarlo. No se modificó código de producción ni se hizo commit, push ni cambio de rama.
