---
tags: [smart-logic-solutions, qa]
---
# QA - Ocultar errores tecnicos en controladores

Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Issue #96 · Rama `fix/96-ocultar-errores-tecnicos` · Fix: [[Fixes/Fix - Ocultar errores tecnicos en controladores]]
Fecha: 11/12/2026

## Verificacion
| Criterio | Test asociado | Resultado |
|---|---|---|
| Ningún controlador devuelve el texto de una excepción no controlada | Errores 01, 04a, 05, 06a/b (escaneo directo en `Controllers/*.cs`) | FALLA (fuga indirecta, ver B1) |
| Mensajes de validación de negocio se siguen mostrando | Errores 02, 03a-i, 04b | OK |
| Detalle registrado en servidor (Trace -> App_Data\Logs) | Errores 07a-e | OK |
| Tests de regresión y suite en verde | Suite completa: 1853 aprobados, 0 fallidos; build Debug OK | OK |
| Novedades y README | No verificado en esta pasada (fuera del alcance de QA de backend) | Pendiente |

Verificado: grep de `.Message|ToString|InnerException|StackTrace` en `Controllers/` solo deja usos legítimos (`BaseController.cs:80` y `Entrega_LiquidacionController.cs:128` leen `ReglaNegocioException`; `WhatsAppWebhookController.cs:117,204` van a log). No se perdió ninguna validación: no quedan `throw new Exception("...")` de validación en CN (solo `CD_Entrega_Liquidacion.cs:51`, técnico). `RegistroTrace.Iniciar` captura toda excepción (permisos) y devuelve null: no tumba el arranque. Pendiente en producción: confirmar permisos de escritura del pool en App_Data\Logs.

## Bugs
**B1 (Alta) - El texto de excepción sigue llegando al cliente vía capas CN/CD y servicios.** Los controladores reenvían `respuesta.Mensaje` / `inv.Mensaje` / `envio.Mensaje` sin pasar por `ErroresUsuario`, y esos mensajes se construyen con `ex.Message`.
- Repro: provocar fallo de BD (conexión caída o SP con error) en Cierre de caja -> `Cierre_CajaController.cs:63` devuelve `respuesta.Mensaje` = `CD_Cierre_Caja.cs:86` (`Mensaje = ex.Message`). Esperado: mensaje genérico; obtenido: texto SQL.
- Fugas confirmadas (capa -> archivo:línea):
  - CD: `CD_Cierre_Caja.cs:86`, `CD_Delivery.cs:99,146`, `CD_Empresas.cs:113`, `CD_Usuario.cs:145`, `CD_Usuario_Empresa.cs:118`, `CD_Factura_Delivery.cs:180`, `CD_Factura_Envios.cs:165`, `CD_Factura_Delivery_Asignacion_Entregar.cs:46`, `CD_Api_Factura.cs:231`.
  - CN: `CN_Cierre_Caja.cs:44`, `CN_Delivery.cs:48,75,122,144`, `CN_Empresas.cs:72`, `CN_Usuarios.cs:43`, `CN_Usuarios_Empresa.cs:43,92,136`, `CN_Factura_Asignacion.cs:35,139,156,200,223,261`, `CN_Factura_Delivery.cs:88`, `CN_Factura_Envios.cs:83`, `CN_Reportes.cs:56,116`.
  - Servicio: `Servicios/Correo_Invitacion.cs:105` ("No se pudo enviar el correo: " + ex.Message) llega al cliente desde `EmpresasController.cs:45`, `DeliveryController.cs:95,169`, `Usuario_EmpresaController .cs:131,173`.
- Causa de que el test 05 no lo vea: solo escanea controladores, no la propagación por `Mensaje` desde CN/CD.
- `CD_Acceso.cs:37`/`CN_Acceso.cs:37` ya cubiertos por #95 (login oculto en controlador); no re-verificado aquí.

**B2 (Baja) - Falso negativo del escaneo.** El patrón exige nombres `ex|e|exc|exception|error|inner`; no detecta otros nombres de variable ni retornos de `respuesta.Mensaje`. Sugerido: ampliar a cualquier identificador de `catch` y añadir escaneo de CN/CD/Servicios `Mensaje = .*ex.Message`.

No añadí tests nuevos: el que cubriría B1 fallaría hasta que dev corrija (los bugs vuelven a dev).

## Veredicto 1a pasada: RECHAZADO (B1/B2)
Corregir B1 (sustituir `ex.Message` en CD/CN/Correo_Invitacion por `ErroresUsuario.Mensaje(...)` conservando `ReglaNegocioException`, o devolver genérico + log) y ampliar el escaneo (B2); luego re-QA. Suite actual: 1853 OK / 0 FALLA.

## Re-QA (11/12/2026)
- B1 y B2: CORREGIDOS. Barrido propio (cualquier `x.Message|StackTrace|InnerException|ex.ToString()` en CapaNegocio/CapaDatos/CapaPresentacionAdmin) solo deja: `BaseController.cs:80` y `Entrega_LiquidacionController.cs:128` (reglas de negocio / `r.Message` de SP), `CD_Entrega_Liquidacion.cs:146,183` (campo Message del SP), y las exclusiones. No quedan `throw new Exception("..."+ex.Message)` ni `Mensaje = ex.Message` fuera de exclusiones. ServicioECF sin fugas.
- Exclusiones:
  - CD_WhatsApp.cs (37,103,134,197,226) y `ProcesadorWebhook.cs:509`: solo van a `Log_InsertarAsync`/registrar (log de BD), sin ruta a controlador/vista. Seguras.
  - CD_Acceso/CN_Acceso: cubiertas por #95 (controlador de login no muestra el mensaje).
  - WhatsAppClientService.cs:376,464,608: `ErrorMensaje` llega al cliente solo en `WhatsAppWebhookController.cs:321` (`TestSend`, JSON `errorMensaje`), endpoint de diagnóstico protegido por flag + token de prueba; `608` pasa por `SanitizarTextoSensible` (oculta secretos, no el texto técnico). Lo demás va por `AdaptadoresBot` al bot/log, sin vista admin. **B3 (Baja, no bloqueante)**: `TestSend` expone texto técnico a quien tenga el token de prueba; recomendable reemplazar por genérico + log o documentar como excepción deliberada. Ninguna vista/JS del admin consume `ErrorMensaje`.
- Regresión por SP heredados: el repo solo contiene RAISERROR de negocio en migraciones 011/012 (up); sus mensajes están todos en la lista blanca de `TraductorErroresSql` (8 textos) o ya son THROW 511xx. Los `RAISERROR(@MensajeError)` de 007/009/010 son versiones previas reemplazadas por THROW 51101 en 011. THROW 512xx son del bot (TraductorErroresBot). `mssql_database/Store Procedure` sin RAISERROR/THROW de negocio. Mensajes perdidos: ninguno en el repo; no verificable: SP en BD de producción no versionados.
- Build Debug OK; suite completa como el workflow: 1857 APROBADOS, 0 FALLIDOS (incluye 05b/05c/05d/06c).

## Veredicto final: **APROBADO** (con observación B3 baja y pendiente verificar en producción SP no versionados y permisos de escritura en App_Data\Logs)
