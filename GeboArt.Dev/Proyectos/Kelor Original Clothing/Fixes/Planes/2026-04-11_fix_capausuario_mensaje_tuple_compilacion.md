---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix compilacion Usuario (CapaDatos/CapaNegocio)

## Contexto
Errores reportados:
- `CS0103` por uso de `Mensaje` fuera de contexto en `CD_Usuario.UsuariosEditar`.
- `CS0029` por retorno `bool` cuando el metodo retorna tupla `(bool resultado, string mensaje)`.
- `CS0006` en capas dependientes causado por falla de compilacion de `CapaDatos`.

## Objetivo minimalista
Restaurar compilacion tocando solo lo esencial y manteniendo contratos existentes.

## Alcance
1. Corregir `backend/CapaDatos/CD_Usuario.cs` en `UsuariosEditar`:
   - Declarar `string mensaje` local.
   - Reemplazar asignaciones a `Mensaje` por `mensaje`.
   - Retornar `(resultado, mensaje)`.
2. Verificar `backend/CapaNegocio/CN_Usuario.cs` para que `UsuariosEditar` delegue al metodo correcto con el mismo contrato.
3. Ejecutar build del backend para validar eliminacion de errores en cascada.

## No alcance
- No refactor estructural.
- No cambios de SP/BD.
- No cambios de UX/controladores fuera de lo necesario para compilar.

## Criterio de aceptacion
- Build del backend sin `CS0103` y `CS0029` en `CD_Usuario.cs`.
- Generacion de `CapaDatos.dll` y eliminacion de `CS0006` en proyectos dependientes.
