---
tags: [kelor, wiki]
origen: "frontend/docs/wiki/Uso.md"
tipo: operaciones
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Uso y Operación

Esta guía está diseñada para la validación funcional del frontend en el trabajo diario.

## Scripts Operativos

- `npm run dev`: Desarrollo local con Turbopack y HTTPS experimental.
- `npm run dev:stable`: Desarrollo local forzando Webpack.
- `npm run lint`: Validación estática (ESLint).
- `npm run doctor`: Análisis estructural de React/Next (React Doctor).
- `npm run quality`: Ejecuta de forma encadenada el lint y el doctor.
- `npm run build`: Compilación para producción (Next.js Standalone).
- `npm run start`: Levantar el build de producción localmente.

## Checklist de Validación Básica

Antes de cada pase a producción o finalización de un flujo, validar:

1. **Catálogo y Carrito**: Home, catálogo y carrito cargan sin errores de hidratación.
2. **Checkout AZUL**: Confirma sin duplicar y recupera el estado cuando `confirm` tarda.
3. **Flujo WhatsApp**: Mantiene el contexto del agente y evita el vaciado involuntario en edición.
4. **Comprobantes y Pedidos**: Muestran fechas consistentes con el timestamp del backend (no fecha de render).
5. **Cambios de API/BFF**: Si hubo cambios en contratos en `api.ts`, validar los endpoints afectados contra un backend real.

## Salud del Backend

- El aviso superior de disponibilidad del sitio valida contra `/api/public/health`.
- La señal global de "offline" se reserva para fallos de red o *timeouts*. Los errores HTTP aislados en ciertas APIs siguen su propio fallback para no contaminar el estado global de conectividad.

## Reglas Operativas
- Aplicar siempre el cambio mínimo necesario sobre el flujo funcional afectado.
- No mezclar incidentes de naturaleza distinta en la misma entrega o Pull Request.
- Cuando un cambio dependa del backend, confirmar el contrato antes de dar la tarea por cerrada.

---
Proyecto: [[KOC]]
