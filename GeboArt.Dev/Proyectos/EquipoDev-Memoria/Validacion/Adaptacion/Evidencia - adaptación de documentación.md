---
tipo: evidencia
proyecto: EquipoDev-Memoria
estado: comprobado por desarrollo
fecha: 2026-10-26
tags: [equipodev-memoria, migracion]
---

# Evidencia - adaptación de documentación

## RCA

La primera fase creó navegación común pero conservó carpetas históricas como excepciones. La documentación no seguía físicamente la taxonomía elegida. Moverla sin resolver enlaces desde su origen habría roto referencias relativas y ambiguas; añadir fechas o estados por defecto habría falseado su historia.

## Resultado de desarrollo

- Inventario nuevo: 443 archivos; incluye el estado actual de notas editadas concurrentemente antes de la captura.
- Movimientos físicos: 323; transformaciones de metadatos, enlaces o navegación: 402.
- Los cuatro proyectos usan categorías comunes. Módulos y Versión 2 siguen representados en subcarpetas.
- 663 enlaces locales resueltos, 12 referencias rotas anteriores, cero ambiguos y cero regresiones en la comprobación al terminar la migración.
- Ningún archivo ausente ni diferencia de contenido no explicada: la reversión de los cambios declarados reproduce el texto original. Los recursos no Markdown conservan bytes exactos.
- No se modificó `.obsidian`, configuración de clientes ni evidencia de fase 1. Los scripts de importación se conservaron como recursos históricos sin ejecutar ni actualizar rutas en su código.

## Evidencia reproducible

`linea-base.json` contiene los hashes y enlaces antes de mover. `originales.zip` conserva todos los bytes; `preparados.zip` contiene los destinos calculados. `mapa.json` registra cada origen, destino, motivo y cambio reversible. La línea base no se regeneró tras aplicar. El mapa se ajustó antes de aplicar para calificar dos referencias Pendientes de notas Fix de Kelor presentes en la nueva captura.

```powershell
python -B GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas/adaptar_documentacion.py validate --root .
python -B -m unittest discover -s GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas -p "test_*.py"
```

Las 12 pruebas pasan: cinco anteriores y siete nuevas. Dos casos reproducen explícitamente falsos positivos del parser anterior (expresión regular y ruta Windows externa) y comprueban su corrección. Los otros cubren metadatos/estados históricos, enlaces relativos con fragmentos, límites de ruta, reversión y clasificación.

## Referencias pendientes

`resultado.json` enumera las 12 referencias sin destino: diez ocurrencias en Municipalidad (Context-Map, Aggregates, Domain-Events, Fase-2, Arquitectura-Microservicios, Transparencia, Participacion-Ciudadana, Gestion-Obras y Analitica-Predictiva) y dos logs históricos de QA de Kelor (`npm-test.log`, `dotnet-test.log`). Se conserva el texto original; no se crean documentos ni evidencias ficticias para eliminarlas del diagnóstico.

QA y Reviewer deben comprobar esta fase por separado. No se validaron visualmente Obsidian, el grafo MCP ni clientes externos. El validador es estático y no verifica anclas ni referencias Markdown indirectas/HTML.
