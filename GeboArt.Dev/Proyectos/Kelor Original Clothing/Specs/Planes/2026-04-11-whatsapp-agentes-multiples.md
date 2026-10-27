---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan de trabajo - WhatsApp Agentes (no sustituir existente al agregar nuevo)

Fecha: 2026-04-11
Ruta objetivo: backend/Ecommerce/Ecommerce_Configuraciones

## Requisito cuestionado
- Requisito funcional: al agregar un agente nuevo, el sistema no debe sustituir agentes existentes.
- Interpretacion operativa: debe permitirse mas de un agente asociado al mismo vendedor, manteniendo unicidad por alias.

## Hallazgos de exploracion
1. Frontend (`CapaPresentacionAdmin/Scripts/Ecommerce/ecommerce.whatsapp.js`)
- Filtra el combo de vendedores para ocultar vendedores ya asignados.
- Valida `vendedorDuplicado` y bloquea alta.
- Si entra en modo edicion, el guardado reemplaza por indice (`editIndex`).

2. Backend admin (`CapaPresentacionAdmin/Controllers/EcommerceController.cs`)
- `ParseWhatsappAgentsConfig` descarta por `seenVendor`.
- `TIENDA_WHATSAPP_AGENTES_GUARDAR_WEB` rechaza por `vendedor duplicado`.

3. Backend publico (`CapaPresentacionTienda/Controllers/PublicController.cs`)
- `ParseWhatsappAgentsConfig` descarta por `seenVendor`.

## Cambios propuestos (minimos)
1. Frontend
- Eliminar bloqueo por vendedor duplicado en alta.
- Mostrar todos los vendedores activos en el combo (sin excluir ya asignados).

2. Backend admin
- Permitir repeticion de `vendedorId` en parseo y guardado.
- Mantener validacion de alias unico.

3. Backend publico
- Permitir repeticion de `vendedorId` en parseo.

## Criterios de aceptacion
1. Si existe agente A para vendedor X y se agrega agente B para vendedor X, ambos quedan guardados.
2. La lista renderizada en Admin muestra ambos agentes tras recargar.
3. El endpoint publico devuelve ambos agentes (si activos y validos).
4. Alias duplicado sigue rechazado.

## Validacion
- Build de backend en modo Debug sin restore.
- Revision de diff para confirmar que no se tocaron rutas excluidas de commit.
