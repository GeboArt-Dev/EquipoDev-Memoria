---
tags: [SLS, review]
tipo: review
fecha: 2026-12-04
version: 2.2.0
veredicto: APROBADO
---

# Review - Etiquetas de despacho multi-tamaño

Proyecto: [[SLS]] · ADR: [[ADR 003 - Etiquetas de despacho multi-tamaño]] · QA: [[QA - Etiquetas de despacho multi-tamaño]]

> Revisión emitida por el subagente `code-reviewer` (solo lectura); persistida por el orquestador.

## Veredicto: **APROBADO (LISTO PARA MERGE)**
0 Bloqueantes · 1 Mayor · 2 Menores · 4 Nits. El Mayor (B-01) se recomienda corregir en este mismo ciclo (coste: 1 regla CSS + 5 líneas JS + 1 test).

## Verificación ejecutada por el reviewer
- `node --test "Tests/Etiquetas/*.test.js"`: **28/28 OK**.
- `Tests/WhatsAppUnitTests.cs` compilado con Roslyn csc (mismas referencias que CI): **51 aprobados, 0 fallidos** (5 `Etiquetas003`).
- MSBuild: no re-ejecutado (ejecutado por QA; el diff C# se limita a entradas `<Content>` del csproj).

## Revisión por foco
| Foco | Resultado |
|---|---|
| XSS al pintar datos | OK. `Etiqueta_Despacho.js`:143-160 usa `.text()`; avisos con `$("<div>").text()` (:69); QR SVG con `createElementNS`/`setAttribute` (:89-103). |
| XSS en el iframe de impresión | OK. `outerHTML` del DOM ya escapado (:341); `@page` solo desde `Modelo.dimensiones` (:321-322); CSS de FA del runtime. |
| Clave de localStorage | OK. `sls_etiqueta_despacho_tamano` con lista blanca `normalizarTamano` y `try/catch` (:34-42). |
| URL del logo | OK. `normalizarLogoUrl` (`Etiqueta_Despacho_Modelo.js`:107-115) solo `http(s)` o ruta del sitio. |
| URL del CSS | OK. `hrefCss` exige mismo origen (:305-309). |
| Secretos | Ninguno. `Web.config` solo cambia `AppVersion`. |
| Cumplimiento ADR 003 | OK. |
| Regresiones | OK. Sin llamadores de `Global.imprimirEtiqueta`, `modal_E_F_D/E`, parciales borrados ni `FormModal_Etiqueta_Grande*` fuera de `Publish-Test`. |
| csproj | OK. 4 `<Content>` nuevos = 4 archivos en disco; 2 eliminados retirados. |
| CI `backend-iis-deploy.yml` | OK. `setup-node@v5`, Node 22, falla antes de `Package Web Deploy`. |
| README / VERSION / Web.config | OK en 2.2.0. No hay `package.json`. |

## Hallazgos

### Mayor
- **B-01** `CSS/Etiqueta_Despacho.css:290-296` + `_Etiqueta_Despacho.cshtml:124` + `Etiqueta_Despacho.js:213-233`. En 3x4 `--fs-monto` (14 pt) = mínimo, `nowrap` y `.etq-marco{overflow:hidden}`: un saldo de 7 cifras se recorta en el borde, puede ocultar centavos y no se avisa. Incumple CA-04.5 y CA-02.4.
  - Solución: (1) `.etq-hoja.etq--3x4 .etq-pago__monto { white-space: normal; overflow-wrap: normal; }`; (2) en `resolverDesborde` detectar desborde horizontal de `[data-etq-min-pt]` (`scrollWidth > clientWidth + 0.5`); (3) test estructural; (4) QA re-ejecuta `dom-max-cod` y `dom-monto-6cifras` en 3x4.

### Menor
- **M-01** `Etiqueta_Despacho.js:352-356`: el `load` del iframe se registra antes de `appendChild` y se resuelve con `about:blank`, no espera la hoja de estilos. Solución: tras `doc.close()`, esperar el `load`/`error` del `<link rel=stylesheet>` con tope `MS_ESPERA_MAX`.
- **M-02** `Etiqueta_Despacho.js:367-368`: `afterprint` y el timeout de 120 s eliminan `estado.iframe` (podría ser el de una impresión posterior). Solución: `function quitar(){ if (estado.iframe === iframe) limpiarIframe(); }`.

### Nit
- `Etiqueta_Despacho.js:314`: `replace(/<\/style/gi, "")` de una sola pasada; usar escape CSS `.replace(/</g, "\\3C ")`.
- `Etiqueta_Despacho.js:308`: `hrefCss()` vacío genera `<link href="">`; omitir el `<link>`.
- `Etiqueta_Despacho.js:7`: cabecera documenta `extras` no usado.
- Índice git: borrados staged y resto sin stage; `git add` conjunto antes del commit.

## Vuelta 2 (2026-12-04): **APROBADO (LISTO PARA MERGE)**
0 Bloqueantes. Verificado `node --test` 28/28; C#/MSBuild/54 PDF según QA vuelta 2.
- B-01 resuelto: `Etiqueta_Despacho.css:299` (`white-space: normal` en 3x4), `Etiqueta_Despacho.js:207-216` (`hayDesbordeHorizontal` en `hayDesborde`), test `WhatsAppUnitTests.cs:1446-1449`.
- M-01 resuelto: `Etiqueta_Despacho.js:364-371` espera `load`/`error` del `<link>` tras `doc.close()` con tope `MS_ESPERA_MAX`.
- M-02 resuelto: `:377` `quitar` solo si `estado.iframe === iframe`.
- Nits resueltos: escape CSS `\3C ` (`:320`), sin `<link>` vacío (`:331`), cabecera sin `extras` (`:7`).
- Nit abierto: índice git mezclado → `git add` conjunto antes del commit.
- Observación (no bloquea): en Firefox `link.sheet` puede existir antes de cargar; `:365` no esperaría.
- Observación (preexistente, no bloquea): `.etq-val` de fecha/teléfono son inline (`_Etiqueta_Despacho.cshtml:52,60`), `clientWidth` 0, no se miden; arreglo opcional `.etq-hoja .etq-celda .etq-val { display: block; }`.

## Vuelta 3 (2026-12-04, ajuste de diseño del dueño): **APROBADO (LISTO PARA MERGE)**
0 Bloqueantes. `node --test` 28/28; C#/54 PDF según QA vuelta 3.
- Reparto de espacio correcto: `Etiqueta_Despacho.css:182-195` (`space-between`, `gap: calc(var(--gap) - var(--aire-rot))`), `--aire-rot: 0.4mm` (`:16`) < gap mínimo 0.8mm; desborde sigue detectado por `scrollHeight` (`Etiqueta_Despacho.js:213-217`).
- Pie: `_Etiqueta_Despacho.cshtml:134` tras `.etq-banda`, una sola vez; `CSS:331-342`; `--fs-pie` 6.5/7/8 pt (`CSS:44,53,62`); `pieGracias: true` (`Etiqueta_Despacho_Modelo.js:149`).
- Escalera: `Etiqueta_Despacho.js:21` `etq-red-pie` primero; `CSS:67`.
- Tests: `etiqueta-despacho-modelo.test.js:56-69`; `WhatsAppUnitTests.cs:1355-1356`, `:1451-1456`. README:250 coherente con 2.2.0.
- Abierto (no bloquea): `git add` conjunto antes del commit; impresión real 3x4 al máximo pendiente del dueño.

## Checklist pendiente (no bloquea el merge, sí la salida a producción)
QA §6: etiquetadora real en los 3 tamaños, QR 10/10 con lector, recordar 4x6 tras recargar, reimpresión con datos reales y validación visual del dueño.
