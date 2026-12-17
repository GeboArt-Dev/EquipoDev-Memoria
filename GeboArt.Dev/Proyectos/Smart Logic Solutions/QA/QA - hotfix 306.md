---
tags: [Smart Logic Solutions, qa]
---
[[Smart Logic Solutions]]

# QA - hotfix 306

| Criterio | Test | Resultado |
|---|---|---|
| Corregir con transferencia confirmada sin 51426 ni tocarla | CorregirMetodo067Tests 02 (lectura del SP) + JS wa-pago-metodo | OK (estatico) |
| Corregir efectivo de pago mixto (cambiar monto efectivo) | ninguno posible: SP fuerza efectivo = saldo - confirmada; E y montos distintos dan 51465 | FALLA (limite del issue) |
| Mantener 51425 y 51420 | CorregirMetodo067Tests 02/05 | OK (estatico) |
| Texto de bloqueo sin remitir a No recibida | wa-pago-metodo.test.js (26 OK), si-llego-295 (18 OK) | OK |
| Migracion nueva, 058/062 sin editar | git status | OK |

Notas: pruebas C# son de lectura de texto del SP (no se ejecutan contra BD ni se compilo con MSBuild). Nunca se ejecuto la 067 en SQL Server.

Bugs/hallazgos:
1. (Media) El efectivo no es editable: con confirmada, el unico metodo valido es el que ya coincide (T o M), y el SP lanza 51427 si es igual. La correccion practica queda limitada a casos donde el metodo registrado no coincide con la confirmada. Para ajustar el efectivo cobrado del ejemplo (350 + 2000) haria falta cambiar saldo/efectivo, cosa que el diseno no permite.

Veredicto: RECHAZADO (criterio 2 del issue no cumplido; decidir con el dueno si se acepta la restriccion).
