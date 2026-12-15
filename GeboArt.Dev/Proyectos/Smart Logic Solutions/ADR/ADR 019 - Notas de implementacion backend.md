---
tags: [smart-logic-solutions, implementacion]
---

# ADR 019 - Notas de implementación backend

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. ADR rector: [[ADR 019 - Forma de pago real al entregar]]. Rama `feat/forma-pago-entrega` (desde development v2.27.3). Sin commit ni push.

## Numeración
La migración se numeró **058** (la 057 la ocupa la feature #268). Archivos: `058_forma_pago_real_entrega.up.sql` y `.down.sql` (UTF-8 con BOM, CRLF). Referencias de reversión: `Tests/Referencias/*.pre058.sql` (5 objetos). Errores 51420 a 51429; compuertas 51440 (up) y 51441 (down).

## Archivos
- SQL: migración 058 up/down; objetos nuevos `CAJA_PAGO_METODO`, `CAJA_PAGO_INCIDENCIA`, `fn_Caja_Pago_Metodo`, `sp_Mensajero_Entregadas_Caja`, `sp_Caja_Pago_Metodo_Lista`, `sp_Caja_Pago_Metodo_Corregir`, `sp_Caja_Pago_Incidencia_Resolver`, triggers 51420/51421/51429. Redefinidos: `sp_Mensajero_Entregas`, `sp_Mensajero_Entregar`, `sp_Caja_Transferencia_Informar`, `sp_SLS_WA_Pagos_Por_Confirmar`, `sp_Caja_Trazabilidad_Orden`.
- C# nuevos: `CapaEntidad/Caja_Pago_Metodo.cs`, `CapaDatos/CD_Caja_Pago_Metodo.cs`, `CapaNegocio/ReglasMetodoPago.cs`, `CapaNegocio/CN_Caja_Pago_Metodo.cs`, `Tests/FormaPago/FormaPagoEntrega058Tests.cs`.
- C# modificados: `Mensajero.cs`, `ReglaNegocioException`, `TraductorErroresSql`, `WhatsAppBot_V3_DTOs`, `CD/CN_Mensajero`, `CN_Caja_Transferencia`/`CD_Caja_Transferencia` (se quitó Informar), `CN_WhatsAppBot` (permisos), `MensajeroController`, `WhatsAppBotController`, `Cierre_CajaController`/`Cierre_CajaVista`, csproj de las tres capas, `backend-iis-deploy.yml`, `WhatsAppUnitTests.cs` (Main).
- Pruebas ajustadas por efecto colateral: `Entrega2Transferencia043Tests` (Informar retirado), `Entrega2ContratoIntegracion` (usa el SP en lugar del endpoint), `BotConfigFeriadosTests` (17 POST), `BotWebhookPanelTests` (17 POST y 18 GET), `BotMensajeroTiempoRealTests` (la palabra TODO ahora se busca con límites de palabra, porque "METODO" la contenía).

## Desviaciones aprobadas
1. Errores en 51420–51429 (y 51440/51441 para las compuertas).
2. Origen ENTREGA frente a BOTON por cercanía temporal (≤ 30 s entre la transferencia y el método de entrega).
3. Orden de comprobaciones al corregir: RECIBIDA (51425) antes de NO_ENTREGADA (51424), luego incidencia, confirmada, saldo, versión, monto, igual.
4. Idempotencia del reintento de entregar: E=E; T frente a T o M registrado; M=M con el mismo monto; en otro caso `METODO_YA_REGISTRADO`.
5. `Pago_Transferencia_Informar` retirado (endpoint, `CN/CD.Informar` y sus pruebas C#); la ruta en `_ConfiguracionRutas.cshtml` y los JS/pruebas JS del mensajero quedan para frontend-dev.

## Otras decisiones
- `Cierre_Caja_Transferencias` (de la ADR E9) no existe como acción; se añadió `origen` a las filas de `Cierre_Caja_Transferencias_Verificar` y `pagos` a `Caja_Recepcion_Consultar`. Ambas lecturas son opcionales: si fallan se responde lo de siempre.
- Eventos E61–E64 para todas las órdenes (E61 método registrado, E62 corrección, E63 incidencia abierta, E64 incidencia resuelta; E59 y E60 son del #269) (D-10 confirmado: ningún SP usa la existencia de eventos). El E57/E58 sigue solo para órdenes del bot.
- `Historial` devuelve `totales` con `Mensajero_Totales` completo (claves en mayúsculas, ISR real).
- El hub recibe estados `NO_RECIBIDA`, `POR_CONFIRMAR`, `CONFIRMADO` o `METODO` tras corregir o resolver.

## Verificación
- Migración probada en una copia LocalDB (sin datos reales): up, down con compuerta 51441, down sin datos, up de nuevo; escenarios de entrega (mixto, reintento, monto inválido), corrección (T, E), incidencia (Caso A y B), triggers 51421/51429/51420 y lecturas.
- Build y pruebas: 3080 aprobadas, 0 fallidas. `node --test Tests/Notas/` 64/64 y `Tests/Mensajero/` 111/111.
