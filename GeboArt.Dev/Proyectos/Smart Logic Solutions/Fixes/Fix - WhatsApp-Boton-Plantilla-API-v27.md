---
tags: [smart-logic-solutions, fix]
fecha: 2026-12-07
estado: aprobado-sin-commit
version-prevista: 2.4.6
---

# Fix - WhatsApp-Boton-Plantilla-API-v27

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · QA: [[QA/QA - WhatsApp-Boton-Plantilla-API-v27]] · Relacionado: [[Fixes/Fix - WhatsApp-Estados-Factura]]

## RCA
1. `CapaEntidad/WhatsApp_DTOs.cs:96-101`: `MetaMessage` sin propiedad `button`; `CapaNegocio/CN_WhatsApp.cs:154-176` solo trataba `interactive`. La respuesta rápida de plantilla llega como `type:"button"` (verificado en la documentación oficial de Meta, "Button messages webhook reference") → `CONFIRMA_ENTREGA_OK` nunca llegaba a `Entrega_ConfirmarAsync`.
2. `CapaNegocio/WhatsAppClientService.cs:154-165`: `coordinacion_entrega` se enviaba sin componente de botón.
3. Graph API en `v20.0` (código, Web.config, secretos de ejemplo, README); última vigente `v27.0`.

## Parche
- DTO `MetaTemplateButton` (payload, text); `CN_WhatsApp.ExtraerBoton` / `EsConfirmacionEntrega`; `button` e `interactive` siguen la misma ruta. `tipoContenido` guarda `button` o `interactive`.
- Constante única `WhatsAppBotones.ConfirmaEntregaOk` para envío y recepción.
- Componente enviado: `{"type":"button","sub_type":"quick_reply","index":"0","parameters":[{"type":"payload","payload":"CONFIRMA_ENTREGA_OK"}]}`; DTO con `NullValueHandling.Ignore`.
- `WhatsApp_ApiVersion` = `v27.0`.
- Notas_Version.js (2.4.6, Corregido, Interno) y README (registro 2.4.6 completo, 115 pruebas).

## Pruebas
- 3 tests nuevos + 1 ajustado. WhatsAppUnitTests 115/115; Notas 22/22; MSBuild OK.
- QA verificó con el JSON oficial de Meta (incluido `from` omitido): sin excepción.

## Circuito
- QA: APROBADO a la primera. Code reviewer: APROBADO, 3 menores.

## Antes de desplegar
- Confirmar en WhatsApp Manager que la plantilla `coordinacion_entrega` aprobada tiene un botón de respuesta rápida en el índice 0; si no, Meta rechaza el envío.

## Diferido a la feature [[Specs/Spec - WhatsApp-Envio-Automatico]]
- Mensajes sin `from` (usuario con username, solo BSUID): `Mensaje_GuardarAsync` falla por `RemitenteTelefono` NOT NULL y la idempotencia ya marcó el mensaje → confirmación perdida. Propuesta del reviewer: WARN explícito tras la idempotencia y continuar; valorar registrar la idempotencia solo tras procesar con éxito; identificar por `context.id` (wamid de la plantilla) o BSUID.
- Test opcional `ExtraerBoton(null)`.
