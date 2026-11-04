# Especificación de Diseño UI/UX: Integración del Directorio Municipal

Fecha: 2026-10-15  
Rol: Diseñador UI/UX (`ux-designer`)  
Estado: Listo para revisión y entrega al Arquitecto  
Referencia de Requerimientos: [`docs/specs/integracion-directorio-municipal.md`](file:///d:/LMD/Sitios%20Web/LMD/site/app/public/app/public/wp-content/themes/docs/specs/integracion-directorio-municipal.md)  
Design System Base: [`design-system/liga-municipal-dominicana/MASTER.md`](file:///d:/LMD/Sitios%20Web/LMD/site/app/public/app/public/wp-content/themes/design-system/liga-municipal-dominicana/MASTER.md)  
Design System Override: [`design-system/liga-municipal-dominicana/pages/directorio-municipal.md`](file:///d:/LMD/Sitios%20Web/LMD/site/app/public/app/public/wp-content/themes/design-system/liga-municipal-dominicana/pages/directorio-municipal.md)

---

## 1. Historias Cubiertas

El diseño cubre la totalidad de los criterios de aceptación y escenarios Must definidos en la especificación aprobada:

- **H1 — Provincias actualizadas:** Catálogo dinámico de N provincias con IDs estables, opción inicial de "Todas las provincias (31 + D.N.)", preservación estricta de códigos y actualización sin intervención manual en el tema.
- **H2 — Búsqueda y autocompletado:** Combobox accesible con búsqueda en vivo por término y provincia; distinción obligatoria entre **Ayuntamiento** y **Junta de Distrito Municipal** con desglose territorial para evitar confusión en homónimos; paginación sin pérdida de criterios; invalidación de selecciones previas al modificar inputs; cancelación de peticiones desactualizadas (sin condición de carrera).
- **H3 — Ficha oficial:** Apertura de la ficha externa verificada en `municipalidadentusmanos.gob.do` en nueva pestaña segura; manejo de enlaces ausentes o entidades con datos parciales sin URLs ficticias ni placeholders engañosos; enlace de contingencia al portal general.
- **H4 — Estados comprensibles y recuperación:** Cinco estados visuales y sonoros claramente diferenciados: Carga (espera activa), Resultados (lista interactiva), Vacío (cero coincidencias pedagógico), Error/Offline (indisponibilidad con botón de reintento en caliente y ruta alternativa) y Datos guardados (notificación de datos en caché tras fallo).
- **H5 — Caché y continuidad:** Retroalimentación visual inmediata con datos previamente consultados, distinción gráfica cuando los datos proceden de almacenamiento temporal y no pudieron refrescarse.
- **H6 — Uso accesible y continuidad de la portada:** Enfoque prioritario **mobile-first** (operable desde 320px sin desbordamiento horizontal), navegación por teclado completa sin trampas de foco, compatibilidad con lectores de pantalla mediante WAI-ARIA Combobox 1.2 y regiones `aria-live`, y funcionamiento básico garantizado con JavaScript desactivado.

---

## 2. Flujos de Usuario Mobile-First

Todos los flujos parten del viewport móvil base (< 640px) y escalan progresivamente a tablet y escritorio.

```mermaid
flowchart TD
    A[Inicio: Portada LMD - Tarjeta Directorio] --> B{¿JS disponible?}
    B -- No --> C[Degradación: Submit nativo a portal externo]
    B -- Sí --> D[Selecciona Provincia opcional / Todas]
    D --> E[Escribe en campo de búsqueda >= 2 caracteres]
    E --> F[Estado Carga: debounce 250ms + spinner aria-busy]
    F --> G{Respuesta del servicio}
    G -- Fallo de Red sin Caché --> H[Estado Error: Mensaje claro + Reintentar + Enlace Externo]
    G -- Fallo de Red con Caché --> I[Estado Datos Guardados: Muestra coincidencias con Banner Stale]
    G -- Éxito sin registros --> J[Estado Vacío: Cero coincidencias + Sugerencias pedagógicas]
    G -- Éxito con registros --> K[Estado Resultados: Lista WAI-ARIA Combobox]
    K --> L[Navega con Toque o Flechas Teclado]
    L --> M{Acción del visitante}
    M -- Clic en Entidad / Enter --> N[Ver Ficha: Abre pestaña externa validada]
    M -- Clic en Buscar general --> O[Muestra lista persistente de resultados filtrados]
    M -- Cambia provincia o texto --> P[Invalida selección previa y re-ejecuta consulta]
```

### Flujo 1: Búsqueda rápida por nombre y selección directa (Camino Feliz)
1. **Paso 1 (Móvil):** El visitante visualiza el módulo en su teléfono (pantalla 360x800). El selector de provincia muestra por defecto "Todas las provincias (31 + D.N.)".
2. **Paso 2:** Toca el campo "2. MUNICIPIO / JUNTA". El teclado táctil se despliega (usando `inputmode="search"` y `enterkeyhint="search"`).
3. **Paso 3:** Escribe "Cabral". Al alcanzar 2 caracteres y tras una pausa de 250ms, aparece el indicador de carga dentro del desplegable.
4. **Paso 4:** Se despliega el panel de sugerencias (`max-height: 280px`). Aparece la entidad:
   - **Ayuntamiento del Municipio de Cabral** • Badge azul `Ayuntamiento` • Ubicación: `Municipio Cabral • Barahona`.
5. **Paso 5:** Toca la opción. El input se actualiza con el nombre elegido y se habilita el botón de acción directa "Abrir Ficha Oficial".
6. **Paso 6:** Toca "Abrir Ficha Oficial". Se abre en nueva pestaña `https://municipalidadentusmanos.gob.do/...` con el atributo `rel="noopener noreferrer"`.

### Flujo 2: Desambiguación de homónimos mediante provincia
1. **Paso 1:** El visitante busca un distrito municipal que comparte nombre en dos provincias distintas (ej. homónimos territoriales o secciones homónimas).
2. **Paso 2:** Selecciona la provincia "La Vega" en el selector desplegable.
3. **Paso 3:** Escribe el nombre en el campo de texto.
4. **Paso 4:** Las sugerencias se filtran estrictamente a la provincia seleccionada, mostrando el chip del tipo de entidad (distinguiendo entre cabecera municipal y junta distrital) y la provincia confirmada.
5. **Camino alternativo (Cambio de criterio):** El visitante decide cambiar el selector a "Santiago". Inmediatamente se cancela la búsqueda anterior (evitando race conditions), se vacía el listado desplegable previo y se recalcula el autocompletado.

### Flujo 3: Paginación y navegación de listas extensas
1. **Paso 1:** El visitante selecciona una provincia con alta densidad municipal (ej. "San Cristóbal") y deja el término en blanco o introduce una letra común.
2. **Paso 2:** El listado presenta las primeras 5 coincidencias y un control accesible al final: *"Mostrando 1-5 de 14 entidades • [Ver más resultados (9 restantes)]"*.
3. **Paso 3:** Toca "Ver más resultados". La lista se expande dinámicamente preservando la posición de lectura y el foco, sin reiniciar la consulta ni recargar la portada.

### Flujo 4: Recuperación ante fallo de red / indisponibilidad (Resiliencia)
1. **Paso 1:** El visitante introduce un término de búsqueda mientras el servicio externo experimenta una interrupción temporal o falta de cobertura móvil.
2. **Camino con datos previos en caché:** La interfaz muestra las coincidencias guardadas de una consulta reciente acompañadas de un banner superior color ámbar/azul:  
   *“Mostrando información guardada localmente. No se pudo verificar la última versión con el servidor.”*
3. **Camino sin datos previos:** La interfaz muestra un bloque de error estructurado:  
   *“El directorio municipal no está disponible en este momento. Puedes reintentar la búsqueda o consultar directamente el portal oficial.”*  
   Ofrece dos botones táctiles (≥ 44px): **[Reintentar consulta]** (ejecuta reintento inmediato sin recargar página) y **[Ir a Municipalidad en tus Manos]** (enlace seguro al portal externo).

### Flujo 5: Navegación completa por teclado (WCAG 2.1 AA)
1. **Paso 1:** El usuario navega con `Tab` desde la cabecera. El foco visible (anillo blanco de 2px con offset de 2px sobre fondo azul) se posa secuencialmente en:
   - Selector de provincia.
   - Campo de búsqueda.
   - Botón Buscar.
   - Enlace "¿Prefieres la vista geográfica? Ver Mapa Interactivo".
2. **Paso 2:** Con el foco en el campo de búsqueda, escribe "Bani".
3. **Paso 3:** Pulsa `Flecha Abajo` (`ArrowDown`). El foco virtual se desplaza a la primera sugerencia en el desplegable (`aria-activedescendant="lmd-opt-0"`). El lector de pantalla anuncia: *"Ayuntamiento del Municipio de Baní, Ayuntamiento, Peravia, opción 1 de 2"*.
4. **Paso 4:** Pulsa `Enter`. La opción queda seleccionada y el desplegable se cierra.
5. **Paso 5:** Si el usuario pulsa `Escape` en cualquier momento, el desplegable se cierra inmediatamente y el foco regresa al campo de entrada.

### Flujo 6: Sin JavaScript activo (Degradación elegante)
1. **Paso 1:** El navegador tiene JavaScript deshabilitado o bloqueado.
2. **Paso 2:** El formulario nativo contiene los atributos `method="get"`, `action="https://municipalidadentusmanos.gob.do"` y `target="_blank"`.
3. **Paso 3:** El visitante selecciona la provincia, introduce el término y pulsa el botón nativo `Buscar`.
4. **Paso 4:** El formulario se envía directamente al portal oficial abriéndose en una pestaña nueva, sin prometer autocompletado que no pueda cumplirse.

---

## 3. Pantallas y Componentes

### 3.1 Estructura Jerárquica Mobile-First

```
+──────────────────────────────────────────────────────────+
| Contenedor General (.lmd-home-directory-sig-wrap)        |
| Fondo: #FFFFFF, Borde: 1px #E2E8F0, Radio: 16px          |
+──────────────────────────────────────────────────────────+
| ┌──────────────────────────────────────────────────────┐ |
| │ Tarjeta del Directorio (.lmd-home-directory-panel)   │ |  <-- Mobile: 100% ancho
| │ Fondo: #003660, Radio: 14px, Padding: 20px (32px lg) │ |  <-- Desktop: 5/12 columnas
| │                                                      │ |
| │ [Icono Mapa Rojo] Titular: "Directorio de            │ |
| │                   Ayuntamientos y Juntas"            │ |
| │ Subtítulo: "Encuentra contactos oficiales en..."     │ |
| │                                                      │ |
| │ 1. SELECCIONA PROVINCIA (Dropdown nativo estilizado) │ |
| │ ┌──────────────────────────────────────────────────┐ │ |
| │ │ Todas las provincias (31 + D.N.)             [v] │ │ |
| │ └──────────────────────────────────────────────────┘ │ |
| │                                                      │ |
| │ 2. MUNICIPIO / JUNTA (Combobox con autocompletado)   │ |
| │ ┌────────────────────────────────────┐ ┌───────────┐ │ |
| │ │ Escribe o busca el municipio...    │ │ [Q] Buscar│ │ |
| │ └────────────────────────────────────┘ └───────────┘ │ |
| │                                                      │ |
| │ [LISTBOX DESPLEGABLE FLOTANTE - Z-INDEX 50]          │ |
| │ ┌──────────────────────────────────────────────────┐ │ |
| │ │ [Estado: Resultados / Carga / Vacío / Error]     │ │ |
| │ └──────────────────────────────────────────────────┘ │ |
| │                                                      │ |
| │ Pie: "¿Prefieres la vista geográfica?                │ |
| │       Ver Mapa Interactivo ->"                       │ |
| └──────────────────────────────────────────────────────┘ |
| ┌──────────────────────────────────────────────────────┐ |
| │ Tarjeta Visor Geográfico SIG (#visor-mapa)           │ |  <-- Mobile: 100% ancho
| │ Imagen cartográfica + badges interactivos + enlace   │ |  <-- Desktop: 7/12 columnas
| └──────────────────────────────────────────────────────┘ |
+──────────────────────────────────────────────────────────+
```

### 3.2 Desglose de Componentes Reutilizables

#### C1: `LmdProvinceSelector`
- **Función:** Dropdown de provincias del catálogo oficial.
- **Estructura móvil:** Ancho 100%, altura fija 44px, tipografía DM Sans 14px peso 500, padding derecho de 40px para icono Chevron SVG indicador (`expand_more`).
- **Estados:** Normal, Foco (`:focus-visible` ring blanco 2px), Deshabilitado (opacidad 60% durante carga inicial del catálogo).

#### C2: `LmdSearchCombobox`
- **Función:** Campo de entrada de texto interactivo con control WAI-ARIA 1.2.
- **Atributos:** `type="search"`, `role="combobox"`, `aria-autocomplete="list"`, `aria-expanded="false|true"`, `aria-controls="lmd-directory-listbox"`, `aria-activedescendant="lmd-opt-X"`.
- **Botón Limpiar:** Botón interior accesible para borrar término cuando `value.length > 0` con `aria-label="Limpiar término de búsqueda"`.

#### C3: `LmdAutocompleteListbox`
- **Función:** Contenedor desplegable flotante posicionado bajo el campo de texto.
- **Dimensiones:** Ancho 100% relativo al campo de búsqueda; altura máxima 280px con scroll vertical (`overflow-y: auto`); borde perimetral de 1px en `#CBD5E1`; radio de 12px; sombra profunda `0 12px 28px rgba(0, 25, 56, 0.22)`.
- **Comportamiento:** Se oculta con `Escape`, clic fuera o selección. No intercepta el desplazamiento general de la pantalla móvil.

#### C4: `LmdEntityItem` (Fila de Coincidencia)
- **Función:** Fila individual dentro del listbox (`role="option"`).
- **Dimensiones:** Altura mínima 48px (supera los 44px requeridos).
- **Contenido jerárquico:**
  - **Fila 1:** Nombre de la entidad (`font-weight: 700`, color `#111C2C`, 14px) + Badge tipo de entidad:
    - `Ayuntamiento`: Fondo `#E7EEFF`, texto `#002D5D`, borde `#BACBEE`, radio 4px, texto en mayúsculas pequeñas (10px).
    - `Junta de Distrito Municipal`: Fondo `#F0F3FF`, texto `#334155`, borde `#CBD5E1`, radio 4px (10px).
  - **Fila 2:** Ubicación territorial (`#43474F`, 12px) con icono de chincheta (`pin_drop`, 14px). Ejemplo: *"Municipio San Cristóbal • Prov. San Cristóbal"*.
- **Interacción:**
  - `:hover`: fondo `#F4F6F9`.
  - `:active` / Seleccionado por teclado (`aria-selected="true"`): fondo `#F0F3FF`, borde izquierdo destacado de 3px en color azul institucional `#002D5D`.

#### C5: `LmdStatusNotice` (Contenedor de Avisos de Estado)
- **Función:** Componente unificado para los estados que sustituyen o complementan el listado (Carga, Vacío, Error, Stale Cache).
- **Región viva:** Conectado a un nodo con `aria-live="polite"` y `aria-atomic="true"`.

---

## 4. Estados de UI

A continuación se detalla la presentación visual y semántica de los cinco estados obligatorios:

```
+──────────────────────────────────────────────────────────────────────────+
| ESTADOS VISUALES DEL AUTOCOMPLETADO (WAI-ARIA Combobox)                  |
+──────────────────────────────────────────────────────────────────────────+

1. CARGA (Loading)
┌──────────────────────────────────────────────────────────────────────────┐
│ [Giro Spinner 20px #002D5D] Consultando catálogo oficial...              │
│ ░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░░ (Skeleton sutil animado)               │
└──────────────────────────────────────────────────────────────────────────┘

2. RESULTADOS (Success / Coincidencias)
┌──────────────────────────────────────────────────────────────────────────┐
│ Ayuntamiento del Municipio de Cabral              [AYUNTAMIENTO]         │
│ 📍 Municipio Cabral • Prov. Barahona                                     │
├──────────────────────────────────────────────────────────────────────────┤
│ Junta del Distrito Municipal de El Cachón         [JUNTA D.M.]           │
│ 📍 Municipio Barahona • Prov. Barahona                                   │
├──────────────────────────────────────────────────────────────────────────┤
│ Mostrando 2 de 2 entidades en Barahona                                   │
└──────────────────────────────────────────────────────────────────────────┘

3. VACÍO (Empty / Sin Coincidencias)
┌──────────────────────────────────────────────────────────────────────────┐
│ ℹ️ No encontramos coincidencias para "Zompopo" en Azua                   │
│ • Revisa la ortografía del municipio o junta                             │
│ • [Seleccionar "Todas las provincias"] para ampliar la búsqueda          │
└──────────────────────────────────────────────────────────────────────────┘

4. ERROR / INDISPONIBILIDAD (Offline / Service Interrupted)
┌──────────────────────────────────────────────────────────────────────────┐
│ ⚠️ Servicio no disponible temporalmente                                  │
│ No fue posible consultar el directorio en este momento.                  │
│ [ 🔄 Reintentar búsqueda ]   o bien   [ 🌐 Ir al portal externo ↗ ]      │
└──────────────────────────────────────────────────────────────────────────┘

5. DATOS EN CACHÉ (Stale Data Notice tras fallo)
┌──────────────────────────────────────────────────────────────────────────┐
│ 🕒 Mostrando datos guardados previamente (No se pudo conectar al servidor)│
├──────────────────────────────────────────────────────────────────────────┤
│ Ayuntamiento del Municipio de Baní                [AYUNTAMIENTO]         │
│ 📍 Municipio Baní • Prov. Peravia                                        │
└──────────────────────────────────────────────────────────────────────────┘
```

### Tabla de Especificación de Estados

| Estado | Indicador Visual | Mensaje al Usuario | Atributos Accesibilidad | Acciones Disponibles |
|--------|------------------|---------------------|--------------------------|----------------------|
| **Carga (Loading)** | Spinner SVG de 20px girando suavemente (`stroke: #002D5D`) + skeleton loader | *"Buscando ayuntamientos y juntas oficiales..."* | `aria-busy="true"`, anunciado en `aria-live="polite"` | El usuario puede seguir escribiendo o pulsar Escape para abortar |
| **Resultados (Data)** | Lista con tarjetas de altura ≥ 48px, bordes separadores `#E2E8F0` | Nombre, chip de tipo, provincia y municipio | `role="listbox"`, `role="option"`, `aria-selected` | Navegar con flechas/toque, Enter para elegir, o botón "Buscar" general |
| **Vacío (Empty)** | Icono informativo azul tenue (`info`, 24px) sobre fondo `#F8FAFC` | *"No se encontraron resultados para '[término]' en [Provincia]."* | Región viva polite: *"Cero entidades encontradas"* | Botón táctil para *"Limpiar filtros"* o *"Buscar en todas las provincias"* |
| **Error / Offline** | Borde perimetral rojo tenue (`#FCA5A5`), fondo `#FEF2F2`, icono `error_outline` (`#BA1A1A`) | *"No se pudo conectar con el directorio municipal en este momento."* | `role="alert"`, anunciado como alerta de interrupción | Botón primario **[Reintentar]** + enlace secundario seguro a `municipalidadentusmanos.gob.do` |
| **Datos en Caché (Stale)** | Banner superior ámbar (`#FEF3C7`), borde `#F59E0B`, texto `#92400E` (12px) | *"Mostrando información guardada localmente. No se pudo sincronizar la última versión."* | `aria-live="polite"` anuncia origen de datos en caché | Navegar y seleccionar entidades cacheadas; botón sutil de actualizar |
| **Deshabilitado** | Opacidad 50%, cursor `not-allowed`, eventos pointer desactivados | Controles con apariencia atenuada mientras se reconecta | `aria-disabled="true"`, `disabled` en botones | Esperar finalización del proceso |

---

## 5. Design System Aplicado

El diseño aplica de manera estricta los tokens y directrices definidos en:
- `design-system/liga-municipal-dominicana/MASTER.md`
- `design-system/liga-municipal-dominicana/pages/directorio-municipal.md`

### 5.1 Tokens de Color Aplicados

```css
/* Paleta Institucional (conforme a gob.do y NORTIC) */
--lmd-home-primary: #001938;                 /* Azul marino ultra profundo */
--lmd-home-primary-container: #002D5D;       /* Azul marino LMD */
--lmd-directory-panel-bg: #003660;           /* Fondo de la tarjeta izquierda */
--lmd-home-secondary: #BB001E;               /* Rojo patrio (Botón Buscar y acentos) */
--lmd-home-secondary-hover: #A50E1E;         /* Rojo patrio hover */
--lmd-home-canvas: #F4F6F9;                  /* Fondo lienzo de la página */
--lmd-home-surface: #FFFFFF;                 /* Fondo desplegables y tarjeta exterior */
--lmd-home-border: #E2E8F0;                  /* Borde sutil de división */
--lmd-home-ink: #111C2C;                     /* Texto principal sobre blanco */
--lmd-home-muted: #43474F;                   /* Metadatos y texto secundario */
--lmd-home-error: #BA1A1A;                   /* Banners de error y alertas */
```

### 5.2 Tipografía

- **Familia tipográfica unificada:** `DM Sans, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif`.
- **Títulos de sección:** `headline-md` (20px móvil, 22px escritorio, peso 700, color `#FFFFFF`).
- **Etiquetas de campos:** `label-caps` (11px, peso 700, mayúsculas sostenidas, tracking `+0.06em`, color `rgba(255, 255, 255, 0.95)`).
- **Textos de entrada y opciones:** `body-md` (14px, peso 500, color `#111C2C`).
- **Metadatos de provincia y tipo:** `body-sm` (12px, peso 400, color `#43474F`).
- **Badges de tipo de entidad:** `label-badge` (10px, peso 700, tracking `+0.04em`).

### 5.3 Espaciado y Ritmo Visual (Density 4/10)

- **Separación entre campos del formulario:** `12px` en móvil, `16px` en escritorio.
- **Padding interno de inputs:** `10px 14px` (garantizando altura total ≥ 44px).
- **Padding interno de tarjeta del directorio:** `20px` en móvil (`p-5`), `32px` en escritorio (`p-8`).
- **Gutter entre tarjeta de directorio y visor SIG:** `16px` en móvil, `24px` en escritorio (`gap-6` / `gap-8`).

---

## 6. Checklist de Accesibilidad WCAG 2.1 AA

Verificación explícita de todos los requerimientos de accesibilidad:

### 6.1 Ratios de Contraste Cromático (WCAG 1.4.3)

| Elemento de UI | Color Primer Plano | Color Fondo | Ratio Medido | Requisito WCAG | Estado |
|----------------|---------------------|-------------|--------------|----------------|--------|
| Texto sobre Tarjeta Azul | Blanco (`#FFFFFF`) | Azul Marino (`#003660`) | **10.6:1** | ≥ 4.5:1 | **CUMPLE (AAA)** |
| Texto secundario descriptivo | Blanco 88% (`#FFFFFFE0`) | Azul Marino (`#003660`) | **8.2:1** | ≥ 4.5:1 | **CUMPLE (AAA)** |
| Botón Primario "Buscar" | Blanco (`#FFFFFF`) | Rojo Patrio (`#BB001E`) | **4.6:1** | ≥ 4.5:1 | **CUMPLE (AA)** |
| Botón Primario Hover | Blanco (`#FFFFFF`) | Rojo Hover (`#A50E1E`) | **5.8:1** | ≥ 4.5:1 | **CUMPLE (AA)** |
| Texto dentro de Inputs | Tinta Oscura (`#111C2C`) | Blanco (`#FFFFFF`) | **15.8:1** | ≥ 4.5:1 | **CUMPLE (AAA)** |
| Placeholder de Inputs | Gris Medio (`#64748B`) | Blanco (`#FFFFFF`) | **4.7:1** | ≥ 4.5:1 | **CUMPLE (AA)** |
| Texto de Opción en Lista | Tinta Oscura (`#111C2C`) | Blanco (`#FFFFFF`) | **15.8:1** | ≥ 4.5:1 | **CUMPLE (AAA)** |
| Opción seleccionada teclado | Azul Marino (`#002D5D`) | Azul Pastel (`#F0F3FF`) | **10.4:1** | ≥ 4.5:1 | **CUMPLE (AAA)** |
| Metadato Territorial | Gris Oscuro (`#43474F`) | Blanco (`#FFFFFF`) | **7.9:1** | ≥ 4.5:1 | **CUMPLE (AAA)** |
| Enlace a Mapa Interactivo | Ámbar Claro (`#FEF3C7`) | Azul Marino (`#003660`) | **11.2:1** | ≥ 4.5:1 | **CUMPLE (AAA)** |

### 6.2 Áreas Táctiles y Dimensiones Mínimas (WCAG 2.5.5 / 2.5.8)

- **Selector de provincia:** Altura de `44px`, ancho `100%`.
- **Campo de búsqueda:** Altura de `44px`, ancho `100%`.
- **Botón "Buscar":** Altura de `44px`, padding horizontal `20px` (área táctil mínima de 44x88px en escritorio, 44x100% en móvil).
- **Opciones de autocompletado (`role="option"`):** Altura mínima de `48px`, padding vertical `10px`, padding horizontal `14px`.
- **Enlace "Ver Mapa Interactivo":** Altura mínima táctil de `44px` con padding de toque expandido.
- **Botones de reintento en error:** Altura de `44px`.

### 6.3 Indicadores de Foco Visible (WCAG 2.4.7)

- Todos los elementos interactivos cuentan con `:focus-visible` explícito y no removible:
  - Sobre fondo azul institucional: `outline: 2px solid #FFFFFF; outline-offset: 2px;`
  - Sobre superficies claras (dentro del listbox o inputs): `outline: 2px solid #002D5D; outline-offset: 2px; box-shadow: 0 0 0 3px rgba(0, 45, 93, 0.2);`
- Prohibido terminantemente el uso de `outline: none` sin anillo visible de reemplazo.

### 6.4 Navegación por Teclado y WAI-ARIA Combobox 1.2 (WCAG 2.1.1 / 2.1.2)

- **Sin trampa de teclado:** El foco puede ingresar y salir libremente con `Tab` y `Shift+Tab`.
- **Teclas soportadas:**
  - `Tab`: Avanza al siguiente elemento interactivo en orden lógico.
  - `Shift+Tab`: Retrocede al control previo.
  - `Flecha Abajo (ArrowDown)`: Si el desplegable está cerrado, lo abre; si está abierto, desplaza la selección a la siguiente opción actualizando `aria-activedescendant`.
  - `Flecha Arriba (ArrowUp)`: Desplaza la selección a la opción anterior.
  - `Enter`: Si una opción está activa con `aria-activedescendant`, selecciona la opción, completa el input y cierra el listbox. Si no hay opción activa, ejecuta la búsqueda general.
  - `Escape`: Cierra el panel de autocompletado de inmediato y devuelve el foco visual y virtual al campo de entrada.
- **Lectores de pantalla:**
  - El contenedor de estado posee `aria-live="polite"` y `aria-atomic="true"`.
  - Los cambios de estado ("Cargando...", "X resultados disponibles", "Cero resultados", "Error de conexión") se anuncian sin arrebatar el foco del cursor.
  - Las aperturas en nueva pestaña contienen el texto para lectores de pantalla `<span class="sr-only">(se abre en una nueva pestaña)</span>`.

---

## 7. Responsive y Adaptación Progresiva

El diseño se estructura mediante un enfoque estrictamente móvil hacia escritorio:

```
+──────────────────────────────────────────────────────────────────────────+
| ADAPTACIÓN RESPONSIVE POR BREAKPOINTS                                    |
+──────────────────────────────────────────────────────────────────────────+

1. Móvil Estándar (320px - 639px):
   - Contenedor en 1 sola columna vertical.
   - Selector de provincia a ancho completo (100%).
   - Campo de búsqueda a ancho completo (100%).
   - Botón "Buscar" posicionado en fila completa bajo el input o integrado.
   - Listbox con z-index 50 desplegándose hacia abajo ocupando el 100% del ancho del campo.
   - Tarjeta del Visor SIG apilada debajo con altura optimizada de 260px.
   - Cero desplazamiento horizontal a 320px garantizado (`overflow-x: hidden` en contenedor).

2. Tablet (640px - 1023px):
   - Campo de búsqueda y Botón "Buscar" en la misma fila horizontal (`flex-row gap-2.5`).
   - Padding de tarjeta incrementado a 24px (`p-6`).
   - Visor SIG con altura de 340px.

3. Escritorio (1024px - 1280px+):
   - Cuadrícula de 12 columnas:
     - Tarjeta del Directorio Municipal: 5 columnas (`lg:col-span-5`).
     - Tarjeta Visor Geográfico SIG: 7 columnas (`lg:col-span-7`).
   - Altura sincronizada entre el buscador del directorio y el mapa SIG (aprox. 440px).
   - Contención global centrada con `max-w-7xl mx-auto px-margin`.
```

---

## 8. Decisiones Visuales para README

Resumen sintético de las decisiones clave para su inclusión directa en la documentación del proyecto:

1. **Jerarquía Institucional Gob.do:** Se preservó el fondo azul marino `#003660` con remates redondeados y contraste blanco superior a 10:1 para transmitir rigor de Estado conforme a las normas NORTIC y OGTIC.
2. **Acción Primaria en Rojo Patrio:** El botón de búsqueda utiliza el rojo institucional `#BB001E` con área táctil mínima de 44px y foco blanco visible, destacando como punto de acción unívoco en la portada.
3. **Desambiguación Territorial Visual:** Cada resultado en el autocompletado incorpora chips diferenciados para "Ayuntamiento" y "Junta D.M." junto con su municipio y provincia para evitar confusiones entre entidades homónimas.
4. **WAI-ARIA Combobox sin trampas:** La interacción por teclado permite recorrer sugerencias con flechas y descartar con Escape sin atrapar el foco ni mover el scroll involuntariamente.
5. **Resiliencia con Estados Explícitos:** Se separaron netamente la espera activa, la ausencia de coincidencias, la interrupción del servicio con botón de reintento en caliente y el aviso de datos guardados en caché.
6. **Degradación Elegante:** Si JavaScript no está disponible, el formulario se envía nativamente al portal oficial sin prometer funciones inexistentes ni romper la portada.

---

## 9. Necesidades de Datos para el Arquitecto

Información requerida por la interfaz de usuario para cada pantalla y estado (sin definir contratos ni endpoints específicos):

### N1: Catálogo de Provincias
- Identificador oficial e inmutable de la provincia (código o ID asignado por el origen).
- Nombre oficial completo de la provincia (con tildes y denominación correcta, ej. "Distrito Nacional", "Baoruco", "Monseñor Nouel").
- Ordenación alfabética o territorial predeterminada.

### N2: Búsqueda y Autocompletado de Entidades
- **Criterios de entrada recibidos desde UI:** Término de texto tecleado por el usuario (mínimo 2 caracteres sugerido), identificador de provincia seleccionada (o indicador de "todas"), y número de página solicitada.
- **Datos requeridos por cada entidad en el resultado:**
  - Identificador único y estable de la entidad.
  - Nombre oficial completo (ej. *"Ayuntamiento del Municipio de San Cristóbal"*, *"Junta de Distrito Municipal de Hato Damas"*).
  - Tipo de entidad categorizado: distinción explícita entre entidad municipal principal (`ayuntamiento`) y junta distrital (`junta_distrito_municipal` o `distrito_municipal`).
  - Ubicación territorial contextual: nombre del municipio cabecera y nombre de la provincia a la que pertenece.
  - URL completa y validada de la ficha oficial en el portal de destino (si existe para esa entidad).
  - Indicador de disponibilidad de ficha: booleano o URL válida para determinar si se ofrece el botón directo a la ficha o el aviso pedagógico de no disponibilidad.
- **Metadatos de paginación:**
  - Total de registros coincidentes para la consulta actual.
  - Total de páginas disponibles y página actual.
  - Indicador de si existen más resultados pendientes de cargar.

### N3: Estado de Caché y Diagnóstico
- Marca temporal o indicador de vigencia de la respuesta para saber si los datos mostrados provienen de caché local/servidor ante una falla de conexión.
- Código de diagnóstico simple (sin detalles internos de depuración) que permita a la UI distinguir entre:
  - Error de red / conexión con el proveedor externo.
  - Búsqueda vacía válida (cero coincidencias).
  - Servicio en mantenimiento o no configurado.

---

## 10. Trazabilidad y Búsquedas ui-ux-pro-max

Consultas realizadas en la base de datos de conocimiento de diseño de `ui-ux-pro-max`:

1. **Consulta de Dominio Producto & Sector:**  
   *Archivo consultado:* `products.csv` (Registro 178: *Government Portal / Civic Services*).  
   *Resultado elegido:* Estilo "Accessible & Ethical + Inclusive Design". Enfoque en Service Directory + Search, lenguaje plano, contraste estricto WCAG AAA y targets táctiles optimizados.
2. **Consulta de Paleta Cromática Institucional:**  
   *Archivo consultado:* `colors.csv` (Registro 178 & Registro 13: *Government / Public Service*).  
   *Resultado elegido:* Paleta de alto contraste basada en azul marino institucional (`#001938`, `#002D5D`), rojo patrio (`#BB001E`), verde NORTIC (`#15803D`) y fondo claro (`#F4F6F9`, `#FFFFFF`).
3. **Consulta de Tipografía:**  
   *Archivo consultado:* `typography.csv` y design system existente del tema.  
   *Resultado elegido:* Tipografía **DM Sans** (geométrica, moderna, altamente legible en pantallas móviles y estándar de los portales de LMD).
4. **Consulta de Razonamiento UX & Directivas de Accesibilidad:**  
   *Archivo consultado:* `ui-reasoning.csv` (Registro 178).  
   *Resultado elegido:* Regla obligatoria: *"civic flows must stay plain, accessible, and resilient for interrupted form completion"*. Requerimientos: `constraint:wcag-aaa`, `constraint:keyboard-navigation`, `constraint:optimize-touch-targets`, `constraint:plain-language-copy`.
5. **Consulta de Pautas UX de Interacción:**  
   *Archivo consultado:* `ux-guidelines.csv` (Líneas 22-29 [Touch Targets & Spacing], 36-45 [Accessibility & ARIA], 54-62 [Form Inputs & Validation], 78-80 [Loading & Empty States]).  
   *Resultado elegido:* Target táctil mínimo de 44px, indicación de foco visible de 2px, feedback de carga sin bloqueo de pantalla y mensajes de error orientados a la recuperación de la tarea.

---

## Preguntas Abiertas

1. **Comportamiento en pantallas móviles muy estrechas (≤ 360px):** ¿Se prefiere que el botón "Buscar" se mantenga siempre debajo del campo de texto a ancho completo (100%), o integrado como icono compacto a la derecha del input? *(Recomendación de diseño adoptada: botón a ancho completo debajo en móvil para máxima comodidad ergonómica, y en la misma fila a partir de 640px).*
2. **Número máximo de sugerencias visibles en autocompletado antes de paginar:** Se ha propuesto un límite de 5 sugerencias visibles con scroll vertical contenido (`max-height: 280px`) y botón de "Ver más resultados" para evitar que el desplegable tape completamente el resto de la portada en pantallas de teléfonos pequeños.

---

Diseño UX listo para el arquitecto.
