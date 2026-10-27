---
tipo: aprendizaje
proyecto: EquipoDev-Memoria
estado: vigente
fecha: 2026-10-27
tags: [equipodev-memoria, aprendizaje, migracion]
---

# Aprendizaje - migrar notas con ediciones concurrentes

Una reorganización de Obsidian puede coincidir con ediciones de otras sesiones y renombres que actualizan muchos enlaces automáticamente. Un hash diferente no demuestra por sí solo pérdida de contenido ni autoría de la migración.

Capturar rutas, hashes y bytes antes de mover; resolver enlaces desde su ubicación original; comprobar cada fuente antes de escribir y validar que las transformaciones inversas recuperan los originales. Registrar los cambios externos con su diff y hashes en suplementos separados, conservando el resultado fallido previo. No restaurar notas concurrentes ni regenerar silenciosamente la línea base para hacer pasar las pruebas.

Los estados y fechas históricos se preservan; los desconocidos no se inventan. Los destinos ausentes quedan como pendientes, sin crear evidencia ficticia.

[[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Fixes/Fix - adaptar-documentacion-existente|Corrección y evidencia]] · [[GeboArt.Dev/Proyectos/EquipoDev-Memoria/Inicio|Proyecto]]
