---
tags: [portal-institucional-lmd, contenido, inventario]
tipo: inventario-contenido
fecha: "2026-11-19"
fuente: "Rastreo de solo lectura de https://lmd.gob.do (REST /wp-json/wp/v2/pages, page-sitemap, home, ~45 peticiones)"
---

# Inventario de Paginas Internas: lmd.gob.do

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Matriz normativa: [[Brechas - A2 2023 y B2 2017]]

Fecha de revision: 2026-11-19. Metodo: curl con User-Agent de navegador, 1 peticion por segundo, sin formularios ni escrituras. Etiquetas: `[Seguro]` observado directamente; `[Probable]` inferido.

## 1. Descubrimiento y limites

- `/wp-sitemap.xml` responde 200 pero es el indice del sitemap de Yoast (post, page, category, post_tag) `[Seguro]`. No se detecto `/wp-sitemap.xml` nativo de WordPress distinto.
- `/wp-json/wp/v2/pages?per_page=100` responde 200 y es publico: 25 paginas publicadas `[Seguro]`. Expone ademas id, fecha de modificacion y contenido (revisar si es deseable).
- Entradas (posts): 301 URL en `post-sitemap1.xml`, de 2022-08 a 2026-11 `[Seguro]`. No se auditaron una a una (fuera del tope de ~80 paginas).
- Categorias en el sitemap: 16, varias son restos de plantilla (`blog-v1`, `blog-v2`, `blog-grid`, `our-blog`, `tech`, `lifestyle`, `gadgets`, `fashion`, `footer-menu`, `uncategorized`) `[Seguro]`.
- `/transparencia/` existe (200, Joomla, fuera de alcance) y `/transparencia/index.php/base-legal` responde 200 `[Seguro]`.
- `/contacto/` devolvio la pantalla anti-bot de Cloudflare ("Just a moment...") al descargar el HTML renderizado; se uso el contenido de la API REST `[Seguro]`. Posible bloqueo tambien a usuarios automatizados o lectores accesibles.
- No se pudo medir: HTML renderizado de contacto, texto de las 301 entradas, enlaces rotos masivos (no se hizo verificacion de cada enlace), PDFs (no descargados), estado de las entradas de categoria.

## 2. Arbol del sitio

```
/ (Inicio)
├── /quienes-somos/ (titulo "¿Quienes somos?")
│   └── /quienes-somos/himno-lmd/
├── /historia/                    (huerfana: no esta en el menu)
├── /estructura-organica/
├── /subsecretarias/
├── /despacho-del-presidente/
├── /secretario-general/          (huerfana, 2022, no en sitemap de menu)
├── /carta-compromiso-al-ciudadano/
│   └── /reportes/
├── /servicios/
│   ├── /sigef-municipal/   /sismap-municipal/   /icam/   /observatorio/
│   ├── /asistencia-tecnica/   /obraspublicas/   /juridicolegal/
│   └── /gestion-de-placas-oficiales-de-vehiculos-municipales/
├── /noticias/  (+ 301 entradas, categorias /category/...)
├── /contacto/   /extensiones/
├── /datos-abiertos/ (Power BI embebido)
├── /foro/ (y /Comunidad/Foro/ redirige a /foro/) (software de foro, no pagina WP normal)
├── /politica-de-privacidad/  y  /preguntas-frecuentes/  (200, no listadas en REST ni sitemap de paginas)
├── /sesion-cerrada-por-inactvidiad/  (pagina tecnica, con errata en el slug)
└── /transparencia/  (Joomla, fuera de alcance)
```

## 3. Tabla de inventario

Palabras = texto aproximado del contenido de la pagina (REST). "Mod." = fecha de ultima modificacion en WordPress, no fecha visible al ciudadano. Migas = breadcrumb visible en el HTML renderizado. Fecha/Fuente visibles: ninguna pagina las muestra `[Seguro]`.

| URL | Titulo | Proposito | Estructura / tipo | Palabras | Mod. | Problemas | Migas |
|---|---|---|---|---|---|---|---|
| / | Inicio | Portada, banners, noticias, servicios | H2 x3, 17 imagenes | ~110 (+ widgets) | 2026-09-07 | Ver plantilla: contenido ficticio posible en fallback `[Probable]` | No aplica |
| /quienes-somos/ | ¿Quienes somos? | Mision, vision, valores | Contenido vacio en el editor; la plantilla del tema genera la pagina | 0 en editor | 2025-03-19 | Titulo sin tilde ("Quienes") y con signo de apertura sin cierre correcto; contenido no editable desde el CMS `[Probable]` | No |
| /quienes-somos/himno-lmd/ | Himno LMD | Himno institucional | 1 imagen webp, plantilla | 0 | 2025-07-18 | Sin letra visible en el editor; imagen sin alt verificable `[Probable]` | No |
| /historia/ | Historia | Resena historica | Vacio en el editor, plantilla | 0 | 2024-04-09 | Huerfana del menu; contenido solo en plantilla `[Probable]` | No |
| /estructura-organica/ | Estructura Organica | Organigrama y dependencias | 49 H2, 49 imagenes, ~13.2 mil palabras de HTML-texto | alto | 2024-10-22 | Pagina pesada (275 KB), 1 imagen sin alt; texto "Actualizacion" repetido (plantilla copiada); organigrama no descargable como PDF visible `[Probable]` | No |
| /subsecretarias/ | Subsecretarias | Descripcion de subsecretarias | 2 H2, 1 imagen | ~1.5 mil | 2024-10-22 | Mismo bloque "Actualizacion" repetido que Estructura Organica (duplicado) `[Seguro]` | No |
| /despacho-del-presidente/ | Despacho del Presidente | Perfil del presidente | 1 imagen, texto | ~600 | 2025-10-07 | Sin H2, sin fecha de cargo visible | No |
| /secretario-general/ | Secretario General | Perfil | Imagen con alt vacio, sin texto | 0 | 2022-07-15 | Huerfana, vacia, logo apunta al dominio antiguo `ligamunicipaldominicana.net`; secciones vacias incumplen 4.01.h `[Seguro]` | No |
| /carta-compromiso-al-ciudadano/ | Carta compromiso al ciudadano | Compromisos de servicio | 2 H2, 3 enlaces PDF | ~120 | 2026-09-07 | Formato PDF (escaneo no verificado) | No |
| /carta-compromiso-al-ciudadano/reportes/ | Reportes | Reportes de cumplimiento | 2 H2, 39 enlaces PDF | ~230 | 2026-11-14 | 39 PDF sin descripcion, tamano ni fecha (U8 A2) `[Probable]` | No |
| /servicios/ | Servicios | Indice de servicios | Tarjetas, 7 imagenes | ~1 | 2024-06-27 | Sin texto de introduccion; sin ficha NORTIC A5 | No |
| /servicios/sigef-municipal/ | SIGEF Municipal | Sistema financiero municipal | 1 H2, 1 PDF | ~370 | 2024-06-28 | Sin requisitos, horario, costo ni tiempos | No |
| /servicios/sismap-municipal/ | SISMAP Municipal | Monitoreo de gestion | 1 H2 | ~630 | 2024-06-26 | Igual | No |
| /servicios/icam/ | ICAM | Capacitacion municipal | 1 H2 | ~200 | 2024-06-27 | Igual | No |
| /servicios/observatorio/ | Observatorio | Observatorio municipal | 1 H2 | ~210 | 2024-06-27 | Enlace del menu sin barra final | No |
| /servicios/asistencia-tecnica/ | Subsecretaria de Gestion y Asistencia Tecnica Municipal | Servicio | 1 H2 | ~280 | 2024-06-27 | Titulo con caracter invisible (U+200B) `[Seguro]` | No |
| /servicios/obraspublicas/ | Apoyo Municipal de Obras Publicas... | Servicio | 1 H2 | ~220 | 2024-06-27 | Titulo largo con U+200B; slug sin guiones | No |
| /servicios/juridicolegal/ | Departamento Juridico-Legal | Servicio | 1 H2 | ~220 | 2024-06-27 | Slug sin guion | No |
| /servicios/gestion-de-placas-oficiales-de-vehiculos-municipales/ | Gestion de Placas Oficiales de Vehiculos Municipales | Tramite | 1 H2 | ~240 | 2024-08-27 | Sin formulario ni costos | No |
| /noticias/ | Noticias | Listado de noticias | 1 H2, ~4 destacadas | ~190 | 2024-10-30 | Muestra posts recientes; H1 es el titulo de la primera noticia en lugar de "Noticias"; sin fecha/lugar/fuente por noticia `[Probable]` | No |
| /contacto/ | Contacto | Direccion, telefono, mapa | Iframe Google Maps | ~35 | 2024-10-22 | Solo telefono y correo generico; sin apartado postal ni horario; bloqueo Cloudflare para clientes automatizados | No |
| /extensiones/ | Extensiones LMD | Directorio telefonico interno | Tabla buscable | ~25 | 2024-12-10 | Posible exposicion de datos de empleados; desactualizado desde 2024 `[Probable]` | No |
| /datos-abiertos/ | Datos Abiertos | Tableros Power BI | Iframe Power BI, H1 | ~2 | 2023-09-13 | Pagina sin texto, sin catalogo ni datos descargables (CSV); sin descripcion alternativa para el iframe | No |
| /foro/ | Foro | Comunidad (software de foro) | Interfaz de foro, 6 imagenes | 0 en editor | 2023-11-27 | H1 extenso; sin moderacion visible; no es contenido institucional | Si (propia del foro) |
| /politica-de-privacidad/ | Politica de privacidad | Privacidad y cookies | No inspeccionada a fondo | ? | ? | Responde 200 pero no aparece en REST ni sitemap `[Probable]`: indexacion incierta | No |
| /preguntas-frecuentes/ | Preguntas Frecuentes | FAQ | No inspeccionada a fondo | ? | ? | Igual que la anterior | No |
| /sesion-cerrada-por-inactvidiad/ | Sesion cerrada por inactvidiad | Mensaje tecnico | 1 H2, texto | ~34 | 2023-12-07 | Errata en titulo y slug ("inactvidiad"), sin tildes en el titulo | No |

## 4. Hallazgos por severidad

### Critica
1. **Paginas vacias publicadas**: `/secretario-general/` (sin texto, 2022, logo del dominio antiguo), `/historia/`, `/quienes-somos/` y el Himno tienen cuerpo vacio en el editor y dependen de plantilla `[Seguro]`. Incumple A2 4.01.h (sin secciones vacias).
2. **Sin migas de pan en ninguna pagina interna** (excepto el foro) `[Seguro]`: incumple A2 2.01.b.iii / 3.02.e.i. Coincide con la brecha U4 (el tema hijo anula las migas del padre).
3. **Sin fecha de actualizacion ni fuente visible** en ninguna pagina `[Seguro]` (A2 4.02.d exige fecha, lugar y fuente en noticias; las paginas institucionales deberian mostrar ultima actualizacion).
4. **Marco legal no existe como pagina WordPress**: `/marco-legal/` responde 404; solo se llega a la base legal via `/transparencia/index.php/base-legal` `[Seguro]`. A2 4.02.a exige Marco legal ordenado y descargable en "Sobre nosotros".

### Alta
5. **Servicios sin ficha NORTIC A5** (requisitos, procedimiento, horario, costo, tiempos, canales): 8 paginas con descripcion generica `[Seguro]`.
6. **Contenido desactualizado**: casi todo `/servicios/` es de 2024-06; Datos Abiertos 2023-09; Foro 2023-11; Extensiones 2024-12 `[Seguro]` (fecha de modificacion).
7. **Datos abiertos sin datos**: solo un tablero Power BI embebido, sin catalogo, formato abierto, ni licencia `[Seguro]`.
8. **Contacto incompleto**: falta apartado postal, horario y canales (A2 4.02.e) `[Seguro]`.
9. **Bloqueo anti-bot (Cloudflare) en /contacto/** para clientes sin navegador `[Seguro]`; puede afectar lectores, auditores automatizados y verificadores OGTIC.
10. **Politica de privacidad y FAQ fuera de la API REST y del sitemap** `[Probable]`: riesgo de no ser descubiertas ni indexadas.

### Media
11. **Duplicado**: el bloque "Actualizacion" repetido en Estructura Organica y Subsecretarias `[Seguro]`.
12. **Pagina pesada**: `/estructura-organica/` 275 KB con 49 imagenes y 49 H2 `[Seguro]`; revisar optimizacion y descarga del organigrama en PDF.
13. **Errores ortograficos**: titulo "¿Quienes somos?", slug "inactvidiad", titulo de la pagina de sesion sin tilde `[Seguro]`.
14. **Caracter U+200B (espacio de ancho cero)** al final de titulos de Asistencia Tecnica y Obras Publicas `[Seguro]`.
15. **Slugs sin guiones** (`obraspublicas`, `juridicolegal`) `[Seguro]`.
16. **PDF**: 39 en `/reportes/`, sin descripcion, tamano ni fecha; no se verifico si son escaneados `[Probable]`.
17. **Una imagen sin alt por pagina** (probablemente logo/cabecera de plantilla), mas el logo del Secretario General con alt vacio `[Probable]`.
18. **Taxonomia sucia**: categorias de plantilla (`blog-v1`, `tech`, `fashion`, `lifestyle`, `gadgets`, `uncategorized`...) en el sitemap `[Seguro]`.
19. **API REST publica** devuelve todo el contenido de paginas y metadatos de edicion; aceptable para contenido publico, pero conviene limitar usuarios y rutas sensibles `[Probable]`.

### Baja
20. Enlaces del menu con/sin barra final inconsistentes (`/servicios/observatorio`) `[Seguro]`.
21. Foro enlazado como `/Comunidad/Foro/` (redireccion a `/foro/`) `[Seguro]`.
22. Pagina tecnica "sesion cerrada" indexable `[Probable]`.
23. Enlaces `#`: solo 1 en la portada y 1 en Noticias `[Seguro]`.

## 5. Paginas obligatorias de A2 4.01/4.02 que no existen o estan incompletas

Comparado con [[Brechas - A2 2023 y B2 2017]] (C1 a C16):

| Requisito | Estado en el sitio |
|---|---|
| Marco legal ordenado y descargable (4.02.a) | No existe como pagina WP; solo base legal de Transparencia (Joomla) `[Seguro]` |
| Dependencias (4.02.a) | Parcial: cubiertas por Estructura Organica y Subsecretarias `[Probable]` |
| Organigrama descargable (4.02.a) | No se encontro enlace PDF `[Probable]` |
| Conoce al Presidente (4.02.a) | Existe (Despacho del Presidente) |
| Mision, vision y valores | Dependen de plantilla; vacia en editor `[Probable]` |
| Historia | Existe pero huerfana del menu `[Seguro]` |
| Servicios con ficha A5 (4.02.b) | Existe el indice, falta la ficha `[Seguro]` |
| Transparencia en el menu (4.02.c) | Existe (/transparencia/, Joomla); no auditada |
| Noticias con titulo, fecha, lugar, imagen y fuente (4.02.d) | Parcial: falta lugar y fuente `[Probable]` |
| Contactos con apartado postal, mapa, telefono, correo (4.02.e) | Parcial: falta apartado postal `[Seguro]` |
| Politica de privacidad y cookies (4.02.g) | Existe (200); no auditada |
| Preguntas frecuentes (4.02.h) | Existe (200); no auditada |
| Terminos de uso (3.02.f) | No se encontro pagina `[Probable]` |
| Mapa del sitio | `/mapa-del-sitio/` responde 404 `[Seguro]` |
| Menu de enlaces de interes de 3 secciones (4.01.c) | Brecha confirmada en el codigo (C3); no es una pagina |
| Ventanillas, Instituciones | No existen como paginas `[Probable]` |

## 6. Contenido huerfano

- `/historia/` y `/secretario-general/`: no enlazadas desde el menu principal ni la portada `[Seguro]` (no aparecen en los enlaces de la home).
- `/sesion-cerrada-por-inactvidiad/`: tecnica, sin enlace de navegacion.
- `/politica-de-privacidad/` y `/preguntas-frecuentes/`: no aparecen en los enlaces de la home; el pie del tema usa `#` por defecto `[Probable]`.
- `/extensiones/`, `/foro/`, `/datos-abiertos/`: aparecen en el menu de la home pero sin contexto en el sitemap de menu.
- 16 categorias de plantilla sin uso institucional.
- Dominio antiguo `ligamunicipaldominicana.net` referenciado en la imagen de `/secretario-general/`.

## 7. Siguientes pasos sugeridos

1. Decidir si se migran las plantillas vacias (Quienes somos, Historia, Himno) a contenido editable.
2. Crear pagina de Marco legal (o enlace dedicado) y Mapa del sitio.
3. Anadir migas, fecha de actualizacion y fuente en el tema hijo.
4. Auditar privacidad, FAQ y las 301 entradas en una segunda pasada.
5. Verificar si /contacto/ debe quedar exenta del desafio de Cloudflare.
