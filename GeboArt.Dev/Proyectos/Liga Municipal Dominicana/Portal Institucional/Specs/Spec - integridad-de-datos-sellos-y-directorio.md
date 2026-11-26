---
tags: [portal-institucional-lmd, spec]
fecha: 2026-11-19
estado: lista para UX y ADR
epicas: [EP-11, EP-12, EP-19]
historias: [HU-11.1, HU-11.2, HU-11.3, HU-11.4, HU-12.1, HU-12.2, HU-12.3, HU-19.1, HU-19.2]
sprint: S4 a S8
requiere_ux: sí (estados del directorio, chip de dato desactualizado y aviso de ficha externa)
---
# Spec - Integridad de datos, sellos y directorio

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Índice: [[Indice de Specs P1]] · ADR de sistema: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-03 a DS-06, DS-08, DS-09) · UX: [[Narrativa-y-UX]] §4.3 F1, §4.4, §4.6, §5.3 · Decisiones: [[Decision - Aprobacion Estructura 2026-11-19]] (P-UX1) · [[Decision - Aprobacion Revelacion 2026-11-19]] (punto 1)

## 1. Objetivo
- **Problema** `[Seguro]`: el portal publica como oficiales datos simulados (provincias y entidades de prueba cuando METM falla), cifras sin fuente ("98.4%", "+1,420") y un sello A2 vencido. El directorio hace crecer `wp_options` sin límite y envía un nonce en peticiones públicas, lo que puede devolver 403 a usuarios anónimos `[Probable]`.
- **Beneficiarios**: la ciudadanía (confía en lo que lee y encuentra su ayuntamiento), las personas fiscalizadoras (pueden auditar cada cifra y cada sello) y TIC (rendimiento estable).

## 2. Historias de usuario, criterios y prioridad

### HU-11.1 · Sin datos simulados ni relleno; error honesto · **Must** · S4
Como ciudadana, quiero que el portal nunca muestre datos inventados como oficiales, para confiar en lo que leo.
- **CA-01** · Dado el artefacto, cuando se ejecuta la búsqueda de fixtures y filtros de simulación del ADR, entonces hay 0 coincidencias fuera de `tests/`.
- **CA-02** · Dados el padre y el hijo, cuando se buscan "98.4%", "CUMPLIMIENTO 100", "A+", "+1,420" e `info@ogtic`, entonces hay 0 coincidencias.
- **CA-06** · Dado METM caído y sin caché, cuando se consulta el listado de provincias o de entidades, entonces la respuesta es 503 `lmd_directorio_no_disponible` con `Retry-After: 30` y el esquema de error tipificado (ADR §3.2).
- Dado el mismo caso, cuando la persona ve el directorio, entonces aparece el mensaje de error con Reintentar y el canal alterno leído de la configuración, con `role="alert"`, y 0 nombres de entidades.
- Requisitos: A2 4.01.h, 4.01.d-e · A4 6.03.f.

### HU-11.2 · Sellos solo vigentes y verificados · **Must** · S5
Como persona fiscalizadora, quiero ver solo sellos vigentes y verificados, para no ser inducida a error.
- **CA-08** · Dado un sello con fecha actual posterior al vencimiento o sin fecha de verificación, cuando se renderiza el pie, entonces no aparece, y tampoco aparece el texto "No hay certificaciones registradas.".
- Dado un sello vigente, cuando se renderiza, entonces muestra "Vigente hasta {fecha}", "Verificado el {fecha}" y el enlace "Verificar en OGTIC" con aviso de pestaña nueva.
- Dados 0 sellos vigentes, cuando se renderiza el pie, entonces el bloque de sellos no existe en el HTML.
- Dado un sello que vence en 90 días o menos, cuando un administrador entra al panel, entonces ve un aviso interno; el público no lo ve.
- Dado un sello que solo aparecía en la portada, cuando se renderiza, entonces aparece solo en el pie (0 sellos en la portada).

### HU-11.3 · Indicadores con fuente, fecha de corte e historial · **Must** · S5
Como editor, quiero cargar cifras con fuente y fecha de corte y conservar su historial, para que cada cifra se pueda auditar.
- Dado un indicador sin alguno de los 6 campos obligatorios, con estado distinto de "publicado", con fecha de corte futura o con fuente sin `https`, cuando se renderiza, entonces no aparece (caso PHPUnit 10).
- Dado un indicador cuya antigüedad supera su umbral de frescura en días, cuando se renderiza, entonces muestra el chip "Último dato disponible: {fecha}".
- Dado un cambio en un indicador publicado, cuando se guarda, entonces queda una revisión consultable con el valor anterior.
- Dado un usuario sin la capacidad asignada, cuando intenta editar un indicador, entonces no puede.

### HU-11.4 · Solo mantenimiento de sitio completo · **Should** · S8
Como persona que visita el portal, quiero que solo exista el mantenimiento de sitio completo, para no encontrar páginas sueltas caídas.
- Dado el artefacto, cuando se busca `page-maintenance`, entonces hay 0 coincidencias.
- Dado el modo de mantenimiento activo, cuando se pide cualquier URL pública, entonces la respuesta es 503 con `Retry-After` y la página con identidad de [[Narrativa-y-UX]] §5.7 (A2 4.01.h).

### HU-12.1 · Caché acotada, limpieza de legados y protección ante caídas · **Should** · S8
Como TIC, quiero que el directorio no haga crecer `wp_options` sin límite, para sostener el rendimiento.
- **CA-07** · Dada una petición de provincias, cuando se procesa, entonces se ejecutan 0 borrados de caché; dada una búsqueda con texto libre y sin object cache, entonces se crean 0 entradas nuevas en `wp_options`.
- Dados 3 fallos seguidos de METM, cuando llega la cuarta petición en los 60 s siguientes, entonces no se hace ninguna llamada a METM (caso PHPUnit 5).
- Dado METM caído con copia guardada, cuando se consulta, entonces la respuesta es 200 con `meta.frescura = desactualizado` y la interfaz muestra "Mostrando la última consulta guardada el {fecha}".
- Dada la actualización de versión, cuando corre la limpieza de las claves antiguas, entonces se ejecuta 1 sola vez (la segunda ejecución borra 0 claves). En producción es Nivel 3 y empieza con simulación.

### HU-12.2 · Código ONE como identificador de provincia y error tipificado · **Should** · S8
Como consumidor de la API, quiero un identificador de provincia independiente de la plataforma, para integrarme sin depender de IDs internos de METM.
- Dada la petición con provincia `25`, cuando se procesa, entonces se resuelve por código ONE y la respuesta incluye `provincia_codigo_one`.
- Dado `per_page=7`, cuando se valida, entonces la respuesta es 400 `lmd_parametro_invalido` con `errors[]` que nombra el campo y el motivo en español.
- Dado el catálogo de 32 provincias, cuando se compara con la ONE (HU-05.2), entonces las 32 tienen código de dos dígitos y nombre oficial.
- Dado el campo `data_source` o la cabecera `X-LMD-Data-Source`, cuando se inspecciona la respuesta, entonces el campo está marcado como obsoleto y la cabecera no existe.

### HU-12.3 · Directorio sin nonce, ficha avisada y trato de "usted" · **Must** · S7
Como ciudadana, quiero saber que la ficha se abre en METM en otra pestaña, para no desorientarme (B2 3.03.2).
- Dado un usuario anónimo, cuando el cliente consulta el directorio, entonces la petición no lleva `X-WP-Nonce`.
- Dada una entidad con ficha, cuando se muestra el enlace, entonces incluye "(se abre en una pestaña nueva)", su URL es `https` y su host está en la lista permitida de METM (caso PHPUnit 7). Sin URL válida, se muestra "Ficha no disponible en línea".
- Dadas las cadenas del directorio, cuando se revisan, entonces hay 0 formas de tuteo ("SELECCIONA", "Escribe", "Revisa").
- Dado el listado de sugerencias, cuando se inspecciona, entonces el `role="listbox"` contiene solo `role="option"`; Reintentar, Ver más y los mensajes están fuera de él (ARIA 1.2).
- Dado el botón Limpiar, cuando se mide, entonces su área táctil es ≥ 44 × 44 px y es alcanzable con teclado.
- Requisitos: A2 2.01.i.i, 7.01.f-g, 7.01.z · B2 3.03.2.a-b, 3.03.3.a-c.

### HU-19.1 · Registro técnico sin datos personales · **Should** · S8
Como TIC, quiero registrar los fallos de METM sin datos personales, para diagnosticar sin exponer a nadie.
- Dado un fallo de METM, cuando se registra, entonces la línea contiene código, latencia y endpoint, y 0 tokens, 0 direcciones IP y 0 términos de búsqueda.

### HU-19.2 · Comprobaciones en Salud del sitio · **Should** · S8
Como TIC, quiero ver en Salud del sitio el estado de METM, secretos, actualizador, sellos, indicadores y plugins duplicados, para detectar problemas sin revisar el código.
- Dado Salud del sitio, cuando se ejecuta, entonces reporta las 6 comprobaciones del ADR §2.13, cada una con estado y acción recomendada en español.

## 3. Fuera de alcance
- Ficha interna `/directorio/{slug}/` (rechazada, P-UX1); la ficha vive en METM.
- Recurso `GET /directorio/entidades/{id}` y grupo "Directorio" en la búsqueda (EP-31, P2).
- OpenAPI publicado (EP-30, P2).
- Cifras derivadas de METM (EP-37).
- Carga de los indicadores reales (HU-05.1, bolsa B) y "Reportar un dato incorrecto" (P2).
- Retirar `tests/` del artefacto: está en [[Spec - seguridad-pruebas-y-artefacto-de-release]].
- Validación del fix de provincia (HU-T7, ya en flujo de fix).

## 4. Dependencias
- [[Spec - frontera-padre-hijo-y-opciones-del-tema]] (opciones y catálogo).
- HU-03.1: contrato con METM confirmado por escrito (cabecera, parámetros, `codigo_oficial`, hosts de ficha). Sin él, HU-12.1 a HU-12.3 no pueden cerrar.
- HU-05.1 y HU-05.2 (fichas de indicadores y catálogo ONE).
- HU-PR2: UX de los estados del directorio, del chip y del sello.
- HU-18.1 (entorno aislado) para los casos PHPUnit 3 a 11.

## 5. Riesgos
| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| R2 | METM no expone `actualizado_en` ni `codigo_oficial` estable | `[Probable]` · Medio | `actualizado_en` = momento de obtención, declarado; resolución por catálogo estático verificado |
| R3 | Sin object cache, la búsqueda libre no tiene copia de respaldo | `[Seguro]` · Medio | Caché en el navegador; listados por provincia sí guardados |
| RS-3 | Nadie verifica los sellos a mano: el pie queda sin sellos | `[Probable]` · Medio | Aviso a 90 días; responsable a definir (Q4) |
| RS-4 | Retirar los datos simulados deja el directorio en error visible si METM cae | `[Seguro]` por diseño · Medio | Mensaje honesto con canal alterno; monitoreo de TIC |

## 6. Interfaz
**Sí. Requiere UX** para: estados del directorio (carga, vacío, sin resultados, copia guardada, error, sin conexión), enlace de ficha externa, chip "Último dato disponible" y presentación del sello en el pie. La base ya existe en [[Narrativa-y-UX]] §4.4 y §5.3; el entregable UX puede ser compacto.

## 7. Métrica de éxito
- CA-01, CA-02, CA-06, CA-07 y CA-08 en verde: 5 de 5.
- 0 entidades o provincias mostradas que no provengan de METM o de su copia guardada.
- 0 sellos vencidos visibles durante 30 días seguidos tras el despliegue.
- 100 % de las cifras visibles con fuente `https` y fecha de corte.
- Crecimiento de filas de caché del directorio en `wp_options` ≤ 2 × 200 claves tras 7 días en staging `[Probable]` (cardinalidad práctica del ADR §2.5).

## 8. Preguntas abiertas
1. **Q4**: ¿quién carga y mantiene los indicadores (Comunicaciones o Planificación) y quién verifica los sellos en la OGTIC, y cada cuánto?
2. ¿Qué hosts exactos de METM se admiten para la ficha (dominio principal o también subdominios)? Depende de HU-03.1.
3. ¿Se acepta que, ante METM caído y sin copia, el directorio quede en error durante la caída, sin plazo máximo? (Consecuencia directa de DS-03.)
4. Sellos: el dueño indicó que su estado solo lo controla la OGTIC. ¿Quién tiene acceso para registrar la fecha de verificación manual?

Spec lista para aprobación del dueño.
