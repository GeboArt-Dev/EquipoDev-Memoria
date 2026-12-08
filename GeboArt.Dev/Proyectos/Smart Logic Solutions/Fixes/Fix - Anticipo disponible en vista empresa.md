---
tags: [smart-logic-solutions, fix]
---
# Fix - Anticipo disponible en vista empresa (v2.4.5)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## RCA
Los anticipos (v2.4.0, migraciones 011/012) solo se exponían en `Empresa_AnticipoController` (Saldos/Consultar) restringido a personal interno. El dashboard de la empresa (`Home_Empresas`) nunca consultaba el saldo, así que la empresa no podía verlo.

## Cálculo reutilizado
Saldo = `EMPRESA_ANTICIPO.SALDO` (libro `EMPRESA_ANTICIPO_MOVIMIENTO`), devuelto por `sp_Empresa_Anticipo_Consultar` (migración 012) vía `CD_Empresa_Anticipo.Consultar` y `CN_Empresa_Anticipo.Consultar`. Cómo se aplica: `CalculoAnticipo.Calcular` aplicado = MENOR(disponible, cargos + deuda anterior), es decir cubre cargos de envío y deuda arrastrada de la liquidación. No cambia lo mostrado en "Por liquidar" (cálculo de facturas del periodo, sin anticipo): sin incoherencia funcional, solo conviene no sumarlos.

## Diseño
- `CN_Empresa_Anticipo.Saldo_Disponible(empresaId)`: reutiliza `Consultar`, 0 si no hay registro.
- `GET Empresa_Anticipo/Disponible(idEmpresa=0)`: `EmpresaPermitida(idEmpresa)` => Cliente (y admin "Actuar como", cuyo GetTipo es Cliente) usa la empresa de la sesión e ignora el parámetro; interno puede indicar empresa (selector del dashboard); empresa <= 0 => `aplica:false`. Solo devuelve saldo.
- UI: bloque "Anticipo disponible" en la tarjeta "Tu dinero" (no en la rejilla de KPIs para no romper el grid de 5 columnas/responsive). Saldo 0 => se muestra RD$ 0.00 con "No tienes saldo de anticipo por ahora" (claro, evita dudas); si falla la consulta o no aplica, el bloque se oculta.
- Sin migración nueva.

## Archivos
CapaNegocio/CN_Empresa_Anticipo.cs, Controllers/Empresa_AnticipoController.cs, Views/Shared/_ConfiguracionRutas.cshtml, Views/Home_Empresas/Home_Empresas.cshtml, Js/Home_E/Home_Empresas_Dashboard.js, Js/Notas_Version.js (2.4.5, para Cliente), Js/Tutor.js (NOVEDADES Cliente v245), README.md, tests.

## Tests
C# `Test_AnticipoEmpresa_*` (3; suite 107 en verde), `Tests/Liquidacion/contratos-capas.test.js` (+1), `Tests/Notas` (+1, sin fijar versión). `node --test Tests/`: 109 pass.

## Revisión (code-reviewer, IDOR)
`Disponible` tenía hueco: un usuario Delivery podía pasar `?idEmpresa=N`. Se añadió lista blanca antes del try (`!EsInterno() && GetTipo() != "Cliente"` => 403; tipos existentes: Interno, Cliente, Delivery) y el test C# exige el guard antes de `EmpresaPermitida`.

## Bug en prueba local
`cargarAnticipo` solo se llamaba al cambiar el selector y en `aplicarPeriodo`, no en la carga inicial (el Cliente no tiene selector), por eso el bloque nunca aparecía. Ahora se llama en `iniciar` tras `HE.cargar()` y se quitó de `aplicarPeriodo` (el saldo no depende del periodo). Test node de regresión añadido.

## Segundo bug en prueba local (RCA)
`cargarAnticipo` comprobaba `window.API_URLS`, pero `_ConfiguracionRutas.cshtml` lo declara con `const` en un script clásico: un `const` global no es propiedad de `window`, así que la guarda salía siempre y no hacía la petición. Ahora usa `typeof API_URLS === "undefined"`. Tests node: ningún JS usa `window.API_URLS` y un `vm` con `API_URLS` como const global demuestra que llega a `$.ajax` (Disponible) y pinta RD$ 35,000.00.
