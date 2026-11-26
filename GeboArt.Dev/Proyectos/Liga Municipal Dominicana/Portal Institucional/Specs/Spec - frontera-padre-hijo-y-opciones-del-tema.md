---
tags: [portal-institucional-lmd, spec]
fecha: 2026-11-19
estado: lista para ADR
epicas: [EP-10]
historias: [HU-10.1, HU-10.2, HU-10.3, HU-10.4, HU-18.5]
sprint: S4 (HU-18.5 en S8)
requiere_ux: no
---
# Spec - Frontera padre/hijo y opciones del tema

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Índice: [[Indice de Specs P1]] · ADR de sistema: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-01, DS-02) · Plan: [[Estimacion de Historias]] · Decisiones: [[Decision - Aprobacion Revelacion 2026-11-19]] (punto 4) · [[Decision - Autonomia de Ejecucion 2026-11-19]]

## 1. Objetivo
- **Problema** `[Seguro]`: el padre depende de una ruta del hijo (`front-page.php:7`), el hijo duplica la cabecera y pierde los metadatos, `style.css` se carga dos veces y la hoja del padre no se carga nunca. Toda la configuración editorial vive en `theme_mods`, que se pierden al cambiar de tema activo (R1).
- **Beneficiarios**: el dueño y TIC, que necesitan activar el hijo sin perder configuración; y las personas que usan lector de pantalla, que necesitan un único contenido principal por página.

## 2. Historias de usuario, criterios y prioridad

### HU-10.1 · Un solo `<main>` y catálogo de template tags en el padre · **Must** · S4
Como persona que usa un lector de pantalla, quiero un único contenido principal por página, para saltar a él sin ambigüedad.
- **CA-05** · Dado el hijo activo, cuando se renderizan la portada, una página, una noticia, la búsqueda y la 404, entonces cada HTML tiene exactamente 1 `<main id="contenido">` y 1 `<h1>`, y el validador HTML da 0 errores de anidamiento.
- **CA-03** · Dado el código del padre, cuando se busca la cadena `liga-municipal-dominicana-child`, entonces hay 0 coincidencias.
- Dado el padre activo sin el hijo, cuando se renderizan las mismas 5 plantillas, entonces también tienen 1 `<main>` y 1 `<h1>` cada una (el padre sigue funcionando solo, porque es el tema de producción hoy).
- Dado el "Saltar al contenido", cuando se pulsa Tab por primera vez en cualquier plantilla, entonces es el primer elemento enfocado y lleva a `#contenido`.
- Requisitos: A2 2.01.c.iii, 7.01.d · B2 3.04.1.a · WCAG 1.3.1, 2.4.1.

### HU-10.2 · Hijo reescrito sobre el catálogo · **Must** · S4
Como dueño, quiero que el hijo solo contenga plantillas y estilos, para poder evolucionarlo sin romper la lógica.
- **CA-04** · Dado el `functions.php` del hijo, cuando se inspecciona, entonces contiene solo el encolado de su hoja y hay 0 coincidencias de `add_filter|register_|WP_Query|get_option|get_theme_mod`.
- Dada cualquier página con el hijo activo, cuando se inspecciona la red, entonces el `style.css` del hijo se carga 1 vez y la hoja del padre se carga por sus propios identificadores.
- Dadas las plantillas del hijo, cuando se inspeccionan, entonces cada una conserva `wp_head()`, `wp_body_open()` y `wp_footer()`. La omisión de cualquiera es un hallazgo Bloqueante.
- Dadas las cadenas visibles del hijo, cuando se revisan, entonces hay 0 palabras sin tilde que la requieran (U9).

### HU-10.3 · Configuración del portal independiente del tema activo · **Must** · S4
Como editor de la LMD, quiero que la configuración del portal sobreviva a un cambio de tema activo, para no perderla al activar el hijo (R1).
- Dado un valor guardado en el panel "Portal LMD" del Customizer, cuando se cambia el tema activo y se vuelve atrás, entonces el valor se conserva.
- Dada una URL `#`, un dominio no permitido o una clave no prevista, cuando se guarda, entonces se rechaza con un mensaje en español (caso PHPUnit 12).
- Dado un campo vacío (contacto, URL legal, red social), cuando se renderiza, entonces el bloque no aparece: 0 valores por defecto ficticios y 0 `href="#"` (A2 4.01.h).
- Dado un usuario sin la capacidad `edit_theme_options`, cuando intenta acceder al panel, entonces no puede ver ni guardar los valores.
- Dados los datos de [[Datos Institucionales Oficiales]], cuando el dueño los carga en el panel, entonces se aceptan los 5 perfiles sociales oficiales, el teléfono, la dirección, el horario y el correo `info@lmd.gob.do`.

### HU-10.4 · Migración de opciones con simulación previa · **Must** · S4
Como dueño, quiero simular la migración antes de ejecutarla, para aprobarla con datos (Nivel 3).
- Dados los `theme_mods` del inventario (HU-01.1), cuando se ejecuta la simulación, entonces hay 0 escrituras en la base de datos y un informe con las claves que se migran y las que se descartan (caso PHPUnit 13).
- Dadas las claves `lmd_stats_*`, un correo `@ogtic.gob.do` o una URL `#`, cuando se migra, entonces no se copian y el informe las lista como descartadas con su motivo.
- Dada una segunda ejecución real, cuando se compara el resultado con el de la primera, entonces es idéntico (idempotente).
- Dado el informe, cuando se revisa, entonces no contiene ningún secreto (0 tokens ni claves).

### HU-18.5 · Documentación de hooks y template tags · **Must (flexible)** · S8
Como desarrollador futuro del hijo, quiero cada hook y template tag del padre documentado, para sobrescribir plantillas sin leer el código del padre.
- Dado el catálogo de §2.2 del ADR, cuando se documenta, entonces cada uno de sus 12 elementos tiene firma, propósito y ejemplo, y el README indica la versión SemVer del tema.

## 3. Fuera de alcance
- Reorganizar `inc/` y cambiar el prefijo `LMD_` a `lmd_` (EP-35, P2).
- Migrar a tema de bloques (rechazado en ADR §1.6).
- **Ejecutar** la migración y activar el hijo en producción: es HU-T9, Nivel 3, con confirmación del dueño.
- Cargar los datos institucionales en producción (lo hace el dueño, Nivel 3).
- El diseño visual de las plantillas: lo cubren [[Spec - cabecera-pie-migas-y-herramientas]] y [[Spec - activos-base-y-portada-d4]].

## 4. Dependencias
- HU-PR3 (ADR de esta feature aprobado).
- HU-01.1 (inventario de producción con export de `theme_mods`): sin él, HU-10.4 se prueba solo con datos sintéticos `[Probable]`.
- HU-18.1 (entorno aislado) para los casos PHPUnit 12 y 13. Sin él, la validación se limita a `php -l` y no se afirma comportamiento en runtime (R10).
- Es base de todas las demás Specs de P1.

## 5. Riesgos
| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| R1 | Se pierde configuración al activar el hijo | `[Probable]` · Alto | Simulación obligatoria, inventario previo, vuelta atrás reactivando el padre |
| RS-1 | Romper el padre, que hoy está en producción, al reescribir plantillas | `[Probable]` · Alto | Criterio de HU-10.1 sobre el padre activo solo |
| RS-2 | Inventario de producción no disponible en S4 | `[Especulando]` · Medio | HU-10.4 se cierra con datos sintéticos y se repite la simulación con el inventario real antes de HU-T9 |

## 6. Interfaz
**Sí, solo de administración** (panel "Portal LMD" del Customizer, con controles nativos de WordPress). **No requiere UX** `[Probable]`: no hay pantalla pública nueva y los controles siguen el patrón del núcleo. Los textos de error de validación los fija el ADR de feature, en español y con trato de "usted".

## 7. Métrica de éxito
- CA-03, CA-04 y CA-05 en verde en las 5 plantillas, con el hijo y con el padre activos: 10 de 10 comprobaciones.
- Simulación de migración: 0 escrituras y 0 claves ficticias migradas.
- 0 valores perdidos tras cambiar de tema y volver (prueba con al menos 10 claves).

## 8. Preguntas abiertas
1. ¿El correo institucional debe limitarse al dominio `lmd.gob.do`, o hay otros dominios autorizados (por ejemplo, para prensa)? El ADR §2.4 dice "salvo autorización" sin definir quién autoriza.
2. ¿Qué rol, además del administrador, podrá editar el panel "Portal LMD"?

Spec lista para aprobación del dueño.
