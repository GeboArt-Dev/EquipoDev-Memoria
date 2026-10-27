---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - Fix UsuarioController (Task/negocio/oLista)

## Contexto
Errores reportados en `UsuarioController.cs`:
- `Task<>` no reconocido.
- `negocio` no existe en contexto.
- `oLista` no existe en `GuardarUsuario`.

## Acciones aplicadas
1. Se agregó `using System.Threading.Tasks;` en el controlador.
2. Se agregó campo `private readonly CN_Usuario negocio = new CN_Usuario();`.
3. Se corrigió respuesta de `GuardarUsuario` para devolver `{ resultado, mensaje }` en lugar de `oLista` inexistente.
4. Se agregaron wrappers async en `CN_Usuario` para métodos usados por el controlador:
   - `UsuariosRestricciones(int idUsuario)`
   - `UsuariosConsultar()`
   - `UsuariosInsertar(Usuario obj)`

## Verificacion
- `dotnet build CapaNegocio/CapaNegocio.csproj -c Debug --no-restore --nologo` exitoso.
