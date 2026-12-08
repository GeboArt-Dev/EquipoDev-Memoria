---
tipo: auditoria-compliance
proyecto: Smart Logic Solutions (SLS)
fecha: 2026-11-24
origen: /origen
roles: [qa-director, backend-dev, operations-director]
permiso: public_profile
plataforma: Meta for Developers (App Review)
tags: [sls, meta, app-review, public_profile, whatsapp-cloud-api, compliance]
---

# Dictamen y Justificación de App Review: Permiso `public_profile` en SLS

Consolidación ejecutiva de la auditoría técnica de código y cumplimiento de políticas de la plataforma Meta para el permiso `public_profile`.

---

## 1. Veredicto Técnico y Estratégico

| Aspecto | Diagnóstico | Dictamen |
|---|---|:---:|
| **Uso en Backend SLS** | El panel administrativo usa autenticación local con SQL Server (`sp_ValidarAcceso`) y `FormsAuthentication`. Cero consumo de SDK de Facebook o Facebook Login. | ❌ No se usa |
| **Integración con Meta** | 100% Server-to-Server (M2M) para WhatsApp Cloud API (`/webhook/whatsapp` y llamadas a Graph API v20.0). | 🟢 100% WhatsApp |
| **Recomendación Principal** | **ELIMINAR `public_profile` DE LA SOLICITUD DE REVISIÓN EN META**. Al no haber botón de Facebook Login, someterlo provocará el rechazo de todo el envío. | 🚀 **Acción Inmediata** |

---

## 2. Plan de Acción: ¿Qué responder en Meta for Developers?

### Opción 1: Eliminar `public_profile` (Recomendada al 100% para Aprobación Inmediata)
Meta incluye `public_profile` por defecto en muchas apps, pero **WhatsApp Cloud API NO lo necesita**.

**Pasos en Meta Developer Console:**
1. Ve a **Revisión de apps** (App Review) ➔ **Permisos y funciones** (Permissions and Features).
2. Localiza `public_profile`.
3. Haz clic en los tres puntos (...) y selecciona **"Eliminar de la solicitud" (Remove from request)**.
4. Conserva únicamente el producto **WhatsApp Business Platform** y el permiso **`whatsapp_business_messaging`**.
5. Con esto evitas grabar screencasts de login social y tu app de WhatsApp se aprueba sin trabas.

---

### Opción 2: Justificación Formal (Si Meta te exige responder el campo de texto antes de retirar o enviar)

Si el formulario te exige completar la justificación, utiliza el siguiente texto oficial auditado:

#### Texto en Español:
> "Smart Logic Solutions (SLS) es una plataforma logística B2B2C cuya integración con Meta está orientada exclusivamente al envío y recepción de notificaciones transaccionales mediante la WhatsApp Business Platform Cloud API. La aplicación no utiliza Facebook Login para usuarios finales ni recopila datos de perfiles personales. En caso de requerirse public_profile para la administración de la cuenta o acceso de operadores, la aplicación se limita a solicitar el identificador único (ASID) y nombre del administrador exclusivamente para atribuir las acciones operativas en el panel de control, cumpliendo estrictamente con el principio de minimización de datos de Meta, sin almacenar información de perfil innecesaria ni compartirla con terceros ni utilizarla para fines publicitarios. Si no es aplicable a nuestra integración de WhatsApp, solicitamos se excluya este permiso para evaluar únicamente whatsapp_business_messaging."

#### Texto en Inglés (Recomendado para revisores de Meta):
> "Smart Logic Solutions (SLS) is a B2B2C logistics platform whose integration with Meta is strictly focused on transactional messaging via the WhatsApp Business Platform Cloud API. The application does not use Facebook Login for end consumers nor does it harvest personal profile data. If public_profile is requested as part of the business management onboarding, our application strictly complies with Meta's Data Minimization policy by using only the administrator's basic identifier to establish secure administrative access to logistics dashboards, without storing excess profile data, sharing data with third parties, or using it for tracking or advertising. If this permission is not applicable to our server-to-server WhatsApp integration, we request it be excluded from the submission so that only whatsapp_business_messaging is reviewed."

---

## 3. Checklist para el Envío a Revisión
- [x] Código fuente auditado: cero dependencias de `FB.login` o paquetes externos.
- [x] Webhook de WhatsApp 100% operativo con validación `X-Hub-Signature-256`.
- [ ] Eliminar `public_profile` de la bandeja de App Review en Meta.
- [ ] Enviar a revisión únicamente `whatsapp_business_messaging`.
