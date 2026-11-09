---
tags: [kelororiginalclothing.com, qa]
---

# QA - Validación de Costo de Envío en Checkout (`fix-checkout-validacion-costo-envio`)

Proyecto: [[kelororiginalclothing.com]]  
Módulo: Checkout Web / Pasarela Azul / Entrega a Domicilio / CapaDatos & CapaNegocio  
Fecha de Ejecución: 2026-11-08  
Responsable: QA Engineer  

---

## 1. Alcance de la Certificación

Validación integral y de no-regresión para el parche de remediación rápida (`/devfix`) que resuelve el bloqueo en Checkout Web ("Entrega a Domicilio" + Pasarela Azul / Pago COD) provocado por la omisión de columnas (`CODIGO_ZONA`, `PRECIO`) en el Stored Procedure `[dbo].[DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB]`, el manejo de excepciones en `CD_Delivery_Zona_Destino.cs` y la resiliencia mediante fallback en `CheckoutAmounts.cs`.

### Archivos Auditados y Validados
1. `DataBaseMs/store procedure/dbo.DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB.StoredProcedure.sql`
2. `backend/CapaDatos/CD_Delivery_Zona_Destino.cs`
3. `backend/CapaNegocio/CN_Delivery_Zona_Destino.cs`
4. `backend/CapaNegocio/CheckoutAmounts.cs`
5. `backend/tests/KelorMVC.Tests/Services/CheckoutAmountsTests.cs`

---

## 2. Matriz de Verificación de Criterios (Gherkin)

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|:---:|
| **Escenario Feliz: Resolución exitosa de tarifa de entrega a domicilio**<br>Dado un carrito con modalidad "Entrega a Domicilio", zona activa y destino activo configurado en el servidor<br>Cuando se valida el costo de envío para pasarela Azul o pedido COD<br>Entonces el sistema retorna `true` y la tarifa exacta calculada por el servidor sin alteración. | `EntregaADomicilio_SaleDeZonaYDestinoActivosDelServidor`<br>`CD_Delivery_Zona_Destino_LecturaDefensiva_ColumnasOmitidasNoLanzanIndexOutOfRange` | **OK** |
| **Escenario Límite 1: Resiliencia ante omisión de columnas en SqlDataReader**<br>Dado un resultado de base de datos donde `CODIGO_ZONA` o `PRECIO` han sido omitidos del resultset<br>Cuando `ReadDeliveryZonaDestinoRow` procesa el registro con fallback<br>Entonces no se lanza `IndexOutOfRangeException`, se asigna el `fallbackCodigoZona` y el precio por defecto de forma segura. | `CD_Delivery_Zona_Destino_LecturaDefensiva_ColumnasOmitidasNoLanzanIndexOutOfRange` | **OK** |
| **Escenario Límite 2: Fallback automático a consulta con filtro web**<br>Dado un escenario donde `DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB` retorne una colección vacía<br>Cuando `CheckoutAmounts.TryResolveDestinationShipping` evalúa los destinos de la zona<br>Entonces consulta el delegado de fallback `DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB` y resuelve la tarifa esperada (ej. RD$250.00). | `EntregaADomicilio_FallbackAFiltroWeb_CuandoActivosVieneVacio_ResuelveTarifaEsperada` | **OK** |
| **Escenario Límite 3: Destino inactivo, inexistente o datos nulos**<br>Dado un intento de checkout con zona no existente, vacía o un sector/destino marcado como inactivo (`ACTIVO = 0`)<br>Cuando se solicita resolver el costo de envío<br>Entonces el validador retorna `false`, fija costo en `0m` y emite el código de error `COSTO_ENVIO_NO_VALIDADO`. | `EntregaADomicilio_SaleDeZonaYDestinoActivosDelServidor`<br>`ErrorDeEnvio_FijaElCodigoQueElFrontendYaAcepta` | **OK** |
| **No-Regresión de Seguridad: Integridad de importes de servidor (Anti-Tampering)**<br>Dado un request malicioso con `TOTAL = 1` o importes manipulados en frontend<br>Cuando se prepara el formulario de pago Azul o la orden de entrega<br>Entonces el servidor recalcula subtotal, envío y cupón con datos propios y detecta la discrepancia. | `Compute_IgnoraCualquierImporteDelRequest_SoloUsaSubtotalEnvioYCuponDelServidor`<br>`Azul_YaNoCobraElTotalDelRequestSiEsMenorQueElCalculado`<br>`Delivery_LaCabeceraDelPedidoSeFijaConLosMontosDelServidor` | **OK** |

---

## 3. Ejecución de la Suite de Pruebas Automatizadas

### Backend .NET Framework (KelorMVC.Tests)
- **Comando Ejecutado**: `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Resultados Globales**:
  - Total Tests: **813**
  - Pasados: **802**
  - Fallados: **0**
  - Omitidos (Tests reales dependientes de BD productiva): **11**
  - Estado: **PASS (100% éxito en tests ejecutables)**
- **Filtro Específico (`CheckoutAmountsTests`)**:
  - Total Tests: **23**
  - Pasados: **23**
  - Fallados: **0**
  - Tiempo de ejecución: **413 ms**

### Frontend Next.js / Jest
- **Comando Ejecutado**: `npm --prefix frontend test`
- **Resultados Globales**:
  - Test Suites: **133 pasadas de 133**
  - Tests Totales: **993 pasados de 993**
  - Snapshots: **0**
  - Tiempo de ejecución: **23.716 s**
  - Estado: **PASS (100% verde sin regresiones)**

---

## 4. Reporte de Bugs Encontrados

Durante la auditoría del código y la ejecución de las suites de prueba:
- **Total de Bugs Encontrados**: **0**
- No se detectaron regresiones ni discrepancias en contratos de API o tipos de datos.

---

## 5. Veredicto Final

**APROBADO**

El parche corrige de raíz la causa del incidente `COSTO_ENVIO_NO_VALIDADO`, introduce defensa en profundidad contra esquemas heterogéneos de bases de datos, implementa redundancia operativa con fallback transparente y cuenta con cobertura de pruebas automatizadas al 100% de los criterios definidos.
