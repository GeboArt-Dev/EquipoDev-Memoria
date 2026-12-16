---
tags: [smart-logic-solutions, qa]
tipo: qa
proyecto: Smart Logic Solutions
feature: ficha-de-la-orden-v1
issue: "#298"
fase: "F2-1"
version_objetivo: 2.34.0
fecha: 2026-12-16
veredicto: APROBADO (ronda 2)
---

# QA - Ficha de la orden v1

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Ficha de la orden v1|Spec - Ficha de la orden v1]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 022 - Ficha de la orden v1|ADR 022]] (manda §0, D-A a D-E) · Código sin commitear en la rama `claude/298-f2-1-ficha-orden-a3b42a`.

## Veredicto: **RECHAZADO**

Motivo: 1 bug Alto (QA-1) y 2 Medios que incumplen criterios de la Spec (QA-2, QA-3). Backend y reglas del servidor sin hallazgos. Vuelve a `frontend-dev` (y al dueño para QA-3).

## Ejecución

| Suite | Resultado |
|---|---|
| MSBuild Debug `SLS_MVC.sln` | Sin errores |
| C# (csc de `backend-iis-deploy.yml`, incluye `Tests/FichaOrdenTests.cs` FO-01 a FO-15) | **3321 aprobados, 0 fallidos** |
| JS `node --test` (conjunto del CI + `Tests/Ficha`) | **1393 aprobados, 0 fallidos, 4 todo** (1386 del dev + 7 nuevas mías; 4 `todo` = hallazgos abiertos) |
| Migración 066 (`Tests/Ficha/Integracion/migracion_066.ps1`, LocalDB `qa066_a`) | **9 OK, 0 FALLAS** (up, up repetido, 17 casos SQL, down, down repetido, up). Repetible. Las migraciones ≤065 no se tocan (`git status`: solo 066 nueva). Sobre una base sin andamiaje (`qa064_d`) la compuerta 51461 rechaza correctamente. |

Pruebas añadidas (solo tests): `Tests/Ficha/orden-ficha-integracion.test.js` (contratos entre capas: claves servidor→lanzador, funciones y ids de DOM de las pantallas actuales, ids de pantallas destino, RF-1/RF-3 sobre el código, enganches de las tablas con id; más 4 `todo` para QA-1 a QA-4).

## Restricciones duras

| Restricción | Resultado | Evidencia |
|---|---|---|
| Ningún SP nuevo escribe | OK | Poscondición 066 (`066_ficha_orden.up.sql:793-802`) + FO-02 + F-11 checksum antes/después. Los `UPDATE R` de `sp_Orden_Ficha` (545-590) son sobre variable tabla `@R`. El `UPDATE DELIVERY_ASIGNACION` de `sp_Factura_Envios_Consultar_Asignadas` ya existía (pre066 línea 18). |
| Sin «Pago: Pendiente/Pagada/Pendiente de pago» | OK | FO-10, JS «jamás aparece…», mi prueba RF-3 sobre JS, CSS y C# |
| Sin permiso → oculta; bloqueada → deshabilitada con motivo | OK | `ReglasFichaOrden.Acciones` (124-218), FO-07/FO-08, JS test «acción deshabilitada» (`disabled`, `aria-disabled`, motivo visible) |
| 403 sin casilla o sin consulta del tipo | OK | `OrdenController.Control` (79-86), FO-13 (D-E, P-2, P-3, no interno, permisos null) sin tocar la base |
| Textos visibles = T-F aprobados | **FALLA** | Ver QA-3 |
| Migración 066 repetible, no edita ≤065 | OK | M1/M2/M6; compuertas 51461 |
| Novedades / Tutor / README | OK | `Notas_Version.js` 2.34.0 (solo Interno, con «Dónde:», ≤120), `Tutor.js` clave `2026-12-v2340`, README 2.34.0 y 3321 pruebas; los tests nombran la nota pero no fijan VERSION (VERSION y Web.config siguen en 2.33.1). Texto del aviso: falta constancia de aprobación del dueño (HU-11). |

## Tabla de verificación (criterios Gherkin)

| Criterio | Test asociado | Resultado |
|---|---|---|
| HU-1 abrir en escritorio (modal, sin cambiar fondo) | JS `cuerpo completo`, `estados de carga…modal accesible`; ≤2 s p95 → navegador | **OK** (tiempo pendiente) |
| HU-1 abrir en móvil (pantalla completa, acordeón, 44 px) | JS `grupos en móvil`; CSS `Orden_Ficha.css:6,41,52,75-77` | **OK** (visual pendiente) |
| HU-1 misma Ficha desde cualquier tabla | JS integración `HU-1 enganches` (10 renderizadores); QA-2 y QA-4 | **FALLA** (QA-2: desde Cierre de caja no pinta la Línea de tiempo; QA-4: 4 listas sin enlace) |
| HU-1 cerrar sin recargar / refrescar si cambió | QA-1 `todo` | **FALLA** (QA-1) |
| HU-1 abrir no cambia nada | FO-02 + F-11 + prueba RF-1 JS (solo GET) | **OK** |
| HU-1 orden inexistente o sin acceso | FO-14 (NO_EXISTE), FO-13 (403) | **OK** |
| HU-2 cabecera completa / datos que no aplican (T-F05/06/07) | JS `cabecera…`, `sin metodo registrado…`, `Nacional: chip Sin bot` | **OK** |
| HU-2 pago sin rojo/verde y sin «Pagada» | JS `incidencia ámbar; método… nunca rojo ni verde` y RF-3 | **OK** |
| HU-2 estado nunca solo por color | JS cabecera (texto + `visually-hidden`) | **OK** |
| HU-3 siguiente paso con acción / S-10 | FO-05, JS `siguiente paso: prefijo T-F10…` | **OK** |
| HU-3 una sola indicación (precedencia) | FO-06 | **OK** |
| HU-3 sin permiso (T-F31) | JS `siguiente paso sin permiso` + `ArmarSiguientePaso.requiereOtroPermiso` | **OK** |
| HU-3 sin acción (S-07) / orden cerrada (S-14/16/18) / D-C | FO-05 (18 situaciones, estado desconocido) | **OK** |
| HU-3 coherencia con el servidor (≥1 caso por S) | FO-05 + L-01 SQL; contra BD real → navegador | **OK** (BD real pendiente) |
| HU-4 acción habilitada lanza el modal actual | integración (funciones y modales existen) + JS acciones; resultado idéntico → navegador | **OK** (lanzamiento real pendiente) |
| HU-4 deshabilitada con motivo en texto, sin ejecutar | JS `acción deshabilitada…`; FO-08 motivos T-F50…T-F80 | **OK** |
| HU-4 sin permiso oculta, grupo vacío no se muestra | FO-07, JS `grupos…el grupo sin acciones no se muestra` | **OK** |
| HU-4 la Ficha se actualiza tras una acción | `Orden_Ficha_Acciones.js` `vigilar`→`reabrir` (sello) | **OK**; tabla de origen: ver QA-1 |
| HU-4 acción cancelada/fallida | `vigilar` reabre sin cambios | **OK** |
| HU-4 el servidor sigue comprobando | Sin cambios en endpoints de acciones (solo 6 GET nuevos) | **OK** |
| HU-4 acción que solo existe como pantalla (PA-3) | integración `ids de pantallas destino`, JS `Destino` no ejecuta | **OK** (CONTACTAR y EDITAR: ver M-1) |
| HU-5 misma información que el Historial; comprobantes | JS `linea de tiempo reutiliza…`; E2 reutiliza `Traza`/`Historial_Envio`; 20 órdenes reales → navegador | **FALLA** por QA-2 en páginas sin `WATraza` (pendiente en Home_Administrador) |
| HU-6 contenido de Pago y cobros / vacío T-F60 / cobros solo admin | JS `pago con datos`, `cobros solo si…`, `estados vacíos`; FO-14 | **OK** |
| HU-7 Entrega y devoluciones / vacío T-F61 | JS `liquidacion y entrega…`, `estados vacíos` | **OK** |
| HU-8 Datos y conversación / vacío T-F62 / edición por acción | JS `estados vacíos`; E5 | **OK** |
| HU-9 Liquidación / sin liquidar T-F63 / sin P-2 oculta | JS, FO-09, FO-11, FO-14 (E6) | **OK** |
| HU-10 sin permiso de Ficha / empresas y mensajeros / casillas asignables | FO-09, FO-12, FO-13, M2b (P-2 solo admin y Facturación, P-1 todos), `Usuario.js`+`_Usuario_Procesos.cshtml` | **OK** |
| HU-11 aviso de novedades (solo Interno, «Dónde:», se muestra de nuevo) | JS `notas-version` 2.34.0 (2 pruebas) | **OK** (texto sin constancia de aprobación) |
| HU-12 Nacional (PA-7) y API | FO-08 (Nacional oculta bot/pago/caja/devolución), JS `Nacional: Sin bot`; E2 une `bandeja`; D-D: la bandeja no enlaza | **OK** |

## RF-1 a RF-10

| RF | Resultado | Evidencia |
|---|---|---|
| RF-1 solo lectura | CUMPLE | Ver restricciones duras; 6 GET `[HttpGet]` (FO-13) |
| RF-2 estados sin cambios | CUMPLE | La 066 no toca estados; muestra `ESTADO_TEXTO` guardado |
| RF-3 sin Pago Pendiente/Pagada | CUMPLE | Ver arriba |
| RF-4 el servidor decide | CUMPLE | `ReglasFichaOrden` en C#; la vista solo pinta `habilitada`/`motivo` |
| RF-5 coherencia acción-motivo | PARCIAL | Predicados copiados de las funciones de cada acción (`fn_Factura_Bloqueos_Asignacion`, `fn_Caja_*`, `fn_Devolucion_Abierta`); no hay prueba que ejecute la acción real (los casos 049/062/065 cubren las funciones). `RECIBIBLE`/`EDITABLE`/`DEVOLVIBLE_EMPRESA` son condiciones recopiadas en SQL (`066…up.sql:517-531`). Verificar en navegador |
| RF-6 reutilizar | PARCIAL | Modales actuales reutilizados; EDITAR solo avisa «Búscala en Inicio E.» y CONTACTAR navega (M-1) |
| RF-7 permisos | CUMPLE | Cada acción conserva su permiso (FO-07) |
| RF-8 conteo ciego | CUMPLE | Solo montos de la orden; cobros solo administrador; sin totales del día |
| RF-9 textos | **NO CUMPLE** | QA-3 |
| RF-10 solo interno | CUMPLE | `[ValidarSesion]` + `EsInterno` (FO-13) |

## Bugs

| Id | Sev. | Resp. | Ubicación | Pasos | Esperado | Obtenido |
|---|---|---|---|---|---|---|
| QA-1 | Alta | frontend | `Js/Orden/Orden_Ficha.js:99` (emisor); sin oyentes en ninguna pantalla (ADR §7.3 pide `ajax.reload(null,false)`) | Abrir la Ficha desde la Consulta, lanzar una acción que cambie la orden, cerrar la Ficha | HU-4: «la tabla de origen se refresca al cerrar la Ficha» | `slsOrdenCambiada` se dispara y nadie lo escucha: la tabla queda con datos viejos. Prueba `todo` QA-1 |
| QA-2 | Media-Alta | frontend | `Views/Cierre_Caja/Cierre_Caja.cshtml` y `Historial.cshtml` (sin `WA_Chips.js`/`WA_Traza.js`); `Orden_Ficha_Vista.js:352`; `Orden_Ficha_Acciones.js:55` | Cargar `/Cierre_Caja/...` (recarga completa) y tocar un número del Paso 2 o de Trazabilidad | HU-1/HU-5: misma Ficha y Línea de tiempo desde cualquier tabla; acciones disponibles | La Línea de tiempo (pestaña por defecto) muestra «No se pudo armar la línea de tiempo en esta pantalla» y las acciones de modal (`WAPagosPanel`, `WAPagoMetodoPanel`, `HA_*`, `SLS_DevolverOrden`, `WAListasRuta`) solo avisan «todavía no cargó…». Igual en Sin coordinar para `WAPagos`, `HA_*`, `SLS_DevolverOrden`, `WAListasRuta`. Funciona si antes se visitó Home_Administrador en esa sesión (scripts de parciales). Fix sugerido: cargar los módulos que necesita la Ficha desde `_Layout` junto a ella, o cargarlos bajo demanda en `SLS_Ficha.abrir`. Confirmar en navegador. Prueba `todo` QA-2 |
| QA-3 | Media | frontend / dueño | `Orden_Ficha_Vista.js:119,123,128,144,162,168,272,308,311` y `Orden_Ficha.js:151,194,202,209,300,305`; `TextosFicha.cs:12-14` | Abrir la Ficha | RF-9: todo texto visible nuevo está en Spec §8 y aprobado | Textos propios sin aprobar: chips/tooltips «Hay una incidencia de pago abierta», «El bot no coordina esta orden», «La caja lo trata como efectivo»; avisos «La orden se actualizó.», «No tienes permiso para ver la ficha de esta orden.», «No se pudo cargar la orden…», «Cargando…»; rótulos de pestañas (Caso, Cobró, Fecha de cobro, Incidencias de pago, Cobros en caja…); T-F `EntradaNoValida` y «La orden no existe.» del servidor. Acción: el dueño los aprueba como T-F nuevos (se añaden a la Spec §8) o se retiran |
| M-1 | Baja | frontend | `Orden_Ficha_Acciones.js:92-100`, `Orden_Ficha_Destino.js` (`EDITAR`, `CONTACTAR`) | Pulsar Contactar o Editar | Abrir el modal/flujo actual | Contactar navega a Sin coordinar (el backend no envía `celularE164`, la rama del modal es código muerto) y Editar solo avisa. Limitación conocida; no bloquea |
| M-2 | Baja | backend/frontend | Recibir dinero, Recepciones de hoy, Trazabilidad, `Caja_Recepcion_Transferencias` | Tocar el número en esas 4 listas | HU-1 métrica 100 % de tablas | Quedan como hoy (no traen id interno). ADR §7.3 lo admite «si no es posible»; es posible por join con `FACTURA_DELIVERY` (NFACTURA+EMPRESA_ID) en `sp_Caja_Recepcion_Consultar`/`_Detalle`. Recomendado como seguimiento; no bloquea |
| M-3 | Info | backend | `066…up.sql:517` | — | T-F51 «Llega por API: no pasa por Recepción» | No se implementa: D-D (ADR §0) deja sin regla especial a las órdenes API. Se acepta |

## Pendiente: prueba en navegador (development.slsrd.com, tras desplegar)

1. Aplicar 066 en development (CI) y, antes, correr `066_ficha_orden_previa.sql` en production (solo lectura) y anotar el resultado.
2. Las 13 tablas (ADR §7.3): tocar el número y comprobar que la Ficha es la de esa orden (por id); misma cabecera, «Siguiente paso» y acciones desde dos tablas distintas.
3. Con recarga completa en `/Cierre_Caja/...` y en Sin coordinar: abrir la Ficha y recorrer las 5 pestañas y las acciones de modal (confirma o descarta QA-2).
4. Usuario sin consulta de Nacional: el número queda como hoy y la URL `/Orden/Ficha?tipo=E&codigoId=...` da 403; usuario sin `FICHA_ORDEN` igual; empresa y mensajero 403.
5. Lanzar cada acción desde la Ficha y desde su pantalla actual y comparar resultado (Corregir método, Confirmar/No recibida, Revisar incidencia, La transferencia sí llegó, Completar datos, Atención resuelta, Pausar, Aceptar/Rechazar, Recibir en almacén, Devolver al comercio y a la empresa); tras cada una, la Ficha recarga en ≤2 s (y la tabla de origen: QA-1).
6. Pantallas destino: Recibir paquete, Asignar, Quitar, Recibir cobro, Anular cobro, Asignación nacional llegan con el número escrito, sin ejecutar, y la URL queda limpia.
7. Comparar la Línea de tiempo con el Historial actual en 20 órdenes reales (Domicilio, Nacional, con bandeja API, con devolución).
8. 50 aperturas: p95 ≤ 2 s. Abrir y cerrar la Ficha no cambia datos (checksum antes/después).
9. Móvil <992 px: pantalla completa, «Siguiente paso» primero, acordeón, pestañas con desplazamiento, controles ≥44 px; teclado (Tab, flechas, Esc devuelve el foco al número) y lector de pantalla (WCAG 2.1 AA).
10. Opciones › Usuarios: casillas «Ficha de la orden» (marcada en usuarios nuevos) y «Ficha: ver liquidación»; guardar sin enviar las casillas conserva el valor.

## Documentación

README actualizado: sección 23 con `### 📦 Nuevas Capacidades y Cambios (Ficha de la orden v1)` y `### 🔧 Referencia Técnica de Funciones y Hooks` (13 identificadores).

---

## Ronda 2 (16/12/2026): **APROBADO**

| Bug | Resultado | Evidencia |
|---|---|---|
| QA-1 refresco de la tabla de origen | CORREGIDO | `Orden_Ficha.js:46-56`: oyente común de `slsOrdenCambiada` (recarga DataTables visibles con origen remoto) y `SLS_Ficha.alCambiar` usado en Recepción, Pagos, Listas por ruta, Sin coordinar y Verificar con el banco; pruebas reales en `orden-ficha-integracion.test.js` |
| QA-2 módulos fuera de Inicio | CORREGIDO | `SLS_Ficha.asegurar` (`Orden_Ficha.js:29-38`) carga bajo demanda 9 módulos con URL versionada de `_Layout` (`SLS_FICHA.modulos`); prueba real |
| QA-3 textos | CORREGIDO | T-F91 a T-F143 en Spec §8; textos quitados ausentes del código; prueba real |

Regresiones revisadas: `@Html.AntiForgeryToken()` (`_Layout.cshtml:294-295`) va solo para Interno con Ficha, fuera de formularios; `Global.tokenAntiforgery()` toma el primer input, y todos los de una misma respuesta llevan el mismo valor. La carga bajo demanda evita repetir módulos ya presentes (`!w[n]`); si luego un parcial vuelve a ejecutar el mismo script ya ocurre hoy en cada navegación del panel. Sin hallazgos nuevos.

Suites: MSBuild Debug sin errores; C# **3321/0**; JS **1398 aprobados, 0 fallidos, 1 todo** (solo QA-4). VERSION y Web.config sin tocar.

Seguimiento (no bloquea): M-1 (CONTACTAR/EDITAR), M-2 / QA-4 (4 listas sin enlace), acciones `HA_*` (DEV_ACEPTAR, DEV_RECHAZAR, RECIBIR_ALMACEN, DEVOLVER_COMERCIO) fuera de Inicio. La prueba en navegador de la sección anterior sigue pendiente (añadir: abrir la Ficha con recarga completa en `/Cierre_Caja/...` y comprobar que la Línea de tiempo carga; confirmar que el refresco de la tabla al cerrar funciona y que no hay doble inicialización tras visitar Inicio).

---

## Ronda 3 (commit 7a78906, compuerta de contenido de la 066): **APROBADO**

- `migracion_066.ps1` en LocalDB desechable (`qa066_a`, base limpia): **14 OK, 0 FALLAS**. Casos nuevos M7 (texto de development: `CREATE PROCEDURE`, LF, espacios al final), M8 (CRLF + `CREATE PROCEDURE`), M9 (lógica distinta aborta con 51461 y no sobrescribe), M9b (down con texto ajeno aborta con 51462) y M10 (restaurado el texto, el up pasa). Up repetido (M2, M6) y down (M4, M5) correctos.
- La normalización (sin CR, desde `[dbo].[sp_...]`, recortado, SHA2_256) es textualmente idéntica en `066…up.sql`, `066…down.sql` y `066_ficha_orden_previa.sql` (misma suma de las líneas de normalización). El hash `D21B0FAE…85BC` coincide con el texto pre-066 normalizado (M7/M8 pasan) y `AFC1F355…9112` con el de la 066 (`_previa.sql` da OK).
- Observación: `066_ficha_orden_casos.sql` no limpia sus fixtures (`F066-*`); una segunda ejecución sobre la misma base falla por clave duplicada (`UX_DELIVERY_DEVOLUCION_ABIERTA`). Es de uso único por base desechable; no afecta a la migración. Mejora opcional: limpiar `F066%` al inicio.
- MSBuild Debug sin errores; C# **3321/0**; JS **1402 aprobados, 0 fallidos, 1 todo** (QA-4).

---

## Ronda 4 (fix 2.34.1, rama `fix/298-ficha-datos-cobros`, sin commitear): **APROBADO**

- Lector `g` (`Orden_Ficha_Vista.js:58-63`): añade la variante Pascal entre camel y MAYÚSCULAS_CON_GUION sin quitar las anteriores; prueba nueva «camel, Pascal y MAYÚSCULAS en cualquier pestaña» (Entrega y Liquidación) y la de Datos en PascalCase («Datos del cliente», cliente, dirección, teléfono, empresa, ruta).
- Cobros en caja: lee `{nFactura, eventos[]}` (también acepta lista), una tarjeta por evento, solo con rótulos T-F118 (Cobró, Fecha de cobro, Recepción, Recibió, Monto, Anulación); `ACTIVO` no se muestra y nulo/vacío/sin eventos no pinta la sección. Observaciones menores: «Recepción» muestra el id de la recepción y «Recibió» el usuario del evento (en una anulación es quien anuló).
- Novedades: `Notas_Version.js` 2.34.1 en `corregido`, solo Interno, con «Dónde:» y ≤120; `Tutor.js` clave `2026-12-v2341`; test sin fijar VERSION; README 2.34.1. VERSION (2.34.0) y Web.config sin tocar. Observación: el «Dónde» dice «pestañas Datos y Pago», que se llaman «Datos y conversación» y «Pago y cobros». Archivo suelto `ci-salida.txt` sin versionar: no debe entrar al commit.
- MSBuild Debug sin errores; C# **3321/0**; JS **1406 aprobados, 0 fallidos, 1 todo** (QA-4).
