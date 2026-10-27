---
tags: [kelor, qa]
origen: "docs/qa/fix-menu-items-nav-overflow-clipping.md"
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Reporte de QA: Remediación de Recorte en Opciones de Menú a la Izquierda

## Resumen de Validación
- **Feature / Defecto**: `fix-menu-items-nav-overflow-clipping` ("en el menu las opciones que quedan a la izquierda se cortan")
- **Fecha**: 2026-10-21
- **Rol**: QA Engineer
- **Componente**: `frontend/components/SiteHeader.tsx` (`MenuItemsNav`)
- **Suite de Regresión**: `frontend/__tests__/components/MenuItemsNavRegression.test.tsx`

---

## Tabla de Verificación de Criterios de Aceptación (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|---|
| **Criterio 1: Alineación segura al inicio sin scroll negativo**<br>Dado un conjunto extenso de ítems (15 categorías) que excede el ancho de pantalla,<br>Cuando se renderiza `MenuItemsNav`,<br>Entonces el contenedor de scroll no debe tener `mx-auto` ni `justify-center`, alineando con `justify-start`, `w-max` y `min-w-full`. | `MenuItemsNavRegression.test.tsx` -> `"does NOT contain mx-auto or justify-center on the scroll content to prevent left-side clipping"` | **OK** |
| **Criterio 2: Erradicación de paddings estranguladores en desktop**<br>Dado el menú en viewports `md`, `lg` y `xl`,<br>Cuando se inspeccionan las clases del contenedor de navegación,<br>Entonces no deben figurar `md:px-16`, `lg:px-24` ni `xl:px-32` preservando el espacio útil de desplazamiento. | `MenuItemsNavRegression.test.tsx` -> `"does NOT apply restrictive desktop paddings (md:px-16 lg:px-24 xl:px-32) that crush scrollable width"` | **OK** |
| **Criterio 3: Integridad y posición de origen del primer elemento**<br>Dado un catálogo con 15 elementos de menú,<br>Cuando se renderiza la barra de navegación horizontal,<br>Entonces los 15 enlaces deben estar en el DOM iniciando con "Mas Vendidos" en la coordenada de origen de navegación. | `MenuItemsNavRegression.test.tsx` -> `"renders all 15 category items with the first element positioned at the origin of navigation"` | **OK** |
| **Criterio 4: Cumplimiento de Accesibilidad WCAG 2.1 AA**<br>Dado un usuario navegando por teclado o pantalla táctil,<br>Cuando interactúa con los enlaces del menú,<br>Entonces deben contar con `<nav aria-label="Categorías">`, altura táctil mínima de 44px (`min-h-[44px]`) y foco visible (`focus-visible:ring-2`). | `MenuItemsNavRegression.test.tsx` -> `"fulfills WCAG accessibility with semantic nav, 44px min touch target, and visible focus styles"` | **OK** |
| **Criterio 5 (Caso Límite): Colección vacía de categorías**<br>Dado un arreglo de ítems vacío (`menuItems = []`),<br>Cuando se invoca `MenuItemsNav`,<br>Entonces debe retornar `null` sin nodos DOM residuales. | `MenuItemsNavRegression.test.tsx` -> `"renders null when menuItems is empty"` | **OK** |
| **Criterio 6: Distinción de enlaces internos vs externos**<br>Dado un ítem con flag `external: true`,<br>Cuando se renderiza en la barra,<br>Entonces debe usar etiqueta nativa `<a>` y no el componente interno `Link` de Next.js. | `MenuItemsNavRegression.test.tsx` -> `"distinguishes external links from internal Next.js links"` | **OK** |
| **Criterio 7: Renderizado de insignias visuales (Hot / New)**<br>Dado ítems con etiquetas "Mas Vendidos" y "Nuevos",<br>Cuando se renderizan sus etiquetas,<br>Entonces deben proyectar sus respectivos iconos identificadores (+ y llama). | `MenuItemsNavRegression.test.tsx` -> `"renders visual badges for 'Mas Vendidos' (hot flame) and 'Nuevos' (+)"` | **OK** |

---

## Ejecución de Pruebas Automatizadas

1. **Suite de Regresión Específica (`MenuItemsNavRegression.test.tsx`)**:
   - Comando: `npm test -- MenuItemsNavRegression`
   - Resultado: **7 pasadas / 7 total** (0 fallas, 1.257 s).

2. **Suite Completa Frontend**:
   - Comando: `npm test`
   - Resultado: **48 suites pasadas / 48 suites total**; **201 tests pasados / 201 total** (0 fallas).

3. **Verificación de Tipos TypeScript**:
   - Comando: `npx tsc --noEmit`
   - Resultado: **0 errores**.

4. **Suite Completa Backend (`KelorMVC.Tests`)**:
   - Comando: `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
   - Resultado: **26 tests pasados / 26 total** (0 fallas).

---

## Bugs Encontrados
- **Ninguno**. La solución remedia limpiamente el recorte visual y funcional en coordenadas de scroll negativas sin generar efectos secundarios ni regresiones cruzadas.

---

## Veredicto Final
**APROBADO**

---
Proyecto: [[KOC]]
