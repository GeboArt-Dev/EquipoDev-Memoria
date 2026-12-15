---
tags: [smart-logic-solutions, fix]
---
# Fix - Validar registro de órdenes y completar datos (#177, relacionado #176)

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]]

## RCA
Los formularios de Registro de Orden (Entrega a domicilio y Envío nacional) dejaban guardar órdenes sin celular o con celular mal formado (caso M-FD56753: 845843331, 9 dígitos). El servidor (`CN_Factura_Delivery` / `CN_Factura_Envios`) solo exigía factura, cliente no vacío, empresa, total y dirección; el celular no se validaba en ningún lado. El bot (`TelefonoE164`) rechaza esos números y la orden quedaba en Datos incompletos.

## Backend (esta entrega)
- Nuevo helper `CapaNegocio.WhatsAppBot.ValidacionOrden` (en `TelefonoE164.cs`):
  - `CelularValido(string celular, out string error)` devuelve 10 dígitos normalizados o null.
  - `Contacto(cliente, celular, direccion, minDireccion, out celularNormalizado)` devuelve el mensaje de error o null.
  - `Correo(string)`: opcional, formato usuario@dominio.ext.
- Regla del celular: se apoya en `TelefonoE164.Normalizar` (acepta espacios, guiones, paréntesis, puntos y `+` inicial) y exige código RD: 10 dígitos 809/829/849 (o 11 con `1` inicial). Se guarda con 10 dígitos. Más estricto que el bot a propósito (sin NANP extranjero). Todo lo que se acepta pasa `TelefonoE164`.
- Mensajes: "El celular debe tener 10 dígitos; tiene N.", "El celular es obligatorio.", "El celular debe empezar por 809, 829 o 849.", "El celular solo puede tener números, espacios o guiones.", cliente obligatorio / hasta 150 / sin caracteres de control, dirección obligatoria / mínimo 5 en delivery / hasta 250, "El correo no tiene un formato válido."
- Aplicado en `CN_Factura_Delivery.Factura_Delivery_Guardar_Modificar` y `CN_Factura_Envios.Factura_Envios_Guardar_Modificar` (alta y edición). En envíos no se exige provincia/terminal por separado: el formulario no las envía (van dentro de DIRECCION como "Provincia - Terminal"); dirección mínima 1 carácter.
- Sin cambios de BD ni migraciones.

## Tests
`Tests/Ordenes/ValidacionOrdenTests.cs` (Orden177 01-06), registrado en `Tests/WhatsAppUnitTests.cs` y en el paso de compilación del workflow `backend-iis-deploy.yml`. Suite completa: 2580 aprobados, 0 fallidos.

## Frontend (#177 y #176, versión 2.18.3)
- Nuevo módulo UMD sin dependencias `CapaPresentacionAdmin/Js/Validacion_Orden.js` (espejo de `ValidacionOrden`): `celular` (devuelve `ok`, `valor` de 10 dígitos, `error`, `codigo` VACIO/FORMATO/AREA/LARGO), `cliente`, `direccion(min, textoVacio)`, `correo`. Cargado en `Home_Empresas.cshtml`, `Home_Administrador.cshtml` y `Sin_Coordinar.cshtml` (antes de WA_Chips) y publicado en el csproj.
- Registro (`Home_Empresas.js`): `HE_Validar_Orden(sufijo, opciones)` valida cliente, celular, correo, dirección y total > 0 antes de llamar al servidor; marca `is-invalid` con un `invalid-feedback` `role="alert"` por campo, enfoca el primero, avisa con `Global.notificar_warning` y envía el celular normalizado. El error de un campo desaparece al escribir. Delivery: dirección mínima 5. Envíos: mínima 1 y mensaje "La provincia es obligatoria." Celular con `inputmode="tel"`, `autocomplete="tel"` y `maxlength="20"`; se conserva `solo-numeros`.
- Historial (`WA_Traza.js`):
  - `faltantesOrden(cab)` une lo que dice `DatosFaltantes` con lo que se ve en los datos de la cabecera (Cliente o Direccion vacíos, Celular que no pasa la regla de RD), solo para campos presentes en la cabecera.
  - Si el estado es DATOS_INCOMPLETOS y nada lo explica, devuelve los tres campos (nunca todo bloqueado) y el aviso dice "no se pudo determinar cuál; revise el cliente, la dirección y el celular".
  - `camposEditables` usa esa lista (SIN_WHATSAPP sigue habilitando solo el celular).
  - `textoFaltantes`: "celular no válido (845843331): tiene 9 dígitos, debe tener 10" (o "debe empezar por 809, 829 o 849", o "tiene caracteres que no son números"); nunca "algún dato".
  - `validarDatos` usa la regla de RD y, si no hay campos editables, devuelve `{ vacio }` en vez de marcar un campo bloqueado.
- Servidor de "Completar datos": `sp_SLS_WA_Factura_Completar_Datos` (migración 040) ya permite fijar el celular si el actual está vacío, no es E164 válido o la orden es SIN_WHATSAPP, así que un celular de 9 dígitos se puede corregir. `ValidadorPanelBot.CompletarDatos` valida con `TelefonoE164.Normalizar` (acepta NANP fuera de RD); no se cambió. Sin cambios de servidor en esta parte.
- No resuelto aquí: el origen de `DatosFaltantes` vacío en la cabecera del Historial (criterio 1 de #176) y la corrección de las órdenes existentes en Datos incompletos con `DATOS_FALTANTES` vacío (SQL/procedimiento del historial).
- Novedades: `Notas_Version.js` 2.18.3 (Cliente/Interno el registro; Interno el Historial); `Tutor.js` clave Interno `2026-12-v2183`. README con v2.18.3.

## Tests frontend
`Tests/Ordenes/validacion-orden.test.js` (12 pruebas: 9 dígitos inválido, 10 válido, guiones/+1, otras áreas, cliente/dirección/correo, carga del módulo en vistas, faltantes con DatosFaltantes vacío, combinación, formulario editable). Añadido al paso de node del workflow. Ajustadas `wa-traza.test.js` (texto del aviso y mensaje del celular) y `notas-version.test.js` (ventana de 9 notas). JS: 844 aprobados; C#: 2580 aprobados, 0 fallidos.
