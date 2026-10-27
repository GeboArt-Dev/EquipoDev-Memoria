---
tags: [kelor, fix]
origen: "docs/fixes/fix-proyeccion-productos-backend.md"
tipo: fix
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
adaptado: 2026-10-26
---

# Fix: Proyeccion de Productos y Variantes Web

- **Fecha**: 2026-10-20
- **Tipo**: Remediación Rápida (Bugfix)
- **Estado**: Resuelto y Verificado

## 1. Diagnóstico y Causa Raíz (RCA)
`TiendaController` y `ProductosController` omitían en sus proyecciones de catálogo, detalle y variantes los campos `COLORES`, `COLOR_HEX`, `COLOR_NOMBRE`, `TALLAS`, `TOTAL_RESENAS`, `CALIFICACIONES`, `SIZE_ID` y `CODIGO_LETRA`, mientras que `PRODUCTO_PRODUCTO_CONSULTAR_PAGINA_OFERTA_WEB` realizaba una doble consulta redundante a la base de datos.
Al recibir contratos incompletos en el catálogo y variantes, el frontend carecía de metadatos indispensables y se veía obligado a ejecutar peticiones secundarias N+1 hacia los endpoints de resumen para cada tarjeta de producto, degradando el tiempo de respuesta.

## 2. Parche Aplicado
- **Archivos modificados**:
  - `backend/CapaEntidad/Tienda_Productos.cs`: Incorporación de `CODIGO_LETRA` para unificar contratos de variantes y tallas.
  - `backend/CapaDatos/CD_Tienda_Productos.cs`: Proyección y lectura segura de `CALIFICACIONES`, `TOTAL_RESENAS`, `CODIGO_ID` y `CODIGO_LETRA`.
  - `backend/CapaPresentacionTienda/Controllers/TiendaController.cs`: Exposición directa de `COLORES`, `COLOR_HEX`, `COLOR_NOMBRE`, `TALLAS`, `CALIFICACIONES` y `TOTAL_RESENAS` en `TIENDA_PRODUCTO_ACTIVO_CONSULTA_WEB`.
  - `backend/CapaPresentacionTienda/Controllers/ProductosController.cs`: Exposición de campos de variante (`CODIGO_LETRA`, `SIZE_ID`, `TALLAS`, `COLORES`, `CALIFICACIONES`) y supresión de consulta redundante en `PRODUCTO_PRODUCTO_CONSULTAR_PAGINA_OFERTA_WEB`.

## 3. Test de Regresión Obligatorio
- **Archivo de prueba**: `backend/tests/KelorMVC.Tests/Services/TiendaProductosContractTests.cs`
- **Comprobación**: Pruebas unitarias de contrato que validan que las proyecciones de catálogo activo, detalle de producto y variantes expongan todas las propiedades necesarias (`COLORES`, `TALLAS`, `TOTAL_RESENAS`, `CODIGO_LETRA`, `SIZE_ID`) y manejen fallbacks seguros evitando consultas N+1 desde el cliente.

## 4. Verificación de No-Regresión
- **Suite ejecutada**:
  - `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj` (13 pasadas, 0 falladas)
  - `npm test` en `frontend/` (137 pasadas, 0 falladas)
  - `npm run build` en `frontend/` (Compilación exitosa sin errores)
- **Resultado**: APROBADO (0 fallos, suites íntegras en verde)
- **Revisión de Seguridad**: Sin hallazgos Bloqueantes en Code Review (0 hallazgos, veredicto APROBADO / LISTO PARA MERGE)

---
Proyecto: [[KOC]]
