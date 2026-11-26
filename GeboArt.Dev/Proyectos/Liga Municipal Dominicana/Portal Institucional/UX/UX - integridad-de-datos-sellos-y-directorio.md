---
tags: [portal-institucional-lmd, ux]
fecha: 2026-11-21
historia: HU-PR2
spec: "[[Spec - integridad-de-datos-sellos-y-directorio]]"
estado: listo para ADR de feature
---
# UX - Integridad de datos, sellos y directorio

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - integridad-de-datos-sellos-y-directorio]] · Base: [[Narrativa-y-UX]] §4.3 F1, §4.4, §4.6, §5.3, §5.7 · Tokens: [[Direccion de Arte - Big Idea]] §2.2, §3, §4, §5.3, §5.4 · Copy: [[Copy - UVP Voz y Pilares]] §4.5 · Datos: [[Datos Institucionales Oficiales]] · Decisiones: [[Decision - Aprobacion Estructura 2026-11-19]] (P-UX1: ficha en METM)

Alcance: estados del directorio (carga, vacío, sin resultados, copia guardada, error, sin conexión), opción con ficha externa en METM, chip "Último dato disponible", sello en el pie y página de mantenimiento. Se conserva la interacción del combobox WAI-ARIA 1.2 existente; solo se corrigen sus brechas.

## 1. Historias cubiertas
| Historia | Qué diseña esta nota | Criterios |
|---|---|---|
| HU-11.1 | Estado de error honesto, sin nombres de entidades | CA-01, CA-02, CA-06 |
| HU-11.2 | Sello en el pie: vigencia, verificación y enlace al emisor; ausencia total sin mensaje | CA-08 |
| HU-11.3 | Chip "Último dato disponible: {fecha}" en la tarjeta de dato | criterio de frescura |
| HU-11.4 | Página de mantenimiento de sitio completo | 503 + identidad |
| HU-12.1 | Aviso de copia guardada (`meta.frescura = desactualizado`) | CA-07 (solo la parte visible) |
| HU-12.3 | Ficha avisada, "Ficha no disponible en línea", trato de usted, listbox limpio, Limpiar 44 × 44 | B2 3.03.2, ARIA 1.2 |
| HU-12.2, HU-19.1, HU-19.2 | Sin interfaz pública (Salud del sitio es nativa de WordPress) | No aplica |

## 2. Recomendación y justificación de stack visual
Se mantiene lo aprobado en [[Narrativa-y-UX]] §4.1: Kit SDD de la OGTIC + capa `--lmd-*` + clases `lmd-`, sprite SVG lineal (Remix Icon autoalojado) y **ningún gráfico**. No se propone librería de componentes nueva: el combobox ya existe y cumple ARIA 1.2 en su núcleo. Caso aplicado: "Proyecto existente con design system impuesto por norma".

## 3. Flujos de usuario
**F1. Encontrar el contacto de mi ayuntamiento (móvil, tarea principal)**
1. Portada → banda Territorio. Etiqueta "Provincia" (`<select>` nativo, primera opción "Todas las provincias").
2. Campo "Municipio o junta de distrito" (combobox). Con ≥ 2 letras, tras 250 ms sin escribir, se consulta.
3. Lista de sugerencias (`role="listbox"`): cada opción muestra nombre, tipo en texto y ubicación, y una línea de acción:
   - con ficha válida: "Ver ficha en METM (se abre en una pestaña nueva)";
   - sin URL válida (no `https` o host fuera de la lista): "Ficha no disponible en línea" y la opción lleva `aria-disabled="true"`.
4. Enter, toque o clic sobre una opción con ficha → se abre la ficha de METM en pestaña nueva (`noopener`). El aviso está en la propia opción antes de elegir, por lo que no hay cambio de contexto inesperado (WCAG 3.2.2).
5. Opción sin ficha → no navega; anuncia en la región de estado: "Ficha no disponible en línea. Puede escribirnos a info@lmd.gob.do."

**Caminos de error**
- Sin coincidencias → mensaje + 2 sugerencias + botón "Buscar en todas las provincias" (fuera del listbox).
- METM caído **con** copia guardada → resultados normales + chip "Mostrando la última consulta guardada el {fecha}."
- METM caído **sin** copia (503) → `role="alert"`, 0 nombres de entidades, Reintentar y canal alterno.
- Sin conexión (`offline`) → aviso; Reintentar con `aria-disabled` y motivo; al volver (`online`), 1 reintento automático y aviso "Conexión restablecida."
- Reintentar falla de nuevo → el mismo mensaje se mantiene (no se apilan alertas); el foco queda en Reintentar.

**F2. Leer una cifra desactualizada (portada, sección Dato)**: tarjeta normal + chip "Último dato disponible: {fecha}". Tarjeta inválida (falta un campo, fuente sin `https`, fecha futura, no publicada) → no se renderiza; si no queda ninguna, la sección no existe.

**F4. Auditor verifica sellos**: Pie → bloque "Sellos NORTIC vigentes" → "Verificar en OGTIC (se abre en una pestaña nueva)". Sin sellos vigentes → el bloque no existe en el HTML.

## 4. Pantallas y wireframes

### 4.1 Directorio en la banda Territorio, móvil (≤ 400 px)
```
┌──────────────── banda navy --lmd-surface-strong ──────┐
│ ▬ (filete rojo 4×32, decorativo)                       │
│ H2 Encuentre su municipio                (blanco)      │
│ Elija la provincia y escriba el nombre.  (#D6E3FF)     │
│                                                        │
│ Provincia                                (14 px, 500)  │
│ ┌────────────────────────────────────────────┐ 48 px   │
│ │ Todas las provincias                     ▾ │         │
│ └────────────────────────────────────────────┘         │
│ Municipio o junta de distrito                          │
│ ┌──────────────────────────────────────┬─────┐ 48 px   │
│ │ Escriba el nombre…                   │  ✕  │ ✕=44×44 │
│ └──────────────────────────────────────┴─────┘         │
│ ┌ panel blanco (lista + estado) ─────────────────────┐ │
│ │ ul role=listbox                                    │ │
│ │  Tamboril                       [Ayuntamiento]     │ │ ← option
│ │  ⌖ Municipio Tamboril · Prov. Santiago             │ │
│ │  Ver ficha en METM (se abre en una pestaña nueva)  │ │
│ │  ───────────────────────────────────────────────── │ │
│ │  {Nombre}           [Junta de distrito municipal]  │ │
│ │  ⌖ Municipio {x} · Prov. {y}                       │ │
│ │  Ficha no disponible en línea      (aria-disabled) │ │
│ ├─ fuera del listbox ────────────────────────────────┤ │
│ │ Mostrando {n} de {N} entidades                     │ │ role=status
│ │ [ Ver más resultados ({r}) ]              44 px    │ │
│ └────────────────────────────────────────────────────┘ │
│ → Abrir el visor SIG (se abre en una pestaña nueva)    │
└────────────────────────────────────────────────────────┘
```
Los nombres son ilustrativos: en producción salen solo del API.

### 4.2 Estados en el mismo panel (móvil y escritorio)
```
CARGA        │ Cargando resultados…                       aria-live=polite
             │ ▭▭▭▭▭▭▭▭▭▭  ▭▭▭▭▭▭  (3 filas estáticas)    aria-busy=true en el panel
VACÍO        │ Elija una provincia o escriba un nombre para empezar.
SIN RES.     │ No encontramos coincidencias para "{x}" en {provincia}.
             │ • Revise la ortografía.  • Use solo el nombre principal.
             │ [ Buscar en todas las provincias ]          role=status
COPIA        │ ┌ ⏱ Mostrando la última consulta guardada el {fecha}. ┐ chip stale
GUARDADA     │ └──────────────────────────────────────────────────────┘ role=status
             │ (lista normal debajo)
ERROR        │ ┃ ⚠ El directorio no está disponible en este momento. role=alert
(503)        │ ┃ No pudimos cargar el directorio en este momento. Sus datos
             │ ┃ no se han perdido. Intente de nuevo en unos minutos o
             │ ┃ escríbanos a info@lmd.gob.do.
             │ ┃ [ Reintentar ]   → Escribir a info@lmd.gob.do
SIN          │ ┃ Sin conexión. Cuando vuelva, la búsqueda se repetirá.  role=status
CONEXIÓN     │ ┃ [ Reintentar ] (aria-disabled, motivo: "Disponible cuando
             │ ┃   vuelva la conexión")
RESTABLECIDA │ Conexión restablecida.                      role=status (3 s, sin animación)
```

### 4.3 Escritorio (≥ 1024 px, 12 columnas)
```
┌─ banda navy ─────────────────────────────────────────────────────────────────────────┐
│ ┌ col 1-5 ───────────────────────────────┐ ┌ col 6-12 (superficie blanca) ──────────┐ │
│ │ H2 Encuentre su municipio               │ │ Visor SIG municipal                    │ │
│ │ Elija la provincia y escriba el nombre. │ │ [miniatura propia con alt] o solo enl. │ │
│ │ Provincia     ( Todas las provincias ▾) │ │ Leyenda: ● Obras en ejecución          │ │
│ │ Municipio o junta (Escriba…        │✕ ) │ │          ■ Concluidas ▲ Licitaciones   │ │
│ │ ┌ panel blanco flotante bajo el campo ┐ │ │ [Abrir el visor SIG (pestaña nueva)]   │ │
│ │ │ listbox · estado · Ver más          │ │ └────────────────────────────────────────┘ │
│ │ └─────────────────────────────────────┘ │                                            │
│ └─────────────────────────────────────────┘                                            │
└──────────────────────────────────────────────────────────────────────────────────────┘
```
En portada el panel flota bajo el campo (z-index sobre la columna del visor, nunca sobre el campo). En una página dedicada `/directorio/` (si se crea), el panel es persistente en col 6-12.

### 4.4 Chip en la tarjeta de dato
```
┌ tarjeta blanca, borde 1 px --lmd-control-border, radio 4 ┐
│ H3 {Indicador}                      (14-16 px, 500, muted)│
│ {valor} {unidad}                    (data 32/40, 700)     │
│ ┌ ⏱ Último dato disponible: {21 de noviembre de 2026} ┐  chip stale  │
│ Fuente: {fuente} (enlace)                                 │
│ Actualizado: <time datetime="{2026-11-21}">{21 de noviembre de 2026}</time> │
│ → Ver datos y metodología: {indicador}                    │
└───────────────────────────────────────────────────────────┘
```

### 4.5 Sello en el pie
Móvil (cerrado por defecto, pestaña hacia arriba):
```
│ [ Sellos NORTIC vigentes  ▲ ]  button aria-expanded=false, 44 px │
abierto:
│ [img 100×100 alt="Sello NORTIC {norma}"]                          │
│ NORTIC {A3:2014}                                                  │
│ Vigente hasta <time datetime="2027-04-01">1 de abril de 2027</time> │
│ Verificado el <time datetime="{aaaa-mm-dd}">{d de mes de aaaa}</time> │
│ → Verificar en OGTIC (se abre en una pestaña nueva)               │
```
Escritorio: fila "Sellos vigentes:" con cada sello en línea (100 × 100 + 3 líneas de texto a la derecha). 0 sellos vigentes → la fila y el botón no existen.

### 4.6 Mantenimiento (sitio completo, 503 + `Retry-After`)
Se aplica tal cual [[Narrativa-y-UX]] §5.7 (identificador, logo, H1 "Estamos mejorando el portal", hora de regreso o "lo reabriremos en cuanto sea seguro", canal urgente: +1 (809) 533-3686 · info@lmd.gob.do; sin menú navegable). Escritorio: contenido centrado en col 3-10.

## 5. Especificación de componentes
| Componente | Medidas | Tokens | Rol y ARIA | Teclado |
|---|---|---|---|---|
| Etiquetas | 14 px (`--lmd-font-size-small`), 500, caja normal | `--lmd-text-on-dark` en banda | `<label for>` | No aplica |
| `<select>` Provincia | alto 48 px, ancho 100 % (móvil), radio 4 | fondo `--lmd-surface`, texto `--lmd-text`, borde `--lmd-control-border` | nativo | nativo; cambiar provincia limpia el municipio (fix HU-T7) |
| Combobox | alto 48 px; texto 16 px (evita zoom en iOS) | igual que el select | `role="combobox"`, `aria-expanded`, `aria-controls`, `aria-activedescendant`, `aria-autocomplete="list"`, `aria-describedby` → ayuda | ↓/↑ mueven la opción activa; Enter elige; Escape cierra la lista y, con la lista cerrada, borra el texto; Tab sale sin elegir |
| Botón Limpiar ✕ | 44 × 44 (icono 20) | icono `--lmd-text-muted` | `<button type="button" aria-label="Borrar el texto escrito">`, sin `tabindex="-1"` | Tab lo alcanza; Enter/Espacio borra, devuelve el foco al campo y anuncia "Búsqueda limpiada." |
| Listbox | máx. 6 opciones visibles, scroll interno | panel `--lmd-surface`, separador `--lmd-divider` (decorativo) | `role="listbox"` con **solo** `role="option"` | por el combobox |
| Opción | mín. 64 px de alto; padding 12/16 | nombre `--lmd-text` 16/600; ubicación y acción `--lmd-text-muted` 14; activa: fondo `--lmd-surface-alt` + barra izquierda 3 px `--lmd-action-primary` | `role="option"`, `aria-selected` en la activa; sin ficha: `aria-disabled="true"` | No aplica (activedescendant) |
| Etiqueta de tipo | 12 px (`min`), 500, padding 2/8, radio 4 | texto `--lmd-text`, borde 1 px `--lmd-control-border`; icono distinto por tipo | texto dentro de la opción | No aplica |
| Región de estado | fuera del listbox, hermana | según estado | `role="status"` (carga, vacío, sin resultados, copia, sin conexión) o `role="alert"` (error) | Reintentar y Ver más son `<button>` |
| Aviso de error | borde izquierdo 4 px | borde `--lmd-action-accent`; título y cuerpo `--lmd-text`; icono decorativo | `role="alert"`; el título no es un encabezado | Reintentar recibe el foco solo si la persona lo pulsó (no al aparecer) |
| Chip "copia" / "último dato" | 14 px, 500, padding 4/8, radio 4, icono reloj 16 | `--lmd-status-stale-ink` / `--lmd-status-stale-bg` | texto plano; en el directorio dentro de `role="status"` | No aplica |
| Sello | imagen 100 × 100 exactos (`--lmd-seal-size`); texto 14 px | texto `--lmd-color-on-dark-soft` sobre `--lmd-surface-strong`; enlace `--lmd-text-on-dark` subrayado | `<img width height alt>`; fechas en `<time datetime>`; enlace por `lmd_external_link()` | Tab; foco blanco |

**Foco**: `outline: var(--lmd-focus-width) solid var(--lmd-focus-color); outline-offset: var(--lmd-focus-offset)`; en la banda navy y el pie, `--lmd-focus-color-on-dark`; en alto contraste, naranja SDD. La opción activa del listbox se marca con fondo + barra (el foco DOM sigue en el campo).

## 6. Estados de UI
| Pantalla | Carga | Vacío | Error | Éxito | Deshabilitado |
|---|---|---|---|---|---|
| Directorio | "Cargando resultados…" + esqueleto estático (sin pulso) | "Elija una provincia o escriba un nombre para empezar." | 503: alerta con Reintentar y correo; sin red: aviso persistente | Lista + "Mostrando {n} de {N} entidades"; copia guardada con chip | Reintentar sin red: `aria-disabled` + motivo; opción sin ficha `aria-disabled` |
| Tarjeta de dato | Render del servidor (no hay carga) | Inválida → no existe; 0 válidas → sección ausente | No aplica (la fuente caída equivale a no renderizar) | Valor + fuente + fecha | No aplica |
| Sellos | No aplica | 0 vigentes → bloque ausente (sin "No hay certificaciones registradas.") | No aplica | Sello con 3 líneas | No aplica |
| Mantenimiento | No aplica | No aplica | Es el propio estado | No aplica | Sin menú navegable |

Sin JS: el combobox no funciona; queda visible el enlace "Abrir el directorio en METM (se abre en una pestaña nueva)" (si `directorio.metm_portal_url` existe) y el visor SIG. Se oculta el campo de texto para no ofrecer un control inerte.

## 7. Microcopy (usted; textos oficiales)
| Clave | Texto |
|---|---|
| Ayuda del directorio | "Elija la provincia y escriba el nombre." |
| Etiquetas | "Provincia" · "Municipio o junta de distrito" · placeholder "Escriba el nombre…" |
| Primera opción | "Todas las provincias" |
| Tipo | "Ayuntamiento" · "Junta de distrito municipal" |
| Acción de opción | "Ver ficha en METM (se abre en una pestaña nueva)" · "Ficha no disponible en línea" |
| Carga | "Cargando resultados…" |
| Conteo | "Mostrando {n} de {N} entidades" · botón "Ver más resultados ({r})" |
| Sin resultados | "No encontramos coincidencias para "{x}" en {provincia}." · "Revise la ortografía." · "Use solo el nombre principal." · "Buscar en todas las provincias" |
| Copia guardada | "Mostrando la última consulta guardada el {fecha}." |
| Error | Título "El directorio no está disponible en este momento." · cuerpo de Copy: "No pudimos cargar el directorio en este momento. Intente de nuevo en unos minutos o escríbanos a info@lmd.gob.do." · "Reintentar" |
| Sin conexión | "Sin conexión. Cuando vuelva, la búsqueda se repetirá." · motivo: "Disponible cuando vuelva la conexión." · "Conexión restablecida." |
| Limpiar | nombre accesible "Borrar el texto escrito" · anuncio "Búsqueda limpiada." |
| Chip de dato | "Último dato disponible: {fecha}" |
| Sello | "Vigente hasta {d de mes de aaaa}" · "Verificado el {d de mes de aaaa}" · "Verificar en OGTIC (se abre en una pestaña nueva)" · botón móvil "Sellos NORTIC vigentes" |
| Sin JS | "Abrir el directorio en METM (se abre en una pestaña nueva)" |

Se retiran: "SELECCIONA PROVINCIA", "Escribe o busca", "Revisa la ortografía", "Consultando directorio oficial...", "Todas las provincias (31 + D.N.)", "Mostrando información guardada localmente…" (no indica fecha) y "No hay certificaciones registradas.".

## 8. Design system aplicado
No existe `design-system/<proyecto>/MASTER.md`; el contrato es [[Direccion de Arte - Big Idea]] §3 (`tokens.css` en el padre). Tokens usados: `--lmd-surface-strong`, `--lmd-surface`, `--lmd-surface-alt`, `--lmd-text`, `--lmd-text-muted`, `--lmd-text-on-dark`, `--lmd-color-on-dark-soft`, `--lmd-action-primary`, `--lmd-action-accent`, `--lmd-control-border`, `--lmd-divider`, `--lmd-status-stale-ink/bg`, `--lmd-focus-*`, `--lmd-font-size-small/min/body/data`, `--lmd-space-2/3/4/6`, `--lmd-radius`, `--lmd-target-min`, `--lmd-seal-size`. Ningún token nuevo.

## 9. Contraste verificado (WCAG 2.x, luminancia relativa)
| Par | Ratio | Uso | Veredicto |
|---|---|---|---|
| `#FFFFFF` / `#001938` | 17,56:1 | H2 y etiquetas en banda; enlaces del pie | AAA |
| `#D6E3FF` / `#001938` | 13,62:1 | ayuda en banda; texto del sello | AAA |
| `#111C2C` / `#FFFFFF` | 17,12:1 | nombre de entidad, mensajes | AAA |
| `#43474F` / `#FFFFFF` | 9,32:1 | ubicación, acción de opción | AAA |
| `#43474F` / `#F3F3F3` | 8,40:1 | texto secundario de la opción activa | AAA (calculado aquí: L 0,0627 frente a 0,8963) |
| `#111C2C` / `#F3F3F3` | 15,43:1 | nombre en opción activa | AAA (calculado aquí: L 0,0113 frente a 0,8963) |
| `#92400E` / `#FEF3C7` | 6,37:1 | chips de copia y de último dato | AA |
| `#DC052D` / `#FFFFFF` | 5,12:1 | borde del aviso de error (no texto, ≥ 3:1) | Cumple 1.4.11 |
| `#003670` / `#FFFFFF` | 11,92:1 | barra de opción activa, foco | Cumple |
| `#64748B` / `#FFFFFF` | 4,76:1 | borde de campos y etiqueta de tipo | Cumple 1.4.11 |
| `#FFFFFF` (foco) / `#001938` | 17,56:1 | anillo de foco en banda y pie | Cumple |
| Alto contraste: `#FFBA00` / `#000000` | 12,28:1 | enlaces y foco | AAA |
| Alto contraste: `#DC052D` / `#000000` | 4,10:1 | borde de error (no texto) | Cumple 1.4.11 |

Regla derivada: el título del error va en `--lmd-text`, no en rojo, porque `#A50E1E` sobre negro (alto contraste) da 2,68:1.

## 10. Checklist WCAG 2.2 AA
- [x] Contraste ≥ 4,5:1 en texto y ≥ 3:1 en bordes y foco (tabla 9).
- [x] Limpiar, Reintentar, Ver más y "Buscar en todas las provincias" ≥ 44 × 44 px; opciones ≥ 64 px de alto.
- [x] Foco visible en todo control; Limpiar ya no tiene `tabindex="-1"`.
- [x] Teclado: flechas, Enter, Escape (cerrar lista y luego borrar), Tab; ningún atajo de una sola tecla.
- [x] Listbox solo con `option` (ARIA 1.2); acciones y mensajes fuera.
- [x] Estado nunca solo por color: tipo en texto, chip con icono y texto, error con título.
- [x] Pestaña nueva anunciada en texto visible antes de activar (3.2.2, B2 3.03.2).
- [x] Mensajes en `role="status"` / `role="alert"` sin mover el foco (4.1.3).
- [x] Reflujo a 320 px y texto al 125 %: sin alturas fijas; la opción crece en alto.
- [x] Sin movimiento: esqueleto estático; con `prefers-reduced-motion` sin transiciones.

## 11. Responsive
≤ 639 px: una columna, panel bajo el campo a ancho completo, visor como enlace bajo el formulario. 640-1023 px: formulario 8/8 columnas, visor debajo. ≥ 1024 px: formulario col 1-5 y visor col 6-12. Ninguna información de la opción se oculta en móvil (nombre, tipo, ubicación y acción en todos los anchos).

## 12. Decisiones visuales para README
- **Directorio honesto:** si METM no responde, el portal lo dice, ofrece Reintentar y el correo institucional, y no muestra ninguna entidad simulada. La copia guardada siempre indica su fecha.
- **Ficha en METM avisada:** cada sugerencia indica antes de elegirla que la ficha se abre en METM en una pestaña nueva. Sin URL válida se lee "Ficha no disponible en línea".
- **Sellos como afirmación jurídica:** solo aparecen en el pie, vigentes y con fecha de verificación. Sin sellos vigentes el bloque no existe.

## 13. Necesidades de datos para el arquitecto
- Directorio: provincias (código ONE y nombre), entidades (nombre, tipo, municipio, provincia, URL de ficha), total y paginación, `meta.frescura` y `meta.actualizado_en` para el chip, código de error tipificado para distinguir 503 de 400.
- Canal alterno: `institucional.correo` (hoy info@lmd.gob.do) y, si se quiere, `institucional.telefono`.
- Sin JS: `directorio.metm_portal_url`.
- Indicadores: `estado_frescura` y `fecha_corte` ya formateada en español.
- Sellos: norma y versión, imagen oficial, vencimiento, fecha de verificación, URL de verificación.
- Mantenimiento: fecha y hora de regreso (opcional) y canal urgente.

## 14. Preguntas abiertas
1. [RESUELTA 2026-11-21] Se retiró la frase sobre datos perdidos del error; texto neutral y veraz.
2. [RESUELTA 2026-11-21, Q9 de fecha] Formato unificado: texto visible "21 de noviembre de 2026" (sin cero inicial) y `datetime` ISO 8601.
3. Sin JS: ¿se acepta el enlace de respaldo al portal general de METM? Requiere `directorio.metm_portal_url`.
4. Se mantienen abiertas Q4 (responsable de sellos e indicadores) y la lista exacta de hosts de METM (HU-03.1).

## 15. Trazabilidad
| Elemento | Criterio |
|---|---|
| Alerta 503 sin entidades, Reintentar y canal | CA-06, HU-11.1 |
| Eliminación de cifras y textos retirados | CA-01, CA-02 |
| Chip copia guardada | HU-12.1 (CA-07, parte visible) |
| Opción con aviso, URL `https`, "Ficha no disponible en línea", usted, listbox limpio, Limpiar 44 | HU-12.3 · A2 2.01.i.i, 7.01.f-g, 7.01.z · B2 3.03.2.a-b, 3.03.3.a-c |
| Chip "Último dato disponible" | HU-11.3 |
| Sello en el pie, sin mensaje vacío | CA-08, HU-11.2 · A2 3.02.f, 4.01.h |
| Mantenimiento | HU-11.4 · A2 4.01.h |

Comandos `search.py` (ui-ux-pro-max ~g3, intérprete `python`): ver tabla común en [[UX - cabecera-pie-migas-y-herramientas]] §15. Para esta nota: `"loading skeleton" --domain ux` (estado ocupado accesible, espacio reservado para evitar saltos: aplicado al esqueleto estático) y `"focus visible" --domain ux` (anillo visible, foco no tapado). El design system no se persistió con `--persist` (escribiría en el repo; la memoria vive en el vault).

Diseño UX listo para el arquitecto.
