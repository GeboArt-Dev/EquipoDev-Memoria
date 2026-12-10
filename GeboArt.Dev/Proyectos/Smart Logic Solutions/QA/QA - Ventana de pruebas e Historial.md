---
tags: [smart-logic-solutions, qa]
tipo: qa
fecha: 2026-12-09
version: 2.8.0
veredicto: APROBADO
---

# QA - Ventana de pruebas e Historial en todas las consultas

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Spec: [[Specs/Spec - Ventana de pruebas e Historial en todas las consultas]] · ADR: [[ADR/ADR 008 - Ventana de pruebas e Historial en todas las consultas]]
Rama `feat/ventana-pruebas-historial` (sin commit), worktree `.claude/worktrees/ventana-historial`. Base v2.7.0, entrega v2.8.0, migración 023.

## Resultados de la ejecución
| Verificación | Resultado |
|---|---|
| MSBuild Debug `SLS_MVC.sln` | OK, 0 errores, 0 advertencias de compilación del producto |
| Suite C# (`WhatsAppUnitTests.exe`, csc con la lista del workflow, incluye `BotVentanaPruebaTests` y `BotHistorialConsultasTests`) | 1635 APROBADOS, 0 FALLIDOS |
| `node --test Tests/Etiquetas Tests/Notas Tests/Liquidacion Tests/WhatsAppBot` | 349 pass, 0 fail |
| Migración 023 sobre `sls022_qa` (solo 022): up → down → up → up (repetible) | OK, sin errores; tras el down no queda ningún objeto 023 |
| `mssql_database/tests/023_..._casos.sql` (C1-C10, con rollback) | `OK: casos 023` |

### Alineación fixture / C# (trabajo de QA)
Tras el cambio del frontend, `Test_QAC_01` pasaba pero tapaba lecturas en `_externos` sin respaldo de C#. Se reconcilió:
- `Tests/WhatsAppBot/Fixtures/contrato_cliente_servidor.json`: se sacaron de `_externos` `Destino, FechaRegistroUtc, EstadoTexto, Provincia, Terminal, TipoFactura, HistorialDesde` y quedan en bloques reales: `Historial_Envio` (data, data.Cabecera, data.Historial[0]), `Historial_Api` (data, data.Cabecera, data.Destino, data.Historial[0]) y `plazoOrdenH` top-level de `Feriados`, `Orden_Estados`, `Coordinacion_Consulta` y `Traza`. Solo quedan en `_externos` `plazoH` (contexto local del cliente) y `Bandeja` (filas sintetizadas por el propio cliente a partir de `Historial_Api`).
- `Tests/WhatsAppBot/BotConfigFeriadosTests.cs` (`Test_QAC_01`): agrega respuestas reales del controlador (no del DTO) para los 4 `plazoOrdenH` y las de `Historial_Envio`/`Historial_Api`. Pasó de 1624 a 1635 verificaciones.

## Tabla de verificación por criterio
| Criterio (Spec) | Test asociado | Resultado |
|---|---|---|
| CA-A1.x La ventana solo se enciende fuera del horario de producción; dentro, error `PRUEBA_EN_HORARIO` y el interruptor queda deshabilitado | `Test_BotVP_04` (PuedeActivar/Validar), `Test_BotVP_08` (guardar y validaciones), `wa-ventana-config` ("Dentro del horario de produccion", errores de campo) | OK |
| CA-A1.6 / A2.1 Se apaga sola al inicio del siguiente horario (saltando feriados), con historial «Sistema» | `Test_BotVP_04` (Expira/Encendida), `Test_BotVP_09` (apagado automático idempotente), SQL C3 (`sp_SLS_WA_Prueba_Apagar`, autor Sistema), `wa-ventana-config` (historial) | OK |
| CA-A1.x Solo opera con los teléfonos de `WhatsApp_Bot_TelefonosPermitidos`; sin lista, `SIN_TELEFONOS` y no se enciende; teléfonos enmascarados | `Test_BotVP_04` (ModoPrueba/EsTelefonoDePrueba), `Test_BotVP_06` (otro teléfono no envía), `Test_BotVP_10` (Respuesta sin números completos), `wa-ventana-config` ("Sin telefonos", "Un solo telefono") | OK |
| CA-A2.2 / A2.3 Horas propias de la ventana; dentro del horario de producción nunca se marca como prueba | `Test_BotVP_04`, `Test_BotVP_05`, `wa-historial` ("E04 normal nunca lleva el chip") | OK |
| CA-A3.x Solo T1 sale fuera de producción; T2/T3 no; comprobación final a +20 s; E04 con `ventanaPrueba` y chip «Enviado en ventana de pruebas» | `Test_BotVP_02`, `Test_BotVP_05`, `Test_BotVP_06`, `wa-historial` ("E04 en ventana de pruebas") | OK |
| CA-A3.3 Al encender se despiertan las órdenes de los teléfonos de prueba | SQL C9, `Test_BotVP_08` | OK |
| CA-A4.1 / A4.2 / A5.4 / A5.5 A las 22:14 T1 ofrece R1 del siguiente día hábil («el jueves 10/12», nunca «mañana») | `Test_BotVP_02`, `Test_BotVP_05` | OK |
| CA-A4.3 En feriado se enciende a cualquier hora y se apaga al inicio del siguiente horario | `Test_BotVP_04` | OK |
| CA-A4.4 Exención del límite de una plantilla por celular al día solo con el teléfono de prueba y la ventana encendida | `Test_BotVP_04` (ExentoLimiteDiario), `Test_BotVP_05`, SQL C4 (`@OmitirCelularDia` 0 y 1) | OK |
| CA-A4.5 Máximos (3 por orden, 1 T1, 7 proactivos) intactos | Suite C# previa (`BotPlanificadorTests`, `BotProcesadorOrdenTests`) sin cambios y en verde | OK |
| CA-A5.1 a A5.3 Fin de ventana editable, vacío = R4 − margen, «fijado a mano» y botón «Usar el cálculo» | `Test_BotVP_01`, `wa-ventana-config` ("Fin automatico", "Fin fijado a mano", "El campo Fin es opcional") | OK |
| CA-A5.6 Validación del fin: formato `HH:mm` múltiplo de 5 y fin > inicio | `Test_BotVP_03`, `wa-ventana-config` ("Validacion del fin") | OK |
| CA-A5.7 Fin anterior a R4 − margen: T1 deja de enviar y espera al día siguiente; aviso no bloqueante | `Test_BotVP_01/03`, `wa-ventana-config` ("Avisos no bloqueantes") | OK |
| CA-A5.7/D7 Fin posterior a R4 − margen: T1 ofrece R1 del siguiente día con rutas; T2/T3 siguen exigiendo ruta de hoy | `Test_BotVP_02`, `Test_BotVP_05`, `Test_BotVP_06` | OK |
| CA-A5.8 Se aplica sin reciclar (el worker relee la configuración) | `Test_BotVP_01` (efectivo), SQL C10 (`Config_Obtener` con las 5 columnas) | OK |
| CA-A5.9 Estado de la ventana de pruebas respeta el fin configurado | `wa-ventana-config` ("El rango de produccion usa el fin fijado a mano"), `Test_BotVP_04` | OK |
| HU-B1 Envío Nacional: Historial por fila, «Historial parcial» en lo anterior al hito, sin columna WhatsApp ni filtros | SQL C5 y C7, `Test_BotHC_02`, `wa-historial` ("Envio Nacional...", "Historial parcial"), revisión estática de `Home_A_F_E_Consulta.js` (solo botón Historial) | OK |
| CA-B2.2 El autor de los cambios de Envío Nacional queda registrado | `BotConexionAutorCDTests`/`BotCapaDatosTests` (escrituras por `ConexionAutor`), SQL C5 (autor INTERNO/Maria) | OK |
| HU-B3 Facturas API: Historial por fila (Pendiente → «Recibida por la API» + estado; Delivery → domicilio; Envío → nacional), con «Historial parcial» | SQL C6-C8, `Test_BotHC_03`, `wa-historial` ("API Pendiente", "API con cambios", "API: ... Historial parcial", "API con aviso 403") | OK |
| HU-B3 Facturas API: columna WhatsApp con chip y «No aplica» fuera de Delivery; filtros combinables; 403 → «—» | `wa-api` (10 pruebas: No aplica, chip, estados, lotes de 200, filtro, intersección, contadores) y SQL C8 (`DELIVERY_CODIGO_ID`, `ENVIO_CODIGO_ID`) | OK |
| Permisos: `Historial_Envio` pide `FACTURA_ENVIOS_CONSULTAR`, `Historial_Api` pide `FACTURA_API`; sin ellos 403 | `Test_BotHC_01`, `Test_BotHC_04`, `Test_QAC_02` | OK |
| HU-B4 / D6 Renombrado a «Historial» (0 apariciones visibles de «traza») con icono `fa-clock-rotate-left`, `aria-label` «Ver historial de la factura N» y 44 px | `wa-sin-traza`, `wa-historial` ("Boton Historial"), grep de QA: solo quedan identificadores internos (`waModalTraza`, `data-wa-traza`, acciones) y notas de versión antiguas | OK |
| HU-A5 plazo configurable: 0 «48 h» fijos visibles; 72 → «72 h» en chips, filtros, historial, configuración y feriados | `Test_BotVP_07`, `Test_BotVP_10`, `wa-plazo` (8 pruebas), grep de QA (única aparición: respaldo `PLAZO_RESPALDO_H = 48` de `WA_Chips.js:101` cuando el servidor devuelve `plazoOrdenH` null) | OK |
| Parte C Novedades 2.8.0 y aviso `NOVEDADES` (`Tutor.js`) sin fijar el plazo | `Tests/Notas`, `wa-plazo` ("notas de version nuevas") | OK |
| Contrato cliente-servidor (todo lo que leen los JS lo emite el servidor) | `Test_QAC_01` reconciliado, `wa-contrato` | OK |
| Migración 023 repetible, reversible, sin teléfonos en las lecturas | up/down/up/up en LocalDB, SQL C1-C10, `Test_BotHC_05` | OK |

Visual Definition of Done: no hay gráficos ni Bento Grid en el alcance (formulario y tablas existentes, ADR 008 sección 3). Estados verificados por pruebas: carga, error, 403/sin permiso, vacío ("Sin telefonos", "mensajeVacio") y deshabilitado (interruptor), con `role=status`/`aria-live`, `aria-label`, `aria-describedby` y texto además de color. Falta revisión visual manual (ver lista).

## Bugs encontrados
Bloqueantes: ninguno. Mayores: ninguno.

| Id | Severidad | Detalle |
|---|---|---|
| M-1 | Menor | `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Chips.js:101` conserva `PLAZO_RESPALDO_H = 48`. Solo se muestra si el servidor no pudo leer la configuración (`plazoOrdenH` null). Aceptado por el contrato de ADR 008 (respaldo), pero ese «48 h» sí sería visible en ese caso. |
| M-2 | Menor (proceso) | El README y el workflow listan los tests a mano: cada archivo C# nuevo debe agregarse a mano en ambos sitios (hecho: `BotVentanaPruebaTests.cs` y `BotHistorialConsultasTests.cs`). |

## Veredicto: **APROBADO**
Pendiente fuera del alcance de las pruebas automáticas: prueba manual en producción (lista siguiente).

## Lista de prueba manual en producción (por la noche, con teléfonos de prueba)
Requisitos: `WhatsApp_Bot_TelefonosPermitidos` con 1 o 2 teléfonos propios; migración 023 aplicada; bot activo. Hacerla entre el fin de producción y la medianoche (por ejemplo, 22:00 a 23:00).
1. Opciones > Bot WhatsApp: el bloque «Ventana de pruebas» muestra «Disponible» y los teléfonos como `***1234`; ningún número completo.
2. Dentro del horario (de día) el interruptor aparece deshabilitado con «Solo se puede activar fuera del horario de producción (8:00 AM a 5:55 PM)».
3. De noche, encender la ventana (sin horas propias). Guardar: debe aceptarse y mostrar «Se apaga sola a las 8:00 AM» y estado Activa/Vigente.
4. Crear o dejar una orden Delivery de un teléfono de prueba (Asignada) y verificar que T1 sale en minutos con «y sale el <día> en la ruta de las 11:30 AM» (R1 del siguiente día con rutas; nunca «hoy» ni «mañana»).
5. En la Consulta de la orden: chip «Enviado en ventana de pruebas» y en el Historial el evento E04 con esa marca.
6. Reiniciar la prueba con una segunda orden del mismo teléfono el mismo día: debe enviarse (exención del límite diario). Con un teléfono que NO está en la lista no debe enviarse nada.
7. Responder con ubicación de noche: la ruta asignada es R1 del siguiente día hábil.
8. T2/T3 no deben salir de noche aunque la ventana esté encendida.
9. Opciones: «Historial de cambios» registra ventana activada con tu usuario.
10. Al llegar las 8:00 AM (o la hora de inicio de producción): el interruptor aparece apagado, y en «Historial de cambios» aparece `PRUEBA_ACTIVA 1→0` con autor «Sistema» y motivo «Apagado automático al inicio del horario de producción». Una orden de teléfono de prueba nueva ya sigue las reglas normales de producción.
11. Fin de producción: vaciar el campo muestra «Fin: 5:55 PM (salida de R4 − margen)»; fijar 7:00 PM muestra «fijado a mano · calculado 5:55 PM», el aviso de «R1 del siguiente día con rutas» y el botón «Usar el cálculo». Restaurar el valor automático al terminar.
12. Cambiar el plazo (por ejemplo 72) y comprobar «72 h» en chips «Sin coordinación», filtros, Historial, Feriados y ayuda de configuración; no debe aparecer «48 h». Restaurar el valor original.
13. Envío Nacional: el botón Historial (icono de reloj) abre «Historial de la factura»; facturas viejas muestran «Historial parcial»; cambiar un estado agrega la fila con tu nombre. No hay columna ni filtros de WhatsApp.
14. Facturas API: botón Historial en cada fila; una Pendiente muestra «Recibida por la API» y su estado; una Delivery recibida muestra también el historial de domicilio; una Envío recibida, el nacional. Columna WhatsApp: chip en Delivery recibidas y «No aplica» en el resto; los filtros de coordinación se combinan con empresa y estado.
15. Usuario sin permiso de Entrega Domicilio abre el Historial de una factura API Delivery: ve solo la bandeja con «No tienes permiso para ver el historial de Entrega Domicilio».
16. Lector de pantalla / teclado: el botón Historial tiene foco visible, se cierra con Esc y devuelve el foco al botón; el estado de la ventana de pruebas se anuncia.
17. Al terminar, confirmar que la ventana quedó apagada y el plazo y el fin restaurados.
