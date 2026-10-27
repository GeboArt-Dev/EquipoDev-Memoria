---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# Plan: Telefono no carga en txtTelefono_Header al recuperar pedido

Fecha: 2026-03-28
Modulo: /Pedidos/Pedido_Registros

## Problema
Al recuperar un pedido/cliente desde la lista, el telefono no se refleja en `txtTelefono_Header`.

## Diagnostico
- En el flujo de recuperacion (`CARGAR_PEDIDO_DESDE_LISTA`) se usa solo `json.TELEFONO`.
- La fuente de datos de la lista mezcla consultas donde el telefono puede venir como `TELEFONO` o `CELULAR`.
- Si llega como `CELULAR`, el valor queda vacio y luego la sincronizacion al header tambien.

## Implementacion
1. Crear un resolver de telefono en `pedido-registros.flujo.js` con fallback `TELEFONO` -> `CELULAR`.
2. Usar ese resolver al recuperar pedido para poblar `#txtTelefono`.
3. Usar el mismo resolver al abrir modal de edicion de pedido desde la lista.
4. Mantener normalizacion numerica (`replace(/\D/g, "")`) para consistencia.

## Validacion
1. Ir a `/Pedidos/Pedido_Registros`.
2. Recuperar un pedido cuyo telefono llegue en `CELULAR`.
3. Confirmar que `txtTelefono` y `txtTelefono_Header` queden cargados.
