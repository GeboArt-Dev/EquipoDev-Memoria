---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan ejecutado - Notificaciones + Invitacion review por correo

## Objetivo
Implementar notificaciones de cliente en frontend y envio server-side de invitacion a calificar producto 60 min despues de pedido entregado/recogido.

## Cambios ejecutados
1. Frontend
- Vista `AccountNotificationsView` integrada en `app/[locale]/[slug]/page.tsx` para `notifications`.
- Feed de eventos de estado + review elegible (>=60 min).
- Acciones review: modal rapido y enlace al producto.
- Persistencia local de una sola vez (`shownOnce/reviewed/dismissed`).
- Badge de pendientes en `AccountMenu`.
- BFF nuevo: `GET /api/account/review-invitations`.

2. Backend
- Entidad: `Cliente_Review_Invitacion`.
- Datos/negocio: candidatos, marcado envio y estado de invitacion.
- `ClienteController`:
  - `TrySendReviewInviteEmail(...)`
  - `CLIENTE_REVIEW_INVITACION_ESTADO_WEB`
  - `CLIENTE_REVIEW_INVITACION_DISPATCH_WEB`
- Scheduler in-process: `ReviewInvitationDispatchService` iniciado en `Global.asax`.

3. DataBaseMs
- Tabla `APP_CLIENTE_REVIEW_INVITACION_WEB`.
- SPs:
  - `CLIENTE_REVIEW_INVITACION_CANDIDATOS_WEB`
  - `CLIENTE_REVIEW_INVITACION_MARCAR_ENVIO_WEB`
  - `CLIENTE_REVIEW_INVITACION_ESTADO_WEB`
- Migracion: `2026-05-30_cliente_review_invitacion_email.sql` (incluye alter de `TIENDA_PRODUCTO_RESENA_INSERTAR_WEB` para marcar `REVIEWED`).

## Validacion
- Frontend: `npm run lint` OK.
- Frontend: `npm run build` OK.
- Backend: `dotnet build` compila capas Entidad/Datos/Negocio; falla en proyectos web por ausencia local de `Microsoft.WebApplication.targets`.
