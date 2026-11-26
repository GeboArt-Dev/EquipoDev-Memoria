---
tags: [portal-institucional-lmd, ux]
fecha: 2026-11-21
historia: HU-PR2
spec: "[[Spec - seo-busqueda-y-mapa-del-sitio]]"
estado: listo para ADR de feature
---
# UX - Resultados de búsqueda con conteo y mapa del sitio

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - seo-busqueda-y-mapa-del-sitio]] · Base: [[Narrativa-y-UX]] §2 (microcopy), §4.4, §5.5 · Tokens: [[Direccion de Arte - Big Idea]] §3 · Copy: [[Copy - UVP Voz y Pilares]]

Alcance: página de resultados (`search.php`) con conteo total y por tipo, filtros, estados (consulta vacía, sin resultados, error) y paginación; página `/mapa-del-sitio/`. Metadatos, JSON-LD y `/sitemap.xml` no tienen interfaz (HU-15.1 y parte de HU-15.5): solo se fijan aquí los `<title>` visibles en la pestaña. El grupo "Directorio" queda fuera (P2, P-UX3): se retira del wireframe de [[Narrativa-y-UX]] §5.5.

## 1. Historias cubiertas
| Historia | Qué diseña esta nota | Criterios |
|---|---|---|
| HU-15.4 | Conteo anunciado, conteo por tipo, consulta vacía, sin resultados con 2 sugerencias y mapa del sitio, formularios con `maxlength`, `required` y etiqueta | CA-15 · A2 2.01.i.ii.a-d, 6.01.j · B2 3.02.4.e-f |
| HU-15.5 | Página del mapa del sitio | CA-14 |
| HU-15.1 | `<title>` de portada, páginas y búsqueda | CA-16 (parte visible) |

## 2. Recomendación y justificación de stack visual
Plantillas PHP del tema con clases SDD y `lmd-`; sin JS para filtrar (los filtros son enlaces que recargan con `post_type`), así funcionan sin JS y no cambian el contexto al recibir el foco. Sin librería de búsqueda.

## 3. Flujos
- **Buscar con resultados:** escribe en el buscador de cabecera → Enter → página de resultados → lee "{n} resultados para '{término}'" → filtra por "Páginas" o "Noticias" → abre un resultado.
- **Consulta vacía:** el campo es `required`, así que el navegador lo impide; si llega vacía por URL (`?s=`), la página muestra "Escriba una palabra para buscar." asociado al campo, el foco va al campo, no se consulta y la página es `noindex`.
- **Sin resultados:** mensaje con el término + 2 sugerencias + enlaces "Explorar los municipios por provincia" (Territorio) y "Ver el mapa del sitio".
- **Error del servidor:** "No pudimos completar la búsqueda." + "Intentar de nuevo" (recarga la misma URL).
- **Auditor:** pie → "Mapa del sitio" → recorre menú, páginas, categorías y enlaces del pie.
- **Término de más de 100 caracteres:** `maxlength="100"` lo impide; si llega por URL, se recorta a 100 y se muestra el término recortado.

## 4. Wireframes

### 4.1 Resultados, móvil (≤ 400 px)
```
Inicio › Búsqueda
[barra de herramientas]
H1 Resultados de búsqueda
Buscar en el portal                        label visible
┌──────────────────────────────┐┌────────┐
│ agua                         ││ Buscar │  44 alto; required; maxlength=100
└──────────────────────────────┘└────────┘
12 resultados para "agua"                  role=status, 16/600
Filtrar por tipo                           nav aria-label="Filtrar resultados"
[Todo (12)] [Páginas (5)] [Noticias (7)]   enlaces 44 alto; actual aria-current
────────────────────────────────────────
H2 → {Título del resultado}                enlace, h3 visual 20 px
Página · Actualizado: {21 de noviembre de 2026}       small, muted
…{extracto con <mark>agua</mark>}…
────────────────────────────────────────
H2 → {Título}
Noticia · {12 nov. 2026} · {lugar}
…{extracto}…
────────────────────────────────────────
nav aria-label="Paginación de resultados"
[‹ Anterior]   Página 1 de 2   [Siguiente ›]
```

### 4.2 Estados, móvil
```
VACÍA      │ ( ________________ )[Buscar]   aria-invalid=true
           │ ⓘ Escriba una palabra para buscar.   aria-describedby del campo
           │ (sin conteo, sin filtros, sin lista)
SIN RES.   │ No encontramos resultados para "xyz".                 role=status
           │ Le sugerimos:
           │ • Revise la ortografía.
           │ • Pruebe con una palabra más general.
           │ → Explorar los municipios por provincia
           │ → Ver el mapa del sitio
ERROR      │ ┃ No pudimos completar la búsqueda.                   role=alert
           │ ┃ Intente de nuevo en unos minutos.
           │ ┃ [Intentar de nuevo]
```

### 4.3 Resultados, escritorio (≥ 1024 px)
```
Inicio › Búsqueda                               [Imprimir][PDF][Correo] Texto [A][A+][A++] [Contraste]
H1 Resultados de búsqueda
( agua                                                  )[Buscar]       col 1-8
12 resultados para "agua"
┌ col 1-3 ──────────────┐ ┌ col 4-12 ────────────────────────────────────────────────┐
│ Filtrar por tipo      │ │ H2 → {Título}                                            │
│ ▌Todo (12)            │ │ Página · Actualizado: {fecha}                            │
│  Páginas (5)          │ │ …extracto…                                               │
│  Noticias (7)         │ │ ──────────────────────────────────────────────────────── │
│                       │ │ (10 por página)                                          │
└───────────────────────┘ │ [‹ Anterior]  Página 1 de 2  [Siguiente ›]               │
                          └──────────────────────────────────────────────────────────┘
```
Un tipo con 0 resultados no se lista como filtro (salvo "Todo").

### 4.4 Mapa del sitio, móvil y escritorio
```
Inicio › Mapa del sitio
[barra de herramientas]
H1 Mapa del sitio
Todas las secciones del portal en un solo lugar.
H2 Menú principal
  • Inicio
  • Sobre nosotros
     ◦ Quiénes somos  ◦ Historia  ◦ Organigrama …
  • Servicios
     ◦ …
  • Transparencia (se abre en una pestaña nueva)
  • Noticias
  • Contacto
H2 Páginas
  • {árbol de páginas publicadas, con sangría por nivel}
H2 Categorías de noticias
  • {categoría} ({n} noticias)          solo categorías con noticias
H2 Información del portal
  • Términos de uso • Política de privacidad • Preguntas frecuentes • Accesibilidad
```
Escritorio: H2 en 2 columnas (col 1-6: Menú principal y Páginas; col 7-12: Categorías e Información). Listas anidadas reales (`<ul>` dentro de `<li>`), sin desplegables: todo visible sin JS.

## 5. Especificación de componentes
| Componente | Medidas | Tokens | Semántica y ARIA | Teclado |
|---|---|---|---|---|
| Formulario | campo 44 alto, 16 px; botón ≥ 44 × 44 | borde `--lmd-control-border`; botón `--lmd-action-primary` / `-on` | `<form role="search" aria-label="Buscar en el portal">`, `<label for>`, `required`, `maxlength="100"`; vacío: `aria-invalid="true"` + `aria-describedby` al mensaje | Enter envía |
| Conteo | 16/600 | `--lmd-text` | `role="status"` (se anuncia al cargar la página); el mismo texto inicia el `<title>` | No aplica |
| Filtros | enlaces 44 alto, padding 8/12 | `--lmd-link`; actual: 600 + barra izquierda (escritorio) o subrayado (móvil) 3 px `--color-red` | `<nav aria-label="Filtrar resultados">`, `aria-current="page"` en el actual | Tab; no cambian nada al recibir el foco |
| Resultado | separador 1 px `--lmd-divider`; padding 16 0 | título `--lmd-link` (`--lmd-font-size-h3`); tipo y fecha `--lmd-text-muted` small; extracto `--lmd-text` | `<article>`, `<h2>` con enlace; fecha en `<time>`; término en `<mark>` | 1 tab por resultado |
| `<mark>` | 600, sin padding extra | fondo `--lmd-color-warn-bg`, texto `--lmd-text` | nativo | No aplica |
| Paginación | botones 44 alto | igual que botones de la barra | `<nav aria-label="Paginación de resultados">`; página actual `aria-current="page"`; extremos sin enlace (texto) | Tab |
| Aviso de error | borde izquierdo 4 px | `--lmd-action-accent`; texto `--lmd-text` | `role="alert"` | "Intentar de nuevo" |
| Mapa del sitio | listas con sangría de 24 px por nivel; ítems de 44 px en móvil | `--lmd-link` subrayado | `<nav aria-label="Mapa del sitio">` dentro de `<main>` con H2 por grupo | Tab lineal |

## 6. Estados de UI
| Pantalla | Carga | Vacío | Sin resultados | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|---|
| Resultados | Render del servidor (sin estado de carga) | "Escriba una palabra para buscar." | Término + 2 sugerencias + 2 enlaces | `role="alert"` + "Intentar de nuevo" | Conteo + filtros + lista + paginación | "Anterior" en la página 1 y "Siguiente" en la última se muestran como texto, no como enlace |
| Mapa del sitio | Servidor | Grupo sin elementos → el H2 no aparece | No aplica | No aplica | Árbol completo | No aplica |

## 7. Microcopy
| Clave | Texto |
|---|---|
| H1 | "Resultados de búsqueda" · "Mapa del sitio" |
| Conteo | "{n} resultados para '{término}'" · singular "1 resultado para '{término}'" |
| `<title>` | portada "Liga Municipal Dominicana (LMD)" · páginas "{Página} · Liga Municipal Dominicana" · búsqueda "{n} resultados para '{término}' · Búsqueda · Liga Municipal Dominicana" · vacía "Búsqueda · Liga Municipal Dominicana" · mapa "Mapa del sitio · Liga Municipal Dominicana" |
| Filtros | "Filtrar por tipo" · "Todo ({n})" · "Páginas ({n})" · "Noticias ({n})" |
| Tipo y fecha | "Página · Actualizado: {fecha}" · "Noticia · {fecha} · {lugar}" |
| Vacía | "Escriba una palabra para buscar." |
| Sin resultados | "No encontramos resultados para '{término}'." · "Le sugerimos:" · "Revise la ortografía." · "Pruebe con una palabra más general." · "Explorar los municipios por provincia" · "Ver el mapa del sitio" |
| Error | "No pudimos completar la búsqueda." · "Intente de nuevo en unos minutos." · "Intentar de nuevo" |
| Paginación | "Anterior" · "Siguiente" · "Página {x} de {y}" |
| Mapa | "Todas las secciones del portal en un solo lugar." · "Menú principal" · "Páginas" · "Categorías de noticias" · "Información del portal" · "{n} noticias" |

El término se escapa en pantalla y en el `<title>`.

## 8. Design system aplicado
Contrato: [[Direccion de Arte - Big Idea]] §3 (sin `MASTER.md`). Tokens: `--lmd-text`, `--lmd-text-muted`, `--lmd-link`, `--lmd-action-primary(-on)`, `--lmd-action-accent`, `--color-red`, `--lmd-control-border`, `--lmd-divider`, `--lmd-color-warn-bg` (resaltado), `--lmd-font-size-h3/body/small`, `--lmd-space-3/4/6`, `--lmd-target-min`, `--lmd-focus-*`.

## 9. Contraste verificado
| Par | Ratio | Uso |
|---|---|---|
| `#111C2C` / `#F4F6F9` | 15,82:1 | conteo, extractos sobre lienzo |
| `#003670` / `#F4F6F9` | 11,01:1 | títulos y filtros enlazados |
| `#43474F` / `#F4F6F9` | 8,61:1 | tipo, fecha, lugar |
| `#111C2C` / `#FEF3C7` | 15,37:1 | término resaltado en `<mark>` (calculado aquí: L 0,0113 frente a 0,8930) |
| `#DC052D` / `#F4F6F9` | 4,73:1 | indicador del filtro actual (no texto, ≥ 3:1) |
| `#FFFFFF` / `#003670` | 11,92:1 | botón Buscar |
| `#64748B` / `#FFFFFF` | 4,76:1 | borde del campo |
| Alto contraste: `--lmd-color-warn-bg` no se sobrescribe; `#FFFFFF` (texto en alto contraste) sobre `#FEF3C7` daría 1,1:1 | — | Regla: en alto contraste, `<mark>` usa fondo `--color-orange` y texto negro (12,28:1) |

## 10. Checklist WCAG 2.2 AA
- [x] Contraste (tabla 9), incluida la regla de `<mark>` en alto contraste.
- [x] Botón, filtros, paginación e ítems del mapa ≥ 44 px de alto.
- [x] Foco visible; el foco va al campo solo en la consulta vacía.
- [x] Conteo como mensaje de estado (4.1.3) y en el `<title>` (2.4.2).
- [x] Error identificado en texto y asociado al campo (3.3.1, 3.3.3).
- [x] Filtros como enlaces: sin cambio de contexto al recibir foco (3.2.1).
- [x] Resaltado no solo por color: `<mark>` + peso 600.
- [x] Reflujo a 320 px; extractos sin alto fijo.

## 11. Responsive
≤ 639 px: filtros en fila con salto de línea bajo el conteo; resultados a ancho completo. 640-1023 px: igual, con el campo a 8 col. ≥ 1024 px: filtros col 1-3, resultados col 4-12; mapa en 2 columnas. Los conteos por tipo se muestran en todos los anchos.

## 12. Decisiones visuales para README
- **Búsqueda que informa:** muestra cuántos resultados hay, por tipo, y lo repite en el título de la pestaña. Sin resultados, sugiere otra palabra, la exploración por provincia y el mapa del sitio.
- **Mapa del sitio sin JS:** listas anidadas con toda la estructura visible, sin desplegables.

## 13. Necesidades de datos para el arquitecto
- Conteo total y por tipo (página, noticia) para el término; 10 resultados por página; total de páginas.
- Por resultado: título, URL, tipo, fecha de modificación (páginas) o publicación y lugar (noticias), extracto con el término.
- Mapa: menú principal con niveles, árbol de páginas publicadas, categorías con conteo > 0, `enlaces_legales.*`.
- URL de destino de "Explorar los municipios por provincia" (ancla de Territorio en portada o `/directorio/`).

## 14. Preguntas abiertas
1. "Explorar los municipios por provincia": ¿destino en el ancla `#territorio` de la portada? No hay página `/directorio/` en P1 (P-UX2).
2. ¿Se incluye "Política de cookies" en "Información del portal"? Falta su `*_page_id` en el ADR.
3. Spec, pregunta 2: imagen de Open Graph por defecto mientras no haya logo oficial (no afecta a esta interfaz).

## 15. Trazabilidad
| Elemento | Criterio |
|---|---|
| Conteo anunciado, conteo por tipo, `<title>` con conteo | CA-15 · A2 2.01.i.ii.a-d |
| Consulta vacía con mensaje y sin consulta, `noindex` | CA-15 |
| Sin resultados con 2 sugerencias y mapa del sitio | HU-15.4 · B2 3.02.4.e-f |
| `maxlength="100"`, `required`, etiqueta | HU-15.4 |
| Página del mapa del sitio con menú, árbol, categorías y pie | CA-14 · A2 6.01.j |
| `<title>` de portada y páginas | CA-16 · A2 7.01.m |

Comandos `search.py`: `"pagination search results" --domain ux` ("sin resultados" con sugerencias concretas: aplicado) y `"breadcrumb navigation" --domain ux`. Tabla común en [[UX - cabecera-pie-migas-y-herramientas]] §15.

Diseño UX listo para el arquitecto.
