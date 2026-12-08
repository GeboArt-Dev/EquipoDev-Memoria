---
tags: [smart-logic-solutions, fix]
---
# Fix - Formulario empresa y mojibake activacion

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Version 2.4.3 (sin publicar)

## 1. RCA del mojibake ("contraseÃ±a", "Â·")
- Causa raiz: `CapaPresentacionAdmin/Views/Invitacion/Activar.cshtml` estaba guardado en UTF-8 SIN BOM (unica vista con texto no ASCII sin BOM) y `Web.config` no declaraba `<globalization fileEncoding>`. Razor/ASP.NET lee entonces el archivo como ANSI (Windows-1252) y el servidor re-codifica a UTF-8: doble codificacion. El contenido del archivo y el `<meta charset="utf-8">` (linea 8) estaban bien.
- Ejemplos: linea 11 y 41 ("contraseña"), linea 42 (" · "), lineas 54, 69-71.
- La misma vista y `InvitacionController` sirven al mensajero y al usuario de empresa (token buscado en USUARIO_EMPRESA y luego DELIVERY), asi que se corrige para ambos.
- Correccion: BOM UTF-8 en Activar.cshtml (convencion del resto de vistas) + `<globalization fileEncoding="utf-8" requestEncoding="utf-8" responseEncoding="utf-8" />` en `Web.config`.
- Busqueda de mojibake (`Ã`, `Â`, `â€`) en .cs/.cshtml/.js/.html/.config/.css/.md/.sql fuera de bin/obj/packages/docs/paquete: sin otros casos. Todas las demas vistas con texto no ASCII tienen BOM y son UTF-8 valido.

## 2. Modal Empresas (`Views/Empresas/_Empresas_Modal.cshtml`)
- `modal-xl modal-dialog-scrollable`. Cabecera compacta: logo en miniatura 112 px con boton "Subir / cambiar logo" (label sobre el input file oculto, mismo id `file_Logo_Empresa` y `Mostrar_Imagen`) junto a Nombre Empresa y Letra ID.
- Debajo: Precios por envio a ancho completo (3 campos por fila en desktop), RNC|Celular, Direccion completa, Tipo de Comprobante|Usuarios, TOKEN|Generar Token, Primer usuario (invitacion). Una columna en movil. Labels con `for`.
- Todos los ids/handlers se conservan; no se toco JS.

## 3. Tests
- C#: `Test_Activacion_Codificacion_SinMojibake`, `Test_Activacion_ViewsConBomOGlobalizacionUtf8`, `Test_Empresas_Modal_IdsClaveYLogoCompacto` (suite 96 -> 99, 0 fallos).
- JS: `Tests/Notas` actualizado a la nota 2.4.3 ampliada (106/106).
- Novedades en `Js/Notas_Version.js` (2.4.3: 1 mejora + 2 correcciones) y README.

## 4. Verificacion local
Abrir un enlace `/Invitacion/Activar?token=...` (mensajero y usuario de empresa) y comprobar tildes y ñ; abrir Empresas > Nueva/Editar empresa y revisar el modal en escritorio y a < 576 px.

## Ajustes de revision (code-reviewer)
- Input file del logo: `visually-hidden` (enfocable por Tab), colocado antes del label, con anillo de foco `#file_Logo_Empresa:focus-visible + .btn-subir-logo` en `CSS/Empresas.css`; boton de 44 px de alto. El test del modal falla si el input vuelve a `d-none` o falta el foco.
- Texto de formatos: el backend (ImageFactory -> WebP) acepta cualquier imagen, se mantiene `accept="image/*"` y el texto ahora dice "Cualquier imagen (JPG, PNG, etc.); se guarda convertida a WEBP".
- Test renombrado `Test_Activacion_TextoFuente_SinMojibake` (comprueba el texto fuente; el fallo real lo cubre `Test_Activacion_ViewsConBomOGlobalizacionUtf8`). `b.Length >= 3`.
- Resultado: C# 99 PASS / 0 FAIL, node 106/106.

### Cierre del /devfix (2026-12-06)
- QA: APROBADO — ver [[QA - Formulario empresa y mojibake activacion]].
- Code reviewer: primera vuelta CAMBIOS REQUERIDOS (bloqueante: input file `d-none` no accesible por teclado); segunda vuelta APROBADO tras "Ajustes de revisión".
- Suites finales: C# 99/99, JS 106/106.
- Pendiente: verificación visual en local por la dueña; commit sin hacer (entra en v2.4.3 junto con fix de invitaciones).

## Rediseño (tarjeta lateral)
- La dueña rechazo la cabecera compacta. Nuevo diseño: columna izquierda `col-md-auto` con tarjeta (`empresa-logo-card`, 210 px, sticky, no se estira): vista previa 120 px, boton "Cambiar logo" (btn-sm outline, 44 px de alto, input `visually-hidden` + foco visible) y ayuda corta. Derecha: Nombre|Letra, Precios (3), RNC|Celular, Direccion, Comprobante|Usuarios, Token, primer usuario; rejilla `g-3`. Movil: tarjeta arriba centrada y una columna.
- Margen interno: `modal-body px-4 px-md-5 py-4` y `scrollbar-gutter: stable` (CSS en `CSS/Empresas.css`).
- Placeholder: se mantiene `Subir_Imagen.webp` (JS lo asigna en 3 sitios) pero el CSS `img[src$="Subir_Imagen.webp"]` lo muestra 56 px, gris y semitransparente; los logos reales y la vista previa no cambian. Empresas.js sin tocar.
- v2.4.3 ya publicada por el CI (b9f3477): nueva nota 2.4.4 en `Notas_Version.js`, NOVEDADES Interno = `2026-12-v244` en `Tutor.js`, README v2.4.4.
- Tests: modal verifica tarjeta, ids, input sin d-none y foco; `Tests/Notas` con 2.4.4.

## Mejoras de usabilidad
- `modal-header` (h5 `#FM_Empresas_Proceso`: "Nueva empresa" / "Editar empresa", subtitulo y `btn-close`) y `modal-footer` fijo con Cerrar y Guardar Empresa; solo el body se desplaza.
- Bloques con la misma tarjeta (`empresa-bloque`): Datos de la empresa, Precios por envio, Contacto y facturacion, Acceso por API, Primer usuario (solo al crear). Estilos inline movidos a `CSS/Empresas.css`.
- Token (`txtToken`, TOKEN_SEGURIDAD, usado por Api_Factura): readonly sin placeholder, boton Generar (fa-rotate; con swal de confirmacion si ya hay token) y Copiar (clipboard + fallback execCommand). `generarTokenSHA256` y el guardado sin cambios.
- Obligatorios (`*`) = lo que ya exige el codigo: nombre y letra (CN_Empresas), tarifa > 0, costo nacional > 0, pago <= tarifa, logo si es nueva, y nombre/correo/telefono del primer usuario si se invita. Error en el campo con `is-invalid` + `invalid-feedback`, se limpia al editar y al abrir. Sin reglas nuevas.
- Letra ID: prefijo del numero de factura (`A-E123`, `A-D123`) y del nombre del archivo del logo. Usuarios permitidos (CANTIDAD_USUARIOS): solo se guarda y se lista; ningun SP ni capa lo valida, asi que el texto dice que es dato de referencia.
- Placeholders: Celular `8090000000`, RNC `131000000` con ayuda 9 (RNC) u 11 (cedula) digitos; se quitaron maxlength nuevos para no truncar valores formateados con guiones.
- Tests: `Empresas modal 002` (footer, token, sin inline, obligatorios, JS). C# 100 PASS, node 107/107. Nota 2.4.4 actualizada.

- Accesibilidad de errores (reviewer): `Marcar_Error_Campo` pone id `<campo>_err` al feedback y `aria-invalid` + `aria-describedby` al campo (tambien el logo con `#errLogo`); se limpian al editar/abrir. `aria-required` en los 7 campos obligatorios y el logo (false al editar). Indentacion del bloque Primer usuario normalizada. C# 100 PASS, node 107/107.
