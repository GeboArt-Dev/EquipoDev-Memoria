---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan de trabajo - Frontend no mostrar productos sin inventario

Fecha: 2026-04-16  
Repositorio: `frontend`  
Incidencia: se muestran productos/items sin existencia en inventario.

## 1) CUESTIONAR REQUISITO
- Requisito operativo entendido: solo deben mostrarse productos con inventario positivo confirmado.
- Interpretacion aplicada (sin fallback):  
  - `stock > 0` => visible.  
  - `stock <= 0` => no visible.  
  - `stock` ausente/indefinido => no visible.

## 2) ELIMINAR PARTES O PROCESOS
- Eliminar ambiguedad de visibilidad en la capa comun de disponibilidad.
- Evitar condicion permisiva que mostraba producto cuando no habia stock confirmado.

## 3) OPTIMIZAR SOLO LO QUE QUEDO
- Cambio minimalista y centralizado en `src/lib/product-availability.ts`.
- Mantener el resto del flujo sin complejidad adicional.

## 4) ACELERAR RITMO DE PRODUCCION
- Validacion rapida con `npm run lint` para asegurar integridad de tipos/estilo en el frontend.

## 5) AUTOMATIZAR (al final)
- No se agrega automatizacion nueva en esta tarea puntual.
- Se deja el cambio encapsulado para facilitar futuras pruebas automatizadas.

## Implementacion planificada
1. Editar `src/lib/product-availability.ts`:
   - `isVisibleProduct`: requerir `stock` numerico y `> 0`.
   - `isSoldOutProduct`: tratar `stock` ausente como no disponible.
2. Ejecutar verificacion de lint.
3. Revisar diff.
4. Commit en `frontend`.
5. Crear PR (si `gh` y permisos estan disponibles).

## Riesgo conocido
- Productos con inventario real pero sin campo de stock en payload quedaran ocultos hasta que backend envie stock correctamente.
