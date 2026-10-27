---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Plan - 2026-05-22 - Pedido_Registros banco modalidad

1. EXPLORE (solo lectura)
- Identificar en frontend/admin de `Pedidos/Pedido_Registros`:
  - carga de combo banco en modal de modalidad,
  - valor por defecto actual,
  - payload enviado al guardar/procesar pedido.
- Identificar en backend (`PedidosController` + `CD_Pedidos` + SP) donde se persiste `BANCO_ID` en `PEDIDOS_WEB`.

2. IMPLEMENT
- Quitar selección por defecto del banco en la UI (placeholder sin valor seleccionado).
- Asegurar que al guardar/procesar se envíe el `BANCO_ID` elegido por usuario.
- Asegurar que backend persista ese id en `PEDIDOS_WEB.BANCO_ID` sin fallback implícito a primer banco.
- Mantener cambios mínimos y aislados a `/Pedidos/Pedido_Registros`.

3. VALIDATE
- Verificar referencias cruzadas en código (UI -> controlador -> capa datos/SP).
- Confirmar que no se introduce default bank en inicialización/recuperación de pedido.

4. UPDATE README
- Registrar cambio técnico en `backend/README.TECNICO.md` con entrada nueva arriba.
