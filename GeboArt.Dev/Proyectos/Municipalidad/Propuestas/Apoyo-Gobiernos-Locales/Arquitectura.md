# Arquitectura propuesta — Programa de apoyo a gobiernos locales

Fecha: 2026-11-04. Estado: propuesta técnica ajustada a la corrección de alcance confirmada por el usuario; implementación no autorizada ni ejecutada. Costos y plazos por definir. Inspección estática del código local, sin consultas a datos privados ni importaciones. `.tete360-init.json` existente verificado sin modificar configuración.

## Base existente y reutilización comprobada

- `parts/single-ayuntamiento.php:1695` y `parts/single-junta-municipal.php:2028` incluyen `parts/shared/block_infraestructura_peatonal.php`. El nuevo programa puede aparecer en ambas fichas siguiendo esa ubicación ciudadana.
- `functions.php:1242` registra el shortcode `infraestructura_peatonal`. Ese precedente no amplía este alcance: se agrega un bloque dentro de USO DE RECURSOS y su contenido asociado, siguiendo el patrón existente. No se incluye una vista general independiente.
- El bloque peatonal lee ACF por ID de gobierno local: estado, actualización y datos abiertos (:48-50); dos fases fijas (:53-69); asignación equitativa y por población, transferencias y proporción transferida (:61-71); avance de aceras/contenes (:78-89). Estos supuestos son específicos del programa existente.
- Rendición documental (:93), cierre (:111) y evidencias antes/después por comunidad (:1175) constituyen patrones reutilizables.
- `parts/shared/block_obras_infraestructura.php` ya presenta un repetidor `repeater_mataderos_mercados_funebres`, montos y transferencias de varias obras; sirve de antecedente, no prueba que represente cualquier obra o lote del nuevo programa.
- Plugin vecino `wp-content/plugins/municipalidad-en-tus-manos/parts/acf_csv_updater/` contiene carga CSV, previsualización y procesadores. `processor_by_preview.php` vincula códigos municipales de taxonomías municipio/distrito con posts ayuntamiento/junta; es una base de correspondencia reutilizable.

## Recomendación de modelo

Separar el nuevo programa de campos genéricos existentes. Relación propuesta ajustada a los archivos: programa → componente → intervención/apoyo. Contrato/lote y pagos son relaciones opcionales. Una intervención solo se vincula a gobierno local cuando existe correspondencia verificada; puede conservar alcance provincial o agrupado. Obra física es una tipología, no el nombre universal del registro. No reutilizar directamente `fase_1`, `fase_2`, `estado_del_proyecto` o `cierre` del programa peatonal: se mezclarían programas del mismo gobierno.

Definir los campos del nuevo bloque a partir del contenido acordado y conservarlos separados de los programas existentes. La elección entre repetidores o entidades internas se resolverá durante el diseño técnico según los datos y el volumen; no se comprometen nuevas taxonomías, fichas públicas independientes, tablas o buscadores. La administración debe permitir actualizar el contenido del bloque. La carga inicial es parte de la entrega; desarrollar un importador recurrente o genérico no lo es.

| Entidad | Información propuesta | Regla |
|---|---|---|
| Programa | ID, nombre oficial, descripción, institución, documentos de referencia | No inferir nombre jurídico o fuente de financiamiento |
| Lote | ID estable, período, documento fuente, fecha corte | Confirmar si lote significa carga de archivo, desembolso o conjunto de obras |
| Obra | ID estable, gobierno, título, tipo, comunidad, estado, fechas | No identificar por título solamente; un gobierno puede tener varias obras |
| Finanzas | Moneda, asignado/aprobado, transferencias individuales y referencias | Distinguir asignado, transferido, ejecutado y contratado; no tratarlos como equivalentes |
| Avance físico | Indicador, unidad, meta, ejecutado, fecha y fuente | Ausencia = dato pendiente; cero explícito ≠ ausencia; no sumar m², metros y unidades |
| Evidencias | Documento/foto, tipo, fecha, fuente, autorización de publicación | Publicar únicamente archivos revisados y enlazados a la obra correcta |
| Procedencia | Archivo, hoja/fila, checksum, versión carga, editor, fecha | Trazabilidad y posibilidad de corregir sin duplicar |

Los campos de la tabla describen la especialización para obra física, no requisitos universales. Para titulación, incentivos, equipamiento u otros apoyos, usar conceptos y resultados propios; no exigir meta física ni inventar obra. El contrato final debe preservar la granularidad real de cada archivo.

## Carga y validación

1. Definir plantilla a partir de las columnas reales; conservar códigos como texto, moneda y fechas explícitas. Adjuntos originales quedan como evidencia de origen con acceso adecuado.
2. Ejecutar previsualización sin escrituras: filas válidas, ambiguas, duplicadas, altas y cambios. Mostrar conciliación por gobierno y lote.
3. Resolver código territorial a una entidad única; nombres semejantes solo sugieren coincidencias, no autorizan asignaciones automáticas.
4. Validar campos requeridos, rangos, referencias y totales. Señalar transferencias superiores a asignación para revisión; no corregir ni recortar importes silenciosamente.
5. Usar clave estable de obra/transferencia y registro de importación para repetición idempotente. Importaciones parciales no deben borrar obras ausentes del archivo.
6. Aprobar publicación editorial tras revisar diferencias; registrar autor y fecha. Diseñar recuperación por lote con copia previa sin depender de borrados indiscriminados.
7. Mantener capacidad de usuario, nonce y validación servidor en cada acción. El importador revisado contiene TODO de validación/sanitización en `default.php:7`; reutilizar navegación no implica certificar su seguridad. No se realizó auditoría completa.

## Interfaz ciudadana propuesta

Agregar el bloque «Programa de Apoyo a Gobiernos Locales» dentro de la pestaña USO DE RECURSOS, al mismo nivel que Infraestructura Peatonal, Asfaltado, Aceras y contenes y Obras de infraestructura. Tendrá imagen y título, con acceso a su contenido asociado siguiendo el patrón existente de Infraestructura Peatonal. La configuración visual se definirá con las indicaciones del encargado; no se prescribe modal, nueva página ni URL.

Adaptar el contenido a las intervenciones y apoyos autorizados para cada gobierno local, conservando los conceptos financieros y las evidencias disponibles. Mostrar datos no disponibles sin deducir estados físicos. El contenido y el acceso deben funcionar en móvil y con teclado. No se incluyen sección independiente, catálogo general, filtros, dashboard, mapa ni fichas públicas individuales por intervención.

Los registros sin correspondencia territorial suficiente quedan pendientes de aclaración antes de cargarlos en el contexto municipal. Esa limitación no añade una vista general al alcance.
## Límites y riesgos

- El bloque peatonal convierte datos no numéricos a cero (`ip_num`) y usa dos fases fijas. Para obras diversas se requiere contrato nullable, unidades y fases flexibles según fuente.
- Funciones globales `ip_*` sin protección de redeclaración impiden asumir multiinstancia segura solo por el comentario del archivo; reutilizar mediante refactor acotado y pruebas, no copiar e incluir varias veces.
- No se encontró export ACF del esquema en el tema inspeccionado. Antes de implementar hay que obtener y versionar definiciones reales, confirmar dependencias y evitar colisiones de claves.
- El porcentaje transferido no mide ejecución física. No calcular progreso global promediando obras de naturaleza diferente sin metodología aprobada.
- El código de importación está en un plugin vecino, fuera del repositorio tema: entrega y versionado deben cubrir ambos componentes si ambos cambian.
- Campos personales, firmas y referencias bancarias en adjuntos requieren clasificación editorial antes de publicación. No asumir que todo documento administrativo es público íntegramente.

## Validación prevista y decisiones pendientes

Validar dos obras distintas del mismo gobierno, un ayuntamiento y una junta, ausencia vs cero, repetición del mismo lote, actualización sin duplicación, códigos ambiguos, conciliación financiera, documentos restringidos y navegación móvil/teclado. Comprobar que el programa peatonal anterior conserve datos y visualización. Esta lista no representa pruebas ya ejecutadas.

Pendiente: significado de lote; identificadores estables; catálogo real de tipos y unidades; alcance financiero de cada columna; propietario editorial; frecuencia de actualización; publicación de documentos; configuración visual del bloque y su contenido; volumen de carga acordado. Los adjuntos ya fueron analizados; la corrección del usuario acota la propuesta al nuevo bloque, sin autorizar desarrollo.


## Ajuste vinculante tras análisis de adjuntos

Hallazgos remitidos por data-analyst: RD$2,000 millones es el total de RD$1,500 millones asfalto más RD$500 millones otros apoyos, no tercera cartera. Excel de 500 millones: beneficiario/tipo gasto/presupuestado/ejecutado/pendiente, sin código municipal; filas de pagos sin nombre requieren conservar y validar bloque precedente. Incluye titulación, parques/funerarias/aceras, camiones/contenedores, incentivos SISMAP y personal titulación: no todo es obra. Asfalto: 12 lotes con contratistas, proceso DGCP, provincias agrupadas, fecha/número orden, concepto cubicación y monto bruto; sin municipio ni obra individual.

Modelo ajustado: programa → componente → intervención/apoyo o contrato/lote según granularidad fuente; pagos separados. Obra física es una especialización. Conservar beneficiario fuente y vínculo territorial nullable hasta conciliación manual. No repartir lotes provincialmente ni atribuir obras a municipios sin soporte. No convertir «ejecutado» en «transferido» sin definición editorial. Contenido municipal solo con vínculo corroborado; los lotes/contratos de alcance agrupado requieren aclaración de su relación territorial antes de incluirlos. No se crea una vista general adicional. No duplicar presupuestos al sumar total programa y componentes.

## Límite de estas consideraciones técnicas

Las entidades, procedencia y controles descritos son criterios para organizar y validar los datos del nuevo bloque, no una promesa de construir un sistema general de gestión de programas. La previsualización y conciliación pueden realizarse durante la preparación de la carga inicial; no comprometen una nueva herramienta pública ni un importador automatizado. El alcance ofrecible y sus exclusiones se rigen por [[Propuesta]]. La corrección confirmada por el usuario sustituye las referencias anteriores a catálogo, filtros y vista general.
