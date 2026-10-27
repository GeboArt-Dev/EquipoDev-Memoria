---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Hotfix NullReference por Cookies en Layout Tienda

Fecha: 2026-03-27

## Objetivo
Evitar `NullReferenceException` al renderizar `_Layout.cshtml` cuando faltan cookies en primer acceso (`CLIENTE_ID`, `CLIENTE_NOMBRE`, `PRIMER_INICIO`, `YOUTUBE`).

## Implementacion
1. Inicializar variables de cookies con null-safe (`?.`) y valores por defecto.
2. Reemplazar accesos directos `Request.Cookies["..."].Value.ToString()` por variables seguras.
3. Ajustar bloque JS que evaluaba `CLIENTE_ID` con acceso directo a `.Value`.

## Criterio de aceptacion
- El layout renderiza sin excepcion aun cuando no existan cookies de sesion/cliente.
