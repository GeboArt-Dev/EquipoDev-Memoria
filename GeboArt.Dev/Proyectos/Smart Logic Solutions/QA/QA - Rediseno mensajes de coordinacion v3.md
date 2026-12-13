---
tags: [smart-logic-solutions, qa]
---
# QA - Rediseno mensajes de coordinacion v3 (#162)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] | Spec rev. 3.3 | ADR 014 rev. 2 | Rama `feat/162-mensajes-coordinacion-v3` (worktree feat-162, sin commit) | Fecha 13/12/2026

## Veredicto final: APROBADO (re-validado 13/12/2026; ver sección Re-validación). Veredicto de la 1.ª pasada: RECHAZADO
Un hallazgo Alto (QA-01) contradice una decision explicita del dueño (D-06, B23 solo con menu encendido y 1 por intervalo). Se reproduce con 2 pruebas nuevas que fallan. Todo lo demas cumple. Vuelve a dev; tras el arreglo, re-QA corto (las 2 pruebas pasan a verde).

## Ejecucion
| Verificacion | Resultado |
|---|---|
| MSBuild Debug de SLS_MVC.sln | 0 errores |
| `DbMigrator validate` | 37 migraciones validas, 037 incluida |
| Suite C# (csc del workflow + BotQaV3Tests) | 2336 aprobadas, 2 FALLIDAS (QA-01). Sin las pruebas QA: 2322/0 |
| Node (Etiquetas, Notas, Liquidacion, WhatsAppBot, Mensajero, Recogida, Recepcion, CierreCaja) | 688 aprobadas, 0 fallidas |
| SQL `037_..._casos.sql` en LocalDB `sls037_qa` (re-ejecutado por QA) | "037 casos: OK" |
| Q2 legacy-scan | 1 hallazgo nuevo: `WA_Pagos.js:287` (cierre del `<dialog>` al hacer clic en el fondo con addEventListener). Menor, justificado (patron del modal); los otros 2 en archivos tocados son codigo previo |
| Migraciones ya aplicadas | 0 editadas (`git diff origin/development -- mssql_database/Migrations` vacio); 037 up/down nuevas, UTF-8 con BOM, sin USE, compuertas 51200/51291 |
| Q5 prueba manual en navegador | PENDIENTE: despues del despliegue a development (ADR 8.4) |

## Tabla de verificacion
| Criterio / decision del dueño | Test asociado | Resultado |
|---|---|---|
| Textos actuales intactos (hash SHA-256 de B2, B8, B16, B14, B15, B19, B13, B7) | Test_V3_02 | OK |
| Generacion 3 solo con T1 v3/v3b APPROVED; vuelve a 2 con pausa/rechazo/PENDING | Test_V3_01 + casos SQL C2 | OK |
| T1 v3: encabezado, cuerpo con dia, pie BAJA, botones Si/No (siembra 037) | Test_V3_13, casos SQL C2, QaV3_05 | OK |
| Bot no añade BAJA en mensajes gen 3 | Test_V3_07, QaV3_04 | OK |
| Filas "Dom 13/12 3:30-6:30 PM" <= 24, sin descripcion | Test_V3_04 | OK |
| Agradecimiento corto; sin B18/B14 tras el pin | Test_V3_09, QaV3_04 | OK |
| Silencio al llegar al almacen (sin B4b en gen 3; gen 2 conserva B4b) | Test_V3_10 | OK |
| Aviso en ruta A (2 lineas + botones) y C; orden pagada solo 1.a linea; fuera de 24 h no se envia y queda E52 | BotAvisoRutaTests, QaV3_04 | OK |
| B19 corto; B14 v3 sin "¿Pagaste...?" y con cierre aprobado; acuse v3; sin mensajes de pago confirmado/rechazado | Test_V3_03, QaV3_04 | OK |
| Confirmacion de pago solo con asignar delivery o admin (403); antiforgery; mensajero recibe pagoEstado | BotPagoConfirmacionTests, BotMensajeroTiempoRealTests; revision de codigo | OK |
| Texto libre: B23 solo con MENU_ACTIVO=1 (ordenes normales) | Test_V3_08 | OK |
| Texto libre: B23 solo con MENU_ACTIVO=1 y 1 por intervalo (ordenes en PAUSA_AYUDA) | QaV3_01 | **FALLA (QA-01)** |
| Orden asignada a mensajero: solo "Pedir ayuda"; etiqueta amigable | QaV3_03, Test_V3_06 | OK |
| Sin ordenes activas: sin respuesta, 0 M13, 0 eventos | Test_V3_08 | OK |
| Orden devuelta: vuelve a NUEVA, conserva pago y comprobantes (Orden_Reiniciar, E55, 51223) | casos SQL C6, BotCapaDatosTests | OK |
| Seguridad: firma X-Hub-Signature-256 e idempotencia (webhook sin cambios) | pruebas existentes en verde | OK |
| Seguridad: escape de texto del cliente en la cola | wa-pagos.test.js | OK |
| Seguridad: hub solo servidor a cliente, token tipo Mensajero, Interno no sirve | BotMensajeroTiempoRealTests | OK |
| Regresion gen 2 como hoy (B1/M13, B16+B18, B4b, B11; pausa sin respuesta) | Test_V3_08/10, QaV3_02 | OK |
| Fix #154 (sticker no es comprobante) | BotComprobantesTests | OK |
| Migracion 037 up/down nueva (up/down/up en LocalDB por dev; casos re-ejecutados) | casos SQL, QaV3_05 | OK |
| Novedades Notas_Version/Tutor/README coherentes; tests sin fijar version | notas-version.test.js | OK (ver QA-03) |

## Bugs
### QA-01 (Alto) B23 sale con el menu apagado y sin respetar el intervalo cuando todas las ordenes estan en PAUSA_AYUDA
- Pasos: gen 3, una sola orden en `PAUSA_AYUDA`, el cliente escribe "hola". Variantes: (a) `MENU_ACTIVO = 0`; (b) `MENU_ACTIVO = 1` con `UltimoMenu` de hace 5 min.
- Esperado (spec 3.7 / ADR 2.9.1, D-06): (a) silencio con E13 `MENU_APAGADO`; (b) sin repetir B23 dentro de `MENU_INTERVALO_MIN`.
- Obtenido: B23 en ambos casos, en cada mensaje (mientras el personal atiende al cliente, el bot lo interrumpe).
- Causa: `MaquinaBot.DecidirGrupo`, rama "Filas 5b y 6b" (`normales.Count == 0 && pausa.Count > 0`) llama a `EstadoV3(...)` directo, sin pasar por `MenuONada` (que aplica menu e intervalo). Sugerido: llamar a `MenuONada` con la lista de pausa o replicar sus dos compuertas.
- Pruebas que lo reproducen: `Test_QaV3_01_Pausa_Respeta_Menu_Apagado_E_Intervalo` (2 FALLAS). La prueba de dev `Test_V3_08` solo cubre el caso con menu encendido y sin B23 previo.

### QA-02 (Menor) Q2: `WA_Pagos.js:287`
`d.addEventListener("click", ...)` para cerrar el dialogo al clic en el fondo. Aceptable (comportamiento del modal de Bootstrap); documentarlo como justificado o usar `closedby="any"` cuando haya soporte.

### QA-03 (Menor) Documentacion
- README: el registro dice 2322 pruebas; con las 16 aserciones de `BotQaV3Tests` seran 2338 (corregir al cerrar QA-01).
- README 2.16.0 describe solo la parte de interfaz ("parte de interfaz"); falta el resumen del backend (generacion de textos, aviso en ruta, reinicio, migracion 037) o confirmar que se unifica al integrar.
- El volcado `mssql_database/Store Procedure/sp_Mensajero_Facturas` no se regenero (lo declara dev; la 037 es la fuente).

### QA-04 (Informativo) Plan de pruebas del ADR 8.1
No existe `BotMigracion037Tests.cs` ni los archivos por tema del plan; dev consolido en 4 archivos. QA lo cubre con `BotQaV3Tests` (checks estaticos de la 037) y los casos SQL. Aceptado.

## Tests añadidos por QA
- `Tests/WhatsAppBot/BotQaV3Tests.cs` (5 pruebas, 16 aserciones; 2 fallan por QA-01): pausa con menu apagado e intervalo, pausa en gen 2, B23 en ruta, literales y 0 BAJA en textos v3, checks estaticos de la 037.
- Registrado en `Tests/WhatsAppUnitTests.cs` (`EjecutarPruebasBotQaV3`) y en `.github/workflows/backend-iis-deploy.yml` (lista de csc).

## Pendiente despues del despliegue a development (Q5)
Prueba manual en navegador (ADR 8.4): v3 PENDING igual que hoy; T1 con dia; lista con formato D-02; pin solo con agradecimiento; asignar → aviso A; Transferencia → comprobante → cola → Confirmar → el mensajero lo ve en <= 10 s; texto libre con menu encendido/apagado, con la orden en pausa y sin ordenes; devolucion → T1 v3; pausar la v3 → todo vuelve a la gen 2. Revision visual WCAG (contraste, teclado, foco) de la cola y de "Mis entregas". README de capacidades y referencia tecnica se actualiza al aprobar.

## Re-validación (tras correcciones de dev)
- MSBuild Debug: 0 errores. Suite C#: 2338 aprobadas, 0 fallidas. Node: 688/0.
- `BotQaV3Tests.cs` sin modificar: las 2 pruebas de QA-01 pasan a verde.
- QA-01 corregido: filas 5b/6b exigen `MenuActivo` y respetan `MenuIntervaloMin`. Solo hay 2 salidas de B23 (`EstadoV3`): esa rama ya con compuertas y `MenuONada` (menú e intervalo). No hay otra sin compuerta.
- Prueba Viaje 003: ahora compara el volcado de `sp_Mensajero_Facturas` con la definición vigente (037) en vez de la 026. Mantiene la misma exigencia (volcado == cuerpo vigente) y conserva la comprobación del down; no se debilita.
- QA-03 (README 2338 y entrada 2.16.0, volcado regenerado) resuelto. QA-02 y QA-04 siguen como menor/informativo.
- Pendiente: Q5 manual en development tras el despliegue.
