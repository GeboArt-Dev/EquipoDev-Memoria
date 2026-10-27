---
tags: [kelor, fix]
origen: "docs/fixes/enlace-carrito-compartido-whatsapp.md"
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: Enlace de Carrito Compartido WhatsApp

- **Fecha**: 2026-10-21
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
`shareOrigin` se inicializaba vacío (`""`) en el estado local de React, provocando que `buildSharedCartUrl` retornara una cadena vacía antes de poblarse y renderizara la etiqueta huérfana `Enlace compartido: ` sin valor. Adicionalmente, al registrar el pedido de WhatsApp, `assignedAdvisor?.whatsappUrl` tomaba precedencia directa sin concatenar `?text=${encodedShareText}`, descartando el texto del carrito cuando el backend devolvía la URL base del asesor sin parámetros.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `frontend/components/cart/CartCheckoutView.tsx`: Resolución resiliente del origen (`shareOrigin || (typeof window !== "undefined" && window.location.origin ? window.location.origin : "")`), condicionado de la etiqueta `linkLabel` a la existencia real de `sharedCartUrl`, y garantía de que todos los hipervínculos hacia el asesor de WhatsApp (`tokenizedWhatsappWebHref`, `desktop`, `app`) preserven el teléfono y el parámetro `text=` codificado.
  - `README.md`: Documentación de la decisión técnica sobre resolución de carrito compartido y enlaces de WhatsApp.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `frontend/__tests__/components/CartCheckoutViewWhatsapp.test.tsx`
- **Comprobación**: Se agregaron casos de prueba automatizados que validan:
  1. Inclusión del teléfono del asesor asignado y la URL completa del carrito compartido en el parámetro `text=` de WhatsApp.
  2. Preservación del teléfono y anexado seguro del texto codificado incluso cuando la URL base del asesor devuelta por el backend contenga parámetros de consulta preexistentes.

## 4. Verificación de No-Regresión
- **Suite ejecutada**:
  - `npx tsc --noEmit` en frontend (0 errores, compilación limpia).
  - `npm test` en frontend (47 suites pasadas, 193 tests pasados, 10/10 en `CartCheckoutViewWhatsapp.test.tsx`).
  - `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (24/24 tests pasados).
- **Revisión de Seguridad**: Sin hallazgos bloqueantes en Code Review (sanitización estricta de teléfono `replace(/\D/g, "")`, codificación `encodeURIComponent`, esquemas canónicos y protección contra Open Redirect / XSS).

---
Proyecto: [[KOC]]
