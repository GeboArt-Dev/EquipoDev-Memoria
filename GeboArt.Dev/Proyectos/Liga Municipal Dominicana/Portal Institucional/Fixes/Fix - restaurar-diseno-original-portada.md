---
tags: [portal-institucional-lmd, fix]
fecha: 2026-11-23
rol: frontend-dev
commits: [0b260eb, 78e0b92]
---
# Fix - restaurar el diseño original de la portada

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Contexto: [[ADR 003 - activos-base-y-portada-d4]] · Arte: [[Direccion de Arte - Big Idea]]

## 1. Línea base usada (hallazgo importante)
La rama `Production` (3b9eea2, v1.1.2) **no contiene** el diseño con Tailwind: es una portada Bootstrap/SDD (carrusel, destacadas, mapa, servicios, testimonio, noticias). El diseño que la CEO reconoce (Tailwind, "Stitch", D2) vive solo en `Development`: se creó en 7460d82 (v1.2.0) y llegó hasta 82ac2bd; el Sprint 5 lo retiró en 872b044. Se tomó como línea base **82ac2bd** (último estado con Tailwind) porque coincide con la queja (retiro de Tailwind, colores D2) y con los colores "retirados" del ADR 003. Si la CEO se refería a la portada Bootstrap de Production, hay que rehacer la comparación.

## 2. Inventario original (82ac2bd) frente a estado previo al fix
| Sección | Original (Tailwind) | Estado previo (Sprint 5/6) |
|---|---|---|
| Servicios | Eyebrow rojo `#bb001e`, título `#002d5d` 28-32 px, tarjetas blancas borde `#E2E8F0` radio 14 px, icono pastel 40-44 px (`#e0f2fe/#0284c7`, `#fef3c7/#d97706`, `#dcfce7/#059669`, `#ffe4e6/#bb001e`), CTA azul con chevron, 2 columnas móvil / 4 escritorio | Tarjeta plana radio 4 px, sin icono ni etiqueta, tokens SDD |
| Directorio | Tarjeta blanca radio 16 px sombra, panel `#003660` radio 16 px, icono circular rojo, entradas blancas radio 12 px, pie "¿Prefieres la vista geográfica?", columna de mapa 7/12 | Panel plano, sin pie, grid 7/5 |
| Noticias | Eyebrow + título 32 px + subtítulo, botón "Ver todas" en píldora, 4 tarjetas iguales (imagen 192 px, etiqueta de categoría navy, fecha con icono, título, extracto, barra "Leer más") | Destacada + lista de texto o carrusel de ancho completo |
| Tipografía | DM Sans, 11/12/13/14/15/17/20-22/28-32 px | Poppins con escala de tokens |
| Espaciado | Contenedor 7xl (80 rem), margen lateral 2 rem, secciones py 40-64 px | Contenedor 75 rem, 16-24 px |
| Colores | `#002d5d`, `#003660`, `#bb001e`, hover `#A50E1E`, texto `#111c2c/#43474f`, lienzo `#F4F6F9` | `--color-blue-dark`, `#a50e1e`, tokens |
| Estructura | Orden Servicios, Directorio, Noticias; h1 oculto | Orden D4, hero visible, Dato, Rendición, barra |

## 3. Restaurado
- Servicios, Directorio (panel azul, pie, rejilla 5/7, tarjeta SIG) y Noticias (rejilla 1/2/4 columnas, etiqueta, fecha, barra Leer más, encabezado con subtítulo y píldora). El carrusel conmutable (HU-14.2) se mantiene y reutiliza la misma tarjeta (imagen izquierda en escritorio).
- Paleta original como `--lmd-orig-*` en `tokens.css`; reglas en `assets/css/home-original.css` (encolado tras `home-portal.css`, solo portada). Sin Tailwind ni CDN.
- 4 iconos nuevos en el sprite local (compás, birrete, balanza, tendencia; Remix Icon 4.6.0 Apache-2.0).
- Contenedor 80 rem con margen lateral de 2 rem (1 rem bajo 640 px) también para la barra de herramientas.

## 4. Conservado
Poppins autoalojada; sprite local; sin recursos de terceros; foco visible y objetivos de 44 px; estados vacíos (sin servicios/noticias/enlaces no se imprime la sección); enlace único por tarjeta (titular extendido); sin contenido de relleno (se retiraron los textos y fotos inventados del original: servicios y noticias de 2025, "393 territorios", leyenda de obras, mapa de googleusercontent); orden D4; combobox WAI-ARIA del directorio.

## 5. Nuevo (sin diseño previo, intacto)
Hero con h1, sección Dato (indicadores), sección Rendición, barra de herramientas, visor SIG condicionado a Portal LMD.

## 6. Desviaciones (valor original, valor nuevo, razón)
> Conteo reconciliado: 10 documentadas aquí (D-1 a D-10) + 3 observadas por QA (radio del panel, copia en minúsculas, título a 768 px) = 13; las 3 están en [[Fix - correcciones-qa-portada-s6]].
| # | Original | Nuevo | Razón |
|---|---|---|---|
| D-1 | Icono ámbar `#d97706` sobre `#fef3c7` (2,86:1) | `#d07005` (3,14:1) | Contraste de gráficos 1.4.11 (>= 3:1); cambio mínimo |
| D-2 | `#BB001E`, `#002D5D` retirados por ADR 003/Dirección de Arte | Restaurados, solo en `tokens.css` | Instrucción de la CEO; responde la pregunta abierta "¿`#002D5D` es color de marca?". `#0A2540` sigue retirado. Pruebas CA-10 actualizadas (test-activos-portada, test-sin-terceros) |
| D-3 | DM Sans | Poppins | Decisión aprobada |
| D-4 | Etiquetas de 11 px | 12 px | Token mínimo del sistema |
| D-5 | Servicios 2 columnas a 320 px, margen lateral 32 px | 1 columna y margen 16 px bajo 640 px | Con 2 columnas el overflow-wrap parte palabras a 320 px |
| D-6 | CTA por servicio ("Solicitar apoyo", "Ver ranking") | "Conocer servicio" | Los CTA eran del contenido de relleno |
| D-7 | Orden Servicios, Directorio, Noticias | Orden D4 (Territorio, Dato, Servicio, Rendición, Actualidad) | Decisión aprobada con prueba; el filtro `lmd_home_sections` permite cambiarlo si la CEO lo pide |
| D-8 | Mapa de imagen con leyenda y "393 territorios" | Tarjeta SIG solo si hay URL | Sin datos inventados (ADR 003) |
| D-9 | Fecha y titular con fuente propia, sin lugar | Se muestran lugar y fuente | HU-14.4 aprobada |
| D-10 | Vista de noticias: 4 tarjetas fijas | Cantidad según Portal LMD (1 a 4, lista 0-3) | HU-14.1 |

## 7. Evidencia de pruebas (entorno local aislado, PHP 8.4.28, MySQL 8.0.35)
- `php -l` sin errores en los 9 PHP de producto y 2 de pruebas modificados.
- Runner PHP: 158 casos, 1863 aserciones, 0 fallos. Node: 9 pruebas de `tests/js` y 3 de `tests/` en verde.
- `medir-reflujo.js` (CDP): 320, 768 y 1280 px sin desplazamiento horizontal y contenido centrado a 1280, con y sin visor SIG, en modo carrusel y destacada.
- Comparación visual por capturas CDP a 320/768/1280 contra el render de 82ac2bd (servido temporalmente con un mu-plugin y copias que se retiraron).
- Contraste calculado (WCAG): `#bb001e/#F4F6F9` 6,19; `#002d5d/#F4F6F9` 12,65; texto `#43474f/#fff` 9,32; blanco/`#003660` 12,38; `#fef3c7/#003660` 11,12; iconos 3,14 a 3,57.
- Límites: el local no tiene contenido real; se sembraron 4 servicios y 4 noticias temporales y se borraron, y se revirtió la opción de Portal LMD. No se validó en producción, ni lectores de pantalla reales, ni navegadores distintos de Chrome. Para levantar el sitio se arrancaron `mysqld` y el servidor embebido de PHP en el puerto 10011 en lugar de Local.
