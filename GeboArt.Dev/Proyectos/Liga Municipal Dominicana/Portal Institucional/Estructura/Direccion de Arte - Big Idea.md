---
tags: [portal-institucional-lmd, estructura, branding]
tipo: direccion-de-arte
etapa_respira: "Estructura (E)"
autor: creative-director
fecha: "2026-11-19"
estado: "propuesta - requiere aprobacion del dueno"
---

# Dirección de Arte y Big Idea: Portal Institucional LMD

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Antecedentes: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] · [[Decision - Aprobacion Revelacion 2026-11-19]] · [[Brechas - A2 2023 y B2 2017]]

**Diagnóstico creativo.** El portal no tiene un problema de estética, sino de credibilidad: hoy conviven tres sistemas visuales (Bootstrap, Kit SDD y Tailwind en runtime), cuatro familias tipográficas (Poppins, Inter, Roboto y DM Sans), dos rojos y tres azules institucionales sin jerarquía, y una portada que se apoya en cifras sin fuente, relleno ficticio y un sello vencido `[Seguro]`. La dirección de arte se diseña para que **cada elemento visible sea verificable**: la sofisticación aquí es sobriedad, precisión y dato con procedencia, no decoración.

Taxonomía: `[Seguro]` verificado en código, kit SDD, norma o vault · `[Probable]` inferido con evidencia parcial · `[Especulando]` hipótesis sin evidencia directa.

Fuentes leídas: Perfil-Cliente v2.1, Decisión de aprobación 2026-11-19, Brechas A2/B2, Kit SDD v1.0.3 (`styles.css`, plantilla `index.html` v1.0.15 y `style.css`), tema padre (`assets/css/home-portal.css`, `components.css`, `header.css`, `layout.css`, `assets/img/Logo_LMD_*.svg`, `front-page.php`).

---

## 1. Big Idea y concepto rector

### 1.1 Big Idea: **"Cada municipio cuenta."**

Doble lectura deliberada:
- **Cuenta = importa.** La LMD existe para representar y fortalecer a todos los gobiernos locales por igual, del ayuntamiento más grande a la junta de distrito más pequeña.
- **Cuenta = se cuenta, se mide.** Cada municipio tiene datos, autoridades, contactos y ubicación consultables, con fuente y fecha.

**Promesa central:** en este portal, todo lo que se afirma sobre los gobiernos locales se puede comprobar: dónde está, quién lo dirige, cuál es el dato, de dónde sale y cuándo se actualizó.

**Concepto rector (regla de diseño):** *el dato antes que el adjetivo; el territorio antes que la institución.* La portada no abre con un autorretrato de la LMD, sino con el territorio municipal (directorio y mapa) y con cifras vivas con procedencia. La institución se legitima por lo que pone a disposición, no por lo que dice de sí misma.

**Arquitectura narrativa de la portada** (orden de lectura, mobile-first):
1. **Territorio**: buscador del directorio (combobox existente) y acceso al visor SIG. Es la tarea principal de alcaldes, técnicos, medios y ciudadanos `[Probable]`.
2. **Dato**: 3 a 4 tarjetas de dato en línea con fuente y fecha (sección 5.3). Si no hay dato verificable, la sección no se renderiza (A2 4.01.h).
3. **Servicio**: servicios de la LMD y formación (ICAM).
4. **Rendición de cuentas**: transparencia, datos abiertos (organización LMD en datos.gob.do) y sellos vigentes.
5. **Actualidad**: noticias reales con lugar, fecha y fuente.

**Tono de voz:** institucional, claro y verificable. Frases cortas, verbos en indicativo, cero superlativos ("líder", "máxima", "100%") salvo que un tercero los certifique con documento enlazado. Siglas desglosadas en la primera mención (A2 2.01.c.v). Español con tildes completas (brecha U9).

**Ángulos de impacto:**
- *Racional* (fiscalizadores, OGTIC, medios, academia): procedencia explícita, fechas, datos abiertos descargables, coherencia SDD. Justificación: el primer lector crítico del portal en 2027 es el auditor de recertificación `[Seguro]` (meta del proyecto).
- *Emocional* (alcaldes, directores de juntas, ciudadanía): "mi municipio aparece, con su nombre y su gente". El directorio y el mapa nombran a cada gobierno local; la fotografía muestra trabajo municipal real, no escenas genéricas.

### 1.2 Alternativas descartadas

| Alternativa | Por qué se descartó |
|---|---|
| **"La casa de los municipios"** (concepto de pertenencia y acogida) | Es cálido pero autorreferencial: pone a la institución en el centro y no al territorio ni al dato. Empuja hacia fotografía de recepción, protocolo y autoridades, que es justo la estética genérica de portal gubernamental. No aporta ninguna regla de diseño verificable y no corrige el problema raíz (credibilidad) `[Probable]`. |
| **"Gobierno local en tiempo real"** (concepto de inmediatez y tablero en vivo) | Promete algo que la infraestructura no puede sostener con honestidad: el directorio usa caché de 300 s con stale-while-revalidate, los conjuntos de datos abiertos son de periodicidad anual o periódica, y el fallback de METM hoy sirve fixtures marcados como `origin` `[Seguro]`. Prometer "tiempo real" repetiría el error de las cifras "98.4%" y "100%": una afirmación que el sistema no respalda. También invita a contadores animados y tableros en movimiento, en conflicto con A2 7.01.w y WCAG 2.2.2. |

---

## 2. Dirección de arte

### 2.1 Principios

1. **SDD primero.** Los componentes y primitivas del Kit SDD se heredan sin reinterpretarlos. Lo propio de la LMD vive en una capa semántica `--lmd-*` encima del SDD, nunca en sustitución.
2. **Una sola familia CSS.** Se retiran Tailwind en runtime y los estilos inline con `!important`. Bootstrap queda solo como rejilla mientras el ADR decide su retiro `[Probable]`.
3. **Procedencia visible.** Todo número, sello o afirmación de cumplimiento lleva fuente enlazada y fecha. Sin fuente, no se publica.
4. **Nada depende solo del color.** Estado, tipo y categoría siempre llevan texto o forma además del color (WCAG 1.4.1, A2 7.01.f).

### 2.2 Paleta con ratios de contraste calculados

Cálculo: luminancia relativa WCAG 2.x (sRGB linealizado; L = 0,2126 R + 0,7152 G + 0,0722 B; ratio = (L1 + 0,05) / (L2 + 0,05)). Valores calculados a mano en este documento `[Seguro]` en cuanto a método; se recomienda que QA los reconfirme con herramienta (axe o un contrast checker) antes de cerrar B2 `[Probable]`.

**Primitivas** (origen entre paréntesis):

| Token primitivo | Hex | Origen | Uso |
|---|---|---|---|
| `--color-blue-dark` | `#003670` | SDD heredado `[Seguro]` (`styles.css:8`) | Primario: enlaces, titulares, botones primarios, foco en fondo claro |
| `--color-blue` | `#0087FF` | SDD heredado `[Seguro]` | Solo elementos no textuales (iconos, trazos de mapa, indicadores); nunca texto de cuerpo |
| `--color-red` | `#DC052D` | SDD heredado `[Seguro]` | Acento: CTA secundario, etiquetas de alerta, filete de sección |
| `--color-gray` | `#6D6D6D` | SDD heredado `[Seguro]` | Texto terciario sobre blanco |
| `--color-gray-light` | `#F3F3F3` | SDD heredado `[Seguro]` | Superficie alterna |
| `--color-orange` | `#FFBA00` | SDD heredado `[Seguro]` | Solo en modo alto contraste (enlaces y foco sobre negro) y sobre fondos oscuros |
| `--lmd-color-navy-deep` | `#001938` | LMD propio, ya presente en `home-portal.css:9` `[Seguro]` | Superficies de máxima jerarquía: banda de territorio, pie |
| `--lmd-color-red-strong` | `#A50E1E` | LMD propio (`home-portal.css:15`) `[Seguro]` | Hover y estado activo del acento; texto rojo pequeño |
| `--lmd-color-ink` | `#111C2C` | LMD propio (`home-portal.css:22`) `[Seguro]` | Texto de cuerpo |
| `--lmd-color-muted` | `#43474F` | LMD propio (`home-portal.css:23`) `[Seguro]` | Metadatos (fecha, fuente, lugar) |
| `--lmd-color-canvas` | `#F4F6F9` | LMD propio (`home-portal.css:19`) `[Seguro]` | Lienzo general |
| `--lmd-color-on-dark-soft` | `#D6E3FF` | LMD propio (`home-portal.css:12`) `[Seguro]` | Texto secundario sobre navy |
| `--lmd-color-border-strong` | `#64748B` | LMD propio (ya usado en `home-portal.css`) | Borde de campos de formulario (no texto sobre lienzo) |
| `--lmd-color-border` | `#E2E8F0` | LMD propio | Separadores decorativos únicamente |
| `--lmd-color-ok` | `#15803D` | LMD propio (`home-portal.css:17`) | Estado "vigente / actualizado", siempre con texto |
| `--lmd-color-warn-ink` / `--lmd-color-warn-bg` | `#92400E` / `#FEF3C7` | LMD propio (ya presentes) | Estado "dato desactualizado" |

**Se retiran** `[Seguro]` en cuanto a presencia en código: `#002D5D` y `#0A2540` (azules duplicados que compiten con el SDD `#003670`), `#BB001E` (segundo rojo; se unifica en el rojo SDD), `#2ECC71` y `#9370F0` del SDD para texto (no pasan contraste) y las familias de color Tailwind (`#0284C7`, `#D97706`, `#059669`). Si Comunicaciones de la LMD acredita que `#002D5D` es color oficial del manual de marca, se reincorpora como `--lmd-color-brand` y sustituye a `#001938` `[Especulando]`: hoy no hay manual de marca en el vault ni en el repositorio.

**Matriz de contraste** (AA: texto normal ≥ 4,5:1; texto grande ≥ 3:1; componentes y foco ≥ 3:1):

| Primer plano | Fondo | Ratio | Veredicto y regla |
|---|---|---|---|
| `#111C2C` ink | `#FFFFFF` | 17,12:1 | AAA. Texto de cuerpo |
| `#111C2C` ink | `#F4F6F9` canvas | 15,82:1 | AAA |
| `#003670` blue-dark | `#FFFFFF` | 11,92:1 | AAA. Enlaces y titulares |
| `#003670` blue-dark | `#F4F6F9` | 11,01:1 | AAA |
| `#FFFFFF` | `#003670` | 11,92:1 | AAA. Botón primario |
| `#FFFFFF` | `#001938` navy-deep | 17,56:1 | AAA. Pie y banda de territorio |
| `#D6E3FF` | `#001938` | 13,62:1 | AAA. Texto secundario en pie |
| `#43474F` muted | `#FFFFFF` | 9,32:1 | AAA. Metadatos |
| `#43474F` muted | `#F4F6F9` | 8,61:1 | AAA |
| `#6D6D6D` gray SDD | `#FFFFFF` | 5,17:1 | AA |
| `#6D6D6D` gray SDD | `#F3F3F3` | 4,66:1 | AA (límite; no usar para texto < 14 px) |
| `#DC052D` red SDD | `#FFFFFF` | 5,12:1 | AA. Texto de acento |
| `#DC052D` red SDD | `#F4F6F9` | 4,73:1 | AA (límite) |
| `#FFFFFF` | `#DC052D` | 5,12:1 | AA. Botón de acento |
| `#A50E1E` red-strong | `#FFFFFF` | 7,83:1 | AAA. Hover del acento |
| `#15803D` ok | `#FFFFFF` | 5,02:1 | AA. Etiqueta "Vigente" |
| `#92400E` | `#FEF3C7` | 6,37:1 | AA. Etiqueta "Dato desactualizado" |
| `#FFBA00` orange | `#000000` | 12,28:1 | AAA. Enlaces en modo alto contraste |
| `#0087FF` blue SDD | `#FFFFFF` | 3,55:1 | **Falla para texto normal.** Solo iconos, trazos y texto ≥ 24 px (o ≥ 18,66 px en negrita) |
| `#64748B` | `#FFFFFF` | 4,76:1 | AA. Válido como borde de campo (≥ 3:1) |
| `#64748B` | `#F4F6F9` | 4,40:1 | **Falla para texto normal** sobre lienzo. Hoy se usa así en `home-portal.css` `[Seguro]`: migrar esos textos a `#43474F` |
| `#E2E8F0` border | `#FFFFFF` | 1,23:1 | Solo decorativo. **Prohibido** como único borde de campo o control |
| `#DC052D` red SDD | `#001938` | ≈ 3,4:1 `[Probable]` | Prohibido como texto sobre navy |
| `#BB001E` (a retirar) | `#002D5D` | 2,04:1 | **Falla.** Combinación presente hoy en el hero; justifica la retirada |
| `#2ECC71` green SDD | `#FFFFFF` | 2,10:1 | **Falla.** No usar para texto ni estado |
| `#FFBA00` orange | `#FFFFFF` | 1,71:1 | **Falla.** Nunca sobre fondo claro |

### 2.3 Tipografía

- **Familia única: Poppins**, la tipografía del Kit SDD (`styles.css:1-3`, `index.html:13`) `[Seguro]`. Justificación: alinear con el SDD es requisito de A2 1.05 y 2.01.f; usar la familia del SDD reduce la distancia visual con lo que el auditor espera y elimina tres familias (Inter, Roboto y DM Sans) y sus descargas.
- **Autoalojada** en el tema padre (`woff2`, subconjunto latin y latin-ext, pesos 400, 500, 600 y 700, `font-display: swap`, `preload` solo del 400). Elimina `fonts.googleapis.com` y `fonts.gstatic.com` como dominios de terceros (A2 5.04.2.ii). Licencia OFL `[Probable]`, a confirmar por el architect.
- **Pila de respaldo:** `"Poppins", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif`.
- **Cifras:** `font-variant-numeric: tabular-nums lining-nums` en tarjetas de dato y tablas. Si Poppins no expone `tnum`, las cifras quedan proporcionales sin romper nada; validar en navegador `[Especulando]`.
- **Escala** (mobile-first, en `rem` para que funcione la herramienta de tamaño de texto y el zoom al 200 %):

| Token | Móvil | ≥ 768 px | Peso | Interlineado | Uso |
|---|---|---|---|---|---|
| `--lmd-font-size-display` | 1.75rem (28 px) | 2.25rem (36 px) | 700 | 1.2 | H1 de portada y de sección principal (36 px coincide con el kit) |
| `--lmd-font-size-h2` | 1.5rem | 1.75rem | 600 | 1.25 | Títulos de sección |
| `--lmd-font-size-h3` | 1.25rem | 1.375rem | 600 | 1.3 | Títulos de tarjeta |
| `--lmd-font-size-data` | 2rem | 2.5rem | 700 | 1.1 | Valor de tarjeta de dato |
| `--lmd-font-size-body` | 1rem (16 px) | 1rem | 400 | 1.6 | Cuerpo |
| `--lmd-font-size-small` | 0.875rem (14 px) | 0.875rem | 400/500 | 1.5 | Metadatos, fuente y fecha |
| `--lmd-font-size-min` | 0.75rem (12 px) | 0.75rem | 500 | 1.4 | Mínimo absoluto. El kit usa 10 px en un caso (`style.css:171`) `[Seguro]`: no se replica |

- Longitud de línea de lectura: 60 a 75 caracteres (`max-inline-size: 70ch`). Alineación a la izquierda; nunca justificado. Mayúsculas sostenidas solo en etiquetas de ≤ 3 palabras, con `letter-spacing: 0.04em`.
- Interlineado y espaciado ajustables sin pérdida (WCAG 1.4.12): nada de alturas fijas en contenedores con texto (la barra de 110 px fija de `header.css:34` es un riesgo identificado `[Seguro]`).

### 2.4 Espaciado y rejilla

- **Base 4 px, escala en `rem`:** 4 · 8 · 12 · 16 · 24 · 32 · 48 · 64 · 96.
- **Rejilla:** móvil 4 columnas, margen 16 px, medianil 16 px; tableta 8 columnas, margen 24 px; escritorio 12 columnas, margen 32 px, contenedor máx. 1200 px `[Probable]` (validar contra el ancho del `.container` que usa la plantilla SDD).
- **Ritmo vertical de portada:** 64 px entre secciones en escritorio, 48 px en móvil. Cada sección inicia con un filete de 4 × 32 px en `--color-red` encima del H2: firma visual mínima y repetible.
- **Objetivos táctiles:** ≥ 44 × 44 px en móvil (hamburguesa 42 × 44 según A2 3.04.a). Nunca menos de 24 × 24 px (WCAG 2.5.8).
- **Radios:** 4 px en controles y tarjetas (el kit usa 5 px; se acepta 4-5 px). Sin sombras difusas decorativas; elevación por borde y contraste de superficie.

### 2.5 Iconografía única

- **Un solo set de trazo lineal sobre retícula de 24 px**, servido como **sprite SVG inline autoalojado** (`<svg><use href="#…">`). Base recomendada: Remix Icon (línea), porque el tema ya lo usa (`main.css`, `components.css`) `[Seguro]` y así se minimiza la migración; versión fijada y licencia a confirmar por el architect `[Probable]`.
- Se retiran: la fuente icónica de Remixicon 2.5.0 por CDN, las ligaduras tipo Material Symbols (el texto "newspaper" que lee el lector de pantalla, brecha A1) y los sprites monocromos de redes.
- Reglas: trazo 1,5-2 px; tamaños 16, 20 y 24 px; color heredado (`currentColor`); decorativos con `aria-hidden="true"` y `focusable="false"`; los que actúan solos (botón de solo icono) llevan nombre accesible.
- **Excepción normativa:** los íconos de redes sociales del pie son los **logotipos oficiales a todo color, ≤ 16 px** (A2 3.02.f); las 5 se muestran también en móvil (decisión 2026-11-21). No se redibujan con el set de línea.
- Los logos de los 8 portales del menú de enlaces de interés se usan como los entrega el kit, con `width`/`height`, `https` y renombrados sin espacios (brecha E4).

### 2.6 Imagen: fotografía e ilustración

**Fotografía**
- Solo fotografía **real y propia** de la LMD o de los gobiernos locales, con **pie de foto: lugar, fecha y autor o fuente** (refuerza A2 4.02.d en noticias). Cero banco de imágenes genérico y cero imágenes generadas por IA presentadas como reales.
- Estilo: luz natural, color sin filtros ni duotonos, encuadres que muestren obra, servicio o personas trabajando en el territorio. Se evita la foto protocolar de mesa principal como imagen de portada.
- Texto nunca sobre fotografía sin garantía de contraste. Regla: el titular va **fuera** de la imagen; si una pieza lo exige, se usa una banda sólida `--lmd-color-navy-deep` (17,56:1), no un degradado.
- Técnica: `width` y `height` siempre (A2 7.01.b), `srcset`/`sizes` desde los tamaños de WordPress, AVIF o WebP con respaldo JPEG, `loading="lazy"` salvo la imagen LCP (`fetchpriority="high"`). Relaciones de aspecto fijas: 16:9 (noticias, banner), 3:2 (galerías), 1:1 (autoridades).
- Imágenes de texto prohibidas (WCAG 1.4.5, brecha A34): los banners se maquetan en HTML.

**Ilustración y motivo gráfico propio**
- **Motivo rector: el trazo del límite municipal.** Una línea fina (1,5 px, `--color-blue` sobre claro o `--lmd-color-on-dark-soft` sobre navy) que reproduce el contorno del municipio o provincia en contexto: en la ficha del directorio, en la cabecera de sección "Territorio" y como fondo tenue de la banda del pie. Es la expresión visual directa de "Cada municipio cuenta".
- Condición: los contornos deben salir de **cartografía oficial** con licencia de uso documentada (la que alimenta el visor SIG) `[Probable]`; nunca dibujados a mano ni aproximados.
- Sin ilustración de personajes ni iconografía 3D. El motivo es siempre decorativo (`aria-hidden`), nunca portador de información.

**Logo LMD**
- En el repositorio solo existen versiones vectorizadas por potrace en negro (`Logo_LMD_Light.svg` y `Logo_LMD_Dark.svg`, ambos `fill="#000000"`) y un PNG `[Seguro]`. **Se requiere el maestro vectorial oficial a color de Comunicaciones de la LMD** antes de la implementación; no se reconstruye ni se recolorea el logo desde el tema.

### 2.7 Motion y reglas de accesibilidad

| Token | Valor | Uso |
|---|---|---|
| `--lmd-motion-duration-fast` | 120 ms | Hover, foco, cambio de color |
| `--lmd-motion-duration-base` | 200 ms | Desplegables, acordeones, menú |
| `--lmd-motion-duration-slow` | 300 ms | Ocultar el Identificador Oficial al hacer scroll; paneles |
| `--lmd-motion-ease` | `cubic-bezier(0.2, 0, 0, 1)` | Por defecto |

Reglas:
1. **Sin movimiento automático.** Nada se anima, avanza ni rota solo. Se eliminan el contador animado (`main-2.js`), el autoplay de testimonios, el `slideshow` de 3,5 s y el punto `animate-pulse` infinito (brecha A23) `[Seguro]`. Las cifras se muestran directamente en su valor final.
2. Si hay carrusel, avance solo manual, con botones Anterior/Siguiente/Pausa con nombre accesible y sin bucle infinito. Preferencia: sustituir el carrusel de portada por un destacado único más lista.
3. `@media (prefers-reduced-motion: reduce)`: todas las duraciones a `0.01ms`, `scroll-behavior: auto`, sin transformaciones de desplazamiento ni parallax.
4. Nada parpadea más de 3 veces por segundo (WCAG 2.3.1). Sin parallax en ningún caso.
5. **Scrollytelling: no en la ola P1.** Solo se evalúa en P2 para un relato de datos territoriales y bajo estas condiciones: el contenido completo está en el DOM en orden lógico y es legible sin JS y sin scroll; no se secuestra el scroll ni se fijan secciones más allá de una pantalla; los pasos se activan por `IntersectionObserver` sin depender de la velocidad de desplazamiento; con `prefers-reduced-motion` se presenta como una secuencia estática de bloques; cada gráfico tiene tabla de datos equivalente. Justificación: el beneficio narrativo no compensa el riesgo de B2 en la fase de recertificación `[Probable]`.
6. El foco nunca queda tapado por la cabecera fija (WCAG 2.4.11): `scroll-padding-top` igual a la altura de la cabecera.

---

## 3. Design tokens (CSS custom properties)

Ubicación propuesta: un único archivo `liga-municipal-dominicana/assets/css/tokens.css` en el **tema padre**, encolado justo después de la hoja del SDD y antes de cualquier otra hoja del tema. El hijo (tema activo) solo puede sobrescribir tokens `--lmd-*`, nunca los del SDD. Las primitivas del SDD **no se redeclaran** cuando la hoja oficial ya las define; aquí se listan como referencia de contrato. La decisión de archivo y orden de carga corresponde al ADR del architect.

Leyenda: `/* SDD */` heredado del Kit SDD sin cambios · `/* LMD */` propio de la LMD con prefijo `lmd-`.

```css
/* =====================================================================
   tokens.css · Portal Institucional LMD · v0.1 (propuesta Estructura)
   ===================================================================== */
:root {
  /* ---------- 1. Primitivas heredadas del SDD (contrato; no redeclarar
                 si sdd-lib ya las define) ---------- */
  --color-blue:        #0087ff;  /* SDD */
  --color-blue-dark:   #003670;  /* SDD */
  --color-blue-light:  #80b3ff;  /* SDD - solo decorativo */
  --color-red:         #dc052d;  /* SDD */
  --color-gray:        #6d6d6d;  /* SDD */
  --color-gray-light:  #f3f3f3;  /* SDD */
  --color-orange:      #ffba00;  /* SDD - solo sobre oscuro / alto contraste */
  /* --color-green, --color-pink, --color-purple: SDD, sin uso en texto */

  /* ---------- 2. Primitivas propias LMD ---------- */
  --lmd-color-navy-deep:     #001938;  /* LMD */
  --lmd-color-red-strong:    #a50e1e;  /* LMD */
  --lmd-color-ink:           #111c2c;  /* LMD */
  --lmd-color-muted:         #43474f;  /* LMD */
  --lmd-color-canvas:        #f4f6f9;  /* LMD */
  --lmd-color-surface:       #ffffff;  /* LMD */
  --lmd-color-on-dark:       #ffffff;  /* LMD */
  --lmd-color-on-dark-soft:  #d6e3ff;  /* LMD */
  --lmd-color-border:        #e2e8f0;  /* LMD - decorativo */
  --lmd-color-border-strong: #64748b;  /* LMD - bordes de control */
  --lmd-color-ok:            #15803d;  /* LMD */
  --lmd-color-warn-ink:      #92400e;  /* LMD */
  --lmd-color-warn-bg:       #fef3c7;  /* LMD */

  /* ---------- 3. Semánticos (lo que consumen los componentes) ---------- */
  --lmd-text:              var(--lmd-color-ink);
  --lmd-text-muted:        var(--lmd-color-muted);
  --lmd-text-on-dark:      var(--lmd-color-on-dark);
  --lmd-link:              var(--color-blue-dark);        /* -> SDD */
  --lmd-link-hover:        var(--lmd-color-ink);
  --lmd-bg:                var(--lmd-color-canvas);
  --lmd-surface:           var(--lmd-color-surface);
  --lmd-surface-alt:       var(--color-gray-light);       /* -> SDD */
  --lmd-surface-strong:    var(--lmd-color-navy-deep);
  --lmd-action-primary:    var(--color-blue-dark);        /* -> SDD */
  --lmd-action-primary-on: #ffffff;
  --lmd-action-accent:     var(--color-red);              /* -> SDD */
  --lmd-action-accent-hover: var(--lmd-color-red-strong);
  --lmd-control-border:    var(--lmd-color-border-strong);
  --lmd-divider:           var(--lmd-color-border);
  --lmd-status-ok:         var(--lmd-color-ok);
  --lmd-status-stale-ink:  var(--lmd-color-warn-ink);
  --lmd-status-stale-bg:   var(--lmd-color-warn-bg);
  --lmd-map-stroke:        var(--color-blue);             /* -> SDD, no texto */

  /* ---------- 4. Foco ---------- */
  --lmd-focus-color:        var(--color-blue-dark);       /* 11,92:1 sobre blanco */
  --lmd-focus-color-on-dark: #ffffff;                     /* 17,56:1 sobre navy */
  --lmd-focus-width:        2px;
  --lmd-focus-offset:       2px;

  /* ---------- 5. Tipografía ---------- */
  --lmd-font-family: "Poppins", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; /* SDD (familia) */
  --lmd-font-size-min:     0.75rem;
  --lmd-font-size-small:   0.875rem;
  --lmd-font-size-body:    1rem;
  --lmd-font-size-h3:      1.25rem;
  --lmd-font-size-h2:      1.5rem;
  --lmd-font-size-display: 1.75rem;
  --lmd-font-size-data:    2rem;
  --lmd-line-height-body:  1.6;
  --lmd-line-height-tight: 1.2;
  --lmd-font-weight-regular: 400;
  --lmd-font-weight-medium:  500;
  --lmd-font-weight-semibold: 600;
  --lmd-font-weight-bold:    700;

  /* ---------- 6. Espaciado (base 4 px) ---------- */
  --lmd-space-1: 0.25rem;  /* 4 */
  --lmd-space-2: 0.5rem;   /* 8 */
  --lmd-space-3: 0.75rem;  /* 12 */
  --lmd-space-4: 1rem;     /* 16 */
  --lmd-space-6: 1.5rem;   /* 24 */
  --lmd-space-8: 2rem;     /* 32 */
  --lmd-space-12: 3rem;    /* 48 */
  --lmd-space-16: 4rem;    /* 64 */
  --lmd-space-24: 6rem;    /* 96 */
  --lmd-container-max: 75rem; /* 1200 px, a validar contra el kit */
  --lmd-radius: 4px;
  --lmd-target-min: 44px;

  /* ---------- 7. Dimensiones normativas A2:2023 (no editables) ---------- */
  --lmd-header-logo-max-h:        40px;  /* A2 3.02.b */
  --lmd-header-logo-max-h-mobile: 44px;  /* A2 3.04.a.i */
  --lmd-header-menu-h:            56px;  /* A2 3.02.b */
  --lmd-header-search-w:          246px; /* A2 3.02.b */
  --lmd-header-search-h:          40px;
  --lmd-header-grid-icon:         32px;  /* A2 3.02.b */
  --lmd-footer-isotype-max:       56px;  /* A2 3.02.f.i */
  --lmd-footer-gov-logo-max-mobile: 75px; /* A2 3.04.c */
  --lmd-footer-social-icon-max:   16px;  /* A2 3.02.f */
  --lmd-seal-size:                100px; /* A2 3.02.f */

  /* ---------- 8. Motion ---------- */
  --lmd-motion-duration-fast: 120ms;
  --lmd-motion-duration-base: 200ms;
  --lmd-motion-duration-slow: 300ms;
  --lmd-motion-ease: cubic-bezier(0.2, 0, 0, 1);
}

@media (min-width: 48rem) {
  :root {
    --lmd-font-size-h3:      1.375rem;
    --lmd-font-size-h2:      1.75rem;
    --lmd-font-size-display: 2.25rem;
    --lmd-font-size-data:    2.5rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  :root {
    --lmd-motion-duration-fast: 0.01ms;
    --lmd-motion-duration-base: 0.01ms;
    --lmd-motion-duration-slow: 0.01ms;
  }
  html { scroll-behavior: auto; }
}

/* Herramienta obligatoria A2 7.01.v: tamaño de texto (escala la raíz; todo en rem) */
html[data-lmd-text-size="grande"]   { font-size: 112.5%; }
html[data-lmd-text-size="muy-grande"] { font-size: 125%; }

/* Herramienta obligatoria A2 7.01.v: alto contraste */
html[data-lmd-contrast="alto"] {
  --lmd-text: #ffffff;
  --lmd-text-muted: #ffffff;
  --lmd-bg: #000000;
  --lmd-surface: #000000;
  --lmd-surface-alt: #000000;
  --lmd-surface-strong: #000000;
  --lmd-link: var(--color-orange);       /* 12,28:1 sobre negro */
  --lmd-link-hover: #ffffff;
  --lmd-action-primary: var(--color-orange);
  --lmd-action-primary-on: #000000;
  --lmd-control-border: #ffffff;
  --lmd-divider: #ffffff;
  --lmd-focus-color: var(--color-orange);
}
```

**Migración de tokens existentes** `[Seguro]` en cuanto a origen: `--lmd-home-*` de `home-portal.css` se convierten en alias temporales hacia los semánticos anteriores (`--lmd-home-primary-container` → `--lmd-action-primary`; `--lmd-home-secondary` → `--lmd-action-accent`; `--lmd-home-ink` → `--lmd-text`; `--lmd-home-muted` → `--lmd-text-muted`; `--lmd-home-canvas` → `--lmd-bg`) y se eliminan cuando ningún selector los consuma. Las clases SDD/OGTIC se conservan (regla del proyecto).

**Hallazgo para el architect** `[Seguro]`: la plantilla oficial del kit v1.0.15 también carga `cdn.jsdelivr.net/gh/opticrd/ssd-lib/…` (`index.html:7` y `:20`), es decir, el mismo nombre "ssd-lib" que usa el tema. La brecha U14 ("ssd" frente a "sdd") podría ser una discrepancia del texto de la norma y no del tema `[Probable]`. Lo que sí sigue en pie es fijar versión y SRI.

---

## 4. Sellos y certificaciones

Principio: **un sello es una afirmación jurídica, no un adorno.** Solo se muestra lo que un auditor puede comprobar en el momento de verlo.

1. **Condición de publicación** (todas obligatorias; si falta una, el sello no se renderiza):
   - Norma y versión exactas (p. ej. "NORTIC A3-2014").
   - Fecha de emisión y **fecha de vencimiento** en campos estructurados del CPT `certificacion` (hoy no existen; brecha P1-1) `[Seguro]`.
   - URL de verificación pública en el emisor (nortic.ogtic.gob.do o DIGEIG).
   - **Fecha de última verificación manual** y responsable: el dueño decidió que el estado lo controla solo la OGTIC y no es verificable desde nuestro lado `[Seguro]` (Decisión 2026-11-19), así que la vigencia mostrada se apoya en una verificación humana fechada.
   - Fecha actual ≤ fecha de vencimiento (evaluada en servidor en cada render cacheado, no en la publicación).
2. **Vencido = no visible.** No se muestra un sello con la etiqueta "vencido"; simplemente se retira. A2-2021 y E1-2022 no deben mostrarse `[Seguro]` según su estado informado; la acción en producción queda a decisión del dueño.
3. **Presentación:** iframe o imagen oficial a 100 × 100 px exactos (A2 3.02.f), sin `width: 100%` (brecha D14). Debajo, en texto de 12-14 px: "Vigente hasta 01/04/2027 · Verificado el d de mes de aaaa" con `<time datetime>` y enlace "Verificar en OGTIC" (nombre accesible completo, abre en pestaña nueva con aviso).
4. **Ubicación única:** solo en el pie. Se elimina la sección duplicada de sellos en la portada (`front-page.php:20`) `[Seguro]`. En móvil, pestaña desplegable hacia arriba, **cerrada por defecto** (A2 3.04.c).
5. **Sin sellos vigentes:** el bloque no se renderiza. Se elimina el mensaje "No hay certificaciones registradas." (A2 4.01.h) `[Seguro]`.
6. **Afirmaciones de cumplimiento en texto** ("100%", "A+", "98.4%"): prohibidas salvo que exista un informe del emisor enlazado con fecha. Mismo tratamiento que un sello.
7. **Aviso de vencimiento próximo** (interno, no público): 90 días antes del vencimiento se notifica al dueño. Para A3-2014 la alerta corresponde al 2027-01-01 `[Probable]` (calculado sobre el 01/04/2027 informado).

---

## 5. Guía de componentes clave

### 5.1 Cabecera (A2 3.02.b y 3.04.a)

**Contiene solo:** Identificador Oficial (`<official-header>`), logo LMD, nombre del organismo con siglas, buscador, botón de enlaces de interés (cuadrícula) y menú principal. Nada más (se elimina el selector de idioma, brecha U11).

- **Opción A del SDD:** fondo claro con Identificador azul. El `<official-header>` se declara con el tema coherente con fondo claro (hoy va sin `theme` en el hijo y en `dark` en el padre) `[Seguro]`.
- **Logo** ≤ 40 px de alto en escritorio y ≤ 44 px en móvil, con `width` y `height` declarados. Junto a él, en texto HTML (no en imagen): "Liga Municipal Dominicana" (600, 16-18 px, `--lmd-text`) y "LMD" (500, 14 px, `--lmd-text-muted`). Logo y nombre forman **un solo enlace** a inicio con nombre accesible "Liga Municipal Dominicana (LMD), inicio" (A2 2.01.d).
- **Buscador** 246 × 40 px, `<label>` visible u oculto con `for`, `required`, `maxlength="100"` `[Probable]` (el valor lo fija el ADR), botón con nombre accesible. Móvil: botón de 28 × 28 que despliega el campo.
- **Cuadrícula de enlaces de interés** 32 × 32 px, `<button aria-expanded aria-controls>`. Panel con tres secciones en orden: Ventanillas, Portales (los 8 oficiales) e Instituciones (encabezada por Presidencia) (A2 4.01.c).
- **Menú principal** 56 px de alto, `<nav aria-label="Menú principal">`, submenús con indicador gráfico y `aria-expanded`. Ítem activo con `aria-current="page"` y subrayado de 3 px en `--color-red` además del cambio de peso (no solo color).
- **Comportamiento fijo:** cabecera y menú `position: sticky; top: 0`; el Identificador Oficial se oculta al bajar y reaparece al subir (`--lmd-motion-duration-slow`; instantáneo con reduced-motion). `scroll-padding-top` con la altura resultante.
- **Móvil:** hamburguesa 42 × 44 px, `<button>` con `aria-expanded` y `aria-controls`; el menú incluye los enlaces de interés y se expande hasta el nivel II.
- **Barra de herramientas obligatoria** (imprimir, PDF, correo, tamaño de texto y contraste, A2 2.01.e y 7.01.v): **no va en la cabecera** porque A2 3.02.b limita su contenido. Va en el área de contenido, alineada a la derecha bajo las migas, en todas las páginas internas; en portada, debajo del bloque Territorio. Cada control es un `<button>` con texto visible o nombre accesible y estado (`aria-pressed` en contraste).

### 5.2 Pie (A2 3.02.f y 3.04.c)

- Fondo `--lmd-surface-strong` (`#001938`), texto blanco (17,56:1) y secundario `#D6E3FF` (13,62:1). Enlaces subrayados (no solo color). Foco blanco.
- **Bloques, en este orden:** isotipo LMD (≤ 56 px) y logo del Gobierno (≤ 75 px en móvil) · Conócenos (nombre del organismo y siglas) · Contáctanos (teléfono, fax si existe y correo institucional real; nunca el valor por defecto `info@ogtic.gob.do`) · Búscanos (dirección física real) · Infórmate (Términos de uso, Política de privacidad y Preguntas frecuentes, con URL reales; ningún `href="#"`) · sellos vigentes (sección 4) · redes oficiales · línea final "© 2026 Liga Municipal Dominicana. Todos los derechos reservados." con el año generado por servidor y el carácter "©" real.
- **Redes:** logotipos oficiales a color, ≤ 16 px, las 5 también en móvil, cada uno como enlace con nombre accesible ("LMD en Instagram, abre en pestaña nueva") y objetivo táctil de 44 × 44 px alrededor del icono. Solo cuentas verificadas como institucionales.
- Se elimina "Desarrollado por OGTIC" (brecha D8) `[Seguro]`.
- Fondo opcional: trazo tenue del mapa de la República Dominicana con divisiones provinciales al 8 % de opacidad, decorativo y `aria-hidden` (no afecta el contraste del texto porque el texto nunca se superpone a trazos con menos de 15:1 de ratio resultante) `[Probable]`, a medir en QA.

### 5.3 Tarjeta de dato en línea

Es el componente que materializa la Big Idea. **Regla dura: sin fuente y fecha no hay tarjeta.**

Anatomía (de arriba abajo):
1. **Etiqueta** (H3, 14-16 px, 500, `--lmd-text-muted`): qué se mide y su ámbito ("Ayuntamientos registrados en el directorio").
2. **Valor** (`--lmd-font-size-data`, 700, `--lmd-text`, cifras tabulares) con unidad en texto adyacente. Formato numérico dominicano/español (separador de miles y decimales consistentes en todo el sitio; el ADR lo fija) `[Probable]`.
3. **Procedencia:** "Fuente: [nombre del sistema o conjunto]" como enlace al origen (METM, datos.gob.do organización LMD, informe institucional).
4. **Fecha:** "Actualizado: 19 nov. 2026" con `<time datetime="2026-11-19">`. Fecha absoluta, nunca "hace 2 horas".
5. **Estado** (texto + icono, nunca solo color):
   - *Vigente*: sin etiqueta adicional (estado normal; no se decora lo esperado).
   - *Desactualizado* (supera el umbral de frescura definido por data-analyst por indicador): etiqueta `--lmd-status-stale-*` (6,37:1) "Último dato disponible" + icono de reloj.
   - *Sin datos o fuente caída*: la tarjeta **no se renderiza**; si todas caen, la sección completa desaparece (A2 4.01.h). Nunca un valor de relleno ni un fixture.

Comportamiento: sin animación de conteo; el valor aparece en su forma final. La tarjeta completa no es un enlace; el enlace es "Ver datos y metodología" con texto contextual (WCAG 2.4.4). Si la cifra se acompaña de un mini gráfico, este es decorativo y la información está en texto o en una tabla accesible enlazada. En alto contraste hereda tokens sin excepciones.

### 5.4 Directorio de ayuntamientos y juntas (y visor SIG)

- **Se conserva el combobox WAI-ARIA 1.2** existente `[Seguro]` como interacción principal (Provincia → Municipio → Entidad). Visualmente: campos con borde `--lmd-control-border` (4,76:1), etiqueta visible encima, texto de ayuda breve con instrucción al inicio (A2 2.01.i.i).
- **Resultados** como lista (`<ul>`) de tarjetas sobrias: nombre de la entidad (enlace), **tipo en texto** ("Ayuntamiento" o "Junta de distrito municipal") con icono distinto por tipo, provincia, autoridad y contacto. El tipo nunca se comunica solo con color.
- **Ficha:** se abre en la misma pestaña o, si se mantiene la pestaña nueva, el enlace lo anuncia ("abre en pestaña nueva") con icono y texto oculto (brecha A26). Incluye el trazo del límite municipal (motivo gráfico) cuando exista cartografía oficial, y al pie: "Fuente: METM (sistema de la LMD) · Actualizado: fecha".
- **Estados honestos:** cargando (texto "Cargando resultados" en región `aria-live="polite"`, sin spinner infinito como único indicador); sin resultados (mensaje con sugerencia); **servicio no disponible** ("El directorio no está disponible en este momento. Intente más tarde o contacte a…"), nunca datos simulados (el fallback mock actual es un incumplimiento A4 6.03.f) `[Seguro]`.
- **Visor SIG:** leyenda con forma + color + texto; controles de zoom y capas operables con teclado; alternativa en lista o tabla para todo lo que muestra el mapa (el mapa no es la única vía de acceso a la información). Paleta del mapa: trazos `--color-blue` y `--color-blue-dark`; resaltado de selección con trazo más grueso además del color.
- **Medición:** puntos de evento del embudo (provincia, municipio, ficha, contacto) definidos por data-analyst; no alteran el diseño.

### 5.5 Noticias

- **Tarjeta:** imagen 16:9 con `width`/`height` y `alt` (o `alt=""` si repite el titular) · titular H3 enlazado (imagen y titular llevan al mismo destino; un solo tabulador, la imagen enlazada con `tabindex="-1"` y `aria-hidden` o envuelta en el mismo enlace) · fecha con `<time>` · **lugar** · **fuente o autor** (A2 4.02.d) · extracto de 2-3 líneas. Sin CTA falsos (`<span>` con cursor de mano, brecha U3).
- "Leer más" solo con contexto oculto ("Leer más sobre [titular]") o eliminado en favor del titular enlazado.
- **Portada:** 1 destacada + 3 en lista; sin carrusel automático. Si no hay noticias publicadas, la sección no se renderiza: **se elimina el relleno ficticio** de `banner-carrusel.php` y `section-news.php` `[Seguro]`.
- **Página individual:** migas, H1 único, metadatos (fecha, lugar, fuente o autor), fotografía con pie (lugar, fecha, autor), cuerpo a 70ch, barra de herramientas (imprimir, PDF, correo) y descargas con tipo, tamaño y fecha (brecha U8).
- **Archivo:** paginación accesible con `aria-current`, filtros por categoría como enlaces, no como controles que cambian el contexto al recibir foco.

---

## 6. Supervisión de activos y criterios de aceptación visual

Cualquier pieza (plantilla, banner, ficha) se rechaza en revisión creativa si:
1. Muestra una cifra, sello o afirmación de cumplimiento sin fuente enlazada y fecha.
2. Usa un color fuera de los tokens de la sección 3 o una combinación marcada como "Falla" en la matriz 2.2.
3. Usa una familia tipográfica distinta de Poppins o un tamaño de texto < 12 px.
4. Comunica estado o categoría solo con color.
5. Tiene movimiento automático, o movimiento que no respete `prefers-reduced-motion`.
6. Incluye imagen de banco genérica, imagen generada presentada como real o texto dentro de imagen.
7. Contiene contenido de relleno, de ejemplo o "próximamente".

## 7. Pendientes y dependencias

| Pendiente | Responsable | Bloquea |
|---|---|---|
| Maestro vectorial oficial a color del logo e isotipo LMD y, si existe, manual de marca | Dueño con Comunicaciones LMD | Cabecera y pie |
| Confirmar si `#002D5D` es color oficial de marca (si lo es, sustituye a `#001938`) | Dueño | Token `--lmd-color-navy-deep` |
| Cartografía oficial con licencia para el motivo de límites municipales | architect, data-analyst | Motivo gráfico y visor |
| Fotografía propia con metadatos (lugar, fecha, autor) | Comunicaciones LMD | Noticias y portada |
| Umbrales de frescura por indicador y lista de 3-4 cifras con fuente verificable | data-analyst | Tarjeta de dato en línea |
| Confirmar nombre `ssd-lib` frente a `sdd-lib`, versión fijada y SRI | architect | Carga del SDD |
| Licencias de Poppins (OFL) y del set de iconos | architect | Autoalojamiento |
| Revalidación de la matriz de contraste con herramienta | qa-engineer | Declaración AA (B2) |

**Estado:** propuesta de la Etapa E (Estructura). **Requiere aprobación del dueño** antes de pasar a UX (`ux-designer`) y ADR (`architect`). Ninguna acción en producción.
