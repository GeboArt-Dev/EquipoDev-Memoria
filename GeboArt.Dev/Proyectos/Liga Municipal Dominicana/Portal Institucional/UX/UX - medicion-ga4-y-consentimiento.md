---
tags: [portal-institucional-lmd, ux]
fecha: 2026-11-21
historia: HU-PR2
spec: "[[Spec - medicion-ga4-y-consentimiento]]"
estado: listo para ADR de feature (condicionado a HU-00.2 y a los textos de Jurídica, HU-04.1)
---
# UX - Banner de consentimiento de medición (GA4)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Spec: [[Spec - medicion-ga4-y-consentimiento]] · Base: [[Narrativa-y-UX]] §4.4, §4.5 · Texto: [[Politica de Cookies y Banner]] (borrador, pendiente de Jurídica) · Tokens: [[Direccion de Arte - Big Idea]] §3 · Decisión: [[Decision - Aprobacion ADR Sistema 2026-11-19]] (GA4, Consent Mode v2, banner obligatorio)

Alcance: banner propio (móvil y escritorio), panel "Configurar preferencias", confirmación, reapertura desde el pie, alto contraste e impresión. La carga de GA4 y los eventos (HU-17.2 a HU-17.4) no tienen interfaz; solo se fija qué ve la persona.

## 1. Historias cubiertas
| Historia | Qué diseña esta nota | Criterios |
|---|---|---|
| HU-17.1 | Banner con dos botones de igual peso, no bloqueante, nombre accesible, enlace a privacidad, reapertura, nueva versión | B2; WCAG 2.4.11 |
| HU-17.2 | Qué ocurre en pantalla al aceptar, rechazar y revocar | CA-12 (sin peticiones antes de decidir: el banner no carga nada de Google) |
| HU-17.3 / HU-17.4 | Sin interfaz; el banner no emite eventos | CA-13 |

## 2. Recomendación y justificación de stack visual
Componente propio del padre (`components/consentimiento.php`, ADR §2) con clases `lmd-` y tokens; **sin plataforma de gestión de consentimiento de terceros** (añadiría un dominio y cookies antes de la decisión, contra CA-12). Sin JS el banner no se muestra: sin JS no se puede cargar GA4, así que no hay nada que consentir.

## 3. Flujos
**Primera visita**
1. La página se carga; una cookie `lmd_consent` ausente o con versión anterior hace visible el banner (sin desplazar el contenido: es fijo abajo).
2. El foco **no** se mueve al banner (no interrumpe). En el DOM va justo después de la cabecera y antes de `<main>`, para que con teclado se alcance tras el menú; "Saltar al contenido" lo salta.
3. La persona elige:
   - **Aceptar** → se guarda `m1`; el banner se oculta; anuncio "Su preferencia se guardó."; GA4 se carga desde ese momento.
   - **Rechazar** → se guarda `m0`; el banner se oculta; mismo anuncio; nada se carga.
   - **Configurar preferencias** → el banner se amplía con el panel (en el mismo lugar); la persona activa o no "Medición" y pulsa "Guardar preferencias", "Aceptar todas" o "Rechazar todas".
4. Tras decidir, el foco va a `<main>` si estaba dentro del banner.
5. Si la persona no decide, puede leer y navegar todo; el banner reaparece en cada página hasta que decida.

**Reabrir o revocar**: pie → Infórmate → "Preferencias de privacidad" (botón) → el banner se abre con el panel desplegado, el estado actual visible ("Medición: aceptada el {fecha}" o "Medición: rechazada el {fecha}") y el foco en su título. Al rechazar tras haber aceptado → se borran las cookies `_ga*`, anuncio "Su preferencia se guardó. La medición quedó desactivada." Escape o "Cerrar" cierran sin cambiar la decisión y devuelven el foco al botón del pie.

**Nueva versión del texto** (`consentimiento_version` sube): el banner vuelve a aparecer como en la primera visita.

**Caminos de error**: cookies bloqueadas por el navegador → la decisión no se puede guardar; tras pulsar, se anuncia "No pudimos guardar su preferencia porque su navegador bloquea las cookies. La medición sigue desactivada." y el banner se oculta en esa página (vuelve en la siguiente). GA4 no carga (bloqueador) → sin mensaje: no afecta a la persona.

## 4. Wireframes

### 4.1 Banner, móvil (≤ 400 px), fijo abajo
```
                (contenido de la página, legible y navegable)
┌──────────────────────────────────────────┐ borde superior 2 px --lmd-control-border
│ H2 Su privacidad y las cookies           │ h3 visual 20/600
│ Usamos cookies necesarias para que el    │ body 16, máx. 50 vh; si no cabe,
│ portal funcione y recordar sus           │ el texto se desplaza dentro de una
│ preferencias. Con su permiso, también    │ región con tabindex=0 y los botones
│ usamos cookies de medición (Google       │ quedan siempre visibles
│ Analytics) para saber qué partes del     │
│ portal se usan y mejorarlas. No usamos   │
│ cookies de publicidad. Puede cambiar su  │
│ decisión en cualquier momento.           │
│ ┌──────────────────┐ ┌──────────────────┐│ 2 botones idénticos, 50 % c/u,
│ │     Aceptar      │ │     Rechazar     ││ 48 px de alto
│ └──────────────────┘ └──────────────────┘│
│ [Configurar preferencias]                │ botón con estilo de enlace, 44 alto
│ → Política de cookies · → Política de    │
│   privacidad                             │
└──────────────────────────────────────────┘
```

### 4.2 Panel "Configurar preferencias" (dentro del banner)
```
│ H3 Configurar preferencias                                   │
│ ┌ Necesarias ───────────────────────── Siempre activas ┐     │ texto, no control
│ │ Recuerdan su decisión sobre cookies y sus             │     │
│ │ preferencias de texto y contraste…                    │     │
│ └───────────────────────────────────────────────────────┘     │
│ ┌ Medición (Google Analytics) ────────── [ ○  Desactivada ] ┐ │ role=switch 44×44,
│ │ Datos agregados y seudónimos de uso del portal…           │ │ aria-checked=false
│ └───────────────────────────────────────────────────────────┘ │
│ Estado actual: Medición rechazada el {12/11/2026}  (solo al reabrir)
│ [Guardar preferencias] [Aceptar todas] [Rechazar todas]       │ 3 idénticos; en móvil
│ [Cerrar]  (solo al reabrir)                                   │ apilados a 100 %
```

### 4.3 Banner, escritorio (≥ 1024 px)
```
┌───────────────────────────────────────────────────────────────────────────────────────┐
│ H2 Su privacidad y las cookies                                                         │
│ Usamos cookies necesarias… (col 1-8, máx. 70ch)        │ [  Aceptar  ] [ Rechazar  ]   │ col 9-12
│ → Política de cookies · → Política de privacidad       │ [Configurar preferencias]     │
└───────────────────────────────────────────────────────────────────────────────────────┘
```
Ancho completo, contenedor 1200 px, alto típico 120-160 px. El panel se abre hacia arriba dentro del mismo banner.

### 4.4 Confirmación
```
(banner oculto)  región role=status fija en el DOM, visualmente oculta:
"Su preferencia se guardó."
```

## 5. Especificación de componentes
| Componente | Medidas | Tokens | Semántica y ARIA | Teclado |
|---|---|---|---|---|
| Contenedor | `position: fixed; inset-inline: 0; bottom: 0`; padding 16 móvil / 24 escritorio; máx. 50 vh | fondo `--lmd-surface`, borde superior 2 px `--lmd-control-border`; sin sombra | `<section role="region" aria-label="Preferencias de privacidad">` con `<h2>` visible; ver pregunta 2 | Tab llega tras la cabecera; Escape solo cierra en la reapertura |
| Compensación de espacio | `padding-bottom` del `body` y `scroll-padding-bottom` = alto real del banner (medido al mostrarse y al cambiar el tamaño) | — | Evita que el banner tape el foco (2.4.11) y el final del contenido | — |
| Región de texto | si el texto supera el espacio, `overflow-y: auto` | — | `tabindex="0"`, `aria-label="Texto sobre cookies"` solo cuando hay desbordamiento | Flechas desplazan |
| Aceptar / Rechazar | **idénticos**: alto 48 px, ancho igual (50 % móvil; mín. 160 px escritorio), 16/600, radio 4 | fondo `--lmd-action-primary`, texto `--lmd-action-primary-on`; hover: fondo `--lmd-surface-strong`; los dos mismos estados | `<button type="button">`; nombre "Aceptar cookies de medición" / "Rechazar cookies de medición" (empiezan con el texto visible, 2.5.3) | Enter/Espacio; orden Aceptar → Rechazar como el borrador |
| Configurar preferencias | alto 44 px | texto `--lmd-link` subrayado | `<button aria-expanded aria-controls>` | Enter/Espacio |
| Interruptor de Medición | 44 × 44 de área (pista 40 × 24) + texto de estado | pista apagada: borde `--lmd-control-border` sobre `--lmd-surface`; encendida: `--lmd-action-primary`; texto "Activada"/"Desactivada" visible | `<button role="switch" aria-checked>` con `aria-labelledby` al nombre de la categoría | Espacio/Enter |
| Necesarias | sin control | texto "Siempre activas" `--lmd-text` 500 | texto, no un control deshabilitado | — |
| Botones del panel | iguales entre sí y a Aceptar/Rechazar | igual | `<button>` | — |
| Cerrar (reapertura) | 44 alto | botón de contorno: `--lmd-surface`, texto `--lmd-action-primary`, borde `--lmd-control-border` | `<button>` | Escape equivale |
| Anuncio | — | — | `role="status"` persistente en el `body` | — |
| Botón del pie | como enlace del pie | `--lmd-text-on-dark` subrayado | `<button type="button" aria-controls>` | Enter/Espacio |

**Foco:** anillo `--lmd-focus-color` (2 px, offset 2) sobre el fondo blanco del banner; en alto contraste, naranja.
**Impresión:** el banner no se imprime.
**Prohibido:** casillas premarcadas, cerrar con "X" sin decidir en la primera visita, colores distintos entre Aceptar y Rechazar, textos de presión.

## 6. Estados de UI
| Estado | Qué se ve |
|---|---|
| Sin decisión (o versión nueva) | Banner visible en cada página |
| Panel abierto | Banner ampliado con categorías y 3 botones |
| Guardando | Instantáneo; sin indicador de carga |
| Éxito | Banner oculto + "Su preferencia se guardó." |
| Revocación | "Su preferencia se guardó. La medición quedó desactivada." |
| Error (cookies bloqueadas) | Anuncio de que no se pudo guardar; medición desactivada |
| Vacío | No aplica |
| Deshabilitado | Ningún botón se deshabilita; "Necesarias" no es un control |
| Sin JS | Banner ausente (no hay medición posible) |
| Constante de GA4 sin definir | Banner ausente (`medicion.proveedor = ninguno`); el botón del pie tampoco aparece |

## 7. Microcopy (borrador de [[Politica de Cookies y Banner]], pendiente de Jurídica)
| Clave | Texto |
|---|---|
| Título | "Su privacidad y las cookies" |
| Cuerpo | "Usamos cookies necesarias para que el portal funcione y recordar sus preferencias. Con su permiso, también usamos cookies de medición (Google Analytics) para saber qué partes del portal se usan y mejorarlas. No usamos cookies de publicidad. Puede cambiar su decisión en cualquier momento." |
| Botones | "Aceptar" · "Rechazar" (nombres "Aceptar cookies de medición" · "Rechazar cookies de medición") |
| Enlaces | "Configurar preferencias" · "Política de cookies" · "Política de privacidad" |
| Panel | "Necesarias" · "Siempre activas" · "Recuerdan su decisión sobre cookies y sus preferencias de texto y contraste. Sin ellas el portal no puede ofrecer esas funciones." · "Medición (Google Analytics)" · "Datos agregados y seudónimos de uso del portal, para mejorarlo y para informes de uso a la institución. Solo se activa si usted la acepta." · "Activada" / "Desactivada" · "Guardar preferencias" · "Aceptar todas" · "Rechazar todas" · "Cerrar" |
| Estado actual | "Medición: aceptada el {d de mes de aaaa}" · "Medición: rechazada el {d de mes de aaaa}" |
| Anuncios | "Su preferencia se guardó." · "Su preferencia se guardó. La medición quedó desactivada." · "No pudimos guardar su preferencia porque su navegador bloquea las cookies. La medición sigue desactivada." |
| Pie | "Preferencias de privacidad" |

## 8. Design system aplicado
Contrato: [[Direccion de Arte - Big Idea]] §3 (sin `MASTER.md`). Tokens: `--lmd-surface`, `--lmd-surface-strong`, `--lmd-text`, `--lmd-link`, `--lmd-action-primary(-on)`, `--lmd-control-border`, `--lmd-focus-*`, `--lmd-font-size-h3/body/small`, `--lmd-space-4/6`, `--lmd-radius`, `--lmd-target-min`, `--lmd-container-max`. Sin tokens nuevos.

## 9. Contraste verificado
| Par | Ratio | Uso |
|---|---|---|
| `#111C2C` / `#FFFFFF` | 17,12:1 | título y cuerpo |
| `#FFFFFF` / `#003670` | 11,92:1 | Aceptar y Rechazar (idénticos) |
| `#FFFFFF` / `#001938` | 17,56:1 | hover de ambos botones |
| `#003670` / `#FFFFFF` | 11,92:1 | enlaces, Cerrar, anillo de foco |
| `#64748B` / `#FFFFFF` | 4,76:1 | borde superior del banner y del interruptor (≥ 3:1) |
| `#003670` / `#FFFFFF` | 11,92:1 | pista del interruptor encendida (≥ 3:1) |
| Alto contraste: `#000000` / `#FFBA00` | 12,28:1 | botones (texto negro sobre naranja) |
| Alto contraste: `#FFFFFF` / `#000000` | 21:1 | texto del banner; borde `--lmd-control-border` blanco |

## 10. Checklist WCAG 2.2 AA
- [x] Contraste (tabla 9); ambos botones con el mismo color, tamaño y peso.
- [x] Objetivos ≥ 44 × 44 px (botones de 48 px de alto).
- [x] Foco visible y **no tapado** (2.4.11): compensación con `scroll-padding-bottom` y `padding-bottom`.
- [x] Teclado completo; sin trampa de foco (no es modal); Escape en la reapertura.
- [x] No bloquea lectura ni navegación; no mueve el foco al aparecer.
- [x] Interruptor con `role="switch"`, estado en texto ("Activada"/"Desactivada"), no solo color.
- [x] Confirmación como mensaje de estado (4.1.3).
- [x] Reflujo a 320 px y texto al 125 %: banner ≤ 50 vh con región desplazable; los botones siempre visibles.
- [x] Etiqueta en el nombre (2.5.3).

## 11. Responsive
≤ 639 px: una columna; Aceptar/Rechazar en una fila al 50 % (si el texto al 125 % no cabe, se apilan a 100 %, mismo tamaño); panel con botones apilados. 640-1023 px: texto arriba, botones en fila a la derecha. ≥ 1024 px: wireframe 4.3. Ningún texto se recorta en móvil.

## 12. Decisiones visuales para README
- **Decidir con la misma facilidad:** "Aceptar" y "Rechazar" son idénticos en tamaño, color, peso y posición. Antes de decidir no se carga nada de Google.
- **Banner que no estorba:** fijo abajo, sin bloquear la lectura y sin tapar el foco; se reabre desde "Preferencias de privacidad" en el pie.

## 13. Necesidades de datos para el arquitecto
- `medicion.proveedor` y presencia de la constante `LMD_GA4_MEASUREMENT_ID` (si falta, no hay banner).
- `medicion.consentimiento_version` y cookie `lmd_consent` (versión, decisión, fecha) para mostrar "Estado actual".
- URL de la política de privacidad (`enlaces_legales.privacidad_page_id`) y de la política de cookies (falta en el ADR).
- Textos aprobados por Jurídica (HU-04.1).

## 14. Preguntas abiertas
1. **[RESUELTA 2026-11-21: se usa "Aceptar"/"Rechazar" y la Spec se actualizó] Etiquetas de los botones:** la Spec (HU-17.1) dice "Aceptar medición" y "Solo necesarias"; el borrador legal y la decisión transmitida dicen "Aceptar" y "Rechazar". Se diseña con "Aceptar"/"Rechazar" y nombres accesibles "… cookies de medición". ¿Se actualiza la Spec? Sin cambio, QA no podrá cerrar ese criterio tal como está escrito.
2. **[RESUELTA 2026-11-21: `role="region"` con nombre "Preferencias de privacidad", no diálogo modal] Rol y nombre:** el borrador pide `role="dialog"` no modal con `aria-labelledby` al título; la Spec pide nombre "Preferencias de privacidad". Se propone `role="region"` con `aria-label="Preferencias de privacidad"` (un diálogo no modal que no recibe el foco confunde a los lectores de pantalla). ¿Se acepta?
3. **Enlace del pie:** "Preferencias de privacidad" (Spec) frente a "Preferencias de cookies" (borrador). Se usa el de la Spec.
4. Página de la política de cookies: se añade `paginas.cookies` al esquema del ADR (2026-11-21).
5. Duración de la decisión: el ADR fija ≤ 12 meses y el borrador propone 6. Lo decide Jurídica; no cambia el diseño.

## 15. Trazabilidad
| Elemento | Criterio |
|---|---|
| Botones idénticos, teclado, foco no tapado | HU-17.1 · WCAG 2.4.11 · prueba V3 de la Matriz |
| No bloqueante, nombre accesible, enlace a privacidad | HU-17.1 |
| Reapertura desde el pie; nueva versión | HU-17.1 |
| Cookie propia necesaria ≤ 12 meses, sin identificar | HU-17.1 (ADR: `lmd_consent`) |
| Nada de Google antes de decidir; revocación borra `_ga*` | CA-12 · HU-17.2 |
| Banner sin eventos | CA-13 |
| Microcopy de Jurídica | HU-17.1 (dependencia HU-04.1) |

Comandos `search.py`: `"cookie consent banner" --domain ux` y reintento `"privacy consent" --domain ux`: 0 resultados en ambos (**fallback sin coincidencia**). Se aplicaron `"focus visible" --domain ux` (foco no tapado con scroll-padding) y `"auto play motion" --domain ux` (sin movimiento). Tabla común en [[UX - cabecera-pie-migas-y-herramientas]] §15.

Diseño UX listo para el arquitecto.
