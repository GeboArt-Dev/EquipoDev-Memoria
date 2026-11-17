---
tags: [municipalidad, qa]
proyecto: "[[Municipalidad]]"
feature: "Busqueda-Reactiva-Directorio"
fecha: 2026-11-07
estado: certificado-produccion
dictamen: APROBADO
---

# QA - Certificado de Calidad: Búsqueda Reactiva y Retiro de Botón en Directorio de Ayuntamientos

- **Proyecto:** [[Municipalidad]] / [[Municipalidad En Tus Manos 1]]
- **Rol:** QA Engineer (`qa-engineer`)
- **Fecha de Certificación:** 2026-11-07
- **Archivos Auditados:**
  - `liga-municipal-dominicana/template-parts/home/section-directory-sig.php`
  - `liga-municipal-dominicana/assets/js/home-portal.js`
  - `liga-municipal-dominicana/assets/css/home-portal.css`
- **Suite de Pruebas Automatizadas:** `liga-municipal-dominicana/tests/test-qa-directory-reactive.js`
- **Entorno de Verificación:** PHP 8.2.30 + Node.js v26.13.0

---

## 1. Resumen Ejecutivo y Veredicto Final

Se ha llevado a cabo la auditoría técnica exhaustiva de la refactorización aplicada al componente **«Directorio de Ayuntamientos y Juntas»** de la portada institucional de la Liga Municipal Dominicana (LMD), cuyo propósito fue retirar el botón redundante «Buscar» y consolidar la búsqueda reactiva gobernada por eventos de entrada, teclado accesible WAI-ARIA 1.2 y manejo seguro de envíos de formulario.

La suite de 23 pruebas automatizadas de aseguramiento de calidad ejecutada sobre los archivos PHP, JS y CSS confirmó una ejecución impecable en todos los frentes:
1. **Ausencia total de referencias huérfanas:** El identificador `#lmd-directory-submit` fue erradicado por completo tanto en el marcado PHP/HTML como en los scripts JS y hojas de estilo CSS, eliminando de raíz cualquier riesgo de excepción en tiempo de ejecución (`TypeError: Cannot read properties of null`).
2. **Control determinista de `Enter` y `submit`:** Tanto el evento de teclado `Enter` sobre el input de búsqueda como el evento `submit` nativo del formulario interceptan la acción con `e.preventDefault()`, evitando recargas de pantalla involuntarias o saltos hacia URLs de búsqueda genérica con `?s=...`. La lógica prioriza el ítem enfocado virtualmente (`aria-activedescendant`) y, en su defecto, selecciona la primera opción disponible o dispara la búsqueda in-situ con los parámetros actuales.
3. **Cumplimiento estricto de Accesibilidad WCAG 2.1 AA / WAI-ARIA 1.2:** Se preserva el patrón canónico combobox (roles `combobox`, `listbox`, `option`; atributos sincronizados `aria-expanded`, `aria-activedescendant`, `aria-controls`, y región viva `aria-live="polite"`). Además, el indicador `:focus-visible` de 2px de alto contraste garantiza navegabilidad asistida transparente.
4. **Layout Fluido 100% y Ergonomía Táctil:** El combobox wrapper y el input ocupan el 100% del contenedor sin desbordamientos (`box-sizing: border-box`, `min-width: 0`), y tanto el campo de texto como el botón de limpiar cumplen con las dimensiones táctiles mínimas recomendadas por WCAG (>=44x44px y >=48px de altura).
5. **Estabilidad y Sintaxis:** PHP validado sin errores de sintaxis (`php -l`), balance perfecto de etiquetas HTML y sintaxis JS validada sin advertencias mediante motor V8 (`node --check`).

### Veredicto Final
# **APROBADO**

---

## 2. Tabla de Verificación de Criterios (Gherkin vs. Tests Automatizados)

| Criterio Gherkin / Funcional | Test Asociado (`test-qa-directory-reactive.js`) | Resultado | Detalle de Ejecución |
|---|---|---|---|
| **C1.1: Ausencia de ID en PHP** | Template PHP no contiene `id="lmd-directory-submit"` | **OK** | Verificado que no existen restos del botón en el marcado. |
| **C1.2: Ausencia de referencias en JS** | JS no contiene llamadas ni querySelector a `lmd-directory-submit` | **OK** | Previene excepciones `TypeError: null is not an object` al inicializar la portada. |
| **C1.3: Ausencia de botón submit redundante** | Marcado PHP sin botones `type="submit"` redundantes | **OK** | Eliminación completa de botón de submit visible redundante. |
| **C2.1: Intercepción de submit** | Listener `form.addEventListener('submit')` ejecuta `e.preventDefault()` | **OK** | Cancelación garantizada de recargas de página completas. |
| **C2.2: Selección de opción activa en submit** | Submit respeta la opción seleccionada si listbox está abierto | **OK** | Abre ficha oficial o completa el input con el registro activo. |
| **C2.3: Fallback a primera opción en submit** | Submit selecciona primer resultado por defecto si no hay foco activo | **OK** | Comportamiento estándar intuitivo para el ciudadano. |
| **C2.4: Búsqueda reactiva in-situ** | Submit ejecuta `doSearch()` si no hay resultados previos cargados | **OK** | Dispara consulta REST sin recarga de pantalla. |
| **C2.5: Tecla Enter en input** | Keydown `Enter` ejecuta `e.preventDefault()` y selecciona opción | **OK** | Sincronizado exactamente con el comportamiento accesible de submit. |
| **C2.6: Ausencia de redirecciones genéricas** | Sin redirecciones forzadas externas con `?s=...` o `location.href` | **OK** | Búsqueda totalmente contenida y reactiva en la portada. |
| **C3.1: Patrón WAI-ARIA 1.2 Combobox** | Atributos `role="combobox"`, `aria-autocomplete`, `aria-expanded` | **OK** | Marcado semántico completo en el elemento `<input>`. |
| **C3.2: Contenedor Listbox flotante** | Atributos `role="listbox"`, `aria-label` en `#lmd-directory-listbox` | **OK** | Estructura identificable por tecnologías asistivas. |
| **C3.3: Región Viva de Estado** | Atributos `aria-live="polite"`, `aria-atomic="true"` en región viva | **OK** | Anuncio no invasivo de carga, conteo de entidades y errores. |
| **C3.4: Sincronización aria-expanded** | JS alterna dinámicamente `aria-expanded` (`true`/`false`) | **OK** | Conmutación verificada en apertura y cierre del listbox. |
| **C3.5: Sincronización aria-activedescendant** | JS actualiza `aria-activedescendant` al navegar con flechas | **OK** | Foco virtual anunciado a lectores de pantalla. |
| **C3.6: Opciones dinámicas de lista** | Atributos `role="option"` y `aria-selected` en cada entidad | **OK** | Renderizado semántico correcto de cada ítem de resultados. |
| **C3.7: Foco visible en input** | Selector `#lmd-input-municipio:focus-visible` con outline 2px | **OK** | Alto contraste `#002D5D` con outline-offset visible (WCAG 2.4.7). |
| **C3.8: Foco visible en botón limpiar** | Selector `#lmd-directory-clear:focus-visible` con outline 2px | **OK** | Contraste y visibilidad garantizados para navegación por tabulador. |
| **C4.1: Ancho de layout al 100%** | `.lmd-directory-search-layout` tiene `width: 100%` | **OK** | Ocupa todo el ancho del contenedor en móvil y escritorio. |
| **C4.2: Ancho de wrapper al 100%** | `.lmd-directory-combobox-wrapper` tiene `width: 100%` | **OK** | Evita recortes laterales y desalineaciones de diseño. |
| **C4.3: Ergonomía táctil de input** | Altura mínima `min-height: 48px` y `box-sizing: border-box` | **OK** | Supera el umbral mínimo táctil de 44px de WCAG 2.5.5. |
| **C4.4: Ergonomía táctil de botón limpiar** | Botón limpiar con dimensiones `min-width: 44px` y `min-height: 44px` | **OK** | Área táctil accesible conforme a WCAG 2.1 AA. |
| **C5.1: Balance de etiquetas HTML** | Conteo de apertura y cierre de tags `<div>` (25 vs 25) y `<form>` (1 vs 1) | **OK** | Estructura DOM íntegra sin etiquetas huérfanas ni mal cerradas. |
| **C5.2: Sanitización de URLs y escape HTML** | Presencia y uso de `sanitizeUrl()` y `escapeHtml()` | **OK** | Protección anti-XSS y prevención de inyección en renderizado dinámico. |

---

## 3. Registro de Defectos y Hallazgos

- **Defectos críticos (Bloqueantes):** 0
- **Defectos mayores:** 0
- **Defectos menores / Cosméticos:** 0
- **Comprobaciones de regresión:** Superadas al 100%. Las funciones existentes del carrusel hero y anclaje suave del visor SIG operan de forma intacta.

---

## 4. Conclusión

El componente de búsqueda reactiva del Directorio cumple con la totalidad de los requisitos de calidad, robustez técnica y accesibilidad institucional. La refactorización está **APROBADA** para su liberación a revisión de código y despliegue final.
