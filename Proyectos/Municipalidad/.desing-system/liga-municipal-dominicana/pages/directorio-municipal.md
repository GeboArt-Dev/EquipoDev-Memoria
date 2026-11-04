# Directorio Municipal Page Overrides

> **PROJECT:** Liga Municipal Dominicana (LMD)
> **Page Type:** Home Section / Interactive Directory & SIG
> ⚠️ **IMPORTANT:** Rules in this file **override** `design-system/liga-municipal-dominicana/MASTER.md`.
> Only deviations and specific component implementations for the Municipal Directory are documented here.

---

## Page-Specific Rules

### Layout & Container
- **Contexto:** Columna izquierda (5 de 12 columnas en desktop, 100% de ancho en móvil y tablet) dentro de `section-directory-sig.php`.
- **Fondo:** `#003660` (Azul marino de gobierno) con esquina redondeada `rounded-2xl` (16px).
- **Z-Index:** El popover flotante de sugerencias utiliza `z-index: 50` para proyectarse por encima de las decoraciones de fondo y sin recortarse por el contenedor de la tarjeta.

### Componentes Específicos del Buscador

#### 1. Dropdown de Provincias
- `select` estilizado con `min-height: 44px`, fondo blanco `#FFFFFF`, texto `#111C2C`, radio de `12px`.
- Flecha desplegable con icono `expand_more` no interactivo posicionado absolutamente a la derecha (`pointer-events-none`).
- Primera opción fija: `value=""` ("Todas las provincias (31 + D.N.)").

#### 2. Campo de Búsqueda y Combobox
- Contenedor con `position: relative`.
- `input[type="search"]` con `min-height: 44px`, padding `10px 14px`, radio `12px`.
- Atributos WAI-ARIA Combobox 1.2:
  - `role="combobox"`
  - `aria-autocomplete="list"`
  - `aria-expanded="false"` (se conmuta a `"true"` cuando hay sugerencias visibles)
  - `aria-controls="lmd-directory-listbox"`
  - `aria-activedescendant=""` (apunta al id de la opción seleccionada con teclado)

#### 3. Botón de Búsqueda Primario
- Botón `#BB001E` con icono `search` y texto "Buscar".
- En móvil: botón de ancho completo (100%) bajo el input para maximizar el área táctil (`min-height: 44px`).
- En desktop (≥ 640px / sm): botón alineado a la derecha en la misma fila del input con ancho shrink (`shrink-0 py-3 px-5`).

#### 4. Lista Desplegable de Coincidencias (`#lmd-directory-listbox`)
- `position: absolute; top: 100%; left: 0; right: 0; margin-top: 4px;`
- Fondo `#FFFFFF`, borde `1px solid #CBD5E1`, sombra `0 12px 28px rgba(0, 25, 56, 0.22)`.
- Radio `12px`, `max-height: 280px`, `overflow-y: auto`, `z-index: 50`.
- Cada sugerencia (`role="option"`):
  - Altura mínima `44px`, padding `10px 14px`.
  - Línea superior: Nombre oficial en negrita (`#111C2C`, 14px) + Badge ("Ayuntamiento" en azul `#002D5D` o "Junta D.M." en gris-azul `#334155`).
  - Línea inferior: Ubicación territorial (`#43474F`, 12px) con icono de pin de mapa o texto explicativo (ej. "Municipio San Cristóbal • Prov. San Cristóbal").
  - Hover: fondo `#F4F6F9`.
  - Foco por teclado (`aria-selected="true"`): fondo `#F0F3FF`, borde izquierdo `3px solid #002D5D`.

#### 5. Estados Visuales en el Contenedor de Sugerencias
- **Carga:** Spinner circular SVG de 20px en color `#002D5D` con texto "Consultando directorio oficial...".
- **Sin coincidencias:** Icono informativo + texto empático "No encontramos ayuntamientos ni juntas para '[término]'" + sugerencia "Prueba seleccionando 'Todas las provincias' o revisa la ortografía".
- **Error / Offline:** Alerta con borde lateral rojo `#BA1A1A`, texto "No se pudo conectar con el catálogo oficial" + botón táctil de "Reintentar" y enlace de contingencia a `https://municipalidadentusmanos.gob.do`.
- **Datos Cacheados:** Badge en la parte superior del listado: "Mostrando datos guardados previamente • No se pudo conectar al servidor oficial".

#### 6. Ficha Oficial
- Enlace exterior a la ficha oficial validada con icono `open_in_new`.
- Si la entidad carece de enlace directo: badge "Ficha no disponible en portal externo" y enlace general al portal oficial.
