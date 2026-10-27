---
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, fix]
adaptado: 2026-10-26
---

# Diagnostico refinado - Pedido_Registros vacio aun con rango valido

Fecha: 2026-04-15

## Lo que se verifico en base de datos real
Consulta directa a `db_aa1fe7_kelor02`:
- Existen pedidos en rango `2026-04-01` a `2026-04-15`.
- Conteo por vendedor:
  - `VENDEDOR_ID 35` -> 55 pedidos
  - `VENDEDOR_ID 25` -> 39 pedidos
  - `VENDEDOR_ID 24` -> 22 pedidos
- `FECHA` es parseable (no se detectaron valores no convertibles a date usando estilo 103 o parse por defecto).

## Ajuste del diagnostico
No basta con la fecha por defecto en hoy.
Si aun cambiando rango sigue vacio, el bloqueo real esta en el filtro de vendedor aplicado en backend.

### Evidencia de codigo
1) En controlador se ignora `CODIGO` solicitado para filtrar datos:
- `CapaPresentacionAdmin/Controllers/PedidosController.cs` metodo `PEDIDOS_PEDIDO_CLIENTE_VENDEDOR_CONSULTA_VER_WEB`
- Captura `string vendedorSolicitado = NormalizeText(CODIGO);` pero luego consulta con `ResolveVendedorFiltroSesion()`.

2) El filtro final usa solo `vendedorId` de sesion:
- `.Where(p => string.IsNullOrWhiteSpace(vendedorId) || NormalizeText(p.VENDEDOR_ID) == vendedorId)`

3) Si la sesion resuelve `vendedorId` distinto al que tiene pedidos (o `__SIN_ACCESO__`), el resultado es cero aunque el rango tenga datos.

## Conclusión
El problema observable "cambio rango y sigue vacio" es consistente con desalineacion de `VENDEDOR_ID` de sesion vs `VENDEDOR_ID` real de los pedidos (o sesion sin acceso), no con fallo del parseo de fecha.

## Fix minimo recomendado
1. Mantener validacion de seguridad por sesion.
2. Registrar en respuesta de diagnostico interno (o log) el `vendedorId` resuelto para detectar desalineacion rapidamente.
3. Revisar/ajustar `ResolveVendedorFiltroSesion()` para evitar resolver `__SIN_ACCESO__` silencioso en sesiones parcialmente hidratadas.
4. (Opcional controlado) permitir que admin/subadmin use `CODIGO` solicitado como filtro explicito.

## Estado de implementacion (2026-04-15)
- Implementado punto 1, 2 y 3.
- Punto 4 se deja fuera por ahora para mantener alcance minimo y no cambiar reglas de seguridad funcionales.

Cambios aplicados:
- Backend `PedidosController`:
  - `ResolveVendedorFiltroSesion` ahora reporta `fuente/detalle` de resolucion.
  - Se conserva seguridad por sesion.
  - En endpoints de lista/cmb se agrega trazabilidad por `Trace` y respuesta diagnostica cuando no hay vendedor resoluble.
- Frontend `pedido-registros.flujo.js`:
  - Se interpreta `diagnostico.bloqueado` y se muestra aviso de sesion de vendedor para evitar vacio silencioso.

## Actualizacion por evidencia en produccion (2026-04-15)
Hallazgo definitivo adicional:
- `PEDIDOS_WEB.TRANSFERENCIA` es `nchar(50)` y en pedidos del 15/04/2026 existen valores vacios (`''`).
- En `CD_Pedidos` se usaba `Convert.ToDecimal(dr["TRANSFERENCIA"])`; cuando llega vacio, lanza excepcion y el metodo termina devolviendo lista vacia por el `catch` general.

Fix aplicado:
- Reemplazo de conversiones de montos en consultas de lista por `SafeGetDecimal(...)` (incluye `TRANSFERENCIA`).
- Ajuste adicional en validacion de cobro (`PAGO`/`TRANSFERENCIA`) para usar `SafeGetDecimal(...)`.

Resultado esperado:
- La lista de pedidos deja de vaciarse por conversion de `TRANSFERENCIA` vacia y debe mostrar registros del 15/04/2026.
