---
tags: [CheckIn, qa]
tipo: qa
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-08
---

# QA - Gestión de Dispositivos y Onboarding QR de Fricción Cero

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Referencia de Especificación: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - gestion-dispositivos-y-onboarding-qr|Spec - Gestión de Dispositivos y Onboarding QR de Fricción Cero]]  
Decisión de Arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 013 - Gestion de Dispositivos Onboarding por QR e Invitacion Magica|ADR 013 - Gestión de Dispositivos, Onboarding por QR e Invitación Mágica]]  
Certificación de Parche /devfix: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-emparejar-dispositivo|QA - Validación No-Regresión /devfix (/pair)]]  
Fecha de Auditoría: 2026-11-08  
Responsable: QA Engineer  
Veredicto Final: **APROBADO**

---

## 1. Resumen Ejecutivo de Calidad

Se auditó de forma exhaustiva la implementación del módulo de **Gestión de Dispositivos, Emparejamiento por QR e Invitación Mágica de Onboarding** (ADR 013 / Spec oficial), incluyendo la **refactorización arquitectónica de la vista `/pair`**:
- **Separación Arquitectónica de `/pair`**:
  * `src/app/pair/page.tsx`: Server Component con streaming dinámico bajo Suspense (Next.js 16 Partial Prerendering `◐`), resolviendo `searchParams` en el servidor y erradicando cualquier prerender estático inerte o Hydration Mismatch.
  * `src/app/pair/pair-client.tsx`: Client Component reactivo que recibe `token` pre-resuelto, con persistencia y fallback manual en `sessionStorage`, selector de modo (Quiosco / BYOD) y botones con `type="button"` y `onClick` desacoplados de formularios HTML estándar para blindar la navegación contra envíos GET no deseados (`/pair?`).
  * `src/app/pair/pair-page.test.tsx`: pruebas unitarias y de integración verificando resolución en Suspense, fallback de carga accesible, estado de enlace incompleto, soporte accesible de teclado (Enter), entrada manual, allowedDevOrigins y mapeo semántico de errores del backend (`TOKEN_EXPIRED` a 120s, `TOKEN_ALREADY_USED`, `TOKEN_NOT_FOUND`).

La batería técnica completa arrojó:
- **1,507 tests unitarios y de integración pasando al 100%** en Vitest (`88/88 test files`).
- **0 errores de tipado estático** en TypeScript (`npx tsc --noEmit`).
- **Compilación de producción impecable** en Next.js 16.4.5 con Turbopack (`npm run build`), generando las 35 rutas estáticas y dinámicas del proyecto, con `/pair` optimizada como `◐ (Partial Prerender)`.

---

## 2. Matriz de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Escenario | Test Asociado | Resultado |
|---|---|:---:|
| **H1. Consulta de Inventario `/admin/dispositivos`**: Despliegue de tabla con Nombre, Tipo (Quiosco / BYOD), Sucursal, Colaborador Asignado, Última Conexión, Estado (Activo / Revocado) y contadores resumen KPI. | `tests/qa-devices-api.test.ts` > *"lista los dispositivos agrupados con resumen de activos y revocados"* + `src/app/admin/dispositivos/device-table.tsx` | **OK** |
| **H2. Revocación Inmediata de Terminales (Kill-Switch)**: Acción administrativa `POST /api/devices/:id/revoke` cambia estado a `REVOKED` en tiempo real, registra `revokedByUserId` y fecha, manteniendo inalterado el histórico de marcajes. | `tests/qa-devices-api.test.ts` > *"revoca inmediatamente un dispositivo activo cambiando su estado a REVOKED"* | **OK** |
| **H3. QR Dinámico con TTL 120s (Calibración CEO)**: Generación de token efímero de 32 bytes en hash SHA-256 en reposo, proyección de QR dinámico con cuenta regresiva circular decreciente de 120 segundos y overlay de regeneración al expirar. | `src/app/admin/dispositivos/pair-qr-modal.test.tsx` (4 tests) + `tests/qa-devices-api.test.ts` > *"verifica constantes de TTL estricto a 120 segundos"* y *"genera un token de emparejamiento con expiración a los 120 segundos"* | **OK** |
| **H3. No-Reusabilidad y Caducidad de Tokens QR**: Rechazo estricto con HTTP 410 ante tokens expirados (`TOKEN_EXPIRED`) o ya utilizados previamente (`TOKEN_ALREADY_USED`). Rechazo con HTTP 404 ante tokens inexistentes. | `tests/qa-devices-api.test.ts` > *"rechaza con 404 si el token no existe"*, *"rechaza con 410 si el token ya fue utilizado previamente"* y *"rechaza con 410 si el token ya expiró"* | **OK** |
| **H4. Vinculación de Quiosco de Empresa en `/pair`**: Canje de token válido para terminal corporativa, registro en base de datos (`KIOSK` / `ACTIVE`), emisión de cookie HttpOnly `checkin_kiosk_session` (90 días) y redirección automática a `/kiosk`. Blindaje con streaming dinámico (`◐`) y botones `type="button"`. | `tests/qa-devices-api.test.ts` > *"empareja la terminal exitosamente, crea Device y emite sesión de quiosco"* + `src/app/pair/pair-page.test.tsx` | **OK** |
| **H5. Enrolamiento en Sitio Dispositivo Personal (BYOD)**: Selección de "Dispositivo Personal", validación de código de empleado y PIN, firma de Ley 172-13, alta como `EMPLOYEE_BYOD` y redirección al portal de marcaje móvil. | `src/app/pair/pair-page.test.tsx` > *"renderiza el formulario con opciones Quiosco y BYOD blindado contra GET nativo móvil"* + `tests/qa-devices-api.test.ts` | **OK** |
| **H6. Despacho de Invitaciones Mágicas por Correo**: Generación de token seguro aleatorio con hash SHA-256 en BD (`EmployeeInvitation`) con vigencia estricta de 48 horas (`INVITATION_TTL_HOURS = 48`) desde `/admin/empleados`. | `tests/qa-devices-api.test.ts` > *"emite una invitación con enlace mágico válida por 48 horas"* + `src/app/admin/empleados/employee-row.tsx` | **OK** |
| **H7. Wizard de Onboarding `/onboarding/[token]` (4 Pasos)**: Validación de invitación, creación y confirmación de PIN numérico, aceptación mandatoria de Ley 172-13, captura de primera selfie con óvalo guía y pantalla final de éxito. | `src/app/onboarding/onboarding-wizard.test.tsx` + `tests/qa-devices-api.test.ts` > *"valida la invitación en GET /api/onboarding/[token]"* | **OK** |
| **H7. Cifrado AES-256-GCM de Plantilla Facial Base**: Cifrado simétrico autenticado de la selfie en `Employee.faceTemplateEnc` con vector de inicialización IV (12 bytes) + AuthTag (16 bytes) y login automático del colaborador. | `tests/qa-devices-api.test.ts` > *"completa onboarding: cifra selfie con AES-256-GCM, registra consent Ley 172-13 y device BYOD"* | **OK** |
| **H7. Rechazo por Falta de Consentimiento Biométrico**: Bloqueo estricto con HTTP 403 (`BIOMETRIC_CONSENT_REQUIRED`) si el usuario no marca la casilla obligatoria de la Ley 172-13. | `tests/qa-devices-api.test.ts` > *"rechaza el onboarding si no se acepta el consentimiento de Ley 172-13"* | **OK** |
| **H8. Filtros y Búsqueda en Inventario**: Contadores KPI en tiempo real (Total, Quioscos Activos, Dispositivos BYOD, Revocados) y presentación responsiva en tabla (desktop) y tarjetas accesibles (móvil). | `tests/qa-devices-api.test.ts` > *"lista los dispositivos agrupados con resumen de activos y revocados"* + `src/app/admin/dispositivos/device-client-view.tsx` | **OK** |

---

## 3. Auditoría de Accesibilidad (WCAG 2.1 AA) y Diseño de Interfaz

1. **Modales y Diálogos Accesibles**:
   - `PairQrModal` implementa `role="dialog"`, `aria-modal="true"`, encabezado `aria-labelledby="pair-modal-title"`, foco visible (`focus-visible:outline-ring`) y botón de cierre accesible con `aria-label`.
   - Diálogo de revocación destructivo en `DeviceTable` encapsulado con `Dialog` nativo del design system, alertando claramente las consecuencias y requiriendo confirmación explícita.
2. **Temporizador Circular SVG y Retroalimentación Visual**:
   - Radio de 36px con cálculo determinista de circunferencia ($2 \times \pi \times 36 \approx 226.19\text{px}$) y decremento suave de `strokeDashoffset`.
   - Código semántico de color según urgencia temporal: verde/brand ($> 40\text{s}$), ámbar/warning ($15\text{s} - 40\text{s}$), y rojo/error ($< 15\text{s}$).
   - Etiqueta de tiempo semántica `<time data-testid="countdown-timer">` con formato estándar `mm:ss` para compatibilidad con lectores de pantalla.
3. **Visor de Cámara con Óvalo Guía y Luminancia en Onboarding**:
   - Óvalo centrado con máscara oscura exterior (`border-brand shadow-[0_0_0_9999px_rgba(0,0,0,0.55)]`) que asiste intuitivamente al usuario para encuadrar su rostro sin ambigüedades.
   - Evaluación en tiempo real de iluminación ambiental (subexpuesta / sobreexpuesta / óptima) vía `analyzeLuminance` previniendo capturas defectuosas.
4. **Mobile-First & Touch Targets en `/pair`**:
   - Todos los botones interactivos poseen atributos explícitos `type="button"`, touch targets $\ge 44 \times 44\text{px}$, foco accesible y mensajes contextuales comprensibles ante expiración de QR.

---

## 4. Registro de Bugs y Observaciones

| # | Hallazgo / Observación | Severidad | Estado | Comentario de Resolución |
|---|---|:---:|:---:|---|
| 1 | **Bloqueo Cross-Origin y Falta de Handlers Enter en `/pair`**: Next.js 16 bloqueaba la carga de JS en orígenes LAN (`10.0.9.3`) y los inputs carecían de tecla Enter. | Media | **RESUELTO** | Solventado vía `/devfix`. Certificado en [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-emparejar-dispositivo\|QA - Validación No-Regresión /devfix (/pair)]]. |

---

## 5. Veredicto Final

# **APROBADO**

El módulo de **Gestión de Dispositivos y Onboarding QR de Fricción Cero** (junto con la refactorización arquitectónica de `/pair` en Server Component con streaming dinámico `◐`, `PairClient` y el parche `/devfix` de compatibilidad LAN y soporte Enter) cumple cabalmente con todos los estándares de seguridad, experiencia de usuario y robustez técnica. Se autoriza el paso a revisión de código (`code-reviewer`).
