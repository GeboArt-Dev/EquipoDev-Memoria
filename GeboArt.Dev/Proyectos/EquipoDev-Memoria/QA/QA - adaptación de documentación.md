---
tipo: qa
proyecto: EquipoDev-Memoria
estado: aprobado
fecha: 2026-10-26
actualizado: 2026-10-27
tags: [equipodev-memoria, qa, migracion]
---

# QA - adaptación de documentación

## Veredicto

**APROBADO.** La primera ejecución aprobó conservación y enlaces; una segunda ejecución detectó cambios ajenos en Inicio y Pendientes de Kelor durante la escritura de este informe. Tras registrar sus deltas explícitos y reversibles, sin sobrescribir esas notas ni modificar la baseline, la comprobación final vuelve a pasar. La evaluación es documental y estática; no certifica el software de los proyectos, Obsidian visual, MCP ni clientes externos ni la exactitud funcional de las afirmaciones concurrentes de Kelor.

## Ejecución independiente

Desde la raíz de la bóveda, Windows con Python 3.14.4:

```powershell
python -B GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas/adaptar_documentacion.py validate --root .
python -B -m unittest discover -s GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas -p "test_*.py" -v
```

- Validador: salida 0, 443 archivos inventariados, 323 movimientos, 402 transformaciones y cero errores.
- Suite completa: 12/12 pruebas pasan, incluidas las cinco de fase 1.
- Enlaces: 663 resueltos, 12 rotos anteriores y 199 externos; cero ambiguos y cero regresiones.
- Se contrastaron por separado los 443 hashes de `originales.zip`, `linea-base.json` y `mapa.json`: todos coinciden. No se aceptaron hashes finales como única prueba de conservación.
- Una comprobación independiente reconstruyó las 393 notas de los cuatro proyectos aplicando en orden inverso las sustituciones del mapa, verificando cada segmento antes de sustituirlo: todas reproducen exactamente el texto original del ZIP. Las 393 tienen los campos tipo, proyecto, estado, fecha y tags; todas las notas distintas de Inicio aparecen enlazadas directamente desde el índice de su proyecto.
- Diez archivos previos de QA, ADR y evidencia del proyecto de memoria conservan sus bytes respecto al respaldo de fase 2. La validación completa también conserva los recursos y herramientas inventariados.

## Criterios verificados

| Criterio Gherkin | Test asociado | Resultado |
| --- | --- | --- |
| Dado el inventario previo, al migrar cada origen tiene un destino único existente y no queda una segunda fuente | `validate`, contraste ZIP/baseline/mapa y comprobación de fuentes duplicadas | OK |
| Dada una nota histórica, al adaptarla se añaden metadatos sin alterar su estado, fecha o cuerpo | `test_metadata_preserva_estado_y_cuerpo` y comprobación de 393 notas | OK |
| Dado un cambio declarado, al revertirlo se recupera el original; una alteración ajena se detecta | `test_reversion_detecta_cambio_no_autorizado`, reconstrucción independiente y comparación de recursos | OK |
| Dado un enlace relativo con fragmento, al trasladar sus notas mantiene el destino y no modifica ejemplos de código | `test_enlace_relativo_migrado_y_fragmento` y diagnóstico de toda la bóveda | OK |
| Dadas expresiones regulares y rutas externas Windows, el nuevo parser no informa enlaces locales inexistentes | `test_regex_no_es_enlace_regresion` y `test_ruta_windows_externa_regresion` | OK |
| Dada una ruta fuera de la bóveda, la herramienta la rechaza | `test_rutas_fuera_boveda_rechazadas` | OK |
| Dadas notas de corrección, entrega o plan de pruebas, su clasificación respeta el propósito | `test_clasificacion_respeta_proposito` e inspección representativa de ocho categorías | OK |
| Dados los cuatro proyectos migrados, sus índices y categorías reflejan las rutas efectivas | Comprobación automatizada de pertenencia de las 393 notas en los índices y lectura de estructura/README | OK |
| Dada la evidencia de fase 1, la migración conserva ese expediente y registra resultados propios | Comparación de bytes de expedientes y revisión de `Validacion/Adaptacion` | OK |

Las dos pruebas del parser ejecutan también el comportamiento anterior: el parser viejo produce el falso positivo y el nuevo lo evita. Se comprobó el fallo previo, no solo el resultado posterior.

## Clasificación y contenido

Se inspeccionaron ejemplos de los ocho grupos procedentes de workplans: corrección de menú móvil en Fixes, plan de implementación de pedidos en Specs, diseño responsive en UX, decisión de edición de pedidos en Decisiones, política de caché en Arquitectura, auditoría ejecutada en QA, separación documental en Contexto y publicación en Operaciones. La revisión incluye las categorías finales de AgendyDB, Equipo-Dev y Municipalidad; en esta última se conserva Versión 2 dentro de cada área. Los planes de prueba no se presentan como pruebas ejecutadas ni se alteran aprobaciones históricas.

## Defectos previos y límites

Persisten 12 referencias sin destino: diez ocurrencias en Municipalidad y dos logs históricos de QA de Kelor. Están enumeradas en `Validacion/Adaptacion/resultado.json`; no se crearon notas ni logs ficticios para resolverlas. Las dos ediciones concurrentes señaladas en fase 1 ya pertenecen al estado capturado en la nueva baseline; esto no reescribe ni elimina la reserva de aquella fase.

No se encontraron bugs nuevos de implementación. El README explica capacidades, comandos, límites y referencia técnica. La aparición de caracteres `?` en las palabras acentuadas de esa tabla fue corregida en UTF-8 durante el cierre del 2026-10-27, con delta editorial explícito.

## Incidencia de concurrencia posterior a la primera validación

La reejecución tras crear este informe devolvió salida 1: hashes modificados de `Kelor Original Clothing/Inicio.md` y `Kelor Original Clothing/Pendientes.md`. Conservó cero regresiones, 671 enlaces resueltos y las 12 referencias previas. El desarrollador confirma que no editó esas notas. Comparación con `preparados.zip`: Inicio recibió dos líneas insertadas; Pendientes cambió una línea. No se restauró ni sobrescribió ningún archivo.

El sistema de archivos registra Pendientes a las 21:39:27.864 UTC, este informe a las 21:39:33.301 UTC e Inicio a las 21:39:38 UTC, el 2026-10-26. Son marcas temporales de secuencia, no prueba de autoría.

La reconciliación conserva el resultado fallido en `resultado-antes-concurrencia.json`, registra hashes y diff exacto en `ediciones-concurrentes.json` y añade dos deltas de tipo `edicion_concurrente` al mapa. Se revisó que corresponden a las dos inserciones y a la sustitución de una línea observadas, sin reescribir las notas de Kelor. La baseline y los ZIP de originales/preparados permanecen como evidencia de la migración previa. La ejecución final independiente devuelve salida 0, 672 enlaces resueltos, las mismas 12 referencias previas y cero errores/regresiones. La suite ya ejecutada sigue siendo pertinente: la reconciliación no cambió la herramienta ni los tests.

No se verifican anclas, enlaces Markdown indirectos o HTML. No hubo commits, configuración externa ni modificaciones de implementación por QA. El informe se crea como archivo nuevo; su enlace desde Inicio queda a cargo del cierre registrado en el mapa de transformaciones.

## Revalidación final del 2026-10-27

**APROBADO.** Se revisó el suplemento `ediciones-concurrentes-20261027.json` contra `mapa-antes-concurrencia-20261027.json`, la baseline, los originales y el estado actual. Sus 95 diferencias se limitan al renombre externo del índice de Kelor de Inicio a KOC, enlaces entrantes, finales de línea y una entrada nueva hacia una especificación externa posterior al inventario. Tras normalizar únicamente los finales de línea y las dos formas de enlace al índice, la única diferencia restante es esa entrada de navegación. No se atribuye el nuevo documento de especificación a este fix ni se certifica su contenido funcional.

Una reconstrucción independiente recorrió los parches en orden inverso y verificó cada segmento antes de sustituirlo: recuperó los 443 originales del ZIP. Los hashes de origen siguen coincidiendo con la baseline y con el mapa anterior a esta concurrencia. Así se comprobó conservación más allá de aceptar los hashes finales del mapa. No se modificaron documentos, herramienta ni evidencia por QA.

Comando final ejecutado: `python -B GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas/adaptar_documentacion.py validate --root .`. Resultado: salida 0; 443 originales, 324 movimientos (323 propios y un renombre externo), 404 transformaciones, 677 enlaces resueltos, 12 referencias previas sin destino y cero errores, ambigüedades o regresiones. Los 12 tests de la suite completa ya ejecutada siguen aplicando: el suplemento y la corrección UTF-8 no modificaron el código ni las pruebas.

[[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Inicio|Proyecto]]
