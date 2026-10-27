---
tipo: spec
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, spec]
adaptado: 2026-10-26
---

# 2026-04-11 - Resolucion URL de retorno Azul

## Contexto
- Flujo afectado: `AZUL_PAGO_PREPARAR_WEB` en `CapaPresentacionTienda/Controllers/CarritoController.cs`.
- Punto critico: `ResolveReturnUrl(preferred, fallback, allowedBaseUrl, ...)`.
- Hallazgo: la implementacion actual prioriza `fallback` siempre que sea valido, incluso cuando `preferred` (enviado por frontend) es valido.

## Problema
- Se desalinea el contrato documentado del flujo (usar URL solicitada si es valida y usar fallback solo como respaldo).
- Se puede forzar redireccion al fallback aunque frontend haya enviado una URL valida del checkout actual.

## Objetivo
- Corregir resolucion de URL de retorno con el menor cambio posible, sin tocar otras piezas del flujo de pago.

## Cambio Minimalista
1. En `ResolveReturnUrl`:
   - Evaluar `preferredUrl` primero.
   - Si `preferredUrl` es HTTP/HTTPS y pasa `ValidateUrlBase`, usarlo.
   - Solo si no pasa, intentar `fallbackUrl` con la misma validacion.
2. Mantener validaciones y mensajes de error existentes.
3. Actualizar comentario del metodo para reflejar el comportamiento real.

## Verificacion
- Ejecutar compilacion del backend (`dotnet build KelorMVC.sln -c Debug --no-restore --nologo`).
- Confirmar que no hay errores de compilacion.

## Criterio de terminado
- `ResolveReturnUrl` usa `preferred` valido y conserva `fallback` como respaldo.
- Build OK.
- Commit del archivo de codigo modificado.
