---
tags: [smart-logic-solutions, fix]
---
# Fix - Bot WhatsApp: hallazgos de la revision (rama feature/whatsapp-bot-coordinacion, sobre v2.5.0)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Origen: revision de codigo y QA del bot (QA D1-D3, O1; revision I1-I4, M1-M6). Decisiones 147 a 157 en la nota de Decisiones. Migracion 019 editada en sitio (no aplicada en ninguna base). Validacion SQL en LocalDB descartable nueva: 017 a 021 up, casos 017, 018, 019 (C1-C35), umbral de bajas, 020 y 021, down de 5 pasos y up de nuevo.

## I1 Efectos del failed no atomicos
- Causa: `ProcesadorWebhook` aplicaba el estado en `sp_SLS_WA_Mensaje_Estado_Aplicar` y despues restaba la plantilla (Orden_Aplicar) y pausaba la plantilla en llamadas aparte; si fallaban, Meta reintentaba, el SP devolvia APLICADO = 0 y nunca se repetian.
- Cambio: el SP recibe `@RestarPlantilla` y `@PausarPlantilla` y los aplica en la misma transaccion solo cuando aplica el `failed`; el webhook solo avisa al motor.
- Prueba: `Test_WhPanel_08b` (una sola llamada, el fallo no deja efectos sueltos, el SP contiene los efectos) y caso SQL C35 (resta 2 a 1, no repite al reentregar, pausa por 132001).

## I2 Respuesta libre reenviada
- Causa: `ResponderAsync` enviaba y despues guardaba mensaje, E08 y anotaciones; un fallo posterior relanzaba y la bandeja reprocesaba y reenviaba hasta 5 veces. El aviso libre de `ProcesadorOrden` tenia el mismo patron.
- Cambio: tras el envio exitoso un fallo al guardar se registra (tipo de excepcion) y no se relanza. Sin reserva previa de `out:{wamid}:E08` (decision 148). Plantillas del worker y encuesta ya reservan antes de enviar.
- Prueba: `Test_BotB10_Fallo_Posterior_Al_Envio_No_Relanza` (falla el mensaje, el E08 y las anotaciones: no lanza, un solo envio).

## I3 HttpClient sin tiempo maximo
- Cambio: `Timeout` de 15 s (`TimeoutHttpSegundos`) y `CancelacionBot.Actual` (token del bucle del worker) hasta `SendAsync`.
- Prueba: `Test_BotRev_I3_Timeout_Http_Y_Cancelacion_Del_Bucle` (campo del `HttpClient` y token visto desde el procesador del tick).

## I4 Microsoft.Owin 2.1.0
- Cambio: `Microsoft.Owin`, `Host.SystemWeb` y `Security` a 4.2.3 desde nuget.org; HintPath del csproj, binding redirects en `Web.config` y `WhatsAppUnitTests.exe.config`. Avisos: CVE-2020-1045 y CVE-2022-29117 (GitHub Advisory Database, corregidos en 4.1.1 y 4.2.2).
- Prueba: B17-10 actualizada a las versiones nuevas; compilacion Debug de la solucion y las 1174 pruebas en verde con las DLL nuevas.

## O1 Cuerpo crudo en el log con firma invalida
- Cambio: `DespachoWebhook.ResumenFirmaInvalida` (tamano, huella corta, forma de la firma, IP, agente; maximo 64 caracteres por campo).
- Prueba: `Test_WhPanel_08c` (sin cuerpo, sin firma, con limites y el controlador ya no usa `rawBodyForLog`).

## D1 E24 sin vista en la traza
- Cambio: texto de E24 en `WA_Traza.js`. Prueba: QA-D1 deja de ser `todo` y se agrega una prueba del texto sin codigos.

## D2 Hitos E21 de facturas anteriores
- No se implementa (decision 153): fechas en texto, sin columna de recepcion en oficina, mensajero por union y mezcla con el limite de eventos. La prueba QA-D2 sigue como `todo`.

## D3 NoDisponibleFecha en Coordinacion_Consulta
- Cambio: columna `NO_DISPONIBLE_FECHA` en el SP, `BotCoordinacionFila.NoDisponibleFecha` y el fixture de contrato. Prueba: contrato C#/JS y caso SQL C11b.

## M1 a M6
- M1: el paso de keep-alive de produccion publica `resultado` (ok, sin_hito, sin_conexion); solo `sin_hito` revierte. Verificacion: lectura del YAML (no se ejecuta fuera de GitHub Actions).
- M2: `_secrets/appSettings.secrets.example.config` sin `Get-Random`.
- M3: clave `WhatsApp_Bot_EsProduccion` y cierre por defecto con la lista vacia fuera de produccion. Prueba: `Test_BotRev_M3_*`.
- M4: `Entrante_Registrar` sin `UPDLOCK, HOLDLOCK`. Prueba: `Test_BotB5_019_*` (M4 019).
- M5: ping de relevo de `Detener()` con 3 s. Prueba: B15 M5.
- M6: el mensaje de error de las pruebas JS nombra `Tests/WhatsAppBot`.

## Resultado
Compilacion Debug de `SLS_MVC.sln` sin errores; 1174 pruebas de C# en verde; 259 de JS en verde y 1 `todo` (QA-D2).
