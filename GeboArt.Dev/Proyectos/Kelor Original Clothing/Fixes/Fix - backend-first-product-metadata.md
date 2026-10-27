---
tags: [kelor, fix]
origen: "docs/fixes/backend-first-product-metadata.md"
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: Alineación Backend First Metadatos Producto

- **Fecha**: 2026-10-20
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
Las consultas backend de productos web no proyectaban `COLORES`, `COLOR_HEX`, `COLOR_NOMBRE`, `TALLAS` ni `TOTAL_RESENAS` en `Tienda_Productos` pese a hacer `JOIN` con las tablas de catálogo. En frontend, `useProductCard` bloqueaba el `IntersectionObserver` por falta de filtro de rating, provocando la introducción errónea de heurísticas de inferencia en cliente sobre el título. Se restableció el principio arquitectónico: el backend sirve todos los metadatos desde SQL Server y el frontend los consume sin heurísticas locales.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `backend/CapaEntidad/Tienda_Productos.cs`: Adición de propiedades `TALLAS` y `TOTAL_RESENAS`.
  - `backend/CapaDatos/CD_Tienda_Productos.cs`: Proyección y mapeo seguro de `COLORES`, `COLOR_HEX`, `COLOR_NOMBRE`, `TALLAS` y `TOTAL_RESENAS` en consultas web.
  - `backend/CapaPresentacionTienda/Controllers/PublicController.cs`: Serialización de metadatos en `MapHomeProduct`.
  - `backend/CapaPresentacionTienda/Controllers/ProductosController.cs`: Propagación de metadatos en proyecciones web.
  - `frontend/src/lib/size-label.ts`: Supresión de `inferSizesFromTitle` y mapas de tallas locales en cliente.
  - `frontend/components/home/ProductCard.tsx`: Consumo estricto de contratos provistos por el backend para tallas, colores y calificaciones.
  - `frontend/src/hooks/useProductCard.ts`: `IntersectionObserver` incondicional en viewport para carga diferida de resúmenes.
  - `frontend/src/services/home.ts`: Mapeo explícito de `COLOR_HEX` y consolidación de `TOTAL_RESENAS`.
  - `frontend/src/types/home.ts` y `frontend/src/types/catalogo.ts`: Sincronización tipada de contratos.
  - `README.md`: Documentación de la decisión técnica de diseño y catálogo de helpers.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `frontend/__tests__/components/product-card-colors-sizes-ratings-regression.test.tsx` y `backend/tests/KelorMVC.Tests/Services/TiendaProductosContractTests.cs`
- **Comprobación**: Validación de proyecciones contractuales seguras en backend (9 pruebas) y verificación en frontend de consumo estricto de colores y tallas provistos por el backend, ausencia de inferencias locales por título o tag, y renderizado fiel de ratings y estrellas (6 pruebas).

## 4. Verificación de No-Regresión
- **Suite ejecutada**: `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (9/9 passed) && `npm test --prefix frontend` (37 suites, 137 tests passed) && `npm run build --prefix frontend` (código 0)
- **Resultado**: APROBADO (0 fallos, 100% verde en frontend y backend)
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (0 vulnerabilidades OWASP, sin secretos expuestos)

---
Proyecto: [[KOC]]
