---
tags: [smart-logic-solutions, qa]
---
# QA - Cierre de caja diseño Stitch (issue #192, ADR 017)

Índice: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[Spec - Cierre de caja diseño Stitch]] · ADR: [[ADR 017 - Cierre de caja diseño Stitch]] · Dev: [[Dev - Cierre de caja diseño Stitch]]

Fecha: 13/12/2026. Worktree `...\.claude\worktrees\agent-a44daec6e0ab4b675`, rama `feat/192-cierre-caja-stitch`, sin commit.

## Veredicto: APROBADO (con la prueba manual Q4 pendiente)

Sin bugs bloqueantes ni mayores. Quedan 4 hallazgos menores o informativos y la pasada en navegador, que hace el orquestador tras el despliegue a development.

## Ejecución (reproducida por QA)

| Comprobación | Resultado |
|---|---|
| `node --test` con las 8 carpetas del CI (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja) | 871 pasan, 0 fallan |
| MSBuild Debug `/restore /p:RestorePackagesConfig=true` | exit 0 |
| `WhatsAppUnitTests.exe` compilado con el comando del CI (incluye el análisis Razor de la vista) | 2547 aprobadas, 0 fallidas |
| `modern-web-guidance legacy-scan` sobre `Js/Cierre_Caja` | Solo avisos informativos (`innerHTML = ""`, `JSON.parse(JSON.stringify)`) sin impacto |
| Cambios fuera de alcance (servidor, SQL, `.csproj`, `VERSION`, `Web.config`) | Ninguno; `git status` solo muestra vista, 4 JS, novedades, README y tests |

## Criterios de aceptación

| Criterio Gherkin | Test / evidencia | Resultado |
|---|---|---|
| HU-S1 Encabezado en una fila (título, subtítulo, Fecha, Actualizar, Retiro principal, Imprimir) | cshtml l.76-96; T-ESTR2 (subtítulo literal); «Retiro de efectivo» es el único `btn-success`/principal | OK |
| HU-S1 Comportamiento sin cambios | Controles con los mismos handlers (`Cierre_Caja_Generar`, `Imprimir_Cierre_Caja`); `cierre-fecha-recepcion` E6 | OK |
| HU-S1 <576 px: Retiro e Imprimir en «Más» | cshtml l.90-96 (`d-sm-none`, `data-cc-mas`) | OK |
| HU-S2 Avisos con etiqueta y sin acción de segundo cierre | T-AVISO, T-AVISO2 (escape XSS); T-ALCANCE (sin `Cierre_Caja_Insertar`) | OK |
| HU-S3 Tres pasos, paso 1 abierto, un panel a la vez | T-ESTR1 (tablist, 3 tabs, `aria-controls`, 3 tab-pane); T-PASOS2 | OK |
| HU-S3 Subtítulos con datos existentes | T-PASOS, T-PASOS2 | OK |
| HU-S3 Estado por paso = estado de s2/s3/s5; sin monto oculto a ciegas | T-PASOS (s2, s3, s5); T-CIEGO | OK |
| HU-S3 Retiros sin botón propio | T-ESTR2/T-ESTR1; cshtml l.310 en adelante sin `btnRegistrarRetiro` | OK |
| HU-S4 Tarjetas 2000 a 1, subtotal en vivo, Limpiar | `cierre-caja-contador.test.js` (ajustado); T-CONT, T-CONT2 | OK |
| HU-S4 Reglas iguales (0-99,999, «—», solo lectura tras confirmar) | `cierre-caja-contador.test.js` y `cierre-caja-pantalla.test.js` en verde sin relajar reglas | OK |
| HU-S5 Desglose: 3 tarjetas con datos de ① (decisión del dueño), resto en «Ver desglose» | T-ESTR1 (exactamente 3 mini tarjetas, sin `ccOpCuarta`); T-OP, T-CONT2 | OK |
| HU-S5 Sin pérdida (mensajeros, recepciones, pagadas, por confirmar) | cshtml l.225-240 (`ccOpDesglose`) | OK |
| HU-S5 A ciegas solo cantidades | T-CIEGO; T-OP | OK |
| HU-S6 Resumen: Efectivo, Transferencias, Retiros del día, Total declarado | T-RET1, T-RET2, T-RET3 | OK |
| HU-S6 Insignia con texto por modo | T-INS, T-INS2 | OK |
| HU-S6 Notas con contador «n / 500», reglas 10-500 | T-LARGO (bordes y blancos), T-LARGO2 | OK |
| HU-S7 Encadenado Confirmar + ventana; errores no abren la ventana | T-ENC1, T-ENC2, T-ENC3, T-ENC4, T-ENC5 | OK |
| HU-S7 Guardar con y sin autorización desde la ventana | T-NOAPILA1, T-NOAPILA2, T-OBS1, T-OBS2, T-OBS3 | OK |
| HU-S7 Corregir con aviso de registro | T-CORR, T-CORR2 | OK |
| HU-S7 Cerrar sin guardar y reabrir; foco al botón | T-NOAPILA4, T-ENC6 | OK |
| HU-S7 Rehacer usa «Guardar cambios» y su autorización | T-EQ «rehacer con retiro» | OK |
| HU-S7 Equivalencia del cuerpo guardado | T-EQ ×4 (hoy sin diferencia, hoy con faltante, día anterior, rehacer con retiro): `deepEqual` del cuerpo de `GUARDAR`, de la `cfg` de autorización campo por campo y del cuerpo que arma `enviar`; T-ALCANCE (`Cuerpo_Guardar` intacto) | OK |
| HU-S8 360 / 768 / 1280 sin desborde | Análisis estático (ver abajo); prueba en navegador pendiente | OK (estático) |
| HU-S8 576-1199 px: resumen a ancho completo | `cierre-caja-resumen-ancho.test.js` RA1 (`col-12 col-xl-8`, aside `col-12 col-xl-4`, tarjeta `d-none d-xl-block`, sticky solo con `min-width:1200px` y `min-height:800px`) | OK |
| HU-S9 Teclado, ventana con foco, texto en estados, 44 px | T-ESTR1 (`role=tab`, `aria-modal`, `aria-labelledby`, backdrop estático); T-NOAPILA4; `cc-t44`; badges de texto | OK (estático) |
| HU-S10 Novedades con «Dónde:», Internos, clave nueva | `Notas_Version.js` 2.19.0: 5 puntos con `para:["Interno"]` y «Dónde:»; `Tutor.js` `Interno: '2026-12-v2190'`; dev reporta `validar-nota.mjs` con 0 infracciones | OK |

## Decisiones del dueño

| Decisión | Evidencia | Resultado |
|---|---|---|
| 3 tarjetas de operaciones | T-ESTR1 | OK |
| «Desglose confirmado» | `TEXTOS_MODO.REVELADO`; T-ESTR2, T-INS | OK |
| «Revisar y guardar cierre» | cshtml l.400; `Cierre_Caja.js` l.157 | OK |
| «Conteo pendiente» y sin «Arqueo ciego» visible | `grep -i "arqueo ciego"` en `Views` y `Js`: 0 coincidencias | OK |
| Colores y tipografía actuales | Solo utilidades Bootstrap y variables `--bs-*`; sin fuentes ni paleta nuevas; T-ALCANCE | OK |
| Sin modales apilados | La ventana se cierra y la acción corre en `hidden.bs.modal` (T-NOAPILA1-3: orden show → hide → hidden → POST/SweetAlert/autorización) | OK |
| Conteo ciego sin esperado | T-CIEGO cubre pasos, resumen, insignia y ventana; retiros a ciegas salen de la lista ya cargada de la misma fecha (T-RET1) | OK |

## Otras verificaciones

- Pruebas que no fijan versión: ninguna fija 2.19.0 (`grep` sin coincidencias en `Tests/`); `VERSION` sigue en 2.18.2 y el CI hará el bump.
- Publicación en `.csproj`: no hay JS ni CSS nuevos servidos; `publicacion-js-csproj.test.js` en verde.
- README: 2547 coincide con la suite C#; el registro v2.19.0 declara 871 JS y 2547 C#, ambos confirmados. QA añadió al final las secciones `### 📦 Nuevas Capacidades y Cambios (Cierre de caja diseño Stitch)` y `### 🔧 Referencia Técnica de Funciones y Hooks` (9 filas), que faltaban con ese formato.
- Estados de interfaz: carga (`ccCarga`), vacío (`ccSinFacturas`), error (`ccErrorCarga` con Reintentar), éxito (`ccGuardadoFranja`) y deshabilitado (`btnGuardarCierre`, `btnValGuardar` con `disabled`) presentes.

## Visual Definition of Done (análisis estático)

| Punto | Evidencia | Resultado |
|---|---|---|
| 360 px | Rejilla del contador a 1 columna y tarjeta con `grid-template-areas` ctl a la derecha; pasos en 3 columnas `minmax(0,1fr)` con badge que envuelve y subtítulo visualmente oculto (sigue para lector); barra inferior y offcanvas; tablas en `table-responsive`; `overflow-wrap:anywhere` en tarjetas | OK |
| 768 px | Resumen a ancho completo arriba del panel (`d-none d-sm-block d-xl-none`); aside sin tarjeta duplicada; rejilla `auto-fill minmax(10.5rem,1fr)` | OK |
| 1280 px | `col-xl-8` + `col-xl-4`; sticky solo con alto ≥ 800 px | OK |
| No vuelve el desborde de 768-1279 | RA1 en verde; ninguna columna de 1/3 antes de 1200 px (`col-lg-*` ausente) | OK |
| Sin texto crudo | Resumen, pasos, insignias y avisos se pintan con clases `badge`, `bg-*-subtle` y tarjetas; sin tablas sin estilo nuevas | OK |
| KPI pastel con deltas / gráficos | No aplica: la spec y el ADR limitan el alcance a reorganizar la pantalla, no hay analítica | N/A |
| Prueba en navegador a 360/768/1280, lector de pantalla, foco real y pila de capas del modal dentro de `#VISTA_CIERRE_CAJA` (riesgo R4 del ADR) | Q4, la hace el orquestador tras desplegar a development | PENDIENTE (no es fallo) |

## Bugs encontrados

Ninguno bloqueante ni mayor.

## Hallazgos

| # | Severidad | Hallazgo | Acción |
|---|---|---|---|
| H1 | Baja | `aria-describedby="ccPasoNSub ccSecXEstado"` en los tabs puede hacer que el lector repita subtítulo y estado (el dev lo señaló; literal al ADR). | Revisar con lector en Q4; opcional. |
| H2 | Baja | `notas-version.test.js` amplía la ventana «entre las más recientes» de 8 a 12 notas. Es ajuste legítimo, pero cada versión nueva lo seguirá empujando. | Considerar una regla relativa en otra iteración. |
| H3 | Info | A menos de 576 px el subtítulo de cada paso queda oculto solo visualmente (queda para lector). Los datos siguen en cada panel, así que no hay pérdida (RS-3). | Confirmar el aspecto en Q4. |
| H4 | Info | «Conteo pendiente» sigue provisional (R7) y «Total declarado» pendiente de confirmar por el dueño. | Confirmar antes del merge. |

## Pendientes

- Q4: recorrido manual en development (ciego → ventana → guardar con y sin autorización, corregir, cerrar y reabrir, Rehacer con retiro, vista, impresión) a 360 / 768 / 1280 px y con lector de pantalla.
- Confirmar textos H4 y el orden de entrega frente a la entrega 2 del #136 (número final de versión, 2.19.0 propuesto).
