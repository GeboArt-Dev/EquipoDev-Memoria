---
tags: [smart-logic-solutions, qa]
---
# QA - Formulario empresa y mojibake activacion
Proyecto: [[smart-logic-solutions]] | [[Proyectos/Smart Logic Solutions/Inicio]] | Fix: [[Fixes/Fix - Formulario empresa y mojibake activacion]]

Build Debug: OK. Suite C#: 99/99. Node: 106/106.

| Criterio | Test asociado | Resultado |
|---|---|---|
| Activar.cshtml con BOM y texto UTF-8 correcto (contraseña, ·, Mínimo, número) | Activacion 002 + inspección de bytes EF BB BF | OK |
| Sin mojibake y charset utf-8 | Activacion 001 | OK (ver H1) |
| Ninguna otra .cshtml con no-ASCII sin BOM | barrido de todas las vistas (0 casos) | OK |
| globalization sin regresión (webhook, JSON, bundles) | revisión de código | OK |
| Ids de Empresas.js (26) presentes una vez en el modal | Empresas modal 001 + verificación manual id por id | OK |
| Label for = file_Logo_Empresa; Mostrar_Imagen; chkInvitarPrimerUsuario; Guardar/Generar Token | Empresas modal 001 + inspección | OK |
| Marcado balanceado, Bootstrap 5 responsive | script de balanceo (0 desbalances) | OK |
| Tests fallarían con el código anterior; no fijan versión | análisis de git diff | OK |

## Verificaciones
- (a) Los 3 primeros bytes son EF BB BF. Las demás .cshtml con caracteres no ASCII ya tienen BOM, así que el barrido no encontró ninguna sin BOM.
- (b) `fileEncoding` solo afecta a archivos compilados sin BOM, que ahora no existen. `requestEncoding` y `responseEncoding` utf-8 son los valores por defecto de ASP.NET. El webhook firma sobre `Request.InputStream` en bytes (WhatsAppWebhookController.cs:96-110) y valida el HMAC sobre `rawBytes`, no sobre un string decodificado, así que la firma no cambia. Web.Release.config y Web.Debug.config no transforman `<globalization>`. El CI solo edita `AppVersion` y comprueba la higiene de secretos; ninguno choca con la nueva línea.
- (c) Los 26 ids buscados existen exactamente una vez, salvo `txtFecha` y `txtHora`. Estos dos no estaban en el modal anterior: se leen con `.text()` y su origen es otra vista, así que no hay regresión. `file_Logo_Empresa` se mantiene con `class="d-none"` y su `<label for>` coincide. Las clases usadas son de Bootstrap 5 (col-md-auto, modal-dialog-scrollable, bg-success-subtle) y el layout pasa a una columna en móvil.
- (d) Con el código anterior el test Activacion 002 falla (sin BOM y sin globalization). Empresas modal 001 falla por el logo de 180px/col-lg-4. Ningún test fija el número de versión.

## Hallazgos
- H1 (Baja, no bloqueante): Activacion 001 no detecta el defecto real. Lee el archivo como UTF-8, así que pasaría igual con el código anterior; solo el test 002 protege la regresión.
- H2 (Baja): Activacion 002 usa `b.Length > 3` en lugar de `>= 3`. No tiene efecto práctico.
- H3 (Informativa): no se hizo verificación visual en navegador; la verificación es estática.

## Bugs
Ninguno bloqueante.

**Veredicto: APROBADO**

## Rediseño (logo en tarjeta lateral, v2.4.4)
Build Debug OK. Suite C# 99/99. Node 107/107.
- Los 26 ids de `Empresas.js` existen una vez en `_Empresas_Modal.cshtml`. `Mostrar_Imagen`, `generarTokenSHA256()` y `Guardar_Empresa()` están intactos. El marcado está balanceado.
- El input file usa `visually-hidden` y su `<label for="file_Logo_Empresa">` coincide con el id. El foco visible lo da `Empresas.css:232` (`#file_Logo_Empresa:focus-visible + .btn-subir-logo`). El input precede inmediatamente al label, así que el selector `+` aplica.
- El selector `img[src$="Subir_Imagen.webp"]` solo afecta al placeholder.
  - Al editar, el logo real se carga con `?v=timestamp` (`Empresas.js:199`), así que su `src` no termina en `.webp` y el selector no aplica.
  - La vista previa tras elegir archivo usa un data URL (`Empresas.js:312`) y tampoco aplica.
  - Nueva empresa y cancelar vuelven al placeholder (`Empresas.js:201`, `209` y `321`), que es lo esperado.
- Es responsive: la tarjeta es de 210px y sticky desde md, y en móvil ocupa el ancho (máx. 240px) y se apila arriba. Las clases son de Bootstrap 5. `Empresas.css` está enlazado en `Empresas.cshtml:16`.
- Con VERSION 2.4.3, la nota vigente para 2.4.3 sigue siendo la 2.4.3; la 2.4.4 aparece tras el bump del CI. La clave de `NOVEDADES` pasa a `v244` en `Tutor.js`.
- H4 (baja): `Tests/Notas/notas-version.test.js` afirma `N.NOTAS[0].version == "2.4.4"` y `notaVigente("2.10.0") == "2.4.4"`. Fija el número de la nota más reciente, no VERSION, y es el patrón ya existente; se rompe al añadir la siguiente nota.
- Revisión visual en navegador: pendiente en PRUEBA.

**Veredicto rediseño: APROBADO**

## Mejoras de usabilidad (header/footer fijos, bloques, validación inline, token)
Build Debug OK. Suite C# 100/100. Node 107/107.
- El diff de `Empresas.js` solo añade `Limpiar_Errores_Empresa`, `Marcar_Error_Campo`, `Generar_Token_Confirmado`, `Copiar_Token` y el cambio de títulos. El payload (`TOKEN_SEGURIDAD`, `RNC`, `CELULAR`, `COSTO_*`), la carga en edición, el 55 %, el toggle de primer usuario y `generarTokenSHA256` no cambian.
- Validación: las reglas JS son las que ya existían más nombre y letra, que replican `CN_Empresas.cs:32-35`. Tarifa > 0, nacional > 0 y pago <= tarifa ya estaban en JS. Una edición válida sin logo nuevo no se bloquea, porque el logo solo es obligatorio con `CODIGO_ID == 0`. RNC y Celular no se validan en JS, así que los guiones al editar no bloquean (`solo-numeros` solo filtra la escritura).
- Los `is-invalid` se limpian al abrir el modal, al guardar y al editar el campo (handler `input.empErr change.empErr`). `#errLogo` se oculta al elegir archivo.
- Título: "Nueva empresa" / "Editar empresa" en `#FM_Empresas_Proceso`, que ahora es un h5 en el modal-header.
- El modal-footer queda fuera del `modal-body`, que es el único que se desplaza. Los ids son únicos, los 26 ids de `Empresas.js` están presentes y el marcado está balanceado.
- Token readonly: Generar pide confirmación si ya existe; Copiar usa clipboard con fallback `execCommand`.
- H5 (baja): `_Empresas_Modal.cshtml`, bloque Primer usuario (~líneas 165-185), tiene indentación irregular en los `input-group`. Es solo cosmético.
- H6 (baja): el token ya no se puede escribir a mano. Es una decisión de diseño y debe confirmarla la dueña.
- Revisión visual en navegador: pendiente en PRUEBA.

**Veredicto mejoras: APROBADO**
