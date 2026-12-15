---
tags: [smart-logic-solutions, qa]
---
# QA - Pago parcial mensajero (fix #139)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]
Rama: `fix/139-pago-parcial-mensajero` (sin commit). Version nota: 2.20.3.

## Veredicto: APROBADO (con 1 salvedad de causa raiz, ver B1)

## Verificacion
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. Causa identificada | Rastreo exhaustivo de SP/controladores (abajo). Defectos reales: tarjeta sin total/pagado; `solo-numeros` rompia centavos. No reproducido con BD | OK (parcial, B1) |
| 2. Total, Pagado anteriormente y Cobrar (pendiente) | `#139 montosDe...`, `#139 el recuadro muestra Total...`, `#139 cableado` (mensajero-pago.test.js) | OK |
| 3. Pagada por completo -> "Ya está pagada" | `#139 sin pago previo ... Ya está pagada` (PAGO=TOTAL y PAGO>TOTAL) | OK |
| 4. Entregar propone el pendiente; caja espera el pendiente | `#139 al entregar se propone el pendiente`, `#139 el boton de transferencia y la hoja...`; caja: migracion 029 (TOTAL - PAGO) + RecepcionPagoParcialTests | OK |
| 5. El pago no se pierde (recepcion, asignacion, Quitar) | `#139 el SP de la lista descuenta ... ninguna migracion lo pone en cero` + rastreo SQL | OK |
| 6. Regresion + todo en verde | 7 tests JS nuevos + `Test_Mensajero139_...` C#; 950 JS y 2631 C# en verde | OK |
| 7. Novedades/README sin fijar version | Notas_Version.js 2.20.3, NOVEDADES `2026-12-v2203` (Interno, Delivery), README (2631 pruebas, registro); tests de Notas pasan con VERSION=2.20.2 | OK |

## Rastreo independiente de PAGO
- Unico escritor de `FACTURA_DELIVERY.PAGO`: `sp_Factura_Delivery_Guardar` (001, INSERT/UPDATE, valor viene del formulario). Insercion desde `FACTURA_API` copia `FA.PAGO` (016/023). Sincronizacion legacy (`CD_Factuacion_Sincronizacion`: PAGO = EFECTIVO + TRANSFERENCIA de la BD cliente) llama a `sp_Factura_Delivery_Sincronizar`, que NO esta en el repo (no verificable).
- Recepcion (001/008/029), asignacion (001 L1833/1860), Quitar/reasignar (001 L1182: solo EFECTIVO, TRANSFERENCIA, CONFIRMACION, DELIVERY_ID, estado), despacho/recogida (004/005), liquidacion (011/012: PAGO_EMPRESAS, NLIQUIDACION): ninguno toca PAGO. Busqueda `SET PAGO = ...` en las 44 migraciones: solo 001:269. Confirmado: el pago no se pierde.
- Lista del mensajero vigente: `sp_Mensajero_Facturas` en 043 devuelve TOTAL, PAGO y COBRAR_CLIENTE = TOTAL - ISNULL(PAGO,0); la entidad `Mensajero_Factura` los mapea. No hay otras vistas del mensajero con montos de cobro por factura (Mensajero.cshtml solo usa neto/semana; `Views/Delivery/Index.cshtml` es la pantalla admin y usa SP que ya restan PAGO).
- Caja: 029 reparte/valida contra `TOTAL - ISNULL(PAGO,0)`; 034/043 usan PENDIENTE = MAX(0, TOTAL-PAGO).

## `solo-decimales`
Existe en `Global.js` L246 (delegado, quita comas y no-digitos, un solo punto, max 2 decimales; blur formatea `1,234.50`; focus quita comas). `Guardar_Modificar_Factura` usa `getVal` que quita comas, y valida 0 < pago < total. Carga de edicion hace `.val(pago)` tras los reseteos de los switches: correcto. Otros `solo-numeros` en ese modal (Subtotal, Envio, Total) y en `_Registrar_Editar_Factura_Envios` no afectan a PAGO (el parcial no existe en Envios; Total es readonly). Sin otros sitios afectados.

## Casos borde (JS `montosDe`)
PAGO null/0 -> pendiente = total; PAGO = TOTAL -> pagada; PAGO > TOTAL -> pendiente 0, pagada; decimales (1525.00 - 525.50 = 999.50) correctos; sin TOTAL cae a COBRAR_CLIENTE; objeto nulo -> pagada.

## Ejecucion
- MSBuild Debug SLS_MVC.sln: 0 errores.
- C# (csc como CI, lista de archivos tomada del workflow): 2631 APROBADOS, 0 FALLIDOS.
- JS (`node --test` con los mismos directorios del CI): 950 pass, 0 fail.
- No se anadieron tests propios (la cobertura del dev cubre cada criterio).

## Bugs / hallazgos
- B1 (Menor, informativo): la causa raiz del sintoma original (total sin descontar) no se reprodujo; el SP ya descontaba. El defecto `solo-numeros` hacia que un pago con centavos subiera x100 y fuera rechazado por la validacion (no guarda), asi que no explica por si solo el sintoma; posibles origenes no verificables aqui: PAGO=0 guardado por la orden (pago no registrado) o fila de sincronizacion legacy. Recomendado validar con la factura real (PAGO en BD) tras desplegar.
- B2 (Menor): `sp_Factura_Delivery_Sincronizar` fuera del repo; PAGO via sincronizacion = EFECTIVO+TRANSFERENCIA del origen. No bloquea.
- Sin bugs bloqueantes ni mayores.
