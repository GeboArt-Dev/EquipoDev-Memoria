---
tags: [CheckIn, code-review, portal-colaborador, marcar, adr-018, dod]
tipo: code-review
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-09
---

# Code Review: Rediseño del Portal de Marcaje del Colaborador (/marcar) (ADR 018)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Decisión de arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 018 - Rediseño del Portal de Marcaje del Colaborador|ADR 018 - Rediseño del Portal de Marcaje del Colaborador (/marcar)]]  
Certificación de QA: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - portal-marcar-modern-ui|QA - Rediseño del Portal de Marcaje del Colaborador (/marcar - ADR 018)]]  
Rama auditada: `feature/marcar-modern-ui` (Commits: `c08f276` ➔ `2d5cfe6`)  
Rama de integración: `development`  

---

## 1. Alcance de la Revisión

Se auditaron exhaustivamente todos los cambios introducidos en la rama `feature/marcar-modern-ui` con respecto a la rama base `development` (`e0fcdec`):

1. **Server Component y Enriquecimiento de Datos (`src/app/marcar/page.tsx`)**:
   - Aislamiento multi-tenant validado mediante `requireRole("EMPLOYEE")` con sesión criptográfica `jose`.
   - Consulta a `db.employee` ampliada para incluir datos de geocerca de sucursal (`name`, `latitude`, `longitude`, `radiusM`).
   - Carga concurrente segura con `Promise.all` de turnos (`startMyShifts`), marcajes de ventana de estado (16h) y marcajes de la semana en curso (desde el lunes 00:00 con `weekStart` y `toInstant`).
   - Fallback accesible y Suspense boundaries declarados para hidratación asíncrona fluida.

2. **Lógica de Dominio y Métricas de Asistencia (`src/app/marcar/attendance-metrics.ts`)**:
   - `buildWeeklyBubbles`: Clasificación determinista de los 6 días laborales (Lunes a Sábado) según estado (`PUNCTUAL`, `LATE`, `ABSENT`, `REST`, `TODAY_PENDING`, `TODAY_ACTIVE`, `FUTURE`) y cálculo del porcentaje de cumplimiento.
   - `calculateWeeklyWorkedMinutes`: Acumulador de minutos trabajados en el ciclo semanal deduciendo descansos y computando en tiempo real el turno activo en curso.
   - `haversineDistanceM`: Implementación matemática de la distancia ortodrómica sobre la superficie terrestre en metros con radio R = 6,371 km.

3. **Arquitectura Modular de Componentes UI (`src/app/marcar/`)**:
   - `portal-shell.tsx`: Orquestador principal desacoplado en cliente que gestiona el estado reactivo unificado entre el reloj, radar, burbujas y horas.
   - `employee-header.tsx`: Cabecera con saludo personalizado, chip de sucursal asignada (fallback a "Sede Central") y acción de cierre de sesión accesible.
   - `geo-radar.tsx`: Sensor Haversine en cliente con estados reactivos (`CHECKING`, `INSIDE`, `OUTSIDE`, `DENIED`, `NO_COORDS`), polling pasivo cada 30 segundos y alta precisión al marcar.
   - `live-punch-card.tsx`: Tarjeta dark-mode inmersiva esmeralda (`#10b981`), reloj digital en tiempo real con segundero en huso `America/Santo_Domingo`, botón dinámico contextual adaptado al estado (`OFF` ➔ `REGISTRAR ENTRADA`, `ON_SHIFT` ➔ `REGISTRAR SALIDA` / `Tomar Descanso`, `ON_BREAK` ➔ `FINALIZAR DESCANSO`) y selector manual de anulación accesible.
   - `weekly-attendance-bubbles.tsx`: Grid horizontal de 6 burbujas vectoriales (L-M-M-J-V-S) con acentos de color de alto contraste y badge de cumplimiento semanal.
   - `accumulated-hours-badge.tsx`: Contador de horas acumuladas con barra de progreso accesible (`role="progressbar"`) hacia la meta ordinaria de 44h del Código de Trabajo RD.
   - `recent-punches-accordion.tsx`: Acordeón colapsable (`aria-expanded`) con historial reciente, iconografía contextual y marcas de tiempo locales.

4. **Preservación Estricta de Seguridad y Resiliencia**:
   - Cero exposición de secretos o credenciales.
   - Preservación íntegra de la captura de selfie con encuadre ovalado (`CameraCaptureModal`).
   - Bloqueo mandatorio de marcaje ante la ausencia o rechazo del consentimiento de datos biométricos según Ley 172-13 (`BiometricConsentDialog`).
   - Resiliencia offline determinista vía cola local (`offline-queue.ts`) con sincronización automática en eventos de reconexión de red (`window.online`).
   - Validación definitiva de geocerca delegada a la capa servidora en `/api/punches` (`evaluatePunch`).

5. **Pruebas Automatizadas y Documentación**:
   - 8 suites de pruebas unitarias y de integración añadidas en `src/app/marcar/*.test.*` cubriendo todos los casos nominales y de frontera.
   - Documentación actualizada en `README.md` detallando las nuevas capacidades, funciones y contratos de componentes.

---

## 2. Evaluación de Criterios Críticos

| Criterio | Evaluación Técnica | Estado |
|---|---|:---:|
| **Seguridad y Multi-Tenancy** | Filtrado estricto por `companyId` y `employeeId` en todas las consultas Prisma. Consentimiento Ley 172-13 bloqueante. Cero credenciales expuestas. | **APROBADO** |
| **Arquitectura y Modularidad** | Componentes desacoplados, responsivos (Mobile-First) y tipados exhaustivamente en TypeScript sin `any` evasivos ni acoplamientos innecesarios. | **APROBADO** |
| **Accesibilidad WCAG 2.1 AA** | Touch targets >= 44px en todos los controles interactivos, contraste elevado en dark-mode, `aria-label`, `role="progressbar"`, `role="status"` y contornos de foco visibles. | **APROBADO** |
| **Cumplimiento de ADR 018** | Fidelidad absoluta con el ADR 018: tarjeta esmeralda neón, reloj en vivo Santo Domingo, radar Haversine, 6 burbujas L-S y barra hacia 44h legales. | **APROBADO** |
| **Integridad de Tests y Build** | 100 archivos de prueba ejecutados con 1,561 tests pasando al 100% (0 fallos). Compilación Next.js Turbopack 100% verde sin advertencias. | **APROBADO** |

---

## 3. Hallazgos

0 hallazgos bloqueantes detectados.

---

## 4. Veredicto Final

**LISTO PARA MERGE**