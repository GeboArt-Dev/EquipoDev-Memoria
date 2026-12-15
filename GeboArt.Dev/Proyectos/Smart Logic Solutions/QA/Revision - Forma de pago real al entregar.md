---
tags: [smart-logic-solutions, revision]
---
# Revisión de código - Forma de pago real al entregar

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · ADR: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/ADR/ADR 019 - Forma de pago real al entregar|ADR 019]] · Rama `feat/forma-pago-entrega` sobre development 2.28.1 · 15/12/2026

## Pasada 1: CAMBIOS REQUERIDOS

Verificado por el revisor: compila en Release, `DbMigrator validate` correcto, C# 3159/0, JS 1251/1251.

### Bloqueante
- `CapaNegocio/ReglasMetodoPago.cs:140`: «Efectivo que debes entregar en caja» sumaba el efectivo de todas las órdenes, incluidas las que tienen transferencia por confirmar o incidencia. D-3 pide sumar (saldo − transferencia confirmada) solo de las órdenes sin transferencia por confirmar. El test `FormaPagoEntrega058Tests.cs:226` validaba la regla equivocada (3150 en vez de 2650).
- Informe QA en RECHAZADO sin nueva pasada. B2 ya lo resolvió el dueño (D-6, spec corregida). QA en revalidación.

### Importante
- `README.md:287`: cifras de pruebas (3080/1255) y eventos (E59–E62) desactualizados. Lo real es 3159/1251 y E61–E64.
- `WhatsAppBotController.cs:581` y `:619`: `EjecutorRealId = u.Id`; debe ser `SessionHelper.GetIDReal()` (ADR §7.1).

### Menor
- `Home_Administrador.cshtml` y `Sin_Coordinar.cshtml` aparecen como cambiados enteros por los finales de línea; el cambio real es de 1 línea en cada uno. Se resuelve al hacer el commit.
- `058_forma_pago_real_entrega.up.sql:26-31`: la compuerta menciona la 057 pero no comprueba ningún objeto suyo.
- `CN_Caja_Pago_Metodo.cs:35`: `Take(500)` recorta en silencio la lectura de Verificar con el banco.

### Sin problemas
- Migración 058:
  - es idempotente;
  - el down tiene compuerta y restaura los textos pre058;
  - bloquea primero al mensajero y luego la orden;
  - el trigger 51420 bloquea confirmar mientras hay una incidencia abierta;
  - no toca objetos de la 059 del #269 ni Recibir dinero, cierre o liquidación.
- Doble toque: queda cubierto por el bloqueo, el índice único y la respuesta repetible.
- Sin SQL dinámico.
- Controladores: permisos, antiforgery, ErrorJson y validación de entradas correctos.
- El mensajero no recibe datos de la incidencia ni del doble cobro.
- JS: escapa lo que viene del servidor y evita el doble envío.
- Tests: no fijan la versión.
- NOVEDADES: v2290.
- Sin secretos.

## Pasada 2: APROBADO

Los 5 puntos están aplicados y no hay hallazgos nuevos.

Verificado: compila en Release, `DbMigrator validate` correcto, C# 3159/0 y JS 1251/1251.

La compuerta de la 058, que ahora comprueba `CK_EL_NAC_NO_COBRADO`, no falla en una base que ya tiene la 057 y la 059. El migrador aplica la 058 aunque la 059 ya esté aplicada.

Riesgo menor que no bloquea: si en `Pago_Metodos` se enviaran a la vez ids de asignación y de orden que apuntan a la misma asignación, podría salir repetida. Hoy ninguna pantalla lo hace.
