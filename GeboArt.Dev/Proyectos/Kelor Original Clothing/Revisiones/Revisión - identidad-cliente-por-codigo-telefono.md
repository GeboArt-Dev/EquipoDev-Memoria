---
tags: [kelor, revision]
tipo: revision
proyecto: "Kelor Original Clothing"
estado: LISTO PARA MERGE
fecha: 2026-10-29
---
# Revisión: identidad del cliente por CODIGO = teléfono (ADR 016)
Proyecto: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/KOC|KOC]] · ADR: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/ADR/ADR 016 - identidad-cliente-por-codigo-telefono|ADR 016]] · QA: [[GeboArt.Dev/Proyectos/Kelor Original Clothing/QA/QA - identidad-cliente-por-codigo-telefono|QA]]

> Nota guardada por el orquestador con el contenido del code-reviewer, cuyo rol es de solo lectura.

## Veredicto: LISTO PARA MERGE
0 hallazgos bloqueantes.

## Evidencia
- Diff sin commitear de:
  - backend (`fix/secretos-dentro-del-sitio`);
  - frontend (`feature/rendimiento-imagenes-catalogo-portada`);
  - DataBaseMs (`feature/identidad-cliente-por-codigo-telefono`).
- `dotnet test` con filtro de identidad: 129 OK, 0 fallan, 11 omitidos (requieren BD). Suite completa, según el dev: 567 OK, 0 fallan, 11 omitidos.
- Jest de los tests nuevos: 38/38. Suite completa: 719/719.
- Test SQL ejecutado por el dueño el 2026-10-29T22:25:54-04:00: OK, asserts 1a a 10d, incluido el 9c. QA-B3 queda cerrado.
- QA-B1 cerrado: la regla DO se valida en el servidor en el alta, BUSCAR, SOLICITAR_OTP, VERIFICAR, CONFIRMAR, VINCULACION y WhatsApp.

## Puntos revisados
- **Seguridad:**
  - La enumeración queda al mismo nivel que en ADR 009 y H-7. `ACCOUNT_ACTIVATION_PENDING` solo se devuelve con la clave correcta (`CLAVE_COINCIDE` se calcula en la BD).
  - El SP de candidatos nunca devuelve la clave.
  - D-12: el OTP y el reenvío solo van al correo de la ficha.
  - El reenvío usa `UPDLOCK, HOLDLOCK` y emite un solo token por cada vigencia de 30 minutos.
  - Todo el SQL va parametrizado. No hay secretos en el código, los tests ni el README.
- **ADR:**
  - El resolutor sigue la tabla 2.4 (pasos 0 a 11) y los adaptadores siguen 2.5.
  - P-12 está aplicado en la función y en los SP.
  - Los contratos coinciden con 4.1 y 4.2.
- **Migración y rollback:**
  - Son idempotentes y compatibles con SQL Server 2014.
  - El rollback restaura los 6 SP y elimina los objetos nuevos en el orden correcto.
  - CLIENTE sigue siendo un heap que se recorre entero, igual que antes del cambio.
- **SemVer:** backend 1.3.0, frontend 1.3.0 y DataBaseMs 1.1.0, con historial en el README.
- **Frontend:**
  - Los campos de teléfono tienen `pattern`, `aria-invalid`, `aria-describedby` y una altura mínima de 44 px.
  - `registerUser` no reenvía la activación cuando recibe `ACTIVACION_PENDIENTE`.
  - El BFF traduce `ACCOUNT_ACTIVATION_PENDING` a `activation_required`.

## Pendiente a registrar (no bloqueante; fuera de alcance según ADR 2.10/5.1)
- Cerrar la acción pública `ClienteController.CLIENTE_ACTIVAR_TIENDA_WEB` o exigir token en ella. Hoy activa una ficha pendiente con solo CODIGO + CORREO, y eso afecta a la población R-10.
- Limitar la frecuencia de `SendEmail_ACTIVACION_CLIENTE`.
- Las etiquetas del admin ("Validar identidad", "Cliente existente sin correo válido") no tienen el texto fijado en el ADR. Validarlas con el negocio.
