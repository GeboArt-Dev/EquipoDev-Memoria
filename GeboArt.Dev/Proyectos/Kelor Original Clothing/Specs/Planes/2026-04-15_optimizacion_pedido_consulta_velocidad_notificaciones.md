---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Optimizacion Pedido_Consulta (Velocidad + Notificaciones)

Fecha: 2026-04-15
Rama objetivo: `fix/pedido-consulta-missing-orders`

## Contexto
- El modulo `/Pedidos/Pedido_Consulta` carga extremadamente lento.
- Se requiere confirmar que la notificacion de nuevos pedidos funcione cuando entren en cualquier board.

## Hipotesis de lentitud
1. El frontend dispara llamadas duplicadas al mismo endpoint (`ESTADO=2&TIPO=1`) para dos boards distintos.
2. En cada ciclo de refresh se re-renderiza la tabla multiples veces (una por board), generando costo extra de DataTables/DOM.
3. El backend para consulta por estado hace varias rondas a BD en escenarios de estados expandidos.

## Plan de implementacion (fix minimo)
1. Backend datos:
   - Agregar consulta por multiples estados en una sola llamada SQL.
   - Mantener compatibilidad del metodo actual por estado.
2. Backend controller:
   - Reemplazar concatenaciones de multiples llamadas por una sola consulta multi-estado.
   - Mantener filtros de negocio existentes por tipo/modalidad/estado.
3. Frontend V2:
   - Deduplicar fetch por firma `ESTADO|TIPO` dentro de cada refresh.
   - Reducir renderizados a uno por ciclo completo de refresh.
4. Notificaciones:
   - Extender snapshot de deteccion a todos los boards habilitados (no solo pendientes).
   - Detectar entrada por board (clave board+pedido) para cubrir “cualquier board”.
5. Validacion:
   - Build `CapaDatos` y `CapaNegocio`.
   - Verificar sin errores de JS en flujo principal.

## Riesgos
- Notificaciones pueden volverse mas frecuentes al incluir boards adicionales.
- Se controla con los mecanismos existentes de supresion y TTL.

## Resultado esperado
- Menor latencia percibida en carga/refresh de `/Pedidos/Pedido_Consulta`.
- Menor presion al endpoint por eliminar consultas duplicadas.
- Notificacion consistente al entrar pedidos nuevos en cualquier board habilitado.
