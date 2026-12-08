---
tags: [smart-logic-solutions, qa]
---
# QA - WhatsApp-Boton-Plantilla-API-v27

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] | Flujo /devfix | Fecha 2026-12-07 | Veredicto: **APROBADO**

## Ejecución real
- MSBuild SLS_MVC.sln Debug: OK, 0 errores.
- WhatsAppUnitTests.exe (csc según README): 115 APROBADOS, 0 FALLIDOS.
- node --test Tests/Notas: 22 pass, 0 fail.
- Verificación adicional (scratch, fuera del repo) con el JSON oficial literal de Meta (context, from_user_id, sin `from`, contacts con user_id): type=button, payload CONFIRMA_ENTREGA_OK, text, EsConfirmacionEntrega=True, From=null sin excepción.

## Tabla de verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| Respuesta rápida de plantilla (type=button) se reconoce y confirma | Test_HU03_Procesamiento_RespuestaBotonPlantilla_TypeButton + verificación con JSON oficial (BSUID) | OK |
| interactive sigue funcionando | mismo test (rama interactive) y Test_HU03_..._RespuestaBotonInteractivo | OK |
| Payload distinto a CONFIRMA_ENTREGA_OK no confirma | mismo test (OTRO) | OK |
| Plantilla emite botón quick_reply index "0" con payload | Test_HU05_Outbound_PlantillaCoordinacion_IncluyeBotonQuickReply (JSON exacto) | OK |
| Body de plantilla y otros envíos no cambian con NullValueHandling.Ignore | Test_HU05_Outbound_Serializacion* (coordinación, NPS, texto directo); en scratch un text "" se conserva, solo se omiten null | OK |
| v27.0 en código, Web.config, secretos ejemplo, README | Test_HU07_ApiVersion_V27_EnConfigYSecretosEjemplo + ConstruirUrlMensajes | OK |
| Notas de versión y tests sin fijar versión | Tests/Notas 22/22; punto Corregido Interno en 2.4.6 con "Dónde:" | OK |

## Cumplimiento AGENTS.md
- Notas_Version.js: punto Corregido (Interno, con Dónde) en 2.4.6 no publicada. OK.
- README: 115 pruebas, línea 2.4.6, v27.0. Sin secretos nuevos en el diff.
- Sin referencias a v20.0 en código/config/README. Única coincidencia: `Publish-Test/site/Web.config:23`, carpeta ignorada por git (artefacto local de publicación, no cuenta).
- tipoContenido 'button' (6) / 'interactive' (11) caben en VARCHAR(30).

## Hallazgos (no bloqueantes)
1. Sin `from` (usuario con username/BSUID) no hay NullReference: `Mensaje_GuardarAsync` falla por RemitenteTelefono NOT NULL (`mssql_database/migrations/006_whatsapp.up.sql:30`), lo captura y registra ERROR (`CapaDatos/CD_WhatsApp.cs:92-96`); `sp_SLS_WhatsApp_ConfirmarEntregaCliente` con NULL no actualiza nada (0 filas, `015...up.sql:53-70`). Degrada de forma controlada, pero la confirmación se pierde en silencio (sin log específico) y el mensaje queda marcado como procesado por idempotencia. Sugerencia futura: mapear por `context.id` (wamid de la plantilla enviada) o BSUID (`from_user_id`) y registrar WARN explícito. Fuera del alcance de este fix.
2. `CN_WhatsApp.cs:~190`: `Entrega_ConfirmarAsync(message.From)` se llama aun con From nulo; conviene proteger con un WARN. Mejora menor.

## Bugs
Ninguno bloqueante.

## Veredicto: APROBADO
