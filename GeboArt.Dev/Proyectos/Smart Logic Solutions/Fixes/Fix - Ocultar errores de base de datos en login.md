---
tags: [smart-logic-solutions, fix]
---
# Fix - Ocultar errores de base de datos en login

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #95 · Versión prevista 2.11.3 (parche)

## RCA
Durante un reinicio por mantenimiento del hosting, el login de producción mostró al usuario el texto crudo de la SqlException ("Error de Base de Datos: SHUTDOWN is in progress. Login failed for user '...'"), exponiendo el usuario SQL y el estado interno.
- Causa: `CapaDatos/CD_Acceso.cs:37` devolvía `"Error de Base de Datos: " + ex.Message` en `Login.Mensaje`, y `AccesoController.cs:99` lo reenviaba tal cual en el JSON.
- Mismo patrón en `CapaNegocio/CN_Acceso.cs:37` (`"Error en el servicio de negocio: " + ex.Message`).

## Cambio
- `CD_Acceso.MensajeServicioNoDisponible(Exception)`: registra el detalle completo con `Trace.TraceError` (solo servidor) y devuelve el mensaje genérico «El servicio no está disponible en este momento. Inténtalo de nuevo en unos minutos.».
- `CD_Acceso` y `CN_Acceso` lo usan en sus catch. «Credenciales incorrectas» no cambia.
- Novedades 2.11.3 en `Notas_Version.js`, clave `2026-12-v2113` en `Tutor.js`, README.

## Tests
`Test_Seguridad_Login_ErrorBD_NoExponeDetalle` (5 asserts, incluido el camino real `CN_Acceso.Validar` sin DB_CONEXION en un AppDomain aislado): mensaje exacto, sin texto de la excepción/usuario, detalle registrado con `Trace.TraceError` (listener temporal) y fuentes sin `ex.Message`. Suite C# con el comando de CI: 1834 en verde; `node --test Tests/Notas Tests/Mensajero`: 38 en verde.

## Rechazo de QA y corrección
- La primera corrida de pruebas se hizo antes de escribir la novedad; después fallaron 2 pruebas.
- `Test_BotPermitidos_Nota_Reciente_Puntos_Hasta_120`: la nota era texto simple de 146 caracteres; ahora es `{ para, texto }` de 99.
- `Test_AnticipoEmpresa_Vista_Indicador_Y_Novedades` exige `Cliente: 2026-12-v24[5-9]`; se conserva la clave de Cliente y la nota se limita a Interno y Delivery, como las 2.11.1 y 2.11.2, porque el test de Anticipo fija esa clave y no se debilita; además la nota describe un fallo poco frecuente que no aporta nada al cliente externo (Cliente también inicia sesión por el mismo AccesoController, el fix le aplica igual).

## Pendiente (mismo patrón, fuera del parche)
Unas 135 apariciones de `ex.Message` hacia el cliente en controladores (Factura_Asignacion, Factura, Cierre_Caja, Configuracion, Entrega_Liquidacion, EmpresaReporte, Factura_Delivery, Enviar_Correo, Comprobante_Fiscal, BaseController:86, Api_Factura:126, etc.). Requieren issue aparte.

## Ajuste del reviewer
`AccesoController` registra con `Trace.TraceError` el catch genérico del login (el texto al usuario no cambia).
