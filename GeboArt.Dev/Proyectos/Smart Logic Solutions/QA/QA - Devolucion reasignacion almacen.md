---
tags: [SLS, qa]
tipo: qa
issue: 202
fecha: 2026-12-14
---

# QA - Devolución, reasignación y recepción en almacén (issue #202)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: Spec - Devolucion reasignacion almacen · ADR 018 · Dev: Fixes/Dev - Devolucion reasignacion almacen backend y frontend.

**Veredicto final: APROBADO** (sin bugs bloqueantes; 1 hallazgo Medio y 3 Bajos para el dev; ver "Bugs encontrados").

## Ejecución (worktree frosty-poincare-6e43cc, rama fix/202-devolucion-reasignacion-almacen, sin commit)

| Comprobación | Comando / método | Resultado |
|---|---|---|
| Compilación | MSBuild SLS_MVC.sln Debug | OK (0 errores) |
| Pruebas C# (como el CI: csc + WhatsAppUnitTests.exe, incluye Tests/Devoluciones) | script extraído del workflow | 2647 aprobadas, 0 fallidas |
| Pruebas JS (node --test, mismos globs del CI) | node 22 | 1020 aprobadas, 0 fallidas |
| DbMigrator validate | `validate --dir mssql_database/Migrations` | OK (046 con checksum) |
| Casos SQL 046 | LocalDB `qa046` (copia desechable; la corrida usó prefijo D46- en vez de D45- para no chocar con movimientos de caja inmutables de una corrida previa) | 56 de 56 en verde |
| up → down → siembra de huérfanas → up | LocalDB `qa046d` | OK (ver HU-11) |
| Concurrencia (Q-5), dos sesiones | 6 sesiones sqlcmd en paralelo | OK (ver HU-01 E4) |

Nunca se tocó development ni producción. Bases LocalDB creadas: `qa046`, `qa046d` (desechables).

## Matriz criterio → test → resultado

Leyenda: **C#** = Tests/Devoluciones (Test_Dev202_*, Test_Mig046_*); **JS-A** = Tests/Mensajero/almacen-devoluciones.test.js; **JS-G** = mensajero-devoluciones-grupos.test.js; **SQL** = caso de `046_devolucion_almacen_casos.sql`; **Q5** = concurrencia manual (`046_concurrencia_qa.sh`).

| Criterio Gherkin | Test asociado | Resultado |
|---|---|---|
| HU-01 E1 Quitar con Por revisar no cambia y avisa | SQL H2f, H2g; JS-A A1 | OK |
| HU-01 E2 Quitar/Asignar con Pendiente de almacén bloqueado, texto con mensajero | SQL H2h; Q5 T3; JS-A A1 | OK |
| HU-01 E3 sin devolución todo igual | SQL H2a, H2b | OK |
| HU-01 E4 concurrencia: ninguna orden con devolución abierta queda sin mensajero | Q5: T1 CONFLICTO a 5044 ms y la orden sigue asignada; T3 Quitar concurrente a una Aceptar en curso espera 2987 ms y termina DEV_PENDIENTE_ALMACEN con la orden asignada; SQL H11a/H11b; JS-A A2 | OK |
| HU-01 E5 nadie reasigna ni entrega Pendiente de almacén (interno ni mensajero) | SQL H2h, H4a, H12b; C# Dev202_06 | OK |
| HU-02 E1 masiva omite K y lista motivo | SQL H8a–H8d; JS-A M1 | OK |
| HU-02 E2 todas omitidas, no asigna | SQL H8e; JS-A M2 | OK |
| HU-02 E3 EN ALMACÉN se asigna como PENDIENTE | SQL H8a, H8b | OK |
| HU-02 E4 separa omitidas por devolución de no pendientes | SQL H8c; JS-A M1, M3 | OK |
| HU-03 E1 Aceptar deja Pendiente de almacén, orden asignada, mensaje | SQL H3d; JS-A V3 | OK |
| HU-03 E2 recepción de dinero (individual y Recibir todas) excluye y avisa | SQL H5b, H5c; C# Dev202_02; JS caja-recepcion.test.js | OK |
| HU-03 E3 Rechazar con nota, nombra mensajero actual | SQL H3a, H3b; JS-A D1 | OK |
| HU-03 E4 pantalla desactualizada no cambia y dice estado | SQL H3e, H3f; Q5 T2 (Aceptar tras Recepción → DEV_ORDEN_NO_COINCIDE, devolución sigue POR REVISAR); JS-A V2 | OK |
| HU-04 E1 Recibir registra usuario, hora servidor, mensajero; dev y orden EN ALMACÉN sin mensajero | SQL H6b | OK |
| HU-04 E2 nota y foto opcionales | SQL H6b; JS-A V1 | OK |
| HU-04 E3 tras recibir se asigna y se devuelve al comercio | SQL H6f, H7c | OK |
| HU-04 E4 no Pendiente de almacén no registra | SQL H6a, H6c; JS-A V2 | OK |
| HU-04 E5 pantalla lista solo pendientes, filtros | SQL H9a–H9e; JS-A F1–F3, W1–W3 | OK |
| HU-04 E6 el bot reinicia coordinación al recibir (no al aceptar) | C# Dev202_03, 04, 05 (a nivel de reglas del bot) | OK (end-to-end con WhatsApp solo en development) |
| HU-05 E1 asignar desde almacén escribe "Reasignada desde el almacén" | SQL H6f, H8b, H10a | OK |
| HU-05 E2 Devolver al comercio: persona obligatoria, orden cerrada, no reasignable | SQL H7b, H7c, H7e, H8c; JS-A V1 | OK |
| HU-05 E3 sin cargo en liquidación | C# Dev202_02 (sin tocar liquidación); revisión de código | OK (importe en liquidación real solo en development) |
| HU-05 E4 Factura API pasa a "Devolución" (estado 5) | SQL H7c | OK |
| HU-05 E5 Devolver solo desde EN ALMACÉN | SQL H7a | OK |
| HU-07 E1 lista solo Por revisar | SQL H11a; H9 | OK |
| HU-07 E2 muestra el mensajero actual | JS-A D1 | OK |
| HU-07 E3 entrega del mismo mensajero cancela la devolución | SQL H4c | OK |
| HU-08 E1 contadores coinciden con filas | SQL H9c, H12d; JS-A K1 | OK |
| HU-08 E2 contador fuera del almacén con desglose | SQL H9c; JS-A F2, W4 | OK |
| HU-08 E3 vencida > 3 días (72 h) la decide el servidor | SQL H1c, H9a (71 h no vencida), H9b (72 h vencida); JS-A C2 | OK |
| HU-09 E1 estados en el portal con nota si rechazada | JS-G H1; C# Dev202_06 | OK |
| HU-09 E2 grupo "Llevar al almacén" separado | JS-G G1–G5 | OK |
| HU-09 E3 mensajero no entrega Pendiente de almacén | SQL H4a, H4b; JS-G G6 | OK |
| HU-09 E4 sin traspasos en el portal | JS-G G3; C# Test_Mig046_01 y Dev202_01 (TRASPASO no existe); JS-A (sin "traspaso"); grep del código sin rastro | OK |
| HU-09 E5 tras recibir el mensajero ya no ve la orden | SQL H6b (sin asignación) | OK |
| HU-10 E1 Historial con los pasos y fotos | SQL H10a; JS wa-traza.test.js; C# Dev202_08 | OK |
| HU-10 E2 devolución cerrada no alerta en el bot | C# Dev202_04, 05 | OK |
| HU-11 E1 huérfanas pasan a Reasignada con motivo y evento CORRECCION | LocalDB qa046d: sembradas 5 (otro mensajero, sin mensajero, mismo mensajero, ACEPTADA, entregada); tras up quedan REASIGNADA H9-1, H9-2, H9-5 con motivo y evento | OK |
| HU-11 E2 mismo mensajero no cambia | qa046d H9-3 sigue POR REVISAR | OK |
| HU-11 E3 migración nueva, previa de solo lectura, 0 huérfanas | `046_devoluciones_huerfanas_previa.sql` listó exactamente las afectadas; C# Mig046_04 (predicado único); SQL H11a | OK |
| HU-11 E4 ACEPTADA previas no se reabren | qa046d H9-4 queda ACEPTADA, orden PENDIENTE | OK |
| HU-12 E1/E2 mismo permiso y 403 | C# Dev202_07; `MensajeroController.Devolucion_Revisar` y `Almacen_DevolucionesController` usan `EsAdministrador()` | OK |
| HU-13 E1 entrada 2.21.0 con "Dónde:" y audiencias | JS notas-version.test.js | OK (ver hallazgo B3) |
| HU-13 E2 NOVEDADES vuelve a mostrarse | notas-version.test.js:420 (clave `2026-12-v2210` en Interno y Delivery) | OK |

Criterios sin test: ninguno.

## Revisión especial pedida

**(a) sp_SLS_Factura_Delivery_Asignacion_Entregar.** Ninguna migración 001–044 define este SP: el único cuerpo previo en el repo es el volcado `mssql_database/Store Procedure/dbo.sp_SLS_Factura_Delivery_Asignacion_Entregar.StoredProcedure.sql` (08/12/2026, de la base development). Ese cuerpo hace `UPDATE FACTURA_ENVIO/FACTURA_DELIVERY ... WHERE CODIGO = @NFACTURA` y un bloque de pedidos web (`TIENDA_ORDEN_PEDIDO_WEB` ⋈ `PEDIDOS_WEB`). En los volcados `Tables/` las tablas de factura tienen `CODIGO_ID` y `NFACTURA` (no `CODIGO`), `FACTURA_ENVIO` se llama `FACTURA_ENVIOS`, y ni `PEDIDOS_WEB` ni `TIENDA_ORDEN_PEDIDO_WEB` existen en ningún volcado, migración ni código C#/JS/Razor (solo aparecen en el down de la 046 y su test). La prueba del down lo confirma: el cuerpo viejo no compila en el esquema actual. Conclusión: la reescritura no pierde funcionalidad que exista en el esquema versionado; el cuerpo nuevo actualiza `ESTADO_TEXTO/ESTADO_FECHA` de la factura y de `DELIVERY_ASIGNACION`, `FACTURA_API` (estado 4) y `DELIVERY_CONSULTA_IMAGEN`, igual que `sp_Mensajero_Entregar`. Dos reservas: (1) solo se puede asegurar contra la base real con `sp_helptext` (ver "Solo en development"); (2) el CREATE OR ALTER reemplaza el SP vivo aunque production difiriera del volcado. El down es **parcialmente inseguro**: ver bug B1.

**(b) Candado y CONFLICTO.** Los siete escritores más Asignacion_Entregar llaman a `sp_Orden_Bloquear_Interno` dentro de su transacción (8 llamadas, incluida la masiva, que bloquea ascendente). Q5 comprobó CONFLICTO a los 5 s, que Quitar espera a una Aceptar en curso y luego se bloquea, y que Aceptar frente a una Recepción en curso (que toma UPDLOCK/HOLDLOCK sobre `DELIVERY_ASIGNACION`) termina en `DEV_ORDEN_NO_COINCIDE` sin cambiar la devolución. No se probó la recepción real (`sp_Caja_Recepcion_Registrar`) en paralelo: se simuló su bloqueo; la exclusión de Pendiente de almacén en `fn_Caja_Recepcion_Ordenes` está cubierta por SQL H5b.

**(c) Pendiente de almacén fuera de "Recibir todas".** SQL H5b (rango, factura y asignación) y H5c, C# Dev202_02 (aviso `RECEPCION_ORDEN_NO_RECIBIBLE` con "devolución pendiente de almacén") y caja-recepcion.test.js. OK.

**(d) Rastro de traspasos.** Búsqueda en C#, JS, vistas, SQL 046 y tests: solo quedan comentarios y aserciones negativas ("sin traspasos", regla 30 sin uso). Sin estado, botón, SP ni ruta de traspaso. OK.

**(e) Novedades, versión y migraciones.** `Notas_Version.js` con 2.21.0 y `Tutor.js` con clave `2026-12-v2210` (Interno y Delivery) y texto en CAMBIOS; `VERSION` y `AppVersion` siguen en 2.20.5 (lo sube el CI); README con registro v2.21.0, 2647 pruebas y, añadido por QA, sección 21 con las tablas pedidas; ningún test fija el número de versión 2.21.0 (solo la clave del aviso). Migración 046 es solo archivo nuevo (`git status`: ningún archivo de `Migrations/` modificado). El CI lista los dos archivos de test C# nuevos.

**(f) "Sin asignar" incluye EN ALMACEN.** `sp_Dashboard_Administrativo` cuenta `PENDIENTE` y `EN ALMACEN`; SQL H12d en verde. La Consulta trata EN ALMACEN como PENDIENTE (Home_A_F_D_Consulta.js, W4).

## Bugs encontrados

| # | Sev. | Dónde | Pasos para reproducir | Esperado | Obtenido |
|---|---|---|---|---|---|
| B1 | Media (solo reversión) | `mssql_database/Migrations/046_devolucion_almacen.down.sql` líneas ~763–860 y 987–999 | Aplicar la 046 y ejecutar `DbMigrator down --steps 1 --confirmar`; consultar `sys.sql_expression_dependencies` | Tras el down, `sp_SLS_Factura_Delivery_Asignacion_Entregar` no depende de objetos que el down elimina | El `CREATE OR ALTER` del cuerpo viejo falla (columnas inexistentes), el `CATCH` solo imprime y queda el cuerpo 046, que llama a `sp_Orden_Bloquear_Interno` y `fn_Devolucion_Abierta`, ambos borrados por el mismo down; marcar E. CLIENTE desde el personal fallaría hasta la siguiente `up`. El cuerpo previo tampoco funcionaba en el esquema actual, así que no es una regresión de producción, pero el down no deja un SP consistente. Sugerencia: en el fallback del down recrear la versión 046 sin el candado ni la función de devolución abierta |
| B2 | Baja | Numeración | La rama deja un hueco 045 (hotfix #212 en otra rama) y se renumerará a 047 | `validate` y el CI admiten el hueco hoy | Al renumerar hay que ajustar archivos, la compuerta/mensaje 51200 que cita "043 o 019", README, tests y CI (ver lista abajo) |
| B3 | Baja | `Notas_Version.js` entrada 2.21.0 | Leer la entrada | HU-13 E1 pide Nuevo, Mejorado y Corregido | `corregido: []` (la regla global omite secciones vacías); el arreglo de devoluciones huérfanas bien podría redactarse como Corregido |
| B4 | Baja | `Tests/Notas/notas-version.test.js:420` | Leer el test | Los tests no fijan versión | Fija la clave `2026-12-v2210` del aviso (es la clave NOVEDADES, no la versión, pero coincide con el número de versión) |

## Tests y archivos nuevos escritos por QA

- `mssql_database/tests/046_concurrencia_qa.sh`: prueba de dos sesiones (CONFLICTO, Aceptar vs Recepción, Quitar vs Aceptar). Se ejecutó con las mismas sentencias en LocalDB; el script empaquetado no se re-ejecutó entero.
- README.md: sección 21.

**Archivos que nombran 046 y deben ajustarse en la renumeración a 047** (el dev los renombra): `mssql_database/Migrations/046_devolucion_almacen.up.sql` y `.down.sql`; `mssql_database/tests/046_devolucion_almacen_casos.sql`, `046_devoluciones_huerfanas_previa.sql` y `046_concurrencia_qa.sh` (nuevo, de QA); `Tests/Devoluciones/Migracion046Tests.cs`; textos del README (registro v2.21.0 y sección 21); `.github/workflows/backend-iis-deploy.yml` (nombre del archivo de test no cambia, pero revisar); y las referencias "046" y la compuerta del up (mensaje 51200 "migraciones 043 o 019").

## Solo se puede probar en development.slsrd.com

1. `sp_helptext` de `sp_SLS_Factura_Delivery_Asignacion_Entregar` en la base real y existencia de `PEDIDOS_WEB` / `TIENDA_ORDEN_PEDIDO_WEB`, antes de aplicar la 046; luego marcar E. CLIENTE desde Factura_Entregar.
2. Recorrido de interfaz con datos reales: Asignación (Quitar, Asignar, masiva con panel "Copiar números"), Devoluciones por revisar, pantalla Almacén de devoluciones (Recibir con fotos, Asignar, Devolver al comercio), portal del mensajero (grupo "Llevar al almacén"), accesibilidad WCAG, 5 estados y responsive.
3. Bot de WhatsApp: reinicio de coordinación solo al recibir en almacén y que no ofrezca ruta mientras esté Pendiente de almacén.
4. Recepción de dinero real ("Recibir todas") con una orden Pendiente de almacén, y Factura API en estado "Devolución" visto por la empresa.
5. Datos reales: ejecutar primero `046_devoluciones_huerfanas_previa.sql` y comprobar el alcance de la corrección.
6. Subida de fotos (3 máx., 12 MB) y permisos con un usuario no administrador (403).
