---
tags: [smart-logic-solutions, qa]
---
# QA - Anticipo disponible en vista empresa
Proyecto: [[smart-logic-solutions]] | [[Proyectos/Smart Logic Solutions/Inicio]] | Fix: [[Fixes/Fix - Anticipo disponible en vista empresa]]

Build Debug OK. Suite C# 107/107. Node 109/109.

| Criterio | Verificación | Resultado |
|---|---|---|
| Las demás acciones del controlador siguen cerradas a usuarios de empresa | `Empresa_AnticipoController.cs`: no hay atributo de clase solo interno; cada acción valida por sí misma (`Saldos` y `Consultar`: `EsInterno()`; `Recarga_*`, `Cierre_*`: `EsAdministrador()`). `Disponible` es la única sin esa comprobación. | OK |
| `EmpresaPermitida` ignora el parámetro para Cliente y funciona con "Actuar como" | `BaseController.cs:48-51`: para tipo Cliente devuelve `EMPRESA_ID` de la sesión; "Actuar como" cambia la sesión. | OK |
| Respuesta solo con saldo | `{ aplica, saldo }`, sin movimientos ni datos de otras empresas | OK |
| UI | Formato `HE.monto` (RD$), texto con y sin saldo, oculto si falla (`.fail` y `aplica=false`), descarta respuestas viejas (`pedidoAnticipo`), recarga al cambiar el selector (`Home_Empresas_Dashboard.js:436,447`) | OK |
| Nota 2.4.5 con VERSION 2.4.4 | La nota vigente para 2.4.4 sigue siendo la 2.4.4; la 2.4.5 aparece tras el bump. Los tests no fijan versión. | OK |
| Tests existentes no debilitados | `pago-liquidacion-gestion.test.js`: la clave de Cliente pasa de `v230` exacto a `v24\d`. `notas-version.test.js`: `"2.4.4"` pasa a `NOTAS[0].version`. Ambos son aflojamientos aceptables; Anticipo 011 solo añade `Disponible` a la lista de GET. | OK (ver H10) |

## Hallazgo bloqueante
- **B1 (media, fuga entre empresas):** `EmpresaPermitida` solo fuerza la empresa de la sesión cuando el tipo es "Cliente". Un usuario de tipo **Delivery** (mensajero con sesión web válida) puede llamar `GET /Empresa_Anticipo/Disponible?idEmpresa=N` y leer el saldo de anticipo de cualquier empresa.
  - Ubicación: `CapaPresentacionAdmin/Controllers/Empresa_AnticipoController.cs:40-46` junto con `BaseController.cs:48-51`.
  - Los tests lo consolidan: `Test_AnticipoEmpresa_Endpoint_UsaEmpresaDeLaSesion` exige `!cuerpo.Contains("EsInterno()")` y no cubre el tipo Delivery.
  - Esperado: solo Cliente (su empresa) e Interno; Delivery recibe 403. Corrección sugerida: `if (!EsInterno() && SessionHelper.GetTipo() != "Cliente") return AccesoDenegado();` y ajustar el test.
- H10 (baja): `Tests/Liquidacion/pago-liquidacion-gestion.test.js` acepta `v24\d` para Cliente; es más laxo que antes.

**Veredicto: RECHAZADO** (corregir B1 y repetir QA)
