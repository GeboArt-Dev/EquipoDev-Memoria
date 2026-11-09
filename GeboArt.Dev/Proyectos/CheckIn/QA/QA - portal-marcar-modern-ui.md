---
tags: [CheckIn, qa]
feature: portal-marcar-modern-ui
adr: "ADR 018"
resultado: APROBADO
fecha: 2026-11-09
---

# Certificado de Calidad (QA) — Rediseño del Portal de Marcaje del Colaborador (`/marcar`)

- **Proyecto**: [[CheckIn]]
- **Feature**: Rediseño Integral de UI y Portal de Autoservicio Móvil del Colaborador
- **Referencia de Arquitectura**: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 018 - Rediseño del Portal de Marcaje del Colaborador|ADR 018]]
- **Rama Git**: `feature/marcar-modern-ui` en worktree `d:\GeboArt.Dev\CheckIn-marcar-modern`
- **Commits auditados**: `c08f276` (feat) y `2d5cfe6` (docs)
- **Veredicto Final**: **APROBADO**

---

## 1. Resumen Ejecutivo de Validación

Se ejecutó la inspección exhaustiva de código, la suite automatizada de pruebas y la verificación de compilación productiva de Next.js 16 con Turbopack sobre la modernización integral del portal del colaborador (`/marcar`) conforme a las directrices de [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 018 - Rediseño del Portal de Marcaje del Colaborador|ADR 018]].

### Métricas de Ejecución
- **Pruebas Vitest**: 1,561 pasadas / 0 fallidas (100 archivos de test).
- **Tiempo de ejecución Vitest**: 6.95 segundos.
- **Compilación Next.js (Turbopack)**: `next build` exitoso (Exit code 0, 36 páginas estáticas y parciales generadas sin advertencias de hidratación ni fallos en SSR).
- **Ruta `/marcar`**: Compilada como Partial Prerender (`◐ /marcar`) con Server Component asíncrono y límites Suspense declarados.

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Escenario | Test Asociado | Resultado |
|---|---|:---:|
| **Escenario 1 (Saludo y Sucursal)**: Dado un colaborador autenticado, cuando accede a `/marcar`, ve el saludo personalizado con su nombre y el badge de sucursal asignada. | `src/app/marcar/employee-header.test.tsx` (`renders greeting and branch name`) | **OK** |
| **Escenario 1 (Límite - Sede por defecto)**: Dado un colaborador sin sucursal asignada en BD, cuando carga la cabecera, se visualiza "Sede Central" como valor fallback seguro. | `src/app/marcar/employee-header.test.tsx` (`defaults branch when null`) | **OK** |
| **Escenario 2 (Reloj Digital Santo Domingo)**: Dado el portal activo, el reloj digital con segundero se sincroniza en tiempo real bajo el huso `America/Santo_Domingo` (GMT-4). | `src/app/marcar/live-punch-card.test.tsx` (`renders live clock format and branch`) | **OK** |
| **Escenario 3 (Sensor Radar Haversine)**: Dado el dispositivo del empleado con GPS, el componente `GeoRadar` calcula la distancia ortodrómica hacia la sucursal y muestra estado DENTRO / FUERA. | `src/app/marcar/geo-radar.test.tsx` (`renders flexible location without coords`, `displays radar states`) | **OK** |
| **Escenario 3 (Límite - Geometría Haversine)**: Comprobación matemática de la fórmula Haversine entre pares de coordenadas con tolerancia cero a errores de cálculo. | `src/app/marcar/attendance-metrics.test.ts` (`calculates Haversine distance correctly in meters`) | **OK** |
| **Escenario 4 (Botón Contextual OFF -> Entrada)**: Dado el colaborador en estado `OFF` (fuera de turno), la tarjeta muestra el botón principal esmeralda "REGISTRAR ENTRADA". | `src/app/marcar/live-punch-card.test.tsx` (`renders contextual button for OFF status`) | **OK** |
| **Escenario 4 (Botón Contextual ON_SHIFT -> Salida/Descanso)**: Dado el colaborador en turno activo (`ON_SHIFT`), se visualizan los botones "REGISTRAR SALIDA" y "Tomar Descanso". | `src/app/marcar/live-punch-card.test.tsx` (`renders exit and break buttons when ON_SHIFT`) | **OK** |
| **Escenario 5 (Burbujas Semanales L a S)**: Dado el cálculo semanal, se renderizan 6 burbujas (Lunes a Sábado) con indicador de asistencia puntual, tardanza o ausencia y delta porcentual. | `src/app/marcar/weekly-attendance-bubbles.test.tsx` (`renders 6 day bubbles and compliance percentage`) | **OK** |
| **Escenario 5 (Límite - Clasificación de Asistencia)**: Dadas diversas combinaciones de turnos y ponches, se evalúa con precisión el estatus de cada día y el porcentaje de cumplimiento semanal. | `src/app/marcar/attendance-metrics.test.ts` (`builds weekly bubbles and compliance percentage`) | **OK** |
| **Escenario 6 (Contador de Horas vs 44h)**: Dado el total de minutos laborados, se muestra el acumulado en horas y la barra de progreso proporcional hacia la meta legal ordinaria de 44h (Código de Trabajo RD). | `src/app/marcar/accumulated-hours-badge.test.tsx` (`renders hours and 44h progress percentage`) | **OK** |
| **Escenario 6 (Límite - Sumatoria y Turno Activo)**: Dados marcajes cerrados y un turno en curso, la función totaliza correctamente minutos cerrados + minutos transcurridos en tiempo real. | `src/app/marcar/attendance-metrics.test.ts` (`calculates weekly worked minutes including active shift`) | **OK** |
| **Escenario 7 (Acordeón de Marcajes Recientes)**: Dado un historial de ponches, el acordeón despliega la lista con iconografía por tipo, fecha legible y badges de estatus. | `src/app/marcar/recent-punches-accordion.test.tsx` (`renders recent punches list and toggles`) | **OK** |
| **Escenario 7 (Límite - Historial Vacío)**: Dado un colaborador nuevo sin marcajes previos, el acordeón presenta el estado vacío accesible sin romper la interfaz. | `src/app/marcar/recent-punches-accordion.test.tsx` (`renders empty state message`) | **OK** |
| **Escenario 8 (Integración del Shell Completo)**: Dado el componente `PortalShell`, orquesta todos los sub-componentes integrando estado y propiedades de forma unificada. | `src/app/marcar/portal-shell.test.tsx` (`renders all portal sections together`) | **OK** |
| **Escenario 9 (No Regresión - Selfie Biometría)**: La captura móvil con compresión WebP y óvalo facial opera sin alteraciones sobre `/api/punches`. | `src/app/marcar/camera-capture-modal.test.tsx` (`renders camera modal`) + `tests/qa-biometria-api.test.ts` | **OK** |
| **Escenario 10 (No Regresión - Consentimiento Ley 172-13)**: Colaboradores con requerimiento de selfie deben otorgar consentimiento bloqueante previo a la captura de fotografía. | `src/app/marcar/biometric-consent-dialog.test.tsx` (`renders consent dialog and buttons`) | **OK** |
| **Escenario 11 (No Regresión - Cola Offline PWA)**: Marcajes efectuados sin conexión se almacenan en `localStorage` y se sincronizan atómicamente al restablecerse la red. | `src/app/marcar/offline-queue.test.ts` (`enqueues and flushes offline punches`) | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura de Layout y Jerarquía Móvil**:
   - Contenedor centrado `max-w-md` responsivo con espaciado consistente (`space-y-4`), ideal para interacción en dispositivos móviles con una sola mano.
   - Shell con fondo oscuro `slate-950` y degradados de acento esmeralda suave (`emerald-500/10` blur), eliminando el estrés lumínico en jornadas operativas.
2. **Iconografía Coherente**:
   - Empleo estandarizado de `lucide-react` con `aria-hidden="true"` en elementos decorativos: `MapPin`, `LogOut`, `Play`, `Coffee`, `Clock`, `TrendingUp`, `History`, `ShieldCheck`.
3. **Tarjetas de KPI y Acentos Estructurados**:
   - Tarjeta principal esmeralda con reloj digital tipográfico de alto contraste (`text-3xl sm:text-4xl font-black font-mono`).
   - Burbujas semanales con paleta semántica contrastada: Esmeralda (puntual), Ámbar (tardanza), Rosa (ausencia), Slate translúcido (libre/futuro) y anillo activo en el día corriente (`ring-2 ring-emerald-400`).
   - Barra de progreso de horas con gradiente `from-emerald-500 to-teal-400` y subtexto regulatorio referenciando la meta de 44 horas ordinarias del Código de Trabajo de República Dominicana.
4. **Cinco Estados de Interfaz Comprobados**:
   - **Carga**: Suspense fallback con `Spinner` y leyenda *"Cargando portal de marcaje... Sincronizando con Santo Domingo..."*.
   - **Vacío**: En acordeón de marcajes, mensaje *"Aún no hay marcajes registrados."*.
   - **Error**: Alertas accesibles con `Alert tone="error"` ante fallo de sesión o red.
   - **Éxito**: Alertas de confirmación de registro de asistencia aprobada y sincronización de cola offline.
   - **Deshabilitado**: Botones de acción en estado ocupado (`REGISTRANDO...`) o bloqueado si no se ha consentido la Ley 172-13.
5. **Accesibilidad WCAG 2.1 AA**:
   - Todos los botones interactivos principales cumplen el estándar de área de pulsación mínima de $44 \times 44\text{ px}$ (botones principales de $56\text{ px}$ y $52\text{ px}$ de altura).
   - `aria-label` descriptivos en botones contextuales, switch de opciones manuales, acordeón y barra de progreso (`role="progressbar"` con `aria-valuenow`, `aria-valuemin`, `aria-valuemax`).
   - Indicador de estado para lectores de pantalla con `role="status"` y `aria-live="polite"` en el radar de geocerca.
   - Contornos de enfoque de teclado evidentes con `focus-visible:ring-2 focus-visible:ring-emerald-400`.

---

## 4. Auditoría de No-Regresión y Build Productivo

- **Ejecución de Suite Vitest**:
  ```bash
  Test Files  100 passed (100)
       Tests  1561 passed (1561)
    Duration  6.95s
  ```
- **Compilación de Producción Next.js**:
  ```bash
  ▲ Next.js 16.4.5 (Turbopack)
  ✓ Compiled successfully in 1104ms
    Running TypeScript ...
    Finished TypeScript in 3.4s ...
  ✓ Generating static pages using 15 workers (36/36) in 602ms
  Route (app):
  ├ ◐ /marcar (Partial Prerender)
  ```

---

## 5. Registro de Errores y Bugs

- **Bugs Críticos**: 0
- **Bugs Mayores**: 0
- **Bugs Menores**: 0

---

## 6. Veredicto Final

**APROBADO**

La modernización del portal `/marcar` bajo el [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 018 - Rediseño del Portal de Marcaje del Colaborador|ADR 018]] cumple satisfactoriamente con la totalidad de los criterios funcionales, de diseño visual, accesibilidad y no-regresión.

**QA APROBADO: Listo para Code Review y Merge.**
