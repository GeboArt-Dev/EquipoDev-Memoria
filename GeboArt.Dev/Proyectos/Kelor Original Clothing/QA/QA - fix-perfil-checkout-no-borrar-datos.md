---
tags: [kelor, qa]
fecha: 2026-10-26
---

# QA - fix-perfil-checkout-no-borrar-datos

Proyecto: [[KOC]]

Repo `backend`, rama `fix/perfil-checkout-no-borrar-datos`, sin commit. Archivos: `CapaPresentacionTienda/Controllers/ClienteController.cs` y `tests/KelorMVC.Tests/Services/ClientePerfilSesionTests.cs`.

## Verificación

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| Suite completa | `dotnet test` una vez: 403 pasan, 0 fallan | OK |
| NOMBRE y CONTACTO siempre de la cuenta (con fallback) | `Nombre_VacioODelDestinatario_SeConservaElDeLaCuenta`, `Contacto_VacioOConValor_SiempreSeUsaElDeLaCuenta` | OK |
| Fecha vacía conserva la de la cuenta | `Checkout_FechaVacia_ConservaLaDeLaCuenta` | OK |
| Fecha inválida conserva la de la cuenta (o queda vacía si la cuenta no tiene) | `FechaInvalida_ConservaLaDeLaCuenta`, `FechaInvalida_ConCuentaSinFecha_QuedaVacia` | OK |
| Fecha válida se actualiza y normaliza a dd/MM/yyyy | `FechaValida_SeActualiza_YSeNormalizaADdMMyyyy` | OK |

## Regresión (mutación)

Con el cuerpo de `AplicarPerfilConservandoCuenta` anulado (`return;`): 6 fallos y 397 aciertos de 403. Los 6 tests anteriores fallan, así que cubren el parche.

Restauración: se hizo `git checkout -- ClienteController.cs`. Como el parche no tenía commit, eso también borró el parche del controlador. Lo recuperé desde una copia hecha antes. md5 antes y después son idénticos:

- ClienteController.cs: `178cb856a9bd774ffc871723f7bd589b`
- ClientePerfilSesionTests.cs: `4ec5ecc61a85a6d791cac9891fcb389f`

`git status` muestra solo esos 2 archivos modificados.

## Formato en BD dev (solo SELECT)

`CLIENTE.FECHA_NACIMIENTO` es `nchar`. De 3552 filas, 3544 (99,8 %) son `dd/MM/yyyy`, 0 están vacías y 0 son ISO. Las 8 restantes son valores legados sin normalizar (barras con longitud 8, 9 o 10, un valor con guion y 2 sin separador). El informe no incluye datos personales.

Conclusión: `dd/MM/yyyy` coincide con el formato existente. Si el valor entrante es inválido, el parche conserva el de la cuenta tal cual, incluidos los legados.

## Otros llamadores (frontend)

Una búsqueda de `CLIENTE_MODIFICAR_TIENDA_WEB`, `updateStore` y `modificarClienteTienda` en `frontend/` (sin `node_modules`) da un único llamador: `CartCheckoutView.tsx:3425`, vía `api.ts:977`. No hay pantalla de perfil que cambie NOMBRE o CONTACTO por este endpoint, así que no hay hallazgo Mayor.

## Bugs / hallazgos

- Ninguno bloqueante.
- Menor, sin acción: el usuario ya no puede cambiar su fecha de nacimiento a vacía por este endpoint, y tampoco NOMBRE ni CONTACTO. Es el comportamiento buscado.
- Menor: 8 fechas legadas no normalizadas en dev (0,2 %), fuera del alcance del fix.

## Veredicto

**APROBADO**
