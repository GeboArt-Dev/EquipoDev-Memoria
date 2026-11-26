---
tags: [portal-institucional-lmd, spec]
fecha: 2026-11-21
estado: lista para UX y ADR
epicas: [EP-15 (parcial)]
historias: [HU-15.1, HU-15.4, HU-15.5]
sprint: S6 a S7
requiere_ux: sí (resultados de búsqueda y mapa del sitio)
---
# Spec - SEO, búsqueda con conteo, sitemap y JSON-LD

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Índice: [[Indice de Specs P1]] · ADR de sistema: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-01; §2.10) · UX: [[Narrativa-y-UX]] §5.5 · Copy: [[Copy - UVP Voz y Pilares]] · Datos: [[Datos Institucionales Oficiales]]

## 1. Objetivo
- **Problema** `[Seguro]`: con el hijo activo desaparecen la meta description, el Open Graph y el canonical, porque el hijo sustituye el `header.php` del padre. No hay JSON-LD institucional, la búsqueda no muestra conteo, no existe `/sitemap.xml` ni `/mapa-del-sitio/`.
- **Beneficiarios**: buscadores y redes sociales (indexan y previsualizan bien), personas usuarias (saben cuántos resultados hay) y auditores de la OGTIC (verifican E3, E5, E6, E8, E11, U19 y U20).

## 2. Historias de usuario, criterios y prioridad

### HU-15.1 · Metadatos y datos estructurados en todas las plantillas · **Must** · S6
Como buscador o red social, quiero meta description, canonical, Open Graph y datos estructurados con el hijo activo, para indexar y previsualizar bien.
- **CA-16** · Dada cualquier plantilla del hijo, cuando se inspecciona el `<head>`, entonces hay exactamente 1 meta description, 1 canonical, las etiquetas Open Graph y 1 bloque `GovernmentOrganization`, sin errores en el validador de schema.org.
- Dada la portada, cuando se lee el `<title>`, entonces es exactamente "Liga Municipal Dominicana (LMD)" (A2 7.01.m); en el resto es "{Página} · Liga Municipal Dominicana".
- Dado `GovernmentOrganization`, cuando se valida, entonces nombre, siglas, dirección, teléfono, correo y las 5 redes salen de la configuración; un dato vacío no se imprime.
- Dada una noticia, cuando se inspecciona, entonces incluye `NewsArticle` con titular, fechas de publicación y modificación, autor, imagen y lugar.
- Dado un plugin SEO activo, cuando se renderiza, entonces el tema no imprime metadatos duplicados (0 descripciones dobles).
- Requisitos: A2 6.01.b, 6.01.e, 6.01.g, 7.01.m · brechas E1, E3, E5, E11.

### HU-15.4 · Búsqueda con conteo y estados · **Must** · S7
Como persona usuaria, quiero saber cuántos resultados hay, para decidir si reformulo la búsqueda.
- **CA-15** · Dado el término "agua" con resultados, cuando se busca, entonces se muestra "{n} resultados para 'agua'" anunciado como estado, con el conteo de Páginas y de Noticias, y el `<title>` es "{n} resultados para 'agua' · Búsqueda · Liga Municipal Dominicana".
- **CA-15** · Dada una consulta vacía, cuando se envía, entonces se muestra "Escriba una palabra para buscar.", no se ejecuta ninguna consulta (caso PHPUnit 16) y la página lleva `noindex`.
- Dado un término sin resultados, cuando se busca, entonces se muestra "No encontramos resultados para '{término}'" con al menos 2 sugerencias y el enlace al mapa del sitio.
- Dados los formularios de búsqueda, cuando se inspeccionan, entonces todos tienen `maxlength="100"`, `required` y etiqueta accesible.
- Dada cualquier página de resultados, cuando se inspecciona, entonces lleva `noindex` y 0 resultados duplicados.
- Requisitos: A2 2.01.i.ii.a-d, 6.01.j · B2 3.02.4.e-f · brechas U19, U20, E9.

### HU-15.5 · Sitemap XML y mapa del sitio · **Must** · S7
Como auditor de la OGTIC, quiero `/sitemap.xml` y `/mapa-del-sitio/`, para verificar E6 y E8.
- **CA-14** · Dado staging, cuando se pide `/sitemap.xml`, entonces responde 301 hacia `/wp-sitemap.xml`, que responde 200 (caso PHPUnit 15).
- **CA-14** · Dado `/mapa-del-sitio/`, cuando se pide, entonces responde 200 con el menú principal, el árbol de páginas, las categorías de noticias y los enlaces del pie.
- **CA-14** · Dado `robots.txt`, cuando se lee, entonces contiene una línea `Sitemap:`.
- Dado el sitemap, cuando se revisa, entonces no incluye tipos de contenido no públicos (certificaciones, testimonios, indicadores).

## 3. Fuera de alcance
- Grupo "Directorio" en la búsqueda (EP-31, P2, P-UX3).
- Migas y su `BreadcrumbList` (en [[Spec - cabecera-pie-migas-y-herramientas]]).
- Redacción de búsquedas antes de medirlas (en [[Spec - medicion-ga4-y-consentimiento]]).
- Crear la página `mapa-del-sitio` en producción (la crea el dueño, Nivel 3).
- Contenido editorial y extractos de las páginas existentes.

## 4. Dependencias
- [[Spec - frontera-padre-hijo-y-opciones-del-tema]] (metadatos en el padre, opciones institucionales).
- HU-01.1 (inventario: ¿hay plugin SEO activo?).
- HU-PR2 (UX de resultados y mapa del sitio).

## 5. Riesgos
| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| R8 | Plugin SEO activo en producción duplica metadatos | `[Especulando]` · Bajo | Desactivación automática de la salida del tema; comprobación en Salud del sitio |
| RS-8 | Conteo por tipo lento sin object cache | `[Probable]` · Bajo | Consultas solo de IDs; sin persistencia sin object cache |

## 6. Interfaz
**Sí. Requiere UX** para la página de resultados (conteo, filtros, estados vacío, sin resultados y error) y el mapa del sitio. Los metadatos y el sitemap XML no tienen interfaz.

## 7. Métrica de éxito
- CA-14, CA-15 y CA-16 en verde: 3 de 3.
- 0 errores en el validador de schema.org en portada, página, noticia y búsqueda.
- 100 % de las plantillas del hijo con meta description y canonical (5 de 5).

## 8. Preguntas abiertas
1. ¿Existe en producción algún plugin SEO o Site Kit activo? Se resuelve con HU-01.1.
2. ¿Qué imagen institucional se usa por defecto en Open Graph mientras no haya logo oficial?

Spec lista para aprobación del dueño.
