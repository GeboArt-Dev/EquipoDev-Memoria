---
tags: [smart-logic-solutions, qa]
---
# QA - Validar registro de ordenes y completar datos (#177 y #176, v2.18.3)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]. Rama `fix/177-validar-registro-ordenes`, cambios sin commit.

## Ejecucion
| Suite | Resultado |
|---|---|
| JS (`node --test` con las mismas rutas del CI, incluye `Tests/Ordenes`) | 846 / 846 OK (revalidado tras correcciones) |
| C# (MSBuild Debug OK, csc como el CI contra las DLL recien compiladas) | 2595 / 2595 OK (48 `Orden176` y `Orden177`; revalidado tras correcciones) |
| Validador de notas de usuario (`validar-nota.mjs validar --audiencia usuario --version 2.18.3 --proyecto`) | valida, 0 infracciones (orden Corregido, Mejorado) |
| Workflow CI | `Tests/Ordenes/ValidacionOrdenTests.cs` y `Tests/Ordenes/*.test.js` incluidos |
| Interfaz | Revision de codigo: error por campo con `is-invalid`, `aria-invalid`, `role="alert"` y foco al primero. No se probo en navegador. |

## Criterios #177
| Criterio | Test asociado | Resultado |
|---|---|---|
| Celular vacio o de 9 digitos no se guarda en ninguna pestana; el campo muestra el motivo | `Orden177 02a-c, 05a-b, 06a-b`; `validacion-orden.test.js` | OK |
| Guiones, espacios o +1 se aceptan y se guardan normalizados | `Orden177 01a-b`; JS `celular` | OK (en pantalla `.solo-numeros` deja solo digitos; un pegado con formato llega como 10 u 11 digitos y se acepta) |
| El servidor rechaza lo mismo | `Orden177 05*`, `06*` sobre `CN_Factura_Delivery` / `CN_Factura_Envios` | OK |
| Toda orden guardada pasa la validacion del bot | Cliente, direccion y celular normalizado pasan `TelefonoE164` | OK |
| Editar una orden existente aplica las mismas reglas | Misma funcion para alta y edicion (`CODIGO_ID`) | OK |
| Tests JS y C# en verde | 844 y 2580 | OK |
| Novedades y README | `Notas_Version.js` 2.18.3, `Tutor.js`, README | OK |

## Criterios #176
| Criterio | Test asociado | Resultado |
|---|---|---|
| Celular de 9 digitos: la franja dice que no es valido y muestra el numero | `validacion-orden.test.js` L81-84 y `wa-traza.test.js` | CUMPLE |
| El Celular se puede editar y, al guardar uno valido, el primer mensaje sale | `faltantesOrden` / `camposEditables`; SP `sp_SLS_WA_Factura_Completar_Datos` (`@setCel`) acepta si el actual no es valido para el bot; el envio depende del worker | CUMPLE |
| `DatosFaltantes` vacio con Datos incompletos: la pantalla no queda sin campos | `validacion-orden.test.js` L99 | CUMPLE |
| Ningun error sobre un campo bloqueado | `validacion-orden.test.js` L108-113 (`vacio` no es de campo) | CUMPLE |
| Ordenes existentes en Datos incompletos con `DATOS_FALTANTES` vacio quedan corregidas | `Orden176 07/08` (planificador escribe y limpia `DATOS_FALTANTES`; migracion 042 con UPDATE unico y calculo en vivo en Traza, Consulta y Estados) | CUMPLE (SQL no ejecutado: no hay base de datos; revisado por lectura) |
| Test de regresion M-FD56753 y suite en verde | `Orden177 02a`; JS L109 | OK |
| Novedades y README | | OK |

## Origen de `DatosFaltantes` vacio (Cambio 1 y 5 de #176)
Causa confirmada: ningun codigo C# escribe `DATOS_FALTANTES`. `PlanificadorOrden.PrimerContacto` (L247-253) pasa a DATOS_INCOMPLETOS sin calcular que falta, y `ResultadoPlan` no lo lleva, asi que el campo queda NULL en toda orden creada por el bot. Solo la vista de Sin coordinar lo calcula (migracion 040). El respaldo de pantalla evita el atasco, pero:
- El criterio 5 exige que las ordenes existentes queden corregidas. Hoy no hay ningun cambio de datos ni de procedimiento; cuenta como FALLA.
- Opciones: una migracion nueva (no editar las aplicadas) que haga un UPDATE unico de `SLS_WA_ORDEN.DATOS_FALTANTES` desde `FACTURA_DELIVERY` para las ordenes en DATOS_INCOMPLETOS y que el planificador lo escriba al pasar al estado; o que el SP del Historial lo calcule con COALESCE cuando el estado sea DATOS_INCOMPLETOS. Si el dueno acepta el respaldo de pantalla como cierre, debe decirlo y retirar el criterio.

## Bugs y hallazgos
| # | Severidad | Hallazgo | Pasos | Esperado / obtenido |
|---|---|---|---|---|
| 1 | Alta (bloquea) | #176 criterio 5 sin cubrir; origen sin corregir | Orden en DATOS_INCOMPLETOS con `DATOS_FALTANTES` NULL; consultar el Historial | Esperado: valor corregido. Obtenido: sigue NULL y solo la pantalla lo infiere. Ver `CapaNegocio/WhatsAppBot/PlanificadorOrden.cs:247-253` |
| 2 | Media | Envio nacional no exige Terminal (Cambio 3 de #177: provincia y terminal obligatorias) | Guardar Envio nacional con Terminal vacia | Esperado: error en Terminal. Obtenido: se guarda. `CapaPresentacionAdmin/Js/Home_E/Home_Empresas.js:1016-1031` (ZONA sin validar) y `CapaNegocio/CN_Factura_Envios.cs:99` |
| 3 | Baja | Desajuste cliente y bot con numeros NANP extranjeros. `ValidacionOrden.CelularValido` y `faltantesOrden` solo aceptan 809/829/849, pero `TelefonoE164.Normalizar` y `fn_SLS_WA_TelefonoE164` aceptan cualquier NANP | Orden antigua en DATOS_INCOMPLETOS (falta cliente) con celular +1 212... | Obtenido: la franja dice "celular no valido" y habilita el campo; guardar un celular RD da `YA_TIENE_DATO` porque el SP exige que el actual no sea valido (`040_sin_coordinar_vista.up.sql`, `@setCel`). Esperado: no marcar como invalido lo que el bot acepta. `CapaPresentacionAdmin/Js/WhatsAppBot/WA_Traza.js:658-671`. Los formularios ya no dejan crear estos casos. |

## Revalidacion tras correcciones (hallazgos 1 y 3)
- Hallazgo 1 corregido: el planificador, `ConstructorPlan` y `ProcesadorOrden` escriben y limpian `DATOS_FALTANTES`. La migracion nueva `042_datos_faltantes_ordenes` corrige las ordenes existentes con un UPDATE unico y devuelve el valor calculado cuando sigue vacio. Los tres SP reproducen los cuerpos vigentes: Traza (022), Coordinacion_Consulta (038) y Orden_Estados (019); ninguna migracion posterior los redefine.
- Hallazgo 3 corregido: `celularBot()` replica `TelefonoE164.Normalizar` en la inferencia de `WA_Traza.js`.
- Ninguna migracion aplicada se edita: `git diff origin/development -- mssql_database` solo muestra los dos archivos 042 nuevos. `origin/development` (d185fb4) llega a la 041, sin otra 042.
- El down es coherente: compuerta 51292, restaura los tres SP a sus cuerpos previos y elimina la funcion. Declara que el UPDATE de datos no se revierte.
- Hallazgo 4 (media, nuevo): la rama local `feat/136-entrega2-transferencias` (worktree `SLS-wt-136e2`, aun sin fusionar) ya contiene `042_transferencia_en_entrega`. Sus SP no se solapan con los de esta 042, pero el numero choca: DbMigrator exige versiones unicas. La segunda en fusionarse debe renumerarse a 043 (y ajustar `Orden176 08`, que fija el nombre 042).
- Hallazgo 5 (baja): no hay script de casos SQL `mssql_database/tests/042_*_casos.sql` como en 040 y 041, y el workflow no lo ejecuta. La migracion solo se verifica por lectura y por el validador de DbMigrator.
- Hallazgo 2 (Terminal en Envios) sigue pendiente de decision del dueno.

## Veredicto: **APROBADO**
Todos los criterios de #177 y #176 cumplen. Condiciones antes de fusionar: resolver la colision del numero 042 con la rama #136 (hallazgo 4) y, si se puede, probar la 042 en una base de desarrollo.
