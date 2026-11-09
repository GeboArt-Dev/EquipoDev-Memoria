---
tags: [kelor-original-clothing, qa]
---

# QA - Resolución de Tarifa de Envío en Checkout (Backend)

Enlace de proyecto: [[Kelor Original Clothing]]

## 1. Contexto de Validación y Diagnóstico de Raíz
- **Incidente Original**: En checkout, al seleccionar entrega a domicilio con flete activo (ej. RD$250.00), el servidor evaluaba `envioServidor = 0m`. Al recalcular el total con flete cero, el backend determinaba un total igual al subtotal (ej. 500m en vez de 750m), disparando `PRECIO_CAMBIADO` falso y bloqueando la finalización del pedido con el error: *"No se pudo completar la orden con los montos actuales"*.
- **Causa Raíz Diagnosticada**:
  1. El SP `DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB` en base de datos no proyectaba la columna `PRECIO`, asignando defensivamente `PRECIO = 0m` en `CD_Delivery_Zona_Destino.ReadDeliveryZonaDestinoRow`.
  2. La condición de fallback en `CheckoutAmounts.TryResolveDestinationShipping` exigía `d == null` junto con colección vacía, impidiendo activar el fallback `DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB` (que sí proyecta `PRECIO`).
  3. `CN_Delivery_Zona_Destino.DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB` no verificaba si todos los registros devueltos tenían `PRECIO <= 0m`.
- **Corrección de Raíz Implementada**:
  1. `CN_Delivery_Zona_Destino`: Si la lista es nula, vacía o todos sus elementos tienen `PRECIO <= 0m`, conmuta automáticamente al catálogo filtrado `DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB(CODIGO, false)`.
  2. `CheckoutAmounts.TryResolveDestinationShipping`: La condición de fallback ahora activa si `d == null || d.PRECIO <= 0m`, adoptando el destino del fallback cuando este cuenta con tarifa positiva (`dFallback.PRECIO > 0m`). Además, cuenta con fallback de contingencia transversal (`TODOS = true`) con matching normalizado.
  3. `CD_Delivery_Zona_Destino.ReadDeliveryZonaDestinoRow`: Lectura defensiva de columnas omitidas sin lanzar excepciones.
  4. `frontend/components/cart/CartCheckoutView.tsx`: Eliminación de cualquier supresión artificial o asimetría contractual, procesando el contrato canónico del backend.

---

## 2. Tabla de Verificación de Criterios

| Criterio Gherkin | Test Asociado | Resultado |
|---|---|:---:|
| **Gherkin 01**: Cuando un destino activo proviene de un SP legado sin columna de precio (`PRECIO = 0m`), el backend debe activar el fallback a filtro web y resolver la tarifa positiva correspondiente. | `KelorMVC.Tests.Services.CheckoutAmountsTests.EntregaADomicilio_FallbackAFiltroWeb_CuandoActivosTraePrecioCeroPorColumnaOmitida_ResuelveTarifaPositiva` | **OK** |
| **Gherkin 02**: Cuando la lista de destinos activos retorne vacía, el backend debe consultar el fallback secundario sin fallar la resolución. | `KelorMVC.Tests.Services.CheckoutAmountsTests.EntregaADomicilio_FallbackAFiltroWeb_CuandoActivosVieneVacio_ResuelveTarifaEsperada` | **OK** |
| **Gherkin 03**: Nombres de zona y destino con diacríticos, mayúsculas o espacios circundantes deben resolverse de manera determinista e insensible a acentos. | `KelorMVC.Tests.Services.CheckoutAmountsTests.EntregaADomicilio_NormalizacionTildesYEspacios_ResuelveTarifaCorrectamente` | **OK** |
| **Gherkin 04**: La lectura de filas en capa de datos debe ser tolerante a columnas ausentes en el recordset SQL sin arrojar `IndexOutOfRangeException`. | `KelorMVC.Tests.Services.CheckoutAmountsTests.CD_Delivery_Zona_Destino_LecturaDefensiva_ColumnasOmitidasNoLanzanIndexOutOfRange` | **OK** |
| **Gherkin 05**: En checkout con pasarela Azul, el servidor debe validar que el costo de envío provenga del backend y rechazar solicitudes con montos manipulados o desactualizados. | `KelorMVC.Tests.Services.CheckoutAmountsTests.Azul_YaNoCobraElTotalDelRequestSiEsMenorQueElCalculado` | **OK** |
| **Gherkin 06**: En checkout con pago contra entrega (COD), la cabecera del pedido debe fijarse estrictamente con los montos calculados por el servidor. | `KelorMVC.Tests.Services.CheckoutAmountsTests.Delivery_LaCabeceraDelPedidoSeFijaConLosMontosDelServidor` | **OK** |
| **Gherkin 07**: Si la tarifa no puede ser validada por el servidor, debe emitirse el código estándar `COSTO_ENVIO_NO_VALIDADO` para consumo consistente en frontend. | `KelorMVC.Tests.Services.CheckoutAmountsTests.ErrorDeEnvio_FijaElCodigoQueElFrontendYaAcepta` | **OK** |
| **Gherkin 08**: En frontend, las modalidades Contra Entrega y Tarjeta Azul deben interactuar limpiamente con el PriceGuard sin falsas alarmas cuando los precios de prendas no han cambiado. | `frontend/__tests__/components/CartCheckoutPriceGuard.test.tsx` (29 pruebas suite completa) | **OK** |
| **Gherkin 09**: El ciclo de vida completo de checkout (WhatsApp, comprobante, lifecycle) debe operar sin regresiones. | `frontend/__tests__/components/CartCheckout*.test.tsx` (8 suites, 176 pruebas) | **OK** |

---

## 3. Ejecución de Suites de Pruebas

### Backend (.NET Framework 4.7.2 / MSTest)
- **Comando Ejecutado**: `dotnet test backend/tests/KelorMVC.Tests/KelorMVC.Tests.csproj`
- **Resultado General**: **804 Aprobadas**, 0 Fallidas, 11 Omitidas (tests de integración que requieren base de datos viva).
- **CheckoutAmountsTests**: **25 Aprobadas**, 0 Fallidas (Duración: 463 ms).

### Frontend (Next.js / Jest / React Testing Library)
- **Comando Ejecutado**: `npm test -- CartCheckoutPriceGuard`
- **Resultado PriceGuard**: **1 suite aprobada**, **29 tests aprobados**, 0 fallidos.
- **Comando Ejecutado**: `npm test -- CartCheckout`
- **Resultado Suites Checkout**: **8 suites aprobadas**, **176 tests aprobados**, 0 fallidos.

---

## 4. Análisis de Casos Límite Críticos

1. **Tarifa Cero por Omisión de Columna SQL**:
   - *Caso*: Procedimiento legado `DELIVERY_ZONA_DESTINO_CONSULTA_ACTIVO_WEB` devuelve fila activa pero sin columna `PRECIO`.
   - *Comportamiento*: `CD_Delivery_Zona_Destino.ReadDeliveryZonaDestinoRow` asigna defensivamente `0m`, `CN_Delivery_Zona_Destino` detecta que todas las filas tienen `PRECIO <= 0m` y conmuta a `DELIVERY_ZONA_DESTINO_CONSULTA_FILTRO_WEB`. A nivel de negocio, `CheckoutAmounts.TryResolveDestinationShipping` detecta `d.PRECIO <= 0m` y resuelve exitosamente la tarifa positiva (RD$250.00).
   - *Estado*: **Validado OK**.

2. **Normalización de Tildes, Mayúsculas y Espacios**:
   - *Caso*: Solicitud con `"san pedro de macoris"` y `"consuelo"` contra catálogo registrado con tildes `"San Pedro de Macorís"`.
   - *Comportamiento*: Normalización canónica (remoción de diacríticos y espacios en blanco) identifica de manera exacta la zona y destino, asignando la tarifa configurada.
   - *Estado*: **Validado OK**.

3. **Flujos Contra Entrega (COD) y Tarjeta Azul**:
   - *Caso*: Transacción en `TiendaController.Insertar` y `CarritoController.PagarAzul`.
   - *Comportamiento*: Ambos controladores resuelven la tarifa en backend (`envioResuelto`). Si el frontend envió el total exacto (subtotal + envío resuelto), no se dispara `PRECIO_CAMBIADO`. En Azul el cargo y formulario se preparan con el total del servidor; en COD la cabecera del pedido se persiste con los montos íntegros del servidor.
   - *Estado*: **Validado OK**.

---

## 5. Reporte de Bugs
- **Bugs Encontrados**: Ninguno detectado. La corrección de raíz resuelve de forma exhaustiva el bloqueo sin efectos colaterales ni parches superficiales.

---

## 6. Veredicto Final

# **APROBADO**
