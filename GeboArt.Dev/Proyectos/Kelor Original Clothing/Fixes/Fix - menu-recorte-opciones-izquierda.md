---
tags: [kelor, fix]
origen: "docs/fixes/menu-recorte-opciones-izquierda.md"
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: Recorte de Opciones a la Izquierda en Menú

- **Fecha**: 2026-10-21
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
En `MenuItemsNav`, el contenedor interno dentro de `overflow-x-auto` combinaba `mx-auto` y `justify-center`. En navegadores LTR con scroll horizontal, al desbordarse los elementos, el centrado proyecta el exceso a ambos lados desplazando los primeros ítems a coordenadas negativas (`scrollLeft < 0`) inaccesibles al scroll. Además, el envoltorio intermedio aplicaba paddings restrictivos (`md:px-16 lg:px-24 xl:px-32`) estrangulando el espacio útil.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `frontend/components/SiteHeader.tsx`: Se removieron `mx-auto`, `justify-center` y los paddings laterales restrictivos, sustituyéndolos por un contenedor seguro `flex w-max min-w-full items-center justify-start gap-2 whitespace-nowrap px-4 py-2.5 sm:px-6` dentro de `<nav aria-label="Categorías">` con área táctil accesible (`min-h-[44px]`) y foco visible.
  - `README.md`: Documentación de la remediación técnica y suites de validación.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `frontend/__tests__/components/MenuItemsNavRegression.test.tsx`
- **Comprobación**: Valida la erradicación de `mx-auto` y `justify-center`, la presencia de `w-max min-w-full justify-start`, la accesibilidad desde `scrollLeft = 0` para los 15 ítems del menú, el cumplimiento WCAG 2.1 AA (tag `<nav>`, `min-h-[44px]`, `focus-visible`), badges visuales y enlaces internos/externos.

## 4. Verificación de No-Regresión
- **Suite ejecutada**:
  - `npm test -- MenuItemsNavRegression` (7/7 tests aprobados).
  - `npm test` en frontend (48/48 suites aprobadas, 201/201 tests en verde).
  - `npx tsc --noEmit` en frontend (0 errores de tipos).
  - `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (26/26 tests pasados).
- **Resultado**: APROBADO (0 fallos, suite íntegra en verde)
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (0 vulnerabilidades OWASP, cero secretos expuestos, listo para merge).

---
Proyecto: [[KOC]]
