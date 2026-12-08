---
tipo: decision
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-11-30
estado: vigente
plataforma: Meta for Developers (WhatsApp Cloud API)
tags: [sls, meta, whatsapp, app-review, permisos, decision]
---

# Decisión: SLS no requiere App Review (Acceso Avanzado) para WhatsApp

## Contexto
Meta solicitaba completar App Review para `whatsapp_business_management`, `whatsapp_business_messaging` y `public_profile` (justificación, screencast, llamadas de prueba y confirmación de uso permitido).

## Premisa confirmada por el dueño (2026-11-30)
SLS **solo envía mensajes desde números propios**, dentro de su propio Meta Business Portfolio. No opera WABAs de terceros ni usa Embedded Signup.

## Decisión
- Los permisos `whatsapp_business_management` y `whatsapp_business_messaging` **sí se usan**, pero con **Acceso Estándar** (otorgado automáticamente para activos propios).
- **No se envía App Review** para ninguno de los tres permisos. `public_profile` no es necesario.
- Uso de `whatsapp_business_management` en SLS: suscripción de la app a webhooks del WABA (`/{waba-id}/subscribed_apps`), lectura de números y consulta/gestión de plantillas (`coordinacion_entrega`, `encuesta_nps`).

## Acciones derivadas
- [ ] Retirar las tres solicitudes de la bandeja de App Review en Meta.
- [ ] Crear System User en el Business Portfolio con rol admin sobre el WABA.
- [ ] Generar token permanente con `whatsapp_business_management` + `whatsapp_business_messaging`.
- [ ] Cargar el token en `Web.config` (`WhatsApp:AccessToken`), nunca en código.
- [ ] Continuar con Issue #11 (test de primer mensaje).
- [ ] Issue #19 (correos `@gmail.com`) deja de ser bloqueante para App Review, pero se mantiene como higiene de seguridad del portfolio y para la Verificación del Negocio (límites de mensajería y nombre visible).

## Cuándo revisar esta decisión
Si SLS empieza a enviar mensajes **desde números de clientes** (modelo Tech Provider / Embedded Signup), se requerirá Acceso Avanzado, App Review completo y registro como Tech Provider.

## Referencias
- [[Auditoria-Meta-Public-Profile|Auditoría public_profile]]
- [[Auditoria-Tecnica-WhatsApp-Cloud-API|Auditoría Técnica WhatsApp Cloud API]]
- [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes|Pendientes]]
