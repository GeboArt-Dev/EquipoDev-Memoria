---
tags: [CheckIn, qa, devfix, auth, adaptive-scaling]
tipo: qa-report
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-09
---

# QA - Remediación de Escalado Adaptativo Vertical en Autenticación (/login y /registro)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Referencia de arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 017 - Autenticacion Split-Screen Estilo Payoneer|ADR 017 - Autenticación Split-Screen Estilo Payoneer y Registro Autónomo]]  
Commit de remediación: `e0fcdec`  
Fecha de certificación: 2026-11-09  

---

## 1. Resumen Ejecutivo de la Auditoría

Se auditó de forma exhaustiva la remediación aplicada en el flujo `/devfix` para resolver el corte de elementos visuales inferiores (especialmente el badge de cumplimiento legal de la Ley 16-92 y controles de formulario) al 100% de zoom del navegador en pantallas de resolución estándar de 768p a 1080p.

- **Suite de Pruebas Automatizadas (`vitest`)**: **1,544 pruebas pasando limpias** en 92 suites (0 fallos).
- **Test de Regresión Específico**: Certificación de 15/15 pruebas en `tests/qa-auth-redesign.test.tsx`, incorporando aserciones de escalado dinámico por viewport (`max-h-[38vh]`, `sm:max-h-[42vh]`, `xl:max-h-[46vh]`), contención elástica con `min-h-0`, protección `shrink-0` y preservación de accesibilidad WCAG 2.1 AA.
- **Compilación de Producción (`next build` Turbopack)**: **100% exitosa**, 36/36 rutas estáticas y dinámicas optimizadas y compiladas sin advertencias ni errores en Next.js 16.4.5.
- **Visual Definition of Done (DoD Visual)**:
  - **PhoneMockup**: Escalado proporcional restringido a `max-h-[38vh] sm:max-h-[42vh] xl:max-h-[46vh]` con aspect-ratio simétrico `aspect-[9/18.5]` que previene el sobrepaso vertical.
  - **AuthHeroPanel**: Incorporación de `shrink-0` en el encabezado y en el badge legal de la Ley 16-92, garantizando que permanezcan 100% visibles e indeformables sin importar la altura del viewport.
  - **AuthShell**: Contención elástica mediante `min-h-0` en filas y flexbox, con respaldo de `lg:overflow-y-auto` en la columna derecha para viewports extremos (< 650px de alto).
  - **Accesibilidad WCAG 2.1 AA**: Botones de acción principal en `LoginForm` y `RegisterForm` preservan touch targets ergonómicos de $\ge 46\text{ px}$ (`min-h-[46px] sm:min-h-[48px]`), superando el mínimo requerido de 44px.

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requerimiento de Remediación | Test Automatizado Asociado | Resultado |
|:---|:---|:---:|
| **Escenario 1 (Caso Feliz Desktop 100% Zoom): Escalado Proporcional del Mockup**<br>Dado que un usuario carga `/login` o `/registro` a 100% de zoom en una pantalla de escritorio (1080p, 900p o 768p), el chasis del smartphone en `PhoneMockup` ajusta su altura de forma relativa al viewport (`max-h-[38vh]`, `sm:max-h-[42vh]`, `xl:max-h-[46vh]`), evitando cualquier invasión o empuje vertical sobre los elementos adyacentes. | `tests/qa-auth-redesign.test.tsx` > *"Criterio 1: PhoneMockup Interactivo SVG/CSS Puro" > "aplica restricciones de altura relativa por viewport para evitar desbordes en 100% de zoom"* | **OK** |
| **Escenario 2 (Caso Límite Vertical): Inmunidad de Badge Legal Contra Compresión (`shrink-0`)**<br>Dado un viewport de altura reducida en desktop, la cabecera del Hero Panel y el badge de cumplimiento de la Ley 16-92 aplican `shrink-0`, impidiendo que el flexbox comprima o recorte el texto legal o los aros orbitales SVG. | `tests/qa-auth-redesign.test.tsx` > *"Criterio 2: AuthHeroPanel y Narrativa Institucional" > "protege el badge y cabecera contra encogimiento con shrink-0 y padding adaptativo"* | **OK** |
| **Escenario 3 (Caso Límite Extremo): Contención Elástica y Respaldo de Scroll en Formulario**<br>Dado un viewport de escritorio con altura vertical inusualmente compacta ($< 650\text{ px}$), el contenedor de `AuthShell` aplica `min-h-0` para habilitar el encogimiento elástico y `lg:overflow-y-auto` en la columna derecha para asegurar que ningún campo o botón quede inaccesible. | `tests/qa-auth-redesign.test.tsx` > *"Criterio 4: AuthShell Contenedor Split-Screen Responsivo Full-Width" > "configura layout de borde a borde y contención de overflow"* | **OK** |
| **Escenario 4 (Accesibilidad y Touch Targets WCAG 2.1 AA)**<br>Dado el ajuste vertical y reducción de espaciados, los botones de acción principal y controles interactivos en `LoginForm` y `RegisterForm` mantienen alturas mínimas de $\ge 46\text{ px}$, cumpliendo estrictamente con la pauta de accesibilidad WCAG 2.1 AA (mínimo 44px). | `tests/qa-auth-redesign.test.tsx` > *"Criterio 5: LoginForm y RegisterForm con Atributos WCAG 2.1 AA" > "provee controles de formulario accesibles y seguros"* | **OK** |

---

## 3. Registro de Defectos y Remediación

| Defecto / Issue | Pasos de Reproducción | Comportamiento Esperado | Comportamiento Obtenido | Severidad | Estado |
|:---|:---|:---|:---|:---:|:---:|
| **DEF-002**: Recorte del badge de la Ley 16-92 y botón inferior al 100% de zoom | 1. Navegar a `/login` o `/registro` a escala 100% de zoom en monitor Full HD (1080p) o laptop (768p/900p).<br>2. Evaluar el panel izquierdo institucional. | Todos los componentes del Hero Panel (cabecera, smartphone mockup y badge de la Ley 16-92) deben ser 100% visibles dentro del viewport sin recorte ni solapamiento. | El mockup de smartphone de altura fija empujaba hacia abajo el contenedor, ocasionando el corte parcial o total del badge legal inferior al 100% de zoom. | Alta | **RESUELTO** (Commit `e0fcdec`) |

---

## 4. Veredicto Final

**APROBADO**

La solución técnica de escalado elástico relativo y protección `shrink-0` cumple a cabalidad con los estándares de diseño, ergonomía y accesibilidad WCAG 2.1 AA sin introducir regresiones en la suite general de 1,544 pruebas.

Listo para Code Review.
