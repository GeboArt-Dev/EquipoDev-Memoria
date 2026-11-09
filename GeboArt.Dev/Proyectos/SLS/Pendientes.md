---
tipo: pendientes
proyecto: Smart Logic Solutions (SLS)
estado: vigente
fecha: 2026-11-02
tags: [geboart-dev, sls, backlog, triage, pendientes]
---

# Backlog y Pendientes Priorizados — Smart Logic Solutions (SLS)

**Objetivo de Despliegue Inmediato:** Continuar el desarrollo y dejar el sistema listo para mañana (sprint de 24 horas) mediante triaje estricto de Quick-Wins, remediaciones core y desbloqueo de dependencias.

---

## 1. Matriz de Priorización Operativa (Sprint 24h: "Listo para Mañana")

| ID | Issue GitHub | Área | Tipo | Esfuerzo | Impacto | Prioridad | Estado |
|:---|:---|:---|:---|:---:|:---:|:---:|:---|
| **#16** | Mostrar automáticamente vista previa de etiqueta al procesar factura | Frontend | Quick-Win | 1.5 h | Alto | **P0 (Inmediato)** | **COMPLETADO ✅** (Implementado por `frontend-dev`, auditado por `code-reviewer`) |
| **#23** | [F0-08] Arquitectura: Trasladar Backend/Webhooks a subdominio (admin.slsrd.com) | Arquitectura / DNS | Setup Infra | 1.5 h | Crítico | **P0 (Inmediato)** | **ABIERTO 🛑** (Desacoplamiento para Frontend) |
| **#21** | [F0-07] Configurar y verificar URL de Webhook y Token en Meta | Backend / Meta | Config / Setup | 1.0 h | Crítico | **P0 (Inmediato)** | **CERTIFICADO ✅** (Listo para registro en consola de Meta) |
| **#19** | [F0-06] Verificación Meta: Sustituir correos @gmail.com por corporativos y enviar revisión App | Meta / Seguridad | Blocker #11 | 2.0 h | Crítico | **P0 (Inmediato)** | **ABIERTO 🛑** (Bloquea Issue #11) |
| ↳ **#20** | [F0-06.1] Solicitar al administrador del dominio correos @slsrd.com | Infra / Correo | Subtarea #19 | 1.0 h | Alto | **P0 (Inmediato)** | **ABIERTO 🛑** (Subtarea de #19) |
| **#11** | [F0-05] Configurar número de prueba y enviar 1er mensaje test (Meta v20) | Integraciones | Config / Test | 2.5 h | Crítico | **P1 (Mañana)** | Bloqueado por #19 ⏸️ |
| **#2** | Error de sincronización facturas pagadas (Maya y Kelor hacia SLS) | Backend / SQL | Bug Core | 3.5 h | Alto | **P1 (Mañana)** | Backend congelado por orden de la CEO ⏸️ |
| **#14** | Conectar pago por zona especial al cálculo real de mensajero | DB / Backend | Blocker | 3.0 h | Medio | **P2 (Desbloquear)** | Backend/BD congelado por orden de la CEO ⏸️ |
| **#13** | Registro y validación de transferencias en recepción mensajeros | Backend / UI | Feature | 5.0 h | Medio | **P2 (Siguiente)** | Backend congelado por orden de la CEO ⏸️ |
| **#15** | Autorregistro de usuarios de empresa por correo con código OTP | Full-Stack | Feature | 7.0 h | Medio | **P3 (Sprint 2)** | No bloquea la operativa diaria |
| **#1** | Nueva función (zonas especiales de mensajería) | Arquitectura | Feature | 6.0 h | Medio | **P3 (Sprint 2)** | Depende de la lógica de zonas y tarifas |
| **#5** | Crear función para rutas rotativas por zonas en SLS | Algoritmo | Feature | 10.0 h | Bajo | **P4 (Sprint 3)** | Optimización avanzada de reparto |

---

## 2. Detalle de Tareas del Sprint Inmediato

### Tarea 1 (P0): Automatización de Etiqueta en Procesamiento de Factura (Issue #16)
- **Archivo:** `CapaPresentacionAdmin/Js/Home_E/Home_Empresas.js`
- **Diagnóstico:** En `Guardar_Modificar_Factura()`, tras el éxito de `API_URLS.factura_delivery.api.factura_delivery_Guardar_Modificar`, invocar directamente `Factura_Delivery_Etiqueta_Imprimir(objeto)` pasando la entidad con los datos cargados del modal.
- **Criterio de Aceptación:** Al presionar "Procesar", se guarda la factura, se cierra el modal de captura y emerge de forma instantánea el modal de vista previa e impresión de la etiqueta (`FormModal_Etiqueta_Grande_DELIVERY`).

### Tarea Bloqueante Previa a #11 (P0): Verificación Meta y Depuración de Correos (Issue #19)
- **Área:** Meta Business Portfolio / Seguridad / Developer Console
- **Diagnóstico:** Para enviar a revisión las solicitudes de la app (`whatsapp_business_messaging`, `public_profile`, `whatsapp_business_management`), Meta exige pasar por la compuerta de Verificación. En el centro de seguridad, la acción requerida exige eliminar usuarios con correos públicos (`@gmail.com`).
- **Paso Crítico:** Crear/invitar primero un administrador con correo corporativo oficial de la empresa, validar su acceso con control total, y posteriormente desvincular las cuentas `@gmail.com` para superar la verificación sin perder acceso al portfolio.

### Tarea 2 (P1): Activación y Test de WhatsApp Cloud API v20.0 (Issue #11)
- **Archivos:** `Scripts/001_Tablas_Procedimientos_WhatsApp.sql`, `CapaPresentacionAdmin/Web.config`
- **Diagnóstico:** El backend está completo (controlador, servicio HTTP, firma HMAC-SHA256, DTOs y pruebas unitarias aprobadas por QA).
- **Acciones Requeridas:**
  1. Ejecutar el script DDL `001_Tablas_Procedimientos_WhatsApp.sql` en la instancia de SQL Server `SQL5083.site4now.net`.
  2. Rellenar las claves en `Web.config`:
     * `WhatsApp:VerifyToken`
     * `WhatsApp:AppSecret`
     * `WhatsApp:AccessToken`
     * `WhatsApp:PhoneNumberId`
  3. Ejecutar test de envío outbound mediante `WhatsAppClientService.EnviarPlantillaCoordinacionAsync` hacia el número de prueba del equipo.

### Tarea 3 (P1): Remediación de Sincronización de Facturas Pagadas (Issue #2)
- **Archivos:** `CapaDatos/CD_Factuacion_Sincronizacion.cs`, SPs `sp_Factura_Delivery_Sincronizar` y `sp_SLS_Factura_Delivery_Consultar_Asignacion_Delivery`.
- **Diagnóstico:** Validar que el cálculo de `PAGO = Convert.ToDecimal(dr["EFECTIVO"]) + Convert.ToDecimal(dr["TRANSFERENCIA"])` actualice fielmente la columna `PAGO` y el estado financiero en la tabla local `Factura_Delivery`, garantizando que facturas liquidadas en Kelor o Confecciones Maya no se importen con saldo pendiente.

### Tarea 4 (P2): Desbloqueo de Procedimiento Almacenado de Zonas Especiales (Issue #14)
- **Diagnóstico:** Redactar el DDL del Stored Procedure `sp_SLS_Liquidacion_Calcular_Zona_Especial` para unificar el recargo por zona en el balance liquidado del mensajero y crear el método Dapper en `CD_Entrega_Liquidacion.cs`.

---

[[SLS|← Volver al Índice de SLS]] · [[Proyectos|Todos los proyectos]]
