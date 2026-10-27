---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Etapa 1 - Regresion carrito WhatsApp + carga en Pedidos

Fecha: 2026-04-07
Scope: frontend + backend (Admin Pedidos)

## Contexto
Se detecto una regresion en el flujo mixto carrito web -> WhatsApp -> conversion en Pedidos.

Requerimientos de esta etapa:
1. El carrito debe permanecer disponible en frontend hasta que sea convertido en pedido.
2. Desde Pedidos > Pedido, el codigo de carrito (ej. CT2607683) debe cargar modalidad, datos de cliente y permitir cargar items para convertir.

## Hallazgos (EXPLORE)
- Frontend (`components/cart/CartCheckoutView.tsx`):
  - Al completar el flujo WhatsApp, se ejecuta `resetLocalCartAfterWhatsappShare(...)`.
  - Esa funcion limpia items, resumen y `cartCode` local inmediatamente.
  - Este comportamiento contradice el requisito de mantener carrito hasta conversion.
- Backend Admin:
  - `CatalogoController.CATALOGO_CARRITO_DETALLE_WEB` arma datos del cliente/modalidad para Pedidos.
  - `CD_Catalogo.CATALOGO_CARRITO_CARGAR_PEDIDO_WEB` sincroniza `TIENDA_CARRITO_WEB -> CATALOGO_CARRITO_WEB` y carga items al pedido.
- Pedidos scripts:
  - `pedido-registros.catalogo.js` usa `IniciarPedidoBorradorDesdeCarrito(...)` y luego `ProcesarCargaCatalogoPedido()`.
  - La modalidad y datos iniciales dependen de `CATALOGO_CARRITO_DETALLE_WEB`.

## Hipotesis de regresion
- Punto 1: limpieza prematura del carrito en frontend luego de WhatsApp.
- Punto 1.2: priorizacion de datos legacy sobre contacto WhatsApp en detalle de carrito puede dejar informacion incompleta/desactualizada al iniciar pedido.

## Plan de implementacion
1. Frontend
- Ajustar `resetLocalCartAfterWhatsappShare(...)` para NO vaciar carrito ni eliminar `cartCode`.
- Mantener feedback de exito y aviso de compartir sin destruir estado del carrito.
- Conservar la limpieza solo cuando el backend reporte carrito no disponible/convertido.

2. Backend
- Ajustar `CatalogoController.CATALOGO_CARRITO_DETALLE_WEB` para priorizar valores de `APP_CLIENTE_WHATSAPP_CONTACTO`:
  - modalidad (TIPO_DIRECCION)
  - nombre/correo/celular
  - direccion compuesta (direccion, ciudad, provincia, pais)
- Mantener fallback a cliente/temporal para compatibilidad.

3. Verificacion
- Revisar referencias en scripts de Pedidos para asegurar que consumen los campos sin cambios de contrato.
- Ejecutar validacion tecnica minima:
  - frontend: lint/build puntual si disponible
  - backend: build del proyecto afectado

## Criterio de aceptacion de etapa
- Tras completar por WhatsApp, el carrito sigue visible y reutilizable en frontend.
- Con codigo CT..., Pedidos > Pedido precarga modalidad + cliente y permite cargar items del carrito al pedido.

## Riesgos controlados
- No tocar `backend/Database`.
- No modificar `.workplans` fuera de este archivo.
- Cambios acotados a flujo actual sin introducir nueva ruta ni nuevos procesos.
