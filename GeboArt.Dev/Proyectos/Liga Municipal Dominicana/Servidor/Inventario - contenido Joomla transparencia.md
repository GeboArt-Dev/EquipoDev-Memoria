---
tags: [portal-institucional-lmd, inventario]
fecha: 2026-12-10
---

Relacionado: [[Analisis - migrar transparencia a WordPress]] · [[Inventario - transparencia PHP 74]] · [[ADR 010 - PHP 8 para WordPress con transparencia en PHP 74]] · [[ADR 009 - paginas-internas-faltantes]] · [[Servidor - srvadm01 (LMD)]] · [[Portal Institucional]]

# Contenido Joomla /transparencia (lmd.gob.do) - dimensionado de migracion a WordPress

Fecha: 2026-12-10. Solo lectura (disco, logs, ~25 GET publicos). Sin BD, sin credenciales, sin IPs.

## 1. Extensiones no-core (versiones desde manifest XML)

| Extension | Tipo | Version |
|---|---|---|
| K2 (com_k2 + mod_k2_content/tools/user/users/comments + plugins system/user/search/finder/osmap k2) | componente | 2.28 |
| Phoca Download (com_phocadownload) | componente | 3.1.2 |
| Akeeba Backup (com_akeeba) | componente | 8.1.10 |
| OSMap (sitemap) | componente | 5.1.8 |
| JSN UniForm (com_uniform + mod_uniform + plugins content/editors-xtd/system/uniform + jsnframework) | formularios | 4.1.22 |
| mod_processes "Procesos de Compra" (a medida) | modulo | 1.6 |
| mod_baccessibility (optic-accessibility) | modulo | 1.0.6 |
| mod_bt_googlemaps | modulo | 2.1.0 |
| mod_sp_simple_youtube | modulo | 1.6 |
| mod_cmp_blank (Compago) | modulo | 2.0 |
| plugin captcha recaptcha / recaptcha_invisible | plugin | 3.4.0 / 3.8 |
| plugins system osmylicensesmanager, ossystem (Alledia) | plugin | sin version leida |
| Plantilla portalxtransparencia (propia) | plantilla | 1.0.0 |

Core: com_content, contact, finder, search, tags, banners, newsfeeds, wrapper, etc. Plantillas beez3/protostar/system (core). com_wrapper es core (no hay com_wr* de terceros).
Nota: `phocadownloadpap/` solo tiene index.html (sin uso).

## 2. Navegacion (menu principal, desde HTML publico)

Tipos observados por el HTML renderizado: "PD" = categoria Phoca Download (clases pd-category-view / el-folder), "K2/art" = articulo/item K2 (itemFullText), "ext" = enlace externo.

| Seccion 1er nivel | Subsecciones (2o nivel) | Tipo | Contenido visto |
|---|---|---|---|
| Base legal | (categorias /category/ por tipo: decretos, resoluciones...) | PD | 5 carpetas |
| Marco legal del sistema de transparencia | Leyes, Decretos, Reglamentos y Resoluciones, Normativas | PD | 4 carpetas |
| Estructura organica (organigrama) | - | PD | 3 descargas + descripcion |
| OAI | Derechos ciudadanos, Estructura OAI, Manual organizacion, Manual procedimientos, Estadisticas y balances, Contacto RAI, Informacion clasificada, Indice de documentos, Formulario solicitud, Indice de Transparencia Estandarizado (10) | K2/art (padre) + hijos | padre es item K2; hijos no verificados (limite de peticiones) |
| Plan estrategico | Planificacion estrategica, POA, Memorias institucionales | PD | 4 carpetas |
| Publicaciones oficiales | - | PD | 14 carpetas |
| Estadisticas institucionales | - | PD | 11 carpetas |
| Servicios publicos | enlace a lmd.gob.do/servicios | ext | - |
| Acceso 311 | Portal 311 (ext), Estadisticas Linea 311 | ext + PD | - |
| Declaraciones juradas | - | PD | 17 descargas directas, 1 carpeta |
| Presupuesto | - | PD | 2 carpetas |
| Recursos humanos | Nomina, Concursa (ext), Jubilaciones/pensiones/retiros | PD | 3 carpetas; Nomina: 10 carpetas por anio/mes (categorias nombradas p. ej. 2444-2026nom) |
| Programas asistenciales (beneficiarios) | - | PD | pagina casi vacia (descripcion) |
| Compras y contrataciones | Procesos de compras, Registro proveedores (ext), Plan anual de compras, Estado de cuentas de suplidores, Portal transaccional (ext) | Item K2 con modulo a medida + PD | /compras-y-contrataciones pesa 5 MB: renderiza ~2.100 procesos con ~6.300 enlaces a comprasdominicana, traidos por cURL de la API `datosabiertos.dgcp.gob.do` (no del disco) |
| Proyectos y programas | Descripcion, Informes de seguimiento, Calendarios de ejecucion | PD | 3 carpetas |
| Finanzas | Estados financieros, Informes financieros, Ingresos y egresos, Auditorias, Activos fijos, Inventario almacen | PD | 5 carpetas; estados financieros: 6 descargas por pagina |
| Datos abiertos | - | PD | 3 carpetas |
| Comision de Integridad (CIGCN) | - | PD | 4 carpetas, 2 descargas |
| Consultas publicas | Procesos abiertos, Relacion de consultas | Item K2 | - |
| Pie/utilidad | Mapa de sitio (OSMap), Contacto/Terminos/Privacidad/FAQ (apuntan al portal WP) | OSMap / ext | - |

Resumen: ~22 secciones de 1er nivel, ~45 entradas de 2o nivel. Predominan categorias Phoca Download (>=17 de 22); 3 items K2 (OAI, Compras, Consultas). Peticiones usadas: ~27.

## 3. Documentos en disco

Carpeta `phocadownload/` (raiz web): **7.693 archivos, 7,0 GB** (el sitio entero: 7,1 GB). `images/phocadownload` solo 6 archivos/120 KB. `phocadownloadpap` y `media/k2/attachments` vacios (solo index.html). K2 casi no tiene media propio (`media/k2/items/src`: 2 jpg).

Por extension: pdf 5.251; xlsx 929; html 738 (index.html de Phoca, no son documentos); csv 208; ods 207; docx 176; zip 103; png 29; rar 26; jpg 14; jpeg 5; xls 3. Documentos reales ~6.955.

Por carpeta (archivos / tamano): ComprasYContrataciones 3.750 / 2,9 G; Finanzas 886 / 575 M; Datos_Abiertos 677 / 308 M; RecursosHumanos 570 / 910 M; OAI 566 / 226 M; Presupuesto 315 / 214 M; DeclaracionesJuradas 134 / 141 M; Estadisticas 110 / 20 M; BaseLegal 104 / 47 M; ProyectosYProgramas 92 / 235 M; Estadisticaslinea311 92 / 16 M; MarcoLegal 83 / 145 M; ConstruccionesMunicipales 63 / 38 M; PlanEstrategico 59 / 339 M; Planificacion 57 / 636 M; Publicaciones 55 / 344 M; etica 33 / 66 M; resto <15 archivos.

Antiguedad: **el mtime NO es fiable** (7.539 de 7.693 archivos tienen mtime septiembre 2026 = restauracion/copia del 3-4 sep; mas antiguo 2026-09-04, mas reciente 2026-11-20). Por anio en la ruta/nombre: 2018: 1.135; 2019: 472; 2020: 372; 2021: 814; 2022: 1.278; 2023: 1.390; 2024: 1.079; 2025: 1.074; 2026: 333 (coincidencias de texto; orden de magnitud). Archivos nuevos/modificados "2024/2025/2026" por mtime: 0/0/7.693 (artefacto de restauracion).

Otros tamanos: images 1,7 MB (101 archivos); media 31 MB; tmp 32 KB; cache 8 KB; log 4 KB; administrator/logs 8 KB; administrator/backups no existe; `administrator/components/com_akeeba/backup` solo index/web.config (sin copias .jpa de sitio; solo instaladores ANGIE). Directorios mas grandes: phocadownload 7,0 G (ComprasYContrataciones 2,9 G, RecursosHumanos 910 M, Planificacion 636 M, Finanzas 575 M, Publicaciones 344 M, PlanEstrategico 339 M, Datos_Abiertos 308 M, ProyectosYProgramas 235 M, OAI 226 M, Presupuesto 214 M, MarcoLegal 145 M, DeclaracionesJuradas 141 M, etica 66 M, BaseLegal 47 M). Fuera del docroot Joomla: `wordpress-backups` 21 GB y `Backup-Other-Plesk` 2,3 GB.

## 4. URLs en uso (logs nginx `access_ssl_log*`, 18-nov a 10-dic-2026, 23 dias)

El `proxy_access_ssl_log` solo tiene el dia de hoy (trafico Apache interno); se uso el log nginx con rotaciones .gz. 420.259 peticiones totales, 236.895 a /transparencia.

- Peticiones a /transparencia (incluye estaticos y bots): 5.200 a 18.800 por dia; media ~10.300/dia.
- Paginas HTML 200 (excl. estaticos): ~46.500 en 23 dias = ~2.000/dia (sesgo: 21.980 a `index.php` por una URL `?id=223&layout=item&option=com_k2&view=item`, redireccion/home).
- Descargas directas de documentos (200, pdf/xlsx/docx/zip/csv/ods): 77.535 en 23 dias = **~3.370/dia**, 5.401 archivos distintos; 68.882 pdf, 5.064 xlsx, 1.989 docx, 1.444 zip. El grueso no pasa por Phoca sino por URL directa `/transparencia/phocadownload/<ruta>` (los enlaces `?download=ID:slug` solo 103 aciertos). Esas rutas fisicas hay que conservar o redirigir.
- Codigos: 200 133.666; 303 61.896; 302 24.348; 304 16.557; 403 297. Aprox. 9% de UA son bots declarados.
- Patron de URL: SEF con `index.php` en la ruta (`sef_rewrite=0`): `/transparencia/index.php/<alias>/<subalias>` y `/transparencia/index.php/<seccion>/category/<id>-<alias>` (Phoca; ~129.600 coincidencias de "/category/"). Tambien `index.php?id=..&option=com_k2&view=item`, `?format=...`, `?start=`, y busqueda `/resultado-de-busqueda`.
- Top URLs (200, sin estaticos): 
  1. /transparencia/index.php (21.980; incluye el item `?id=223`)
  2. /transparencia/ (405)
  3. recursos-humanos/nomina/category/2444-2026nom (311)
  4. resultado-de-busqueda (300)
  5. recursos-humanos/nomina (264)
  6. recursos-humanos/nomina/category/2447-oct-nom26 (244)
  7. base-legal (221)
  8. recursos-humanos (163)
  9. presupuesto (133)
  10. compras-y-contrataciones (126)
  11. organigrama (121)
  12. finanzas (114)
  13. declaracion-jurada (114)
  14. beneficiarios (113)
  15. marco-legal-de-transparencia (111)
  16. proyectos-y-programas (106)
  17. oai (106)
  18. plan-estrategico (102)
  19. base-legal/category/465-resoluciones (98)
  20. publicaciones-t (97)
  21. nomina/category/2160-2025nom (87)
  22. marco-legal-de-transparencia/leyes (84)
  23. recursos-humanos/jubilaciones-pensiones-y-retiros (83)
  Descargas top: Nomina_de_Empleados-2018-OCT-26 (.ods 167, .xlsx 139, .csv 104), LEY Y REGLAMENTO LIGA MUNICIPAL DIGITAL.pdf (104), Division-Territorial-2015.pdf (92), Ley-municipal-176-07.pdf (83).

## 5. Actividad de edicion

- Archivos con mtime >= 10-sep-2026 (excluye restauracion): 154 en phocadownload: Finanzas 114, OAI 77, RecursosHumanos 69, Presupuesto 47, Datos_Abiertos 28, Compras 19, Linea311 15, Estadisticas 13, Publicaciones 12, Construcciones 9, Planificacion 7, Organigrama 4 (suman mas de 154 por solapamiento de conteos en tabla de carpetas; usar como orden de magnitud). Dias con cargas: sep 10/15/19/20/22; oct 5/6/8/12/13/14/20; nov 5/6/10/13/16/20. Ultima carga: 20-nov-2026.
- Ultimos 90 dias: ~354 archivos modificados contando images/media (fondo de la restauracion de septiembre incluido).
- Accesos a /transparencia/administrator (logs, 18-nov a 10-dic): 19-nov, 20-nov y 2-dic (login POST + navegacion). Fuera de esos dias, cero.
- Frecuencia: carga **mensual** (informes de nomina, presupuesto, finanzas, OAI "indice de documentos" y pagos a suplidores del mes anterior, hacia el dia 5-20), con tandas puntuales. Edicion de contenido ocasional: 3 dias con admin en 23.

## 6. Plantilla `templates/portalxtransparencia` (126 archivos, 4,6 MB)

- Principales: `index.php`, `error.php`, `styles.css`, `assets/`, `templateDetails.xml` (v1.0.0), `favicon.png`.
- Posiciones: menu-m, menu-politicas, menu_top, search (+ component, head).
- Overrides `html/`: com_k2/interna/item.php, com_k2/register.php, com_osmap (default, default_items), com_phocadownload/category (default, default_bootstrap, default_files, default_files_bootstrap, default_comments-fb, default_pagination), com_search/search (4), mod_breadcrumbs/Navegacion, mod_menu (EnlacesDeInteres, MasSecciones, MenuFooter, MenuTop, RedesSociales, Servicios), mod_search/BuscadorPrincipal. En total 24 overrides.
- Buscador: SI (formulario `com_search` en cabecera, `searchword`, resultados en `/resultado-de-busqueda`).
- Fecha de actualizacion (NORTIC A3): no hay "ultima actualizacion" global en la plantilla; si hay **fecha por documento** (campo "Fecha:" en el override de Phoca `default_files.php`, p. ej. "12 Octubre"). Verificado en la pagina de estados financieros. Para NORTIC conviene anadir fecha de actualizacion por pagina en WP.
- Dependencias externas: Bootstrap 4.6.2 CDN, Font Awesome 6.3, AddThis (pubid en el HTML; no es secreto), reCAPTCHA.
- Deuda tecnica: 3 archivos de la plantilla dan Fatal en PHP 8 (ver inventario).

## 7. Complejidad de migracion a WordPress

1. Volumen: 7 GB / ~6.950 documentos en 24 carpetas con jerarquia por anio/mes; hay que conservar rutas `/transparencia/phocadownload/...` (77.000 descargas en 23 dias llegan por URL directa) o redirigir 1:1.
2. Phoca Download: categorias anidadas con alias, 10+ niveles en algunas ramas (nomina). Hay que mapear categoria -> pagina/shortcode, y mantener `/category/<id>-<alias>` con redirecciones 301 (mapa de IDs solo en BD).
3. K2: solo 3 items conocidos en menu (OAI + 10 hijos, Consultas publicas, Compras) pero se desconoce el total de items, tags y campos extra.
4. Compras: modulo custom que consulta la API DGCP en cada render (pagina de 5 MB, ~2.100 procesos); en WP requiere plugin/shortcode propio con cache o paginacion.
5. Formularios JSN UniForm (solicitud de informacion publica): reemplazar por WPForms/otro y migrar historial de envios (solo BD).
6. Plantilla propia con 24 overrides: rehacer tema (tipo whitehall-child) respetando NORTIC A3 (buscador, fecha de actualizacion, accesibilidad - mod_baccessibility).
7. SEO/URLs: `index.php/` en todas las rutas, 61.900 respuestas 303 y 24.300 302 (redirecciones de login/sesion y K2); definir mapa de redirecciones para evitar 404.
8. Mapa de sitio (OSMap) y busqueda (com_search/finder) a sustituir.
9. Joomla 3.10.10 + K2 2.28 no corre en PHP 8.2+ (fatales en plantilla); la migracion debe ir antes o junto con el salto de PHP.
10. Edicion mensual por personal no tecnico: necesita flujo de carga masiva (Media/FTP) y listado automatico por carpeta.

## 8. Datos que solo se obtienen de la BD (lmd_portaltransparencia)

- Conteo exacto de items K2 (publicados/no), categorias K2, tags, comentarios, campos extra y autores.
- Registros de Phoca Download: n.o de categorias, de archivos registrados (vs. disco), titulos, descripciones, contadores de descarga, fechas de alta/modificacion reales (el mtime esta falseado por la restauracion), estado publicado, categorias huerfanas, archivos en disco sin registro.
- Estructura completa del menu (todos los items, parametros, alias, orden, tipo de vista, acceso) y secciones ocultas.
- Articulos Joomla nativos (com_content), modulos custom (HTML) y su asignacion.
- Envios y configuracion de JSN UniForm; usuarios y roles; redirecciones (com_redirect); historial de actionlogs/editores reales.
- Fecha real de ultima publicacion/modificacion por contenido y numero de ediciones por mes.
- ID de cada categoria para construir el mapa 301.
