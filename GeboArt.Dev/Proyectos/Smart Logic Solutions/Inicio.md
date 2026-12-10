---
tipo: indice
proyecto: Smart Logic Solutions
tags: [smart-logic-solutions, indice]
---

# Inicio — Smart Logic Solutions (SLS)

Sistema de logística y liquidación de entregas de Smart Logistic Solutions (ASP.NET MVC 5 + Dapper + SQL Server).
Repo: `D:\GeboArt.Dev\Smart Logic Soluctions (SLS)`.

[[GeboArt.Dev/Proyectos/Proyectos|← Proyectos]]

## Specs
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Anticipo en liquidacion|Spec - Anticipo en liquidacion]] — anticipo de empresas aplicado a cargos de servicio y deuda anterior, arrastre de deuda y cuadro de resultado verde/rojo/gris en PDF y pantalla (APROBADA 05/12/2026; punto 16 de facturación con V-1/V-2 agregado por decisión del dueño 05/12/2026)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - WhatsApp-Envio-Automatico|Spec - Bot WhatsApp de coordinación de entrega]] — v3: primer contacto con `coordinacion_entrega` en el primero de DESPACHADA o PENDIENTE (sin modalidades); MVP: confirmar, ubicación, cambio de fecha u hora, hablar con una persona y baja; `encuesta_nps` en E. CLIENTE, nada en RECIBIDA; plantillas de categoría Utilidad; teléfono normalizado y marca "sin WhatsApp"; envíos proactivos en horario configurable (8-20, L-S); traza cronológica por factura (requiere historial de estados y paso de UX); 4 preguntas no bloqueantes (APROBADA 07/12/2026 con notas del dueño) · **v4.3 (APROBADA 08/12/2026):** modelo "primera ruta disponible desde tu confirmación", último mensaje 5 min antes de la salida (17:55 para R4) y corte 0 min, ambos configurables; después de las 17:55 se escribe a las 08:00, retorno por el proceso existente, avisos al comercio y estados de retorno en la siguiente etapa; sin decisiones abiertas
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Analisis - Modelo de rutas automaticas|Analisis - Modelo de rutas automaticas]] — "primera ruta disponible desde tu confirmación": el paso de ruta no envía mensajes, máximo 3 plantillas por orden, retorno al comercio a las 48 h con POR RETORNAR/RETORNADA y 19 decisiones del dueño (modelo base ACEPTADO 08/12/2026; la spec pasa a v4)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Configuracion del bot en Opciones|Spec - Configuracion del bot en Opciones]] — la configuración del bot sale de la Consulta a Opciones > Bot WhatsApp (página propia, solo administradores, enlace directo a Plantillas) (APROBADA 09/12/2026 con P1-P5 resueltas)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Formas de pago tras la ubicacion|Spec - Formas de pago tras la ubicacion]] — tras el pin válido el bot envía, después de B3/B4, las formas de pago (texto editable, literal del dueño en "tú", sin el bloque Qik, 1 vez por orden, no a facturas pagadas: regla exacta por el architect, A1); recibe comprobantes JPEG/PNG/WEBP/PDF, los guarda en `App_Data\Comprobantes` (fuera de la base; D2 del ADR 007), los muestra en la traza con acceso autenticado y responde con un acuse; retención pendiente (APROBADA 09/12/2026)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Specs/Spec - Ventana de pruebas e Historial en todas las consultas|Spec - Ventana de pruebas e Historial en todas las consultas]] — ventana de pruebas solo con `WhatsApp_Bot_TelefonosPermitidos` con teléfonos, solo para esos teléfonos, activable solo fuera del horario de producción y que se apaga sola al inicio de producción (incluye feriados y sin el límite de 1 plantilla por celular al día; máximo 3 por orden se mantiene; rutas sin cambios); fin de la ventana de producción configurable (vacío = R4 − margen); "traza" pasa a "Historial" con icono de reloj; Historial en Envío Nacional y Facturas API desde el despliegue; coordinación WhatsApp en Facturas API solo para Delivery; el bot no coordina nacionales (APROBADA 09/12/2026 con P1-P4 resueltas y HU-A5 añadida)

## UX
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Anticipo en liquidacion|UX - Anticipo en liquidacion]] — PDF (filas de anticipo y deuda, cuadro verde/rojo/gris, nota lila), pantalla de liquidación, modal de anticipo de la empresa y marcar roja como pagada (05/12/2026)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/UX/UX - Bot WhatsApp y trazabilidad por factura|UX - Bot WhatsApp y trazabilidad por factura]] — modal de traza cronológica por factura (24 tipos de evento, marcas sent/delivered/read, historial parcial), columna y filtros de coordinación en la Consulta, "Marcar atención resuelta", copy completo del bot (M0-M13) con diagrama Mermaid; 9 preguntas abiertas (botón "Hablar con una persona" supera 20 caracteres) (07/12/2026)

## ADR
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 004 - Anticipo en liquidacion|ADR 004 - Anticipo en liquidacion]] — libro de movimientos + saldo materializado con bloqueo por empresa, aplicaciones de deuda que se pueden revertir, migración 011, fórmula única C#/T-SQL con verificación cruzada, render compartido pantalla/PDF y ajuste de la factura SLS de la liquidación (ITBIS 0 en cargos de envío; pagos automáticos por anticipo, compensación y transferencia de deuda) (APROBADO 05/12/2026)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Bot WhatsApp coordinacion de entrega|ADR 005 - Bot WhatsApp coordinacion de entrega]] — historial de estados por trigger (autor vía SESSION_CONTEXT) + outbox transaccional con PK (CODIGO_ID, TIPO) para 1 primer contacto y 1 encuesta por factura; worker en el app pool (applock + lease + pulso externo); bandeja de entrada durable (500 si no se guarda, D17); máquina de conversación pura; migraciones 016-018; 8 preguntas técnicas (T1 pulso del app pool) (PROPUESTO 07/12/2026) · **rev. 8 APROBADA 08/12/2026** (modelo v4.3, SignalR, T1–T3 en Meta PENDING; rama feature/whatsapp-bot-coordinacion)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Anexo O4 resultados produccion|ADR 005 - Anexo O4 resultados produccion]] — O4 en producción (08/12/2026): no se usa E. CLIENTE (la entrega se registra en la recepción 008 → RECIBIDA), DELIVERY_DEVOLUCION vacía, el SP de entrega heredado está roto; 4 decisiones del dueño (encuesta en RECIBIDA, devoluciones, bit ESTADO, script 016)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 006 - Configuracion del bot en Opciones|ADR 006 - Configuracion del bot en Opciones]] — página `WhatsAppBot/Configuracion_Bot` (solo administradores, 403 con aviso estándar), reutiliza WA_Config en modo página, `?seccion=plantillas`, indicador en la Consulta como enlace (APROBADO 09/12/2026)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 007 - Formas de pago y comprobantes|ADR 007 - Formas de pago y comprobantes]] — mensaje de formas de pago tras el pin (una vez por orden, regla de pagada TOTAL <= PAGO), comprobantes del cliente en carpeta fuera del sitio con ficha en la base, eventos E42-E45, migración 022, carpeta App_Data\Comprobantes con skip en el despliegue (APROBADO 09/12/2026)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 008 - Ventana de pruebas e Historial en todas las consultas|ADR 008 - Ventana de pruebas e Historial en todas las consultas]] — migración 023: fin de producción configurable (`VENTANA_FIN`, NULL = R4 − margen), ventana de pruebas en `SLS_WA_CONFIG` con regla pura `VentanaPrueba` (solo teléfonos de `_secrets`, encendido fuera de producción, apagado al inicio del siguiente horario de producción con fila "Sistema"), T1 fuera de rutas de hoy ofrece R1 del siguiente hábil ("el jueves 10/12"), `@OmitirCelularDia` para teléfonos de prueba; historial de Envío Nacional y bandeja API por triggers + `Historial_Envio`/`Historial_Api`; columna y filtros WhatsApp en Facturas API vía `Orden_Estados`; "traza" → "Historial" con `fa-clock-rotate-left` (PROPUESTO 09/12/2026)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/QA - Bot WhatsApp coordinacion de entrega|QA - Bot WhatsApp coordinacion de entrega]] — APROBADO CON OBSERVACIONES, revalidado el 08/12/2026 tras las correcciones (1195 C# y 259 JS en verde; reviewer APROBADO; pendientes manuales Q2, Q8, Q12, OWIN 4.2.3 en IIS, keepalive real y revisión visual)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Fixes/Fix - Bot WhatsApp hallazgos de revision|Fix - Bot WhatsApp hallazgos de revision]] — I1–I4, O1, D1, D3 y M1–M6 corregidos (OWIN 4.2.3, 1174 C#); D2 descartado por el dueño (no se reconstruyen trazas de facturas anteriores al bot, decisión 158)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 005 - Anexo B9 ajustes 019 y agrupacion|ADR 005 - Anexo B9 ajustes 019 y agrupacion]] — FALLIDA_REINTENTABLE (reintentos a 5 min y tras error de plantilla), Liberar_Reserva, agrupación por celular (HU-19) en B11; sustituye las decisiones 39–41
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Decisiones/Decision - Bot WhatsApp elecciones de implementacion|Decision - Bot WhatsApp elecciones de implementacion]] — elecciones conservadoras del backend del bot donde el ADR 005 no precisaba (regex z, NANP, códigos de config, +24 h sin feriados, formato de fecha, 131051 DEFINITIVO, autor sin HttpContext)

## QA
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/QA - Anticipo en liquidacion|QA - Anticipo en liquidacion]] — APROBADO (85 pruebas C# y 89 node en verde; pendiente en PRUEBA: script SQL 011, concurrencia y revisión visual)
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/B0 - Verificacion produccion 011|B0 - Verificacion produccion 011]] — producción en 008 (sin 009/010); SP de factura, Anular y Consultar idénticos al volcado; desplegar 009→010→011 en una corrida; falta hash de Reporte_Ventas_Fiscales (05/12/2026)

- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/QA/Review - Anticipo en liquidacion|Review - Anticipo en liquidacion]] — CAMBIOS REQUERIDOS (2 bloqueantes: doble cobro de deuda en factura y Anular sin control de acceso) (05/12/2026)

## Legal
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Legal/Legal - Condiciones-del-Servicio|Legal - Condiciones-del-Servicio]] — borrador de Condiciones del servicio para publicar en /condiciones-del-servicio/ y registrar en la app de Meta; con marcadores [CONFIRMAR]; requiere revisión legal (07/12/2026)

## Fixes

## Decisiones

## Aprendizaje

## Pendientes
- [[Seguimiento - Fase 1 issues GitHub]] — Fase 0 con #11, #19 y #23 en curso; Fases 1-6 creadas en GitHub (#35-#45, #49-#74) por milestone, con avance por código (09/12/2026)
- Feature futura (pedida por el dueño 05/12/2026): vista de liquidaciones para los usuarios Cliente (empresas), donde cada empresa vea solo sus liquidaciones con su estado actual (pendiente, facturada, pagada, deuda, anticipo), más notificación por correo y notificación push cuando se genere una liquidación. Hoy las pantallas de liquidación son solo para usuarios Internos (ADR 004).
- Unificar el estado 'FACTURADO' (sp_Factura_Insertar) vs 'FACTURADA' (filtro de consulta y vista) con un /fix aparte (hallazgo del ADR 004).
- Pendientes de verificar del bot WhatsApp (09/12/2026), en [[Pendientes]]: permiso de escritura en `App_Data\Comprobantes`, copias de seguridad de esa carpeta, publicar la app de Meta, prueba en producción con teléfonos permitidos, retención de comprobantes y evaluar WhatsApp Flows (empezando por la encuesta de satisfacción).

- [[Fixes/Fix - Invitaciones empresa y mensajero]] - diagnostico: SMTP lee SLS_SMTP_* pero secretos definen Correo/Clave
- [[QA/QA - Invitaciones empresa y mensajero]] - APROBADO (95 C# y 106 node en verde)
- [[Fixes/Fix - Formulario empresa y mojibake activacion]] - modal de empresas compacto y mojibake de la pagina de activacion (v2.4.3)
- [[Fixes/Fix - Token de empresa generado en servidor]] - token de API generado por el servidor + Regenerar (v2.4.4, migración 013)
- [[QA/QA - Formulario empresa y mojibake activacion]] - APROBADO (99 C# y 106 node en verde)
- [[QA/QA - Token de empresa generado en servidor]] - APROBADO (103 C# y 107 node en verde)
- [[Fixes/Fix - Anticipo disponible en vista empresa]] - la empresa ve su anticipo disponible en el inicio (v2.4.5, sin migración)
- [[QA/QA - Anticipo disponible en vista empresa]] - RECHAZADO (B1: Delivery puede leer el anticipo de cualquier empresa)
- [[Fixes/Fix - WhatsApp-Estados-Factura]] - SP de ubicación/confirmación WhatsApp ya no pisan el estado de la factura (v2.4.6 prevista, migración 015)
- [[QA/QA - WhatsApp-Estados-Factura]] - APROBADO (112 C# y 22 node en verde; script de casos C1-C8 OK en BD de pruebas el 2026-12-07)
- [[Fixes/Fix - WhatsApp-Boton-Plantilla-API-v27]] - el botón de la plantilla confirma la entrega, la plantilla envía el botón y Graph API v27.0 (v2.4.6 prevista)
- [[QA/QA - WhatsApp-Boton-Plantilla-API-v27]] - APROBADO (115 C# y 22 node en verde; hallazgo menor: sin `from`/BSUID la confirmación se pierde, diferido a la spec de envío automático)
- [[Fixes/Fix - Facturas-API-Borrado-y-Visibilidad]] - la lista Facturas API ya no borra a los 7 días y las facturas recibidas por API se ven en la Consulta (v2.4.7 prevista, migración 016)
- [[QA/QA - Facturas-API-Borrado-y-Visibilidad]] - APROBADO tras revalidación (115 C# y 117 JS en verde; script de casos pendiente en development)
- [[QA/QA - Hotfix API RFactura 404]] - APROBADO (revalidado con sanitización de errores: 118 C# y 116 node en verde; sin hallazgos bloqueantes)
- [[Fixes/Fix - API RFactura 404]] - Web API sin registrar tras la descompilación: 404 en /api/RFactura; hotfix desde production (v2.4.7 prevista, sin migración)
- [[Fixes/Fix - Bot entrada telefonos permitidos]] - el bot solo responde y cambia órdenes de los teléfonos permitidos durante las pruebas en producción (v2.5.1 prevista)
- [[QA/QA - Bot entrada telefonos permitidos]] - APROBADO (1226 C# y 259 node en verde; reviewer APROBADO)
- [[Fixes/Fix - Columna WhatsApp sin URLs del bot]] - la columna WhatsApp y la traza no cargaban: `API_URLS` y `Global` no estaban en window; SignalR antes que jQuery
- [[QA/QA - Columna WhatsApp sin URLs del bot]] - APROBADO (1206 C# y 266 node; reviewer APROBADO)
- [[QA/QA - Configuracion del bot en Opciones]] - APROBADO (1265 C# y 281 node; reviewer APROBADO tras corregir el 403 de IIS en Layout.js; queda Menor M-1: Atrás/Adelante sin aviso de cambios sin guardar)
- [[QA/QA - Formas de pago y comprobantes]] - APROBADO (1538 C# y 297 node en verde, revalidado tras los arreglos de revisión; migración 022 up/down/up y casos SQL OK en LocalDB; 3 observaciones menores sin bloqueo; pendiente prueba manual en producción con teléfonos permitidos)
- [[QA/QA - Ventana de pruebas e Historial]] - APROBADO (1635 C# y 349 node en verde; migración 023 up/down/up y casos SQL OK en LocalDB; fixture del contrato reconciliado con respuestas reales; 0 bloqueantes, 2 menores; pendiente prueba manual nocturna en producción)
- [[Fixes/Fix - Rediseno visual Configuracion Bot]] - rediseño visual de Opciones > Bot WhatsApp (tarjetas con icono, insignia de conexion); sin cambios de logica
