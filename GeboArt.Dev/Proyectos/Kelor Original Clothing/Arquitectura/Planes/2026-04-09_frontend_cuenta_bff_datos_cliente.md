---
tipo: arquitectura
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, arquitectura]
adaptado: 2026-10-26
---

# Plan de trabajo - Frontend /cuenta BFF seguro datos cliente

Fecha: 2026-04-09
Ruta: frontend
Objetivo: Eliminar dependencia de cookies/CLIENTE_ID en cliente para direcciones guardadas y establecer base BFF reutilizable para todos los datos de cliente.

## Contexto y problema
- El flujo actual de direcciones en `/cuenta` intentaba resolver `CLIENTE_ID` desde multiples fuentes del browser (sesion, carrito, cookies), causando inconsistencias y registros no visibles.
- Necesitamos que la identidad del cliente se resuelva del lado servidor desde sesion autenticada, no desde datos manipulables del frontend.

## Alcance de esta etapa
1. Implementar BFF seguro para direcciones (`listar`, `guardar/modificar`, `eliminar`, `marcar predeterminada`).
2. Migrar el frontend de `AccountProfileView` para consumir solo BFF seguro.
3. Conservar intacta la logica OTP de edicion de datos de perfil.
4. Dejar utilidades server-side listas para extender el patron a todos los datos de cliente.

## Diseno tecnico

### 1) Resolver cliente autenticado en servidor
- Crear helper server-side para extraer `CLIENTE_ID` solo del token de acceso (`kelor_at_v1`) y validar:
  - token presente
  - payload decodificable
  - no expirado
  - `sub`/claim de cliente valido
- No usar fallback a `KELOR_CCC` en rutas de cuenta.

### 2) Endpoints BFF de cuenta
- `GET /api/account/client/addresses`
  - Lee `CLIENTE_ID` desde sesion server-side.
  - Llama endpoint legacy `CLIENTE_DIRECCIONES_TIENDA_CONSULTA_WEB?CODIGO={cliente}`.
- `POST /api/account/client/addresses`
  - CSRF obligatorio.
  - Requiere payload de direccion (sin `CLIENTE_ID` desde UI).
  - Inyecta `CLIENTE_ID`/`USUARIO_ID` desde sesion y envia a `CLIENTE_DIRECCION_GUARDAR_MODIFICAR`.
- `DELETE /api/account/client/addresses/{id}`
  - CSRF obligatorio.
  - Llama `CLIENTE_DIRECCIONES_TIENDA_ELIMINAR_WEB`.
- `POST /api/account/client/addresses/{id}/default`
  - CSRF obligatorio.
  - Llama `CLIENTE_DIRECCIONES_TIENDA_ACTIVAR_DESACTIVAR_WEB` con `CLIENTE_ID` de sesion.

### 3) Cliente frontend
- `clienteApi`:
  - agregar metodos BFF para direcciones.
  - mantener firmas usadas por UI y evitar envio manual de `CLIENTE_ID`.
- `AccountProfileView`:
  - eliminar `addressClientCodeCandidates` y lectura de cookies para direcciones.
  - simplificar `loadAddressBook` y mutaciones para depender de BFF.

## Riesgos y mitigacion
- Riesgo: payload legacy sensible a nulos/cadenas vacias.
  - Mitigacion: normalizacion server-side antes de reenviar al legacy.
- Riesgo: sesiones vencidas.
  - Mitigacion: responder 401 consistente desde BFF y mostrar mensaje controlado en UI.

## Validacion
- `npm run lint`
- `npm run build`
- Prueba manual:
  1) autenticado en `/cuenta`.
  2) crear direccion ENVIOS y DELIVERY.
  3) confirmar render inmediato en lista.
  4) marcar predeterminada.
  5) eliminar direccion.

## Fuera de alcance en esta etapa
- Migrar ya mismo todos los endpoints de perfil al BFF (se deja base lista para siguiente etapa).
- Cambios en backend legacy/SP.
