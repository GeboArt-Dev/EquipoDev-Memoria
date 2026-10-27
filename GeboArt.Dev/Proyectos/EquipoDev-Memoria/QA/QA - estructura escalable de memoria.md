---
tipo: qa
proyecto: EquipoDev-Memoria
estado: aprobado con reserva de conservación global
fecha: 2026-10-26
tags: [equipodev-memoria, qa]
---

# QA - estructura escalable de memoria

## Veredicto

**APROBADO para la estructura y navegación implementadas, con reserva de conservación global.** La comprobación estricta de todos los hashes devuelve dos diferencias no declaradas aparecidas después del resultado de desarrollo. Esta reserva impide afirmar que la validación integral actual está en verde. No se modificaron esas notas ni se ajustó la línea base para ocultar las diferencias; revisión debe valorar su procedencia y alcance.

## Alcance y comprobaciones

Se leyeron spec, ADR, guía, estructura, entradas raíz, índices de los cinco proyectos y las siete plantillas. La navegación documental desde Inicio raíz al área y proyectos se comprobó por lectura de destinos existentes; no se abrió la interfaz de Obsidian. AGENTS.md y CLAUDE.md remiten a la misma guía y no prometen configuración automática de clientes externos. Las estructuras históricas permanecen en sus rutas, con excepciones explicadas en el mapa.

Los 399 hashes del inventario temporal original coinciden exactamente con los del área en la línea base persistida. La línea base añade Inicio.md y README.md de la raíz: 401 originales. El validador compara cambios contra hashes finales explícitos del manifiesto, no acepta cualquier modificación. Sus tests cubren pérdida, cambios no declarados, hash esperado, defectos previos frente a nuevos, ambigüedad y ejemplos de código.

## Comandos y resultados

Entorno: Windows, Python 3.14.4, ejecución desde la raíz de la bóveda, sin dependencias externas.

```powershell
python -B GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas/validar_memoria.py --root . --baseline GeboArt.Dev/Proyectos/EquipoDev-Memoria/Validacion/linea-base.json --manifest GeboArt.Dev/Proyectos/EquipoDev-Memoria/Validacion/transformaciones.json --output GeboArt.Dev/Proyectos/EquipoDev-Memoria/Validacion/resultado-qa.json
python -B -m unittest discover -s GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas -p "test_*.py"
```

- Tests: 5/5 pasan.
- Primera ejecución QA: 401 originales, 393 idénticos, seis transformaciones declaradas y dos diferencias no declaradas; ninguna ausencia.
- Enlaces antes de agregar este informe: 402 resueltos, cero regresiones, 28 rotos y tres ambiguos históricos; 198 enlaces externos o a repositorios separados del alcance local.
- Reejecución tras enlazar el informe: 404 resueltos, cero regresiones y los mismos defectos históricos. Código de salida 1 por las dos diferencias de conservación; el fallo permanece visible.
- El resultado estricto se conserva en `Validacion/resultado-qa.json`; el resultado previo del desarrollador permanece en `Validacion/resultado.json`.

## Reserva de conservación

Las siguientes notas originales tienen un hash distinto a la línea base y no están en el manifiesto de esta feature:

- `GeboArt.Dev/Proyectos/Kelor Original Clothing/Decisiones/Decisión - checks locales antes de push.md`.
- `GeboArt.Dev/Proyectos/Kelor Original Clothing/Decisiones/Decisión - deploy y checks de PR frontend.md`.

Evidencia temporal del sistema de archivos, tomada durante QA: resultado de desarrollo exitoso a las 10:04:21; ambas notas modificadas a las 10:05:02; resultado inicial QA a las 10:05:07. Estos tiempos describen el orden observado en el host, no acreditan autoría. El desarrollador confirmó que no editó esas dos notas y que sus cambios de originales se limitan a las seis entradas del manifiesto. Las notas no existen en HEAD bajo la ruta anterior y el inventario conserva hashes, no sus bytes previos, por lo que no es posible demostrar aquí el diff exacto. No se atribuye pérdida o corrupción a la reorganización. Debe conservarse esta evidencia y revisar los cambios concurrentes antes de certificar conservación global sin reservas.

## Límites

La comprobación es estática. No se validaron interfaz Obsidian, grafo MCP, clientes externos ni consulta efectiva por cada IA. Los defectos históricos se identifican en JSON y no se presentan como reparados. El resolver no verifica anclas ni enlaces Markdown de referencia/HTML. La aprobación estructural no sustituye estas verificaciones ni autoriza commits.

[[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Inicio|Proyecto]]
