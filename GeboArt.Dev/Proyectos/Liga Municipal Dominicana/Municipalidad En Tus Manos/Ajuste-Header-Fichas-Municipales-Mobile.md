# 🏛️ CORRECCIÓN DE CABECERA EN FICHAS DE AYUNTAMIENTOS Y DISTRITOS (v4.3.52)
## Proyecto: Municipalidad En Tus Manos (METM) — Liga Municipal Dominicana
**Fecha:** 25 de Noviembre de 2026  
**Equipo Técnico:** Frontend Developer, Backend Developer, QA Engineer, AI COO  

---

### 1. Diagnóstico de la Causa Raíz
Al ingresar a una ficha municipal en celulares (ej: "Oviedo"):
1. **Solapamiento Negativo (-70px):** Una regla CSS heredada (`article.interchange_header_logo { margin-top: -70px; }`) forzaba todo el contenido del municipio a subir 70px encimándose sobre la barra del `#header`.
2. **Botón de Búsqueda Flotando en el Centro:** `#header` ocultaba el logo institucional izquierdo y distribuía en flexbox `justify-content: space-between` los únicos 3 elementos visibles (Pin a la izquierda, Búsqueda en el 50% central, Menú a la derecha). Al combinarse con el `-70px`, la lupa naranja quedaba montada directamente sobre el nombre de la entidad.
3. **Escudo Vacío con Pin Encima:**
   - El pin huérfano del header quedaba posicionado sobre la esquina del cuadro del escudo.
   - Si el campo ACF `escudo_municipal` devolvía un string de URL o un ID numérico en lugar de un array, la expresión `['url']` quedaba vacía, mostrando un recuadro blanco desierto.
4. **Interactividad Rota:** Una regla `z-index: -1` en `.header_info_territorio` bloqueaba los clics en los enlaces de la entidad (ej: Google Maps).

---

### 2. Solución Aplicada (Arquitectura Limpia en 2 Niveles)
- **Nivel 1 (Barra Superior `#header`):**
  - Muestra el logotipo institucional de METM a la izquierda.
  - Agrupa juntos a la extrema derecha los dos botones de acción (Búsqueda y Menú) con flujo estático (`position: static; margin-top: 0;`).
  - Oculta el pin redundante en móviles.
- **Nivel 2 (Cabecera de la Entidad):**
  - Eliminado el margen negativo (`margin-top: 0 !important;` en pantallas `< 1200px`).
  - Extracción normalizada de `$escudo_url` (soporta arrays, cadenas e IDs) con `background-size: contain !important;` para no recortar la heráldica y un fallback institucional elegante (`.escudo-fallback`) si no tiene imagen.
  - Eliminado el `z-index: -1`, restableciendo al 100% la interactividad de los enlaces.
  - Pestañas (GESTIÓN, USO DE RECURSOS, TERRITORIO) alineadas limpiamente debajo con altura táctil accesible (44px).

---

### 3. Release Publicado
- **Versión:** `v4.3.52`
- **GitHub Release:** https://github.com/Liga-Municipal-Dominicana/municipalidad/releases/tag/v4.3.52
- **Pruebas:** 28/28 suites unitarias pasando en verde (100% OK).
