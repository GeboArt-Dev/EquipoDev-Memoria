---
tags: [CheckIn, qa, auth, payoneer-split-screen, visual-dod]
tipo: qa-report
proyecto: CheckIn
estado: aprobado
fecha: 2026-11-09
---

# QA - Autenticación Split-Screen Estilo Payoneer y Registro Autónomo

Enlace al proyecto: [[CheckIn]] · [[GeboArt.Dev/Proyectos/CheckIn/CheckIn|Inicio]]  
Decisión de arquitectura: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 017 - Autenticacion Split-Screen Estilo Payoneer|ADR 017 - Autenticación Split-Screen Estilo Payoneer y Registro Autónomo]]  
Guía de Diseño de Arte: [[GeboArt.Dev/Proyectos/CheckIn/Documentacion/Design-System-Auth-SplitScreen|Design-System-Auth-SplitScreen.md]]  
Referencias visuales: `media_1794229648939_6a9b40ee.png` y `media_1794229648948_66458309.png`  
Rama auditada: `feature/auth-split-screen` (Worktree: `d:\GeboArt.Dev\CheckIn-auth-redesign`)  
Commits verificados: `a94638e` ➔ `59420ee`  

---

## 1. Resumen Ejecutivo de la Auditoría

Se realizó la auditoría técnica exhaustiva y verificación de Calidad Visual (Visual Definition of Done) para la implementación de la autenticación Split-Screen estilo Payoneer y el flujo de registro autónomo de empresas (ADR 017).

- **Suite de Pruebas Automatizadas (`vitest`)**: **1,540 pruebas pasando limpias** en 92 suites (0 fallos). Se ejecutaron pruebas integrales de no-regresión que cubren autenticación, turnos rotativos, nómina TSS/DGII, biometría facial anti-suplantación Ley 172-13, modo quiosco físico y emparejamiento de dispositivos QR.
- **Compilación de Producción (`next build`)**: **100% exitosa** con Next.js 16.4.5 y Turbopack. Las 36 rutas de la aplicación compilaron limpias sin errores de tipado TypeScript ni discrepancias de hidratación (`hydration mismatch`), generando las páginas `/login` y `/registro` de forma estática prerenderizada (SSG).
- **Verificación de Seguridad Criptográfica**: Mitigación determinista de ataques de temporización (*timing attacks*) tanto en `loginAdmin` como en `loginEmployee` mediante el empleo del secreto simulado `DUMMY_HASH` para usuarios o colaboradores inexistentes.
- **Accesibilidad y WCAG 2.1 AA**: Áreas de interacción táctil (*touch targets*) $\ge 44\text{ px}$, atributos de accesibilidad completos (`role="tablist"`, `aria-selected`, `aria-controls`, `aria-live="polite"`, `aria-pressed`, `aria-label`), contraste cromático $\ge 4.5:1$ y navegación por teclado fluida.

---

## 2. Tabla de Verificación de Criterios Gherkin (ADR 017)

| Criterio Gherkin / Requerimiento ADR 017 | Test Automatizado Asociado | Resultado |
|:---|:---|:---:|
| **HU-01: Contenedor Split-Screen Responsivo Flotante**<br>Estructura de dos columnas 12-cols (`lg:grid-cols-12`) centrada verticalmente sobre lienzo neutro, con tarjeta derecha con esquinas redondeadas de 32px (`rounded-[32px]`), sombra elevada y adaptación fluida a viewport móvil de 1 columna sin desbordamiento. | `tests/qa-auth-redesign.test.tsx` > *"Criterio 4: AuthShell Contenedor Split-Screen Responsivo"* | **OK** |
| **HU-02: Panel Hero Izquierdo (#120E24), Aros Orbitales y Smartphone Mockup**<br>Panel oscuro corporativo con aros SVG concéntricos punteados, mockup realista de smartphone en SVG/CSS puro con notch, reloj en 08:02 AM, saludo personalizado a Carlos Medina, badge de sucursal Piantini, tarjeta de marcaje exitoso verde esmeralda (#28C76F), geocerca activa y mini-gráfico semanal de asistencia (98.4%). | `tests/qa-auth-redesign.test.tsx` > *"Criterio 1: PhoneMockup y Elementos Visuales Móviles"* | **OK** |
| **HU-03: Badge Institucional y Cumplimiento Legal Ley 16-92**<br>Bloque inferior en panel izquierdo con icono `ShieldCheck` en ámbar (#FF9F43), contenedor translúcido con `backdrop-blur` y leyenda explícita de apego al Código de Trabajo (Ley 16-92) y biometría facial cifrada. | `tests/qa-auth-redesign.test.tsx` > *"Criterio 2: AuthHeroPanel y Narrativa Institucional"* | **OK** |
| **HU-04: Cabecera y Pie de Autenticación con Touch Targets Ergonómicos**<br>`AuthHeader` con logotipo CheckIn y botón píldora alternador entre Iniciar Sesión y Registro con touch targets $\ge 44\text{ px}$. `AuthFooter` con copyright 2026, enlace a soporte y selector de huso horario oficial dominicano (GMT-4). | `tests/qa-auth-redesign.test.tsx` > *"Criterio 3: AuthHeader y AuthFooter con Accesibilidad y Enlaces"* | **OK** |
| **HU-05: Formulario de Inicio de Sesión Dual (Admin y Colaborador)**<br>`LoginForm` con selector de roles en cápsula pill (`role="tablist"` y soporte para navegación con flechas de teclado), inputs ergonómicos redondeados con iconos laterales, botón accesible para alternar visibilidad de contraseña (`aria-label`, `aria-pressed`), alertas con `aria-live="polite"` y botón CTA degradado (#7367F0 a #FF5E62). | `tests/qa-auth-redesign.test.tsx` > *"Criterio 5: LoginForm y RegisterForm con Atributos WCAG 2.1 AA"* | **OK** |
| **HU-06: Formulario de Registro de Empresa y Medidor de Robustez**<br>`RegisterForm` con campos para Administrador, Empresa, Correo y Contraseña; medidor visual reactivo de 4 segmentos para robustez de clave (Débil, Regular, Buena, Fuerte), confirmación de coincidencia con check esmeralda y checkbox mandatorio conforme a la Ley 172-13. | `tests/qa-auth-redesign.test.tsx` > *"RegisterForm renderiza campos de empresa, contraseña y consentimiento Ley 172-13"* | **OK** |
| **HU-07: Mitigación de Timing Attacks en Autenticación Backend**<br>Tanto `loginAdmin` como `loginEmployee` invocan la verificación scrypt contra una constante `DUMMY_HASH` cuando la entidad consultada no existe en la base de datos, neutralizando la enumeración de cuentas mediante análisis de latencia. | `tests/qa-auth-redesign.test.tsx` > *"Criterio 6: Mitigación de Timing Attacks en loginAdmin y loginEmployee"* | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

1. **Arquitectura de Layout y Proporciones (Payoneer Split-Screen)**:
   - Panel izquierdo hero: Fondo `#120E24` con degradado radial `from-[#241A4A] to-[#0A0815]`.
   - Aros orbitales SVG vectoriales integrados sin artefactos de renderizado.
   - Chasis exterior del smartphone `#14121E` con bisel `#2C283E` de 42px y sombra `shadow-[0_25px_50px_-12px_rgba(0,0,0,0.7)]`.
   - Tarjeta derecha de interacción: Fondo `bg-surface`, esquinas redondeadas `rounded-[32px]` y bordes sutiles acordes con el Design System de CheckIn.
2. **Iconografía y Componentes UI**:
   - Iconos consistentes de la librería `lucide-react` (`Mail`, `Lock`, `Building2`, `UserCheck`, `Eye`, `EyeOff`, `CheckCircle2`, `MapPin`, `TrendingUp`, `Clock`, `ShieldCheck`, `Globe`, `LifeBuoy`).
   - Botón CTA principal con degradado vibrante en píldora: `bg-gradient-to-r from-[#7367F0] via-[#8E54E9] to-[#FF5E62]` con micro-interacción hover y estado loading con `Spinner` accesible.
3. **5 Estados de Interfaz Verificados**:
   - **Carga (Loading)**: Indicador `Spinner` con `aria-busy="true"` y texto descriptivo en botón ("Entrando..." / "Creando empresa...").
   - **Vacío (Empty / Initial)**: Formularios limpios con placeholders accesibles y autocompletado semántico estándar.
   - **Error**: Alertas en contenedor accesible con tono de error y foco programático para lectores de pantalla (`aria-live="polite"`). Mensajes de validación de campo en rojo.
   - **Éxito (Success)**: Icono verde de coincidencia de contraseña y redirección inmediata tras generación de cookie de sesión `checkin_session`.
   - **Deshabilitado (Disabled)**: Botón de envío deshabilitado durante el pending state con cursor `not-allowed` y contraste adecuado.

---

## 4. Auditoría de Accesibilidad (WCAG 2.1 AA)

- **Touch Targets**:
  - Pestañas de rol (Admin / Colaborador): `min-h-11` (44px) de altura mínima.
  - Campos de entrada de texto e inputs de contraseña: `min-h-11` (44px) con radio `rounded-2xl`.
  - Botón toggle de visibilidad de contraseña: Botón interactivo de `min-h-11 min-w-11` (44x44px) accesible por teclado.
  - Enlaces de cabecera y pie: Envoltorios con `min-h-11` e indicadores de foco visibles (`focus-visible:ring-2 focus-visible:ring-brand`).
- **Contraste de Color**:
  - Textos de contenido contra fondo blanco: Ratio $\ge 4.5:1$.
  - Textos del panel hero contra fondo oscuro: Ratio $> 7.0:1$ (AAA).
  - Badge legal y chip de geocerca: Legibilidad auditada sobre sus respectivos contenedores translúcidos.
- **Semántica y Teclado**:
  - `role="tablist"` con soporte para desplazamiento mediante teclas de flechas (ArrowLeft / ArrowRight) y foco programático.
  - Atributos `aria-selected` y `aria-controls` en cada pestaña.
  - Toggle de contraseña con `aria-pressed` y `aria-label` descriptivo dinámico ("Mostrar contraseña" / "Ocultar contraseña").
  - Anunciador de estado de robustez con `aria-live="polite"`.

---

## 5. Bugs y Regresiones Encontradas

- **Bugs Críticos**: 0
- **Bugs Mayores**: 0
- **Bugs Menores**: 0
- **Regresiones**: 0 (Las 1,540 pruebas unitarias y de integración pasaron al 100%).

---

## 6. Veredicto Final

# APROBADO

La implementación cumple a cabalidad con la arquitectura Split-Screen especificada en el **ADR 017**, las directrices visuales del **Design System**, los estándares de seguridad contra timing attacks y las pautas de accesibilidad **WCAG 2.1 AA**.

**Listo para Code Review y Merge.**
