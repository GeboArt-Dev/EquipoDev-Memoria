# Override de pantalla: Configuración de Empresa (`/admin/configuracion`)

> Proyecto: CheckIn · Pantalla: `/admin/configuracion` (Ajustes societarios, asistencia, nómina, privacidad y usuarios administrativos).  
> Las reglas de este archivo mandan sobre `design-system/checkin/MASTER.md` **solo** en lo que se detalla aquí. Todo lo demás: MASTER.  
> **No introduce tokens nuevos ni pares de color nuevos.** Se mantiene el estilo Minimalism & Swiss Style / Modern Corporate Utility, diales: variance 3 (sobrio), motion 2 (sutil), density 8 en panel administrativo.  
> Tipografía: Hanken Grotesk (`--font-sans`), `tabular-nums` obligatorio en RNC, teléfonos, fechas, tolerancias y contraseñas numéricas.

---

## 1. Layout y Navegación

- **Integración con el Shell Administrativo:**
  - En pantallas grandes (`≥ 1024 px`): Integrado en el layout de administración con sidebar fija de 240 px y topbar de 64 px. Área de trabajo útil de ~976 px (`px-8 py-6 max-w-6xl`).
  - En dispositivos móviles (`< 1024 px`): Topbar compacta de 56 px y barra inferior fija (`bottom-nav`). El contenido compensa el área inferior mediante `pb-[calc(4.5rem+env(safe-area-inset-bottom))]`.
- **Barra de Pestañas Accesible (`TabNav`):**
  - **En móvil (`< 640 px`):** Contenedor flex horizontal con desplazamiento suave sin scrollbar visible (`flex flex-nowrap overflow-x-auto gap-2 pb-2 no-scrollbar`). Botones de pestaña con altura mínima táctil de 44 px, padding `px-4 py-2.5`, y `rounded-md`. La pestaña activa destaca con `bg-brand-soft text-brand font-semibold`.
  - **En escritorio (`≥ 640 px`):** Fila horizontal limpia con borde inferior continuo `border-b border-border gap-6`. Cada pestaña es un botón sin fondo con padding inferior `pb-3`, texto `text-sm font-medium`, y la activa presenta un borde inferior sólido de 2 px en color `--brand` (`border-b-2 border-brand text-brand font-semibold`).
  - **Semántica y Teclado:** Estructura gobernada por `role="tablist"` con `aria-label="Secciones de configuración"`. Cada pestaña tiene `role="tab"`, `aria-selected="true|false"` y `aria-controls="panel-[id]"`. Soporte de flechas `←` y `→` para conmutar foco entre tabs, y `Tab` para ingresar al panel activo (`role="tabpanel"`).

---

## 2. Componentes Propios de la Pantalla (Guía para Frontend)

| Pieza | Regla Visual y Contrato de Diseño |
|---|---|
| **Pestaña de Navegación (`TabItem`)** | Botón interactivo accesible (`role="tab"`). Altura mínima: 44 px en móvil, 40 px en escritorio. Texto en `text-sm font-medium text-muted hover:text-fg transition-colors`. Estado activo: `text-brand font-semibold` con borde inferior de 2 px `--brand` (escritorio) o cápsula `bg-brand-soft` (móvil). |
| **Campo RNC con Validador en Vivo** | Contenedor `Field`: Input con `tabular-nums` y formato dominicano de 9 u 11 dígitos. Debajo del campo se renderiza una línea de validación dinámica: si es válido, `Badge` compacto con tono `success` (`"RNC válido · Persona Jurídica (DGII)"` o `"RNC válido · Persona Física (Cédula)"`); si es inválido, mensaje en `text-xs text-error font-medium` con `role="alert"`. |
| **Control Dual de Tolerancia** | Fila integrada con control táctil continuo (`input type="range"` accesible de 0 a 60 min) y un campo numérico compacto `Input type="number"` (`w-20 text-center font-bold tabular-nums`). Ambos controles están bidireccionalmente sincronizados. Micro-copia contextual en `text-xs text-muted`. |
| **Selector Segmentado de Redondeo** | Grupo de botones tipo segmented control (`role="radiogroup"`): Opciones rígidas permitidas (`0 min`, `1 min`, `5 min`, `10 min`, `15 min`). Cada opción tiene `role="radio"`, `aria-checked="true|false"`, altura mínima de 44 px en móvil y 36 px en escritorio. Opción seleccionada: `bg-brand text-brand-contrast font-semibold shadow-sm`. Opciones inactivas: `bg-surface-muted text-muted hover:text-fg`. |
| **Switch Accesible de Geocerca** | Componente toggle (`role="switch"`, `aria-checked="true|false"`): Marco táctil de 48 × 48 px. Píldora exterior de 44 × 24 px (`bg-border` inactivo / `bg-brand` activo) con transición suave (150 ms) y botón interior circular blanco de 20 × 20 px (`rounded-full shadow-sm`). Acompañado de etiqueta visible interactiva y micro-copia explicativa legal. |
| **Tarjetas de Esquema ISR DGII** | Contenedor de 2 columnas (`grid grid-cols-1 md:grid-cols-2 gap-4`). Cada tarjeta es un botón seleccionable (`role="radio"`): borde `border-border` en reposo, `border-2 border-brand bg-brand-soft/20` cuando está seleccionado. Incluye título destacado, badge de recomendación ("Recomendado DGII" en Opción A) y párrafo explicativo del impacto quincenal vs mensual. |
| **Editor de Consentimiento Ley 172-13** | Campo `textarea` (`border-input bg-surface rounded-md p-3 text-sm min-h-[120px]`). En la esquina inferior derecha incluye contador en tiempo real: `text-xs tabular-nums text-muted font-medium` (`"340 / 20 mín. caracteres"`). Si la longitud es < 20 caracteres, el texto del contador cambia a tono `error` (`text-error`). |
| **Fila de Usuario (Tabla ≥ 640 px)** | Fila de tabla con altura de 56 px; alineación vertical centrada. Columna 1: Avatar circular con iniciales + correo electrónico principal (`font-medium`). Columna 2: Rol con badge semántico. Columna 3: Sucursal o texto neutral `"Todas"`. Columna 4: Estado activo/inactivo. Columna 5: Botones de acción compactos (`Editar`, `Clave`, `Desactivar`). |
| **Tarjeta de Usuario (< 640 px)** | Tarjeta compacta `rounded-lg border border-border bg-surface p-4 shadow-card space-y-3`. Fila superior con avatar, correo y badge de rol a la derecha. Centro con sucursal y estado. Fila inferior con botones de acción táctiles de 44 px de alto (`Button secondary`). |
| **Medidor de Fortaleza de Contraseña** | Barra segmentada de 4 bloques horizontales (`grid grid-cols-4 gap-1.5 h-1.5 mt-2`): Débil (`bg-error`), Regular (`bg-warning`), Buena (`bg-info`), Muy Segura (`bg-success`). Acompañado de checklist en `text-xs`: `[✓] 8+ caracteres`, `[✓] Mayúscula`, `[✓] Número`. |
| **Badge de Roles Administrativos** | Píldora `rounded-full text-xs font-semibold px-2.5 py-0.5`: `SUPER_ADMIN` (`bg-brand-soft text-brand`), `ADMIN` (`info`: `#E8F1FB` / `#1F5FA8`), `HR` (`success`: `#E6F4EA` / `#146C3A`), `SUPERVISOR` (`warning`: `#FDF1DC` / `#8A4B00`). |
| **Banner de Modo Solo Lectura (RRHH)** | `Alert` de tono `neutral`: Borde `border-border`, fondo `bg-surface-muted`, ícono `Lock`. Texto explicativo: *"Modo de solo lectura: Solo los usuarios con rol Administrador pueden modificar datos societarios y políticas de privacidad."* |
| **Feedback de Guardado Inline** | Región viva con `role="status"` y `aria-live="polite"` junto a los botones de guardado. Muestra ícono `CheckCircle2` en verde `text-success` y texto `"Guardado a las [HH:MM]"` en `text-xs text-muted`. Se oculta sutilmente tras una nueva modificación. |

---

## 3. Diálogos y Modales

Implementación sobre el componente `Dialog` nativo (`<dialog>` con invocación mediante `showModal()`):
- **≥ 640 px:** Centrado en pantalla, ancho máximo de 480 px (D1 y D2) o 440 px (D3), `rounded-lg`, sombra `shadow-card` en claro y borde `border-border` en oscuro.
- **< 640 px:** Hoja inferior automática a ancho completo (`bottom-sheet`), anclada al fondo de la pantalla, `rounded-t-xl`, `max-h-[85dvh]`, con relleno inferior de seguridad `pb-[calc(1rem+env(safe-area-inset-bottom))]`.
- **Foco y Escape:** Foco atrapado nativamente dentro del modal, cierre inmediato con tecla `Escape` o clic sobre el backdrop semitransparente (`backdrop:bg-black/50`). Retorno automático de foco al elemento disparador.

---

## 4. Tokens Utilizados (Todos Existentes en MASTER)

- **Fondos:** `bg-bg`, `bg-surface`, `bg-surface-muted`, `bg-brand-soft`.
- **Textos:** `text-fg`, `text-muted`, `text-brand`, `text-brand-contrast`, `text-error`, `text-success`.
- **Bordes e interactivos:** `border-border`, `border-input`, `border-error`, `outline-ring`.
- **Tonos semánticos (Texto / Fondo):**
  - `success`: `#146C3A` / `#E6F4EA` (claro), `#6EDB95` / `#10301D` (oscuro).
  - `warning`: `#8A4B00` / `#FDF1DC` (claro), `#F5B84A` / `#3A2A0C` (oscuro).
  - `error`: `#B42318` / `#FDECEA` (claro), `#FF8A80` / `#3D1715` (oscuro).
  - `info`: `#1F5FA8` / `#E8F1FB` (claro), `#7CB8FF` / `#0F2740` (oscuro).
  - `neutral`: `--muted` / `--surface-muted`.

---

## 5. Pares de Color para `contrast.test.ts`

| Par de Color | Fondo | Texto / Borde | Ratio Claro | Ratio Oscuro | Mínimo WCAG |
|---|---|---|:---:|:---:|:---:|
| Texto de Campo en Formulario | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `text-fg` (`#16181D` / `#ECEDF2`) | > 15:1 | > 12:1 | 4.5:1 |
| Micro-copia explicativa | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `text-muted` (`#5B6070` / `#A3A8B8`) | ≈ 5.5:1 | ≈ 6.5:1 | 4.5:1 |
| Pestaña Activa Móvil | `bg-brand-soft` (`#EDEBFB` / `#262145`) | `text-brand` (`#4C3BCF` / `#9D8FFF`) | ≈ 7.0:1 | ≈ 5.6:1 | 4.5:1 |
| Borde de Campo Interactivo | `bg-surface` | `border-input` (`#7D8294` / `#6B7085`) | ≥ 3.0:1 | ≥ 3.0:1 | 3.0:1 |
| Badge Rol SUPER_ADMIN | `bg-brand-soft` (`#EDEBFB` / `#262145`) | `text-brand` (`#4C3BCF` / `#9D8FFF`) | ≈ 7.0:1 | ≈ 5.6:1 | 4.5:1 |
| Badge Rol ADMIN | `bg-info-bg` (`#E8F1FB` / `#0F2740`) | `text-info` (`#1F5FA8` / `#7CB8FF`) | > 6.0:1 | > 6.5:1 | 4.5:1 |
| Badge Rol HR | `bg-success-bg` (`#E6F4EA` / `#10301D`) | `text-success` (`#146C3A` / `#6EDB95`) | > 6.0:1 | > 7.0:1 | 4.5:1 |
| Badge Rol SUPERVISOR | `bg-warning-bg` (`#FDF1DC` / `#3A2A0C`) | `text-warning` (`#8A4B00` / `#F5B84A`) | > 5.0:1 | > 6.0:1 | 4.5:1 |
| Segmento Seleccionado Redondeo | `bg-brand` (`#4C3BCF` / `#9D8FFF`) | `text-brand-contrast` (`#FFFFFF` / `#101218`) | > 8.0:1 | > 9.0:1 | 4.5:1 |
| Mensaje Error Inline RNC | `bg-surface` (`#FFFFFF` / `#1A1D26`) | `text-error` (`#B42318` / `#FF8A80`) | > 5.5:1 | > 6.0:1 | 4.5:1 |

Todos los pares cumplen estrictamente WCAG 2.1 AA sin excepciones ni dependencias de librerías externas.
