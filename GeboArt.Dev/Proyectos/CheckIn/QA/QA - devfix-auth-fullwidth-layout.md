---
tags: [CheckIn, qa, devfix, auth, full-width]
tipo: qa-report
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-09
---

# QA - Remediación de Layout Full-Width y Eliminación de Scrollbars en Autenticación (/login y /registro)

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Referencia de arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 017 - Autenticacion Split-Screen Estilo Payoneer|ADR 017 - Autenticación Split-Screen Estilo Payoneer y Registro Autónomo]]  
Commit de remediación: `11fcc89`  
Fecha de certificación: 2026-11-09  

---

## 1. Resumen Ejecutivo de la Auditoría

Se auditó de forma exhaustiva la remediación aplicada por el equipo de frontend para erradicar el efecto de encajonamiento tipo carta (*letterboxing*) y la aparición no deseada de barras de scroll vertical y horizontal en las vistas de autenticación (`/login` y `/registro`).

- **Suite de Pruebas Automatizadas (`vitest`)**: **1,542 pruebas pasando limpias** en 92 suites (0 fallos).
- **Test de Regresión de Layout**: Certificación de 13/13 pruebas en `tests/qa-auth-redesign.test.tsx`, incluyendo las nuevas aserciones para layout full-width de borde a borde y control estricto de overflow en desktop y viewport móvil.
- **Compilación de Producción (`next build` Turbopack)**: **100% exitosa**, 36/36 rutas estáticas y dinámicas compiladas sin advertencias ni errores en Next.js 16.4.5.
- **Visual Definition of Done (DoD Visual)**:
  - Contenedor raíz `w-full min-w-full m-0 p-0` de borde a borde absoluto.
  - Eliminación completa de `max-w-[1240px]` y paddings externos perimetrales en los contenedores raíz de `AuthShell`.
  - En desktop (`lg:`): `h-dvh`, `overflow-hidden` y distribución split-screen simétrica en `lg:grid-cols-12` (7 columnas hero / 5 columnas formulario).
  - En viewport móvil (`< lg:`): `min-h-dvh`, `overflow-x-hidden` sin desbordamiento horizontal.
  - Smartphone mockup y tipografías responsivas que previenen overflow interno en pantallas reducidas (`PhoneMockup` con escalas adaptativas para iPhone/Android).

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin / Requerimiento de Remediación | Test Automatizado Asociado | Resultado |
|:---|:---|:---:|
| **Escenario 1 (Caso Feliz Desktop): Layout Full-Width Edge-to-Edge Sin Scroll**<br>Dado que un usuario ingresa a `/login` o `/registro` en pantalla de escritorio ($\ge 1024\text{ px}$), el contenedor raíz ocupa el 100% del ancho del viewport sin márgenes exteriores, sin `max-w-[1240px]` ni barras de scroll vertical/horizontal visibles (`h-dvh`, `overflow-hidden`). | `tests/qa-auth-redesign.test.tsx` > *"Criterio 4: AuthShell Contenedor Split-Screen Responsivo Full-Width" > "garantiza layout Full-Width de borde a borde sin max-w restrictivo en el contenedor raíz"* | **OK** |
| **Escenario 2 (Caso Límite Desktop): Contención de Overflow en Pantallas Compactas**<br>Dado un viewport de escritorio compacto ($\ge 1024\text{ px}$ y altura reducida), los elementos internos del Hero (`PhoneMockup`) y formularios aplican espaciados dinámicos (`space-y-3`, paddings reducidos) y `lg:overflow-hidden` en el panel principal garantizando que no se induzca scroll vertical. | `tests/qa-auth-redesign.test.tsx` > *"Criterio 4: AuthShell Contenedor Split-Screen Responsivo Full-Width" > "previene scroll horizontal y vertical con overflow-x-hidden y desktop lg:overflow-hidden"* | **OK** |
| **Escenario 3 (Caso Feliz Móvil): Adaptación Vertical Fluida Sin Desbordamiento Horizontal**<br>Dado un usuario accediendo en dispositivo móvil ($< 1024\text{ px}$), el contenedor raíz adopta `min-h-dvh` y `overflow-x-hidden`, ocultando el panel hero institucional y permitiendo scroll vertical nativo fluido sin desbordamiento horizontal en ningún ancho de pantalla. | `tests/qa-auth-redesign.test.tsx` > *"Criterio 4: AuthShell Contenedor Split-Screen Responsivo Full-Width" > "previene scroll horizontal y vertical con overflow-x-hidden y desktop lg:overflow-hidden"* | **OK** |
| **Escenario 4 (No-Regresión Funcional y Accesibilidad WCAG 2.1 AA)**<br>Dado el rediseño full-width, los formularios de `LoginForm` (selector de roles admin/colaborador, toggle de password, validaciones) y `RegisterForm` (medidor dinámico de robustez de clave, consentimiento Ley 172-13) mantienen todas las directivas de accesibilidad y operatividad intactas. | `tests/qa-auth-redesign.test.tsx` > *"Criterio 5: LoginForm y RegisterForm con Atributos WCAG 2.1 AA"* | **OK** |

---

## 3. Registro de Bugs y Defectos

| Defecto / Issue | Pasos de Reproducción | Comportamiento Esperado | Comportamiento Obtenido | Severidad | Estado |
|:---|:---|:---|:---|:---:|:---:|
| **DEF-001**: Letterboxing y scrollbars no deseados en `/login` y `/registro` | 1. Cargar `/login` o `/registro` en navegador de escritorio $\ge 1280\text{ px}$.<br>2. Observar márgenes laterales y barra de scroll vertical. | Vista full-screen inmersiva split-screen de borde a borde ocupando `100vw` y `100vh` sin barras de desplazamiento en desktop. | Contenedor centrado encajonado a `max-w-[1240px]` con bordes redondeados y barra de scroll vertical por sobrepaso de altura. | Media | **RESUELTO** (Commit `11fcc89`) |

---

## 4. Veredicto Final

**APROBADO**

La remediación satisface la totalidad de criterios de aceptación y especificaciones del Visual Definition of Done, manteniendo 100% verde la suite automatizada (1,542/1,542 pruebas) y cero advertencias de compilación en Turbopack.
