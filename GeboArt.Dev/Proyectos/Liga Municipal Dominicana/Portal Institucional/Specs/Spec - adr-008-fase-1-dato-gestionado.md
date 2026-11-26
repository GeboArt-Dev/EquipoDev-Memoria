---
tags: [portal-institucional-lmd, spec]
estado: Pendiente de aprobación
fecha: 2026-11-26
rol: product-owner
rama: Development
base_adr: ADR - propuesta-actualizacion-automatica-de-datos (Fase 1 aprobada por la CEO)
---
# Spec - ADR 008 Fase 1: capa de dato gestionado (solo manual)

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · ADR: [[ADR - propuesta-actualizacion-automatica-de-datos]] (§3, §5 y fila "1" de §7) · Antecedente: [[Fix - fase-0-conector-directorio-adr-008]] · Relacionadas: [[ADR 002 - integridad-de-datos-sellos-y-directorio]], [[Spec - portada-diseno-inicial-contenido-editable]]

**Diagnóstico.** `[Seguro]` La portada publica hoy cifras y etiquetas de aval externo ("DIGEIG CERTIFICADO", "100% COBERTURA", "CUMPLIMIENTO 100%", "DIGEIG Evaluado / Máxima Calificación A+") sin fuente ni fecha de corte: los campos están marcados `pending` en `inc/home-content.php` y nada impide que se impriman. `[Seguro]` El ADR 008 contrasta que "98.4 %" y "A+" no coinciden con ninguna publicación de la DIGEIG (§1.4). `[Seguro]` La CEO aprobó solo la Fase 1: capa de dato gestionado en modo manual, sin llamadas remotas ni WP-Cron. La arquitectura (contratos `lmd_dato()`, `lmd_datos_registro()`, opciones `autoload = no`) ya está decidida en el ADR y esta spec no la rediseña.

---

## 1. Objetivo
Que cada cifra o sello de la portada tenga fuente, fecha de corte y autoría trazables, y que ninguna etiqueta que implique aval de otra institución se publique sin esa evidencia. Beneficiarios: la ciudadanía (no recibe avales no verificados), la OAI y Comunicaciones (ven en un solo lugar qué dato está respaldado) y la CEO (riesgo institucional reducido ante la DIGEIG).

## 2. Alcance de datos (registro cerrado de la Fase 1)
Registro basado en ADR §5.1. `[Seguro]` Los campos manuales existen hoy en `lmd_home_content`. La columna "Mostrar sin verificar (por defecto)" es la **decisión provisional DP-1** (§8).

| id | Campos manuales que gobierna | Etiqueta de aval asociada | Mostrar sin verificar (por defecto) |
|---|---|---|---|
| `municipios` | `stats_1_value`, `dir_text` (menciona "158 municipios") | `stats_1_badge` ("100% COBERTURA") | Sí, sin etiqueta de aval |
| `distritos` | `stats_2_value` | ninguna (`stats_2_badge` "RED NACIONAL" es descriptiva, DP-3) | Sí |
| `gobiernos_locales` | `map_count` ("393 Territorios Mapeados") | ninguna | Sí |
| `indice_transparencia` | `stats_3_value` ("98.4%") | `stats_3_badge` ("DIGEIG CERTIFICADO") | **No: se oculta la cifra 3** |
| `proyectos_financiados` | `stats_4_value` ("+1,420") | ninguna (`stats_4_badge` "INFRAESTRUCTURA" es descriptiva, DP-3) | Sí |
| `sello_cumplimiento` | `tr_badge`, `tr_seal_title`, `tr_seal_text` | Las tres son aval ("CUMPLIMIENTO 100%", "DIGEIG Evaluado", "Máxima Calificación A+") | **No: se ocultan el sello verde y el recuadro de calificación** |

Etiquetas de aval externo (lista cerrada en el registro, no editable desde el admin): `stats_1_badge`, `stats_3_badge`, `tr_badge`, `tr_seal_title`, `tr_seal_text`.

---

## 3. Historias de usuario, criterios de aceptación y prioridad

### HU-08.1 Registro cerrado de datos gestionados · **Must**
Como administrador del portal (`manage_options`), quiero que las cifras y sellos de la portada estén declarados en un registro cerrado, para saber exactamente qué datos requieren fuente y no depender de lo que cada persona escriba.

- **CA-1.1** Dado el tema activo, Cuando se invoca `lmd_datos_registro()`, Entonces devuelve exactamente los 6 ids de §2, cada uno con: campo(s) manual(es), tipo (`entero`, `porcentaje` o `texto`), etiquetas de aval asociadas (lista, puede ser vacía) y valor por defecto de "mostrar sin verificar".
- **CA-1.2** Dado el registro, Cuando un id no está en él, Entonces ninguna pantalla del admin ni ninguna opción guardada puede añadirlo (0 ids nuevos tras guardar cualquier formulario con un id inventado).
- **CA-1.3** Dado el registro, Cuando se revisan sus entradas, Entonces ninguna contiene URL de proveedor remoto, intervalo de cron ni modo distinto de `manual` utilizable en esta fase.

### HU-08.2 Resolución del dato publicado con `lmd_dato()` · **Must**
Como ciudadano, quiero que la portada muestre solo valores con una regla de publicación explícita, para no recibir cifras inventadas o sin respaldo presentadas como oficiales.

- **CA-2.1** Dado un id del registro, Cuando se invoca `lmd_dato( $id )`, Entonces devuelve un objeto que valida contra el esquema `Dato` del ADR §5.3 (11 propiedades, `additionalProperties: false`), con `modo = manual`.
- **CA-2.2** Dado un dato con valor manual no vacío, Cuando se resuelve, Entonces `origen = manual`; Dado un valor manual vacío, Entonces `origen = ninguno` y `valor = null`.
- **CA-2.3** Dado un id que no está en el registro, Cuando se invoca `lmd_dato()`, Entonces no se produce error fatal ni aviso PHP y el resultado no es publicable (`valor = null`, `verificado = false`).
- **CA-2.4** Dado un dato con fuente (nombre) y fecha de corte presentes y valor no vacío, Cuando se resuelve, Entonces `verificado = true` y `estado = vigente`; Dado que falta la fuente o la fecha de corte, Entonces `verificado = false` y `estado = sin_fuente`.
- **CA-2.5** Dado un valor de más de 40 caracteres en el campo gestionado, Cuando se resuelve, Entonces `lmd_dato()` no devuelve más de 40 caracteres (límite del esquema §5.3).

### HU-08.3 Fuente, fecha de corte y autoría del valor manual · **Must**
Como persona editora (`edit_theme_options`), quiero registrar la fuente y la fecha de corte de cada dato junto a su valor, para que el sistema pueda considerarlo verificado.

- **CA-3.1** Dado el panel Personalizar > Portal LMD, Cuando la persona editora abre la sección de un dato gestionado, Entonces dispone de 3 campos adicionales por dato: nombre de la fuente, URL de la fuente y fecha de corte; el valor manual se sigue editando en el mismo campo de hoy.
- **CA-3.2** Dada una fecha de corte, Cuando se guarda, Entonces solo se acepta formato AAAA-MM-DD válido y no posterior a la fecha de guardado (DP-4); un valor inválido no se guarda y el dato queda `sin_fuente`.
- **CA-3.3** Dada una URL de fuente, Cuando se guarda, Entonces solo se acepta `https` sin credenciales; cualquier otro esquema (`http`, `javascript:`, `data:`) se descarta.
- **CA-3.4** Dado un guardado que modifica el valor, la fuente o la fecha de corte de un dato gestionado, Cuando termina, Entonces quedan registrados `editado_por` (id del usuario) y `editado_en` (fecha y hora del sitio) para ese dato y para ningún otro.
- **CA-3.5** Dado un guardado que no cambia ningún campo de un dato gestionado, Cuando termina, Entonces `editado_por` y `editado_en` de ese dato no cambian.

### HU-08.4 Historial de los últimos 10 cambios · **Must**
Como administrador, quiero ver los últimos cambios de cada dato, para saber quién publicó qué cifra y cuándo.

- **CA-4.1** Dado un dato gestionado, Cuando se guarda un cambio de valor, fuente o fecha de corte, Entonces se añade una entrada `{valor, origen, user_id, fecha}` al historial de ese dato.
- **CA-4.2** Dados 11 cambios consecutivos en un dato, Cuando se consulta su historial, Entonces contiene exactamente 10 entradas y la más antigua se ha descartado.
- **CA-4.3** Dado el historial, Cuando se inspecciona, Entonces no contiene datos personales distintos del `user_id` (ni correo, ni nombre, ni IP).

### HU-08.5 Etiquetas de aval solo con dato verificado · **Must**
Como CEO, quiero que ninguna etiqueta que atribuya un aval a la DIGEIG u otra institución se publique sin fuente y fecha de corte, para no exponer a la LMD a afirmar avales no documentados.

- **CA-5.1** Dado un dato con `verificado = false`, Cuando se renderiza la portada, Entonces ninguna de sus etiquetas de aval (§2) aparece en el HTML (0 coincidencias de su texto en la respuesta).
- **CA-5.2** Dado un dato con `verificado = true` y etiqueta de aval no vacía, Cuando se renderiza la portada, Entonces la etiqueta aparece con el mismo texto y el mismo marcado que hoy.
- **CA-5.3** Dado un dato no verificado con "mostrar sin verificar" activo, Cuando se renderiza, Entonces se muestran el valor, el nombre y la descripción de la tarjeta, sin la etiqueta de aval y sin dejar un contenedor vacío de etiqueta.
- **CA-5.4** Dadas las etiquetas descriptivas ("RED NACIONAL", "INFRAESTRUCTURA"), Cuando se renderiza la portada, Entonces se comportan como hoy, independientemente de `verificado` (DP-3).

### HU-08.6 Ajuste "mostrar sin verificar" por dato · **Must**
Como CEO, quiero decidir por dato si una cifra sin fuente se muestra sin etiqueta o se oculta, para resolver la pregunta P4 sin esperar otra iteración.

- **CA-6.1** Dada una instalación sin configuración previa, Cuando se resuelve cada dato, Entonces los valores por defecto son los de la tabla §2: `indice_transparencia` y `sello_cumplimiento` ocultos si no están verificados; `municipios`, `distritos`, `gobiernos_locales` y `proyectos_financiados` visibles sin etiqueta de aval.
- **CA-6.2** Dado un dato no verificado con "mostrar sin verificar" desactivado, Cuando se renderiza la portada, Entonces el elemento que gobierna no se imprime, igual que hoy cuando el campo está vacío (tarjeta de cifra, `dir_text`, `map_count`, sello verde, recuadro de calificación).
- **CA-6.3** Dado un dato verificado, Cuando se renderiza, Entonces se publica con independencia del ajuste "mostrar sin verificar".
- **CA-6.4** Dado un usuario sin la capacidad definida para este ajuste (DP-5: `manage_options`), Cuando intenta cambiarlo, Entonces el cambio no se guarda (0 modificaciones en la opción).
- **CA-6.5** Dado un cambio del ajuste, Cuando se guarda, Entonces queda en el historial del dato con `user_id` y fecha (CA-4.1).
- **CA-6.6** Dadas las 4 cifras ocultas por cualquier motivo, Cuando se renderiza la portada, Entonces la franja de cifras no se imprime (comportamiento actual de `section-stats.php`).

### HU-08.7 Página "Fuentes de datos" de solo lectura · **Must**
Como administrador, quiero una página que muestre el estado de cada dato, para detectar en menos de un minuto qué cifras se publican sin respaldo.

- **CA-7.1** Dado un usuario con `manage_options`, Cuando abre el menú Theme LMD, Entonces ve el submenú "Fuentes de datos"; Dado un usuario sin `manage_options`, Entonces el submenú no aparece y el acceso directo por URL responde con el bloqueo estándar de WordPress.
- **CA-7.2** Dada la página, Cuando se carga, Entonces muestra una fila por cada uno de los 6 datos con 9 columnas: dato, valor publicado (o "No se publica"), origen, fuente (nombre con enlace si hay URL), fecha de corte, verificado (Sí/No), mostrar sin verificar (Sí/No), editado por (nombre visible del usuario) y editado en.
- **CA-7.3** Dada la página, Cuando se carga, Entonces no contiene ningún formulario, botón de envío ni acción de escritura (0 elementos `form` con método POST, 0 botones "Actualizar ahora").
- **CA-7.4** Dada la página, Cuando se carga, Entonces cada fila indica dónde se edita el dato (enlace a su sección del Personalizador).
- **CA-7.5** Dado un valor, fuente o nombre con HTML o script, Cuando se muestra en la página, Entonces se imprime escapado (0 etiquetas ejecutables en el HTML de la página).
- **CA-7.6** Dada la página, Cuando se carga, Entonces una línea de resumen indica "N de 6 datos verificados" y cuántos se publican sin verificar.

### HU-08.8 Plantillas leen el dato gestionado sin cambio visual · **Must**
Como ciudadano, quiero que la portada conserve su aspecto actual cuando los datos están verificados, para no percibir un cambio de diseño.

- **CA-8.1** Dados los 6 datos verificados con los valores actuales, Cuando se renderizan `section-stats.php`, `section-transparency.php` y `section-directory-sig.php`, Entonces el HTML de esas tres secciones es idéntico al de la versión anterior (comparación de salida sin diferencias, salvo espacios en blanco).
- **CA-8.2** Dadas las tres plantillas, Cuando se revisa su código, Entonces los campos gobernados por un dato (§2) se obtienen a través de `lmd_dato()` y no directamente con `lmd_hc()`.
- **CA-8.3** Dado el filtro existente `lmd_home_stats_data`, Cuando se aplica, Entonces sigue recibiendo la misma estructura `{cutoff, items}` que hoy.
- **CA-8.4** Dada la línea "Datos consolidados a …", Cuando se renderiza, Entonces sigue saliendo del campo `stats_cutoff` como hoy (DP-6) y se oculta si el campo está vacío.
- **CA-8.5** Dada la portada en el tema hijo, Cuando el hijo sobrescribe alguna de las tres plantillas, Entonces la sobrescritura aplica la misma regla de verificación (0 etiquetas de aval impresas sin dato verificado en el padre ni en el hijo).

### HU-08.9 Cero llamadas remotas y cero tareas programadas · **Must**
Como responsable de TIC, quiero que esta fase no consulte ninguna fuente externa, para que su despliegue no dependa de red, convenios ni cron.

- **CA-9.1** Dada la portada y la página "Fuentes de datos", Cuando se renderizan con `pre_http_request` interceptando la red, Entonces se registran 0 peticiones HTTP salientes atribuibles a esta capa.
- **CA-9.2** Dada la activación del tema y una carga del admin, Cuando se listan los eventos de WP-Cron, Entonces no existe ningún evento `lmd_datos_*`.
- **CA-9.3** Dada la acción `admin-post.php?action=lmd_datos_actualizar`, Cuando se envía, Entonces no está registrada en esta fase (no hay manejador).

### HU-08.10 Persistencia y reversión · **Should**
Como administrador, quiero que la capa se pueda retirar sin dañar el contenido, para volver atrás si la CEO cambia de criterio.

- **CA-10.1** Dadas las opciones nuevas de la capa, Cuando se inspeccionan en `wp_options`, Entonces todas tienen `autoload = no`.
- **CA-10.2** Dadas las opciones nuevas borradas, Cuando se renderiza la portada, Entonces no hay errores ni avisos PHP, los valores manuales de `lmd_home_content` siguen intactos y se aplican los valores por defecto de §2.
- **CA-10.3** Dado `lmd_home_content`, Cuando se usa la capa, Entonces su contenido y su estructura no cambian (la metadata vive en opciones aparte).

### HU-08.11 Fuente visible al público junto a la cifra · **Won't (esta iteración)**
Como ciudadano, quiero ver "Fuente: …, corte: …" bajo cada cifra. Queda pendiente de la pregunta P6 de la CEO; no se implementa en la Fase 1.

---

## 4. Interfaz y necesidad de UX
`[Seguro]` La interfaz pública no cambia de diseño: solo desaparecen elementos cuando el dato no es publicable, con el mismo comportamiento que un campo vacío hoy. `[Probable]` **No requiere diseño UX**: la página "Fuentes de datos" usa patrones nativos de WordPress (tabla `widefat` o `WP_List_Table` sin acciones masivas, encabezado `wrap`, avisos `notice`) y los campos de fuente, fecha y ajuste se añaden como controles estándar del Personalizador (texto, URL, fecha, casilla). Sin librerías de UI ni dependencias nuevas (ADR 008 §3.5, ADR 003). Si la CEO pidiera mostrar la fuente al público (P6), esa parte sí requeriría UX.

## 5. Fuera de alcance
- Fase 0 (ya cerrada) y Fases 2, 3 y 4 del ADR 008.
- Cualquier llamada a METM (conteos por tipo, `metm_conteo_tipo`, `derivado_suma`), DIGEIG (CSV de evaluaciones), DGCP o `datos.gob.do`.
- WP-Cron, cron del sistema, `lmd_datos_actualizar()`, `lmd_datos_proveedor_fetch()`, botón "Actualizar ahora", candados y circuit breaker.
- Modos `automatico` y `automatico_con_respaldo`, comparación automático frente a manual, estados `desactualizado`, `caducado`, `error` y `revision_requerida`, opción `lmd_datos_estado` con valores automáticos.
- Avisos `admin_notices` y prueba de Salud del sitio "Fuentes de datos".
- Verificador de enlaces de los 4 accesos de transparencia.
- Cambiar el texto "393 Territorios Mapeados" por "gobiernos locales" (pregunta P8) y corregir las cifras en sí: la Fase 1 no edita contenido, solo su regla de publicación.
- Mostrar la fuente al público (P6), CPT `lmd_indicador`, sellos NORTIC (ADR 002 §5.4), agenda, mesa de ayuda y teléfonos.
- Actualizador del tema y su token (pendiente de seguridad aparte).

## 6. Métrica de éxito
| Indicador | Meta |
|---|---|
| Etiquetas de aval impresas con `verificado = false` (5 etiquetas × combinaciones de prueba) | 0 |
| Peticiones HTTP salientes de la capa al renderizar portada y página de admin | 0 |
| Eventos WP-Cron `lmd_datos_*` registrados | 0 |
| Datos del registro listados en "Fuentes de datos" | 6 de 6 |
| Diferencias de HTML en las 3 secciones con los 6 datos verificados frente a la versión anterior | 0 |
| Opciones nuevas con `autoload = yes` | 0 |
| Criterios de aceptación Must cubiertos por casos del runner PHP en verde | 100 % |
| Avisos o errores PHP en portada y página de admin (Local, `WP_DEBUG` activo) | 0 |

## 7. Riesgos
| Riesgo | Certeza | Mitigación |
|---|---|---|
| Al desplegar, sin fuentes cargadas, la portada pierde de inmediato la cifra 3 (98.4 %), el sello "CUMPLIMIENTO 100%", el recuadro "DIGEIG Evaluado / A+" y las etiquetas "100% COBERTURA" y "DIGEIG CERTIFICADO". Es el efecto buscado por DP-1, pero es un cambio visible | `[Seguro]` | Comunicar a la CEO y a la OAI antes de publicar; cargar fuente y fecha de los datos que sí tengan evidencia (por ejemplo el puntaje oficial de la DIGEIG con su mes) |
| La persona editora rellena una fuente genérica ("LMD") para que el dato pase a verificado | `[Probable]` | La página muestra la fuente y la autoría; la validación de contenido de la fuente queda para la CEO/OAI (P-B) |
| `dir_text` es texto libre: si se oculta por `municipios`, desaparece todo el párrafo, no solo la cifra | `[Seguro]` | Por defecto `municipios` es visible (DP-1); revisar si se separa la cifra del texto en una fase posterior |
| Una sobrescritura del tema hijo sigue leyendo `lmd_hc()` y salta la regla | `[Probable]` | CA-8.5; revisar el hijo antes de implementar (regla del proyecto) |
| Varias fechas de corte (una por dato) frente a una única línea "Datos consolidados a …" | `[Seguro]` | DP-6 mantiene el campo actual; pregunta P-C |
| El historial crece por cada guardado del Personalizador aunque no cambie nada | `[Probable]` | CA-3.5 y CA-4.1: solo se registra si cambia un campo gestionado |

## 8. Decisiones provisionales (reversibles por la CEO)
- **DP-1 (P4 abierta).** Por dato, ajuste "mostrar sin verificar". Por defecto, según la recomendación del ADR 008: se ocultan `indice_transparencia` ("98.4 %") y `sello_cumplimiento` (incluye "A+") mientras no estén verificados; el resto se muestra sin etiqueta de aval. La CEO puede cambiar cualquier valor desde el ajuste sin nuevo desarrollo.
- **DP-2.** "Verificado" = valor no vacío + nombre de la fuente + fecha de corte válida. La URL de la fuente es opcional en todos los datos (el ADR pide URL del informe para el sello; se deja como pregunta P-A para no endurecer sin decisión).
- **DP-3.** "RED NACIONAL" e "INFRAESTRUCTURA" se tratan como etiquetas descriptivas, no de aval, y no dependen de la verificación.
- **DP-4.** Fecha de corte posterior al día de guardado se rechaza.
- **DP-5.** El ajuste "mostrar sin verificar" lo cambia solo `manage_options` (decisión de publicación, como el modo en el ADR §6); valor, fuente y fecha de corte los edita `edit_theme_options`, como hoy.
- **DP-6.** "Datos consolidados a …" sigue saliendo de `stats_cutoff` en esta fase, para no cambiar la portada.

## 9. Preguntas abiertas
1. **P4 (CEO, abierta).** ¿Se confirman los valores por defecto de DP-1 o se ocultan también las cifras sin fuente que hoy se muestran sin etiqueta (+1,420, 158, 235, 393)?
2. **P-A.** ¿Es obligatoria la URL del informe oficial para verificar `indice_transparencia` y `sello_cumplimiento`?
3. **P-B.** ¿Quién valida que la fuente cargada es la autorizada (P1 y P5 del ADR)? ¿La OAI para transparencia y Planificación para proyectos financiados?
4. **P-C.** ¿La línea "Datos consolidados a …" debe pasar a calcularse desde las fechas de corte de los datos (ADR §3.5)? Si sí, ¿cuál de ellas (la más antigua, la más reciente)?
5. **P-D.** ¿"RED NACIONAL" e "INFRAESTRUCTURA" son etiquetas descriptivas (DP-3) o la CEO las considera también afirmaciones que requieren fuente?
6. **P6 y P8 del ADR** siguen abiertas y fuera de esta fase.

Spec lista para aprobación del dueño.

## Decisión del dueño (2026-11-26)
- **DP-1 confirmada:** mientras no tengan fuente y fecha de corte, la portada oculta "98.4 %", el recuadro "DIGEIG Evaluado / A+" y los sellos de aval ("CUMPLIMIENTO 100%", "100% COBERTURA", "DIGEIG CERTIFICADO"). Ya no es provisional; cada dato conserva su ajuste "mostrar sin verificar" para revertirlo.
