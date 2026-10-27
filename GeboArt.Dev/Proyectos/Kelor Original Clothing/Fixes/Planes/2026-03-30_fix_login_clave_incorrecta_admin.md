---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# PLAN - Corregir falsos "Clave Incorrecta" en login admin

## Problema
En `Acceso/Index` del Admin se muestra "Clave Incorrecta" aun cuando el usuario existe y el flujo de autenticacion es inconsistente.

## Causa funcional detectada
El controlador valida en tres pasos separados:
1) usuario+clave,
2) solo usuario,
3) solo clave global.

Esto puede producir diagnosticos incorrectos y no valida la clave estrictamente contra el usuario autenticado.

## Implementacion
1. Reescribir `AccesoController.Index(POST)` para:
   - buscar usuario por username,
   - validar `RESTABLECER`,
   - comparar clave ingresada contra `CLAVE` de ese usuario (hash esperado),
   - rechazar con mensaje unico "Clave Incorrecta" cuando no coincide.
2. Mantener compatibilidad legacy:
   - si la clave almacenada esta en texto plano y coincide, migrarla a hash al iniciar sesion.
3. Cargar usuario autenticado final y continuar flujo de cookies/sesion existente.

## Resultado esperado
- El login valida clave contra su usuario real.
- Se reducen falsos negativos y mensajes engañosos.
- Cuentas legacy con clave en plano pueden recuperarse al primer login exitoso.
