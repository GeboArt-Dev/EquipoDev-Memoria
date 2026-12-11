---
tags: [smart-logic-solutions, fix]
---
# Fix - Encendido seguro del bot WhatsApp

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #99 · PR #102 · Rama `fix/99-bot-encendido-seguro` · Commit `69b726f` · Nota de versión 2.11.5 · Parche
Fecha: 11/12/2026

## Orden de fusión
#102 -> #103 -> #104 (las notas de versión 2.11.5, 2.11.6 y 2.11.7 dependen de ese orden).

## RCA
- (a) El trigger de la migración 018 encolaba la encuesta `nps_post_delivery` al pasar a E. CLIENTE sin comprobar si hubo contacto previo con el cliente.
- (b) `PasoRecoordinacion` en `ProcesadorOrden.cs` solo consideraba T2/T3, así que tras una devolución enviaba un recordatorio sin que hubiera salido T1.
- (c) El motivo `E05 ESTADO_NO_ELEGIBLE` se usaba para ASIGNADA, RECIBIDA y la reverificación, y `WA_Traza.js` lo traducía siempre como "pasó a E. CLIENTE".

## Solución
- Guarda en `ProcesadorEncuesta` con el motivo nuevo `E05 SIN_COORDINACION_PREVIA` + migración 027: `sp_SLS_WA_Encuesta_Reclamar` devuelve `HUBO_CONTACTO` (el DTO lo toma como true por defecto).
- Recoordinación: envía T1 si no salió; si no está disponible, espera con `E38 T1_NO_DISPONIBLE`.
- Códigos nuevos `FACTURA_EN_RUTA`, `FACTURA_RECIBIDA`, `E_CLIENTE_EN_COLA`, `ANULADA_EN_COLA`; `WA_Traza.js` usa un texto genérico para los eventos antiguos.
- Script de solo lectura `scripts/sql/verificar-encendido-bot.sql`.

## Verificación
- QA APROBADO (1875 C#, 408 JS).
- Reviewer APROBADO. Importante: aplicar la 027 antes de quitar la lista de prueba. Menores: `HUBO_CONTACTO` cuenta las respuestas de pago B14/B15/B18/B19 como contacto; el comentario del down es inexacto.

## Resultado en producción (11/12/2026)
- T1/T2/T3 v2 aprobadas en Meta a mediodía, con la lista de prueba activa.
- 18 órdenes congeladas por celular no permitido (no se reactivan solas), 12 pendientes de T1, 4 en recoordinación sin T1, 242 facturas PENDIENTE sin orden del bot; calidad VERDE.
- Orden de encendido recomendado: desplegar #99 y la 027 -> quitar la lista de prueba -> reactivar las congeladas -> decidir sobre las 242.
