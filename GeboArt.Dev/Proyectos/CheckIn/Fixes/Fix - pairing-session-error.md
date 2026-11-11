---
tags: [CheckIn, fix]
tipo: fix
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-08
---

# Fix - Remediación y Auditoría: Generación de Sesión de Emparejamiento (DevicePairingSession)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Referencia de Especificación: [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - Unificacion Vinculacion Dispositivo QR-OTP|Spec - Unificación de Vinculación de Dispositivos (QR + OTP de Doble Factor)]]  
Decisión de Arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 015 - Unificacion Vinculacion Dispositivo QR-OTP|ADR 015 - Unificación de Vinculación de Dispositivos (QR + OTP de Doble Factor)]]  
Certificación de Calidad: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-device-pairing-session|QA - Certificación: Devfix Persistencia DevicePairingSession y Generación de Sesión QR]]  
Fecha de Auditoría: 2026-11-08  
Responsable: Code Reviewer  
Veredicto Final: **APROBADO (LISTO PARA MERGE)**

---

## 1. Resumen Ejecutivo del Fix y Causa Raíz (RCA)

Se ejecutó la auditoría técnica, revisión de contratos, análisis de seguridad OWASP y verificación de estándares sobre el parche técnico aplicado tras la incidencia en la generación de sesiones de emparejamiento QR + OTP:

1. **RCA (Ausencia física de tabla `DevicePairingSession` en base de datos - Error P2021)**:
   - Al invocar `POST /api/admin/devices/pairing-session`, Prisma intentaba persistir la nueva sesión en `DevicePairingSession`, la cual estaba definida en el esquema de Prisma pero no había sido migrada a la base de datos PostgreSQL, retornando HTTP 500 (`INTERNAL_ERROR`).
   - **Solución implementada**:
     - Creación y aplicación de migración idempotente `prisma/migrations/20261108230000_device_pairing_session/migration.sql` con soporte `IF NOT EXISTS` y manejo seguro de claves foráneas contra `Company`, `Branch` y `User`.
     - Resguardo y manejo robusto de errores en `src/app/api/admin/devices/pairing-session/route.ts` ante desconexión o fallos en base de datos.
2. **Resguardo en Resolución de IP de Red Local (`getLocalLanIp`)**:
   - Para permitir la vinculación desde tabletas y quioscos físicos en la red LAN sin depender de DNS público en entornos de prueba, se implementó detección segura de interfaces de red con descarte de adaptadores virtuales (`vEthernet`, `VirtualBox`, `VMware`, `WSL`), garantizando una URL de emparejamiento directamente alcanzable por los dispositivos.
3. **Sincronización Reactiva en `PairQrModal`**:
   - `src/components/devices/pair-qr-modal.tsx` sincroniza reactivamente la sucursal seleccionada con la lista provista por el servidor, eliminando estados inconsistentes de selección al abrir el diálogo o cambiar de sede.
4. **Pruebas de Regresión Obligatorias**:
   - Se incorporaron pruebas exhaustivas en `tests/qa-pairing-session-api.test.ts` (19 tests) que cubren autenticación de sesión manager (401), validación de input Zod (400), validación multi-tenant de sucursal (404), generación con TTL 120s (201), control de errores de base de datos (500) y el ciclo completo de validación OTP y bloqueo ante reintentos.
   - Pruebas de interfaz en `src/app/admin/dispositivos/pair-qr-modal.test.tsx` (7 tests) validando accesibilidad, stepper de 4 fases y cuenta regresiva circular de 120s.

---

## 2. Archivos Auditados y Análisis de Seguridad

| Archivo | Tipo de Cambio | Auditoría de Seguridad y Estándares | Estado |
|---|---|---|:---:|
| `prisma/migrations/20261108230000_device_pairing_session/migration.sql` | Migración BD | Totalmente idempotente y aditiva (`DO $$ BEGIN ... EXCEPTION WHEN duplicate_object THEN null; END $$;`). Índices compuestos `[companyId, branchId]` y único sobre `tokenHash`. Restricciones de integridad referencial con eliminación en cascada. | **APROBADO** |
| `src/app/api/admin/devices/pairing-session/route.ts` | Endpoint API | Validación estricta con Zod (`createPairingSessionSchema`). Control de acceso con `requireManager()`. Aislamiento multi-tenant validando que `branchId` pertenezca a `session.companyId`. Resolución segura de LAN IP sin riesgo de denegación de servicio. | **APROBADO** |
| `src/components/devices/pair-qr-modal.tsx` | Componente UI | Cumplimiento WCAG 2.1 AA (`aria-modal`, `aria-labelledby`, botones con tap target mínimo de 44px). Polling liviano seguro cada 3s con cancelación estricta en unmount. Stepper dinámico de 4 fases (HU-06). | **APROBADO** |
| `tests/qa-pairing-session-api.test.ts` | Tests API | Cobertura integral de caminos felices y de borde: 401, 400, 404, 500, 410 (expiración), 423 (bloqueo por 3 intentos fallidos), 429 (cooldown de 60s) y emisión segura de cookies. | **APROBADO** |
| `src/app/admin/dispositivos/pair-qr-modal.test.tsx` | Tests UI | Verificación de renderizado de QR ISO/IEC 18004, decrecimiento del temporizador de 120s, cálculo de SVG strokeDashoffset y mensaje de empresa sin sucursales. | **APROBADO** |

---

## 3. Matriz de Cumplimiento Técnico y OWASP Top 10

- **Aislamiento Multi-Tenant (Broken Access Control - A01)**: Cada consulta y creación valida estrictamente la pertenencia de la sucursal a la empresa de la sesión autenticada (`session.companyId`).
- **Seguridad Criptográfica (Cryptographic Failures - A02)**: El token plano nunca se persiste en texto claro; se almacena y consulta únicamente mediante su hash criptográfico SHA-256 (`tokenHash`). El código OTP se genera con entropía uniforme (`crypto.randomInt`), se almacena con salt criptográfico de 16 bytes y se valida mediante `crypto.timingSafeEqual` para prevenir ataques de temporización.
- **Inyección y Validación de Entradas (Injection - A03)**: Schemas Zod estrictos en todos los endpoints (`min`, `max`, expresiones regulares de formato numérico). Prisma ORM parametriza automáticamente todas las consultas SQL.
- **Protección contra Fuerza Bruta y Rate Limiting (Security Misconfiguration - A05)**:
  - Máximo 3 intentos de verificación de OTP; al tercer fallo la sesión pasa irreversiblemente a `LOCKED` (HTTP 423).
  - Cooldown obligatorio de 60 segundos entre solicitudes de reenvío de OTP con cabecera `Retry-After` (HTTP 429).
  - Códigos con tiempos de vida acotados: QR expira en 120 segundos y OTP expira en 300 segundos.
- **Accesibilidad WCAG 2.1 AA**: Elementos interactivos con dimensiones mínimas de 44x44px, roles accesibles (`dialog`, `region`, `status`, `alert`), atributos ARIA consistentes y contraste visual adecuado.
- **Verificación TypeScript y Build**: `npx tsc --noEmit` completado con 0 errores y compilación de producción Next.js (`npm run build`) completada con éxito en 44 rutas.

---

## 4. Veredicto Final

# **APROBADO (LISTO PARA MERGE)**
