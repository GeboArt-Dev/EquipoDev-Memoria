---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix Usuario Modificar (Invalid column VENDEDOR/ESTADO)

Fecha: 2026-03-27

## Problema
En Configuracion > Usuario, al modificar y guardar, SQL devuelve:
- Invalid column name 'VENDEDOR'
- Invalid column name 'ESTADO'

Esto indica desalineacion entre el SP `USUARIO_MODIFICAR_WEB` (esquema legado) y la estructura real de la tabla `USUARIO` (esquema nuevo con `VENDEDOR_ID` y `ACTIVO`).

## Objetivo
Permitir modificar usuarios sin depender de que el SP legado este actualizado en el hosting.

## Estrategia
1. Mantener intento principal por SP `USUARIO_MODIFICAR_WEB` (comportamiento actual).
2. Si ocurre `SqlException` de columnas invalidas (error 207 sobre VENDEDOR/ESTADO), ejecutar fallback compat en `CD_Usuario`:
   - Actualizar tabla `USUARIO` con deteccion de columnas existentes (`VENDEDOR_ID` o `VENDEDOR`, `ACTIVO` y opcional `ESTADO`).
   - Actualizar `USUARIO_RESTRINCIONES_WEB` con todos los permisos del objeto `Usuario`.
   - Ejecutar dentro de transaccion.
3. Dejar mensaje de error claro si falla tambien el fallback.
4. Validar diff y subir commit a la rama activa.

## Resultado esperado
- Modificar usuario funciona en base con SP desfasado.
- Se mantienen roles/accesos y vendedor asociado luego de guardar.
