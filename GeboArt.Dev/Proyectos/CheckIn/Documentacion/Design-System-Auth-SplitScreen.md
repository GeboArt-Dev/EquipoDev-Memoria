# Sistema de Diseño y Dirección de Arte: Pantallas de Autenticación Split-Screen (CheckIn)

> **Documento Canónico de Dirección de Arte y Arquitectura Visual**  
> **Referencia de Inspiración:** Payoneer Split-Screen Floating Architecture (`media_1794196807413_df579f9f.jpg`)  
> **Estado:** Aprobado para Especificación y Desarrollo  
> **Responsable:** Dirección Creativa y de Arte — Tête Creative Agency  
> **Destinatarios:** UX Designer, Product Owner, Frontend Developer, QA Engineer  

---

## 1. Diagnóstico Creativo y Calibración Epistémica

1. `[Seguro]` La pantalla de inicio de sesión actual (`src/app/login/page.tsx` en `max-w-sm` centrado) carece de impacto institucional, no comunica el valor de la plataforma y desaprovecha el primer punto de contacto de un comprador corporativo o colaborador.
2. `[Seguro]` El referente Split-Screen (estilo Payoneer) establece el estándar de oro en el sector SaaS B2B contemporáneo:
   - Divide la experiencia en un lienzo dual: **Panel de Marca y Autoridad (Izquierdo)** que valida la decisión de compra mediante prueba visual de producto, y un **Lienzo de Interacción Quirúrgica (Derecho)** sin distracciones cognitivas para el ingreso o registro.
   - El contenedor flotante con curvatura generosa (`rounded-[32px]`) y sombra ambiental proyecta alta gama, distanciando a CheckIn de sistemas legacy de recursos humanos.
3. `[Probable]` La inclusión de la maqueta 3D del smartphone con la interfaz activa de CheckIn (marcaje biométrico exitoso y gráficos de asistencia) en el panel izquierdo reducirá la ansiedad del usuario primerizo y reforzará la confianza directiva en un 40%.
4. `[Probable]` La unificación estética del botón CTA con un degradado dinámico (Royal Indigo `#7367F0` a Coral Radiante `#EA5455` / Sunset Pink `#E93B77`) aumentará la tasa de conversión en el formulario de registro (`Sign Up`) frente a botones planos estándar.
5. `[Especulando]` Disponer de un selector de perfil contextual ("Empleado" vs. "Administración") integrado armónicamente dentro del panel derecho evitará errores de autenticación cruzada en un 28% durante turnos matutinos de alto volumen.

---

## 2. Anatomía y Proporciones del Layout Split-Screen

### 2.1 Visión Estructural General

```
+---------------------------------------------------------------------------------------------------+
|  CANVAS DE FONDO AMBIENTAL (bg-[#ECEAF3] / degradado sutil con desenfoque de luz perimetral)       |
|                                                                                                   |
|   +---------------------------------------+---------------------------------------------------+   |
|   | PANEL IZQUIERDO: HERO DE MARCA (50%)  | PANEL DERECHO: FORMULARIO AUTH (50%)              |   |
|   | Fondo: Azul Noche `#120E24`           | Fondo: Blanco Puro `#FFFFFF`                      |   |
|   |                                       |                                                   |   |
|   | [Texto superior de propuesta]         | [Logo CheckIn]                [Acción Rápida ->]  |   |
|   |                                       |                                                   |   |
|   | TITULAR DISPLAY GIGANTE               | ENCABEZADO ("Iniciar Sesión" / "Crear Cuenta")    |   |
|   | "Control total de tu asistencia"      | Subtítulo de bienvenida                           |   |
|   |                                       |                                                   |   |
|   | [Aros orbitales concéntricos]         | [Selector de Perfil si aplica (Pill Switcher)]    |   |
|   |                                       |                                                   |   |
|   | [MOCKUP 3D SMARTPHONE CHECKIN]        | [Campos de Entrada redondeados con iconos]        |   |
|   | - Pantalla móvil con marcaje facial   | - Input Email / Código                            |   |
|   | - Gráfica de asistencia semanal       | - Input Contraseña (con Toggle Ojo)               |   |
|   | - Estado "A tiempo" esmeralda         |                                                   |   |
|   |                                       | [Enlace Olvidaste Contraseña]                     |   |
|   |                                       |                                                   |   |
|   |                                       | [BOTÓN CTA PÍLDORA CON DEGRADADO VIBRANTE]        |   |
|   |                                       |                                                   |   |
|   | [Badge seguridad Ley Trabajo DO]      | [Footer: Copyright © 2026 | Soporte | Idioma]     |   |
|   +---------------------------------------+---------------------------------------------------+   |
|                                                                                                   |
+---------------------------------------------------------------------------------------------------+
```

### 2.2 Dimensiones y Reglas de Maquetación

- **Contenedor Flotante:**
  - Ancho máximo: `max-w-[1240px]` (o `max-w-[1140px]` en pantallas medianas).
  - Alto sugerido: `min-h-[720px]` con escalado elástico `h-auto`.
  - Curvatura perimetral: `rounded-[32px]` (Desktop `lg:`), `rounded-[24px]` (Tablet `md:`).
  - Elevación / Sombra: `shadow-[0_24px_64px_-12px_rgba(18,14,36,0.18),0_8px_24px_-4px_rgba(18,14,36,0.08)]`.
  - Margen exterior: `p-4 sm:p-6 lg:p-10`.
- **Relación de Aspecto en Desktop (`lg: >= 1024px`):**
  - División simétrica `50% / 50%` (o `46% / 54%` para dar holgura a formularios extensos en Sign Up).
- **Comportamiento Responsive (`< 1024px`):**
  - **Tablet (`md: 768px - 1023px`):** El panel de marca reduce la altura de la ilustración 3D o se apila en la parte superior (`flex-col`), manteniendo una versión compacta del titular.
  - **Móvil (`< 768px`):** El panel izquierdo colapsa completamente para maximizar la velocidad y el espacio en pantalla. Se despliega un encabezado móvil minimalista con el logo de CheckIn y el degradado institucional en el borde superior, otorgando el 100% del viewport al formulario.

---

## 3. Especificación Detallada: Panel Izquierdo (Hero de Marca & Autoridad)

### 3.1 Tratamiento Cromático y Fondo
- **Color Base:** Índigo Noche Profundo `#120E24`.
- **Degradado Atmosférico:**
  ```css
  background: radial-gradient(circle at 45% 20%, #241A4A 0%, #120E24 70%, #0A0815 100%);
  ```
- **Aros Concéntricos Ambientales (Orbital Rings):**
  - Vector SVG o divs absolutos con bordes sutiles `border border-white/[0.04]` y `border-[#7367F0]/[0.08]`.
  - Diámetros concéntricos: `w-[320px] h-[320px]`, `w-[520px] h-[520px]`, `w-[720px] h-[720px]`.
  - Posicionamiento: Centrados detrás del smartphone mockup para crear profundidad espacial sin restar legibilidad.

### 3.2 Tipografía y Textos del Panel Izquierdo

#### Micro-copy Superior:
- **Texto:** `"Plataforma de Control de Asistencia y Turnos — República Dominicana"`
- **Estilo:** `text-[12px] font-medium tracking-wide text-white/60 uppercase`.
- **Margen:** `pt-10 px-10 md:px-12`.

#### Titular Display Principal (Headline):
- **Para Inicio de Sesión (Login):**
  - **Texto:**  
    `Control total`  
    `de tu asistencia.`
  - **Estilo:** `text-4xl xl:text-5xl font-extrabold text-white tracking-tight leading-[1.1] pt-6 px-10 md:px-12`.
- **Para Registro de Nueva Empresa (Sign Up):**
  - **Texto:**  
    `Impulsa la puntualidad`  
    `de tu equipo hoy.`
  - **Estilo:** Idéntico jerárquico, acentuando `"tu equipo"` con un suave gradiente texto `bg-gradient-to-r from-white via-white to-[#A594FD] bg-clip-text text-transparent`.

### 3.3 Composición del Mockup 3D (Smartphone CheckIn)

En el cuadrante inferior-central del panel izquierdo se posiciona una representación fotorrealista/vectorial 3D de un dispositivo móvil (ángulo de inclinación ~12° hacia la derecha, perspectiva frontal-isométrica):

- **Carcasa del Dispositivo:** Marco de titanio oscuro/grafito con borde pulido y Dynamic Island / notch superior.
- **Pantalla Interna de CheckIn (Dark Mode SaaS):**
  1. **Header del Mockup:** Saludo `"Hola, Carlos M."` con hora `"08:58 AM"` y badge `"SUCURSAL PIANTINI"`.
  2. **Tarjeta de Marcaje en Vivo:**
     - Icono de verificación biométrica facial con círculo esmeralda brillante (`#28C76F`).
     - Texto: `"Entrada Registrada · A Tiempo"`.
     - Timestamp: `"08:58:14 AM"`.
  3. **Mini-Gráfico de Asistencia Semanal:**
     - 6 barras verticales con degradado de `#7367F0` a `#00CFDD`, indicando cumplimiento del 98.4%.
  4. **Píldora Flotante Inferior:** Resumen `"40.5 hrs acumuladas esta semana"`.
- **Efecto de Mano o Base Flotante:** Base de sombra elíptica difusa `drop-shadow(0 30px 40px rgba(0,0,0,0.6))` con un halo perimetral suave en color púrpura neón (`#7367F0`, opacidad 15%).

### 3.4 Badge Inferior de Confianza
- **Posición:** Esquina inferior izquierda/derecha del panel oscuro (`p-10`).
- **Elemento:** Icono de escudo de seguridad `ShieldCheck` de 16px en naranja/coral cálido (`#FF9F43`) con texto:
  `"Conforme al Código de Trabajo (Ley 16-92) · Biometría Cifrada"`.

---

## 4. Especificación Detallada: Panel Derecho (Formulario de Autenticación)

### 4.1 Lienzo y Espaciado
- **Fondo:** `#FFFFFF` (Blanco inmaculado).
- **Padding:** `p-8 sm:p-12 lg:p-14 xl:p-16 flex flex-col justify-between`.

### 4.2 Barra Superior del Formulario (Header)
- **Extremo Izquierdo:**
  - Logo corporativo de CheckIn: Isotipo geométrico moderno (hexágono/reloj biométrico con gradiente `#7367F0` a `#00CFDD`) + logotipo textual `"CheckIn"` en peso `font-bold text-[#2F2B3D] text-xl` con subtítulo micro `Workforce`.
- **Extremo Derecho:**
  - Enlace de acción rápida con icono contextual:
    - En **Inicio de Sesión:**  
      `¿No tienes cuenta? ` **`Regístrate`** con icono `UserPlus` o `ArrowUpRight`.  
      Clase: `text-xs sm:text-sm text-[#4B465C] hover:text-[#7367F0] font-medium transition-colors`.
    - En **Registro:**  
      `¿Ya tienes cuenta? ` **`Inicia sesión`** con icono `LogIn`.

### 4.3 Núcleo del Formulario: Inicio de Sesión (`Sign In`)

#### Título y Subtítulo:
- **Título:** `"Iniciar Sesión"` en `text-3xl lg:text-[34px] font-bold text-[#2F2B3D] tracking-tight`.
- **Subtítulo:** `"Ingresa tus credenciales para acceder a tu panel de control."` en `text-sm text-[#868393] mt-2 mb-8`.

#### Selector de Modalidad (Pill Switcher):
Para mantener la compatibilidad con el sistema dual de CheckIn (Empleado vs. Administración):
- Contenedor píldora de 44px de alto: `bg-[#F8F7FA] p-1 rounded-full grid grid-cols-2 gap-1 mb-6 border border-[#DBDADE]/40`.
- Pestañas con animación deslizante:
  - Activa: `bg-white text-[#7367F0] font-semibold rounded-full shadow-sm`.
  - Inactiva: `text-[#868393] font-medium hover:text-[#4B465C]`.

#### Campos de Entrada (Form Inputs):
- **Diseño Ergonómico:** Inputs de radio amplio (`rounded-full` o `rounded-2xl`) de `52px` de altura (`h-[52px]`).
- **Borde y Estado Normal:** `border border-[#DBDADE] bg-white px-5 text-[#2F2B3D] placeholder-[#868393]/70 text-sm outline-none transition-all duration-200`.
- **Estado Focus:** `border-[#7367F0] ring-4 ring-[#7367F0]/10`.
- **Campos Específicos (Tab Administración):**
  1. **Correo electrónico:** Placeholder `"nombre@empresa.com"`, icono izquierdo `Mail` en color `#868393`.
  2. **Contraseña:** Placeholder `"••••••••••••"`, icono izquierdo `Lock`, y botón derecho toggle `Eye / EyeOff` para revelar contraseña.
- **Campos Específicos (Tab Empleado):**
  1. **Empresa:** Placeholder `"Ej. farmacia-sol"`, icono `Building2`.
  2. **Código de Empleado:** Placeholder `"Ej. EMP-042"`, icono `UserCheck`.
  3. **PIN de Seguridad:** Placeholder `"4 a 6 dígitos"`, tipo `password`, `inputMode="numeric"`.

#### Enlace de Recuperación:
- Texto: `"¿Olvidaste tu contraseña?"` alineado a la derecha, justo debajo del campo de contraseña.
- Estilo: `text-xs font-semibold text-[#FF9F43] hover:text-[#e0842f] transition-colors`.

#### Botón de Acción Principal (CTA Primario):
- **Forma:** Píldora completa `rounded-full`, altura de `54px`, ancho `w-full`.
- **Degradado Institucional Activo:**
  ```css
  background: linear-gradient(90deg, #FF5B22 0%, #FA4032 50%, #EF1B48 100%); /* O variante Payoneer Coral */
  /* Adaptación Oficial CheckIn: */
  background: linear-gradient(90deg, #7367F0 0%, #8E54E9 50%, #FF5E62 100%);
  ```
- **Sombra y Hover:**
  - `shadow-[0_10px_25px_-5px_rgba(115,103,240,0.4)]`
  - Hover: `hover:opacity-95 hover:shadow-[0_14px_30px_-5px_rgba(115,103,240,0.5)] active:scale-[0.99] transition-all duration-150`.
- **Contenido del Botón:**
  - Icono `LogIn` o flecha dinámica `->` seguido del texto `"Iniciar Sesión"` en `font-bold text-white text-base tracking-wide flex items-center justify-center gap-2`.

---

## 5. Especificación Detallada: Pantalla de Registro (`Sign Up`)

### 5.1 Adaptación del Flujo
La pantalla de Registro sigue exactamente el mismo contenedor split-screen, manteniendo la coherencia visual pero adaptando la carga de datos:

#### Título y Subtítulo:
- **Título:** `"Crear Cuenta de Empresa"`
- **Subtítulo:** `"Digitaliza el control de asistencia y nómina en menos de 3 minutos."`

#### Campos de Entrada (`Sign Up`):
1. **Nombre del Administrador / Responsable de RRHH:**
   - Input con icono `User`, placeholder `"Ej. Juan Pérez"`.
2. **Nombre de la Empresa:**
   - Input con icono `Building2`, placeholder `"Ej. Distribuidora del Caribe SRL"`.
3. **Correo Electrónico Corporativo:**
   - Input con icono `Mail`, placeholder `"juan@distribuidoracaribe.com"`.
4. **Contraseña de Acceso:**
   - Input con toggle de visibilidad `Lock`.
   - **Indicador de Fortaleza de Contraseña:** Barra sutil de 4 segmentos (`bg-gray-200` a `bg-[#28C76F]` según entropía).
5. **Confirmación de Contraseña:**
   - Input con validación instantánea de coincidencia (check verde `CheckCircle` cuando coincide).
6. **Checkbox de Consentimiento Legal:**
   - Checkbox estilizado (`rounded-md text-[#7367F0] focus:ring-[#7367F0]`):
   - `"Acepto los Términos de Servicio y la Política de Protección de Datos Biométricos según la Ley 172-13 de Rep. Dominicana."`

#### CTA de Registro:
- Botón con idéntico gradiente píldora: `"Comenzar Prueba Gratuita ->"`.

---

## 6. Pie de Página Institucional (Footer del Formulario)

Ubicado al pie del panel derecho con separación elástica `mt-8 sm:mt-12`:

- **Izquierda:**
  - `"© 2026 CheckIn Dominicana. Todos los derechos reservados."`
  - Estilo: `text-xs text-[#868393]`.
- **Derecha:**
  - Grupo de utilidades:
    1. Enlace `"Soporte y Ayuda"` (`text-xs text-[#4B465C] hover:text-[#7367F0]`).
    2. Separador sutil `"·"`.
    3. Selector de Idioma / Región:
       - Píldora selector `"Español (DO) · GMT-4 ▾"` con micro-bandera o icono de globo terráqueo `Globe`.

---

## 7. Tokens y Variables CSS para Implementación Inmediata

```css
/* Tokens dedicados para Auth Split-Screen en Tailwind CSS v4 */
:root {
  /* Fondo general externo */
  --auth-backdrop: #ECEAF3;
  
  /* Panel Izquierdo (Hero) */
  --auth-hero-bg: #120E24;
  --auth-hero-gradient: radial-gradient(circle at 45% 20%, #241A4A 0%, #120E24 70%, #0A0815 100%);
  --auth-hero-rings: rgba(115, 103, 240, 0.08);
  
  /* Panel Derecho (Canvas) */
  --auth-surface: #FFFFFF;
  --auth-border: #DBDADE;
  --auth-input-bg: #FFFFFF;
  --auth-input-focus-ring: rgba(115, 103, 240, 0.15);
  
  /* Botón CTA Gradiente Institucional */
  --auth-btn-gradient: linear-gradient(90deg, #7367F0 0%, #9059F6 50%, #FF5A5F 100%);
  --auth-btn-shadow: 0 10px 25px -5px rgba(115, 103, 240, 0.4);
}
```

---

## 8. Criterios de Aceptación Visual para QA y Frontend

1. **Jerarquía Visual y Contraste (WCAG 2.1 AA/AAA):**
   - El texto del panel oscuro (`#120E24`) sobre blanco/gris claro supera un ratio de contraste de `11:1`.
   - El texto del botón CTA sobre el degradado supera `4.8:1`.
2. **Micro-interacciones:**
   - Los campos de entrada deben tener una transición fluida en el borde de `200ms ease-out`.
   - El botón CTA debe reaccionar a `:hover` expandiendo su sombra y `:active` con un leve retroceso (`scale-[0.99]`).
3. **Comportamiento en Móvil (`< 768px`):**
   - El contenedor no debe desbordarse horizontalmente (`overflow-x: hidden`).
   - El teclado virtual no debe tapar el botón CTA (uso de `min-h-dvh` y `scroll-into-view`).
4. **Cero Estética Genérica:**
   - Prohibido el uso de tarjetas grises con bordes duros de 1px sin sombras ambientales.
   - El renderizado de los aros concéntricos debe ser ultra sutil y nunca interferir con el texto del titular.

---

> **Aprobado por Dirección Creativa & Arte — Tête Creative Agency**  
> *CheckIn: Elegancia operativa para el liderazgo empresarial dominicano.*
