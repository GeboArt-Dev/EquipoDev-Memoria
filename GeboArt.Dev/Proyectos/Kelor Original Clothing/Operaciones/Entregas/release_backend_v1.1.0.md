---
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, operaciones]
adaptado: 2026-10-26
---

# Backend v1.1.0

Fecha: 2026-04-16

## Resumen Ejecutivo
Esta versión consolida la operación de Pedidos con enfoque en Consulta V3, consistencia de flujo Recuperar/Completar/Facturar y clasificación por `ESTADO_ID` para reducir ambigüedad operativa.

## Cambios Principales
- Consulta V3 queda como experiencia principal para operación de pedidos.
- Paginación por cursor y mejora de rendimiento en cargas operativas.
- Alineación del flujo de negocio en recuperación/completado:
  - Recuperado (`ESTADO_ID=7`) desaparece temporalmente de Consulta.
  - Recuperado sin `NFACTURA` vuelve al board de su modalidad al completar.
  - Recuperado con `NFACTURA` vuelve a `AGREGAR` al completar.
- Regla de `AGREGAR` reforzada: solo pedidos con `NFACTURA` asignada y tipo válido.
- Clasificación reforzada por `ESTADO_ID` (reducción de dependencia en estado textual).
- Normalización de fecha/hora visible en consulta.
- Notificación visual cuando un pedido entra en `AGREGAR` y cuando cambia de board.

## Impacto Operativo
- Menor riesgo de pedidos “invisibles” entre boards.
- Mayor coherencia entre Pedido_Registro y Pedido_Consulta.
- Menor carga de sincronización global en consulta.

## Compatibilidad y Migración
- No requiere cambios de esquema de base de datos para esta versión.
- Recomendado limpiar cache del navegador en puestos administrativos (`Ctrl + F5`) tras despliegue.

## Checklist de Verificación Post-Deploy
1. Recuperar pedido (estado 7) y confirmar que desaparece de Consulta.
2. Completar sin factura y confirmar retorno a board de modalidad.
3. Completar con factura y confirmar movimiento a `AGREGAR`.
4. Confirmar notificación visual al entrar a `AGREGAR`.
5. Validar bloqueo de recuperación cuando el pedido está activo en Consulta.

## Referencias
- PR principal de esta release line: #104
