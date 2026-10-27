---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix sintaxis AccesoController/Login

## Contexto
Errores activos en `AccesoController.cs`:
- `CS1028` directiva de preprocesador inesperada.
- `CS1513` llaves faltantes.
- `CS1002` `;` esperado.
- `CS0106` modificador `public` invalido por ruptura previa del bloque.

## Objetivo minimalista
Restablecer compilacion corrigiendo estructura del metodo `Login` sin refactor amplio.

## Alcance
1. Corregir `using` requeridos para `Task`.
2. Reescribir solo el metodo `Login` para:
   - normalizar parametros correctamente (`usuario`, `clave`),
   - mantener flujo de autenticacion existente,
   - retornar `JsonResult` en todas las ramas,
   - eliminar `#endregion` suelto y balancear llaves/try-catch.
3. Validar sintaxis de la clase tras el cambio.

## No alcance
- No cambios en vistas, bundles ni JS de login.
- No cambios de base de datos/SP.

## Criterio de aceptacion
- Desaparecen `CS1028/CS1513/CS1002/CS0106` reportados para `AccesoController.cs`.
