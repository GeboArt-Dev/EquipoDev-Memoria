---
tags: [smart-logic-solutions, qa]
---
# QA - XSS consulta de entregas (#234, v2.22.3)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

Rama `fix/234-xss-consulta-entregas`, cambios sin commit. Fix: [[Proyectos/Smart Logic Solutions/Fixes/Fix - XSS consulta de entregas 234]].

## Ejecución real

| Suite | Comando | Resultado |
|---|---|---|
| JS completa (lista del CI, incluye `Tests/Seguridad`) | `node --test` con los globs del workflow | 1121 pass, 0 fail |
| Compilación | MSBuild Release `SLS_MVC.sln` | OK, sin errores |
| C# (csc + `WhatsAppUnitTests.exe` como el CI) | pasos del workflow | 2829 aprobados, 0 fallidos |

Coinciden con los conteos del README (1121 JS, 2829 C#).

## Verificación

| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. `Home_A_F_D_Consulta.js` CLIENTE, DIRECCION, DELIVERY_NOMBRE escapan en display y devuelven crudo en sort/filter/type (líneas 89-93) | `xss-tablas-inicio.test.js` S1 (consulta entregas) | OK |
| 2. Resto de tablas Home_A y Home_E (6 tablas, columnas NFACTURA/CLIENTE/DIRECCION/DELIVERY/EMPRESA) con render escapado | S1 x6, S2, S3 | OK |
| 2. Tickets de impresión de asignación escapan | S4 | OK |
| 2. `Home_A_F_E_Consulta.js` onclick a `data-ha-asignar`/`data-ha-eliminar` con manejador delegado (líneas 150-160) | S5 + revisión manual | OK |
| 2. Búsqueda de agujeros adicionales | revisión de código (ver hallazgos) | OK con observación H1 |
| 3. Sort/filter sin doble escape | S1 (sort/filter/type devuelven el dato crudo; `&` se escapa solo en display) | OK |
| 4. Categoría `seguridad` (Notas_Version, Tutor, CSS), nota 2.22.3 Interno (114 caracteres), clave `2026-12-v2223`, notas antiguas sin cambios | notas-version.test.js (3 nuevas), `Test_Notas234_Categoria_Seguridad` | OK |
| 4. Tests no fijan versión | revisión: ningún test nuevo compara número de versión | OK |
| 5. README v2.22.3 y conteos; workflow ejecuta `Tests/Seguridad/*.test.js` | revisión + ejecución del CI localmente | OK |
| 6. Suites y compilación | ver tabla de ejecución | OK |

Comprobaciones del manejador delegado de envíos: `tablaEnvios_Consulta` es la variable global de la DataTable (línea 29), `filaDe` usa `row($(el).closest("tr")).data()`, el selector `#tabla_Facturas_Envios_Consultar tbody` existe al enlazar y `.off("click.haFila…").on(…)` con espacio de nombres evita duplicar al recargar. `Asignar_Delivery_Manual` (Home_Administrativo.js:132) y `Eliminar_Factura_Envios_Consulta` reciben el objeto de fila completo como antes. La prueba S5 es estática (regex), no simula el clic: cobertura de comportamiento del manejador solo por revisión.

## Bugs / hallazgos

| Id | Severidad | Detalle | Estado |
|---|---|---|---|
| H1 | Baja (defensa en profundidad, no bloqueante) | `FECHA` y `ESTADO_FECHA` se pintan sin escapar (`Home_A_F_D_Consulta.js:88`, `Home_A_F_E_Consulta.js:82`, `Home_A_F_D_Asignacion.js:~49`, `Home_A_F_E_Asignacion.js:~44`, `Home_Empresas.js:137`). El fix asume que las da el servidor con formato, pero `FECHA` se registra desde un `<input type="text">` (`_Registrar_Editar_Factura_Delivery.cshtml:38`), se guarda como `VARCHAR(10)` sin validación en `CN_Factura_Delivery` y se devuelve sin transformar por `sp_Factura_Delivery_Consultar_H_A`. Limitado a 10 caracteres, con lo que un script útil no cabe, pero permite inyectar HTML. Pasos: registrar una factura con FECHA `<h1>x</h1>` por POST directo y abrir la consulta. Esperado: texto literal. Obtenido: HTML interpretado (no verificado en navegador). Sugerencia: añadir `HE_Esc` en display a esas columnas y validar el formato en servidor. | Abierto |
| H2 | Informativa | S5 y S6 son pruebas estáticas; no hay prueba que simule el clic delegado. | Aceptable |

Sin bugs bloqueantes. Todo el texto libre de cliente, dirección, mensajero, empresa y factura queda escapado en las 6 tablas, los tickets, las casillas, los títulos de estado y los avisos de eliminar. `WAPanel.numeroFactura`, `AlmacenReglas.htmlAccionesAlmacen`, `Eliminar_Lote` y `estadoHtml` ya escapaban.

## Veredicto

**APROBADO** (H1 recomendado como seguimiento, no bloquea).
