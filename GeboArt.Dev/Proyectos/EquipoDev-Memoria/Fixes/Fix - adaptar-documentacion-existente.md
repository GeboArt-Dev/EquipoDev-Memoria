---
tipo: fix
proyecto: EquipoDev-Memoria
estado: resuelto y verificado
fecha: 2026-10-27
tags: [equipodev-memoria, fix, migracion]
---

# Fix: Adaptar documentación existente a la estructura común

- **Fecha**: 2026-10-27
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
La primera fase normalizó la navegación, pero mantuvo las carpetas históricas.
La adaptación física requería recalcular enlaces desde sus ubicaciones originales y añadir metadatos sin inventar fechas o aprobaciones.
El parser anterior también interpretaba una expresión regular y una ruta Windows externa como referencias locales rotas.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `Herramientas/adaptar_documentacion.py`: migración con mapa de rutas, hashes, precondiciones y transformaciones reversibles.
  - Documentación de AgendyDB, Equipo-Dev, Kelor y Municipalidad: 323 traslados propios a categorías comunes, metadatos y enlaces actualizados.
  - Índices, estructura y README: navegación y comandos vigentes.
  - `Validacion/Adaptacion/`: 443 originales inventariados, respaldos y suplementos explícitos para cambios concurrentes, incluido el renombre externo a KOC.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `Herramientas/test_adaptar_documentacion.py`.
- **Comprobación**: dos pruebas reproducen los falsos positivos del parser anterior y pasan con el nuevo; los otros casos cubren metadatos, enlaces, reversión, límites de rutas y clasificación.

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `python -B -m unittest discover -s GeboArt.Dev/Proyectos/EquipoDev-Memoria/Herramientas -p "test_*.py"`.
- **Resultado**: APROBADO (0 fallos, suite íntegra en verde; 12 pruebas). Validador actual con salida 0 y conservación inversa independiente de 443 originales.
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review.
- Persisten 12 referencias históricas sin destino. No se certificaron Obsidian visual, MCP, clientes externos ni el contenido funcional de cambios ajenos. Sin commit ni push.

[[GeboArt.Dev/Proyectos/EquipoDev-Memoria/QA/QA - adaptación de documentación|QA]] · [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/QA/Revision - adaptación de documentación|Revisión]] · [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Inicio|Proyecto]]
