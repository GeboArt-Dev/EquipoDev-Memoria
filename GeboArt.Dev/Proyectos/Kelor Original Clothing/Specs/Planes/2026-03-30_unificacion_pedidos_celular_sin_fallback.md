---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-03-30 - Unificacion PEDIDOS a CELULAR sin fallback

## Contexto
En `Pedidos` existe inconsistencia de nomenclatura:
- `CLIENTE` usa `CELULAR`.
- `PEDIDOS_WEB` usa `TELEFONO`.
- Frontend/Backend mezclan ambas claves.

Objetivo: hablar el mismo lenguaje usando `CELULAR` end-to-end en el dominio de pedidos, sin fallback.

## EXPLORE (sin cambios)
1. Inventariar referencias de `TELEFONO` y `CELULAR` en:
- `CapaEntidad/Pedidos.cs`
- `CapaDatos/CD_Pedidos.cs`
- `CapaNegocio/CN_Pedidos.cs`
- `CapaPresentacionAdmin/Controllers/PedidosController.cs`
- `CapaPresentacionAdmin/Scripts/Pedidos/*`
- `Database/*`
2. Identificar métodos/SP de pedidos que persisten o leen el contacto del cliente.
3. Confirmar dependencias del flujo `Pedido_Registros` y `Pedido_Consulta V2`.

## PLAN
1. BD
- Crear script incremental para:
  - Renombrar columna `PEDIDOS_WEB.TELEFONO` -> `CELULAR`.
  - Actualizar SP críticos de pedidos para usar columna y parámetro `CELULAR`.

2. Backend
- `CapaEntidad/Pedidos.cs`: eliminar uso de `TELEFONO` en el dominio de pedidos y consolidar en `CELULAR`.
- `CapaDatos/CD_Pedidos.cs`: mapear lecturas/escrituras a `CELULAR` y parámetros `CELULAR`.
- Ajustar consultas SQL inline que seleccionan `P.TELEFONO`.

3. Frontend Admin (Pedidos)
- En scripts de `Pedido_Registros` y `Pedido_Consulta V2` cambiar payload/lecturas `TELEFONO` por `CELULAR`.
- Mantener IDs visuales existentes donde rompería demasiado UI, pero la data contract será `CELULAR`.
- Actualizar textos visibles de "Telefono" a "Celular" en pantalla principal de pedido.

4. Validación
- `node --check` sobre JS tocados.
- Revisión de `git diff` enfocada.
- Build parcial si el entorno lo permite.

## IMPLEMENT
- Aplicar cambios por archivo con alcance exclusivo a dominio pedidos.

## COMMIT
- Commit único con mensaje claro de unificación a `CELULAR`.
- Push a rama actual.
- Verificar PR abierto actualizado.
