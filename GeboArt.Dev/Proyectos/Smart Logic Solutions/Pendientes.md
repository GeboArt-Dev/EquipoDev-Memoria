---
tipo: pendientes
proyecto: Smart Logic Solutions (SLS)
estado: vigente
fecha: 2026-12-02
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

### Tarea 5 (P2): Unificar criterio de filtros en los SP de liquidación (deuda del Fix 007)
- **Registrado:** 2026-12-03 — origen: [[Fix - liquidacion-montos-neto-negativo|Fix - liquidacion-montos-neto-negativo]] (hallazgo m5 del code-reviewer).
- **Problema:** `sp_Entrega_Domicilio_Liquidacion_Resumida_Lista` une con `FE.NFACTURA = DA.NFACTURA` y filtra por `FECHA_D`; `Resumida` e `Insertar` usan `RTRIM(...) = RTRIM(...)` y `TRY_CONVERT(DATE, FECHA, 103)`. Si una factura difiere en espacios finales o `FECHA_D` no cuadra con `FECHA`, vuelve el error "Los montos han cambiado".
- **Además:** con Reducir ✔ / Nacionales ✘, la Lista reserva e imprime nacionales que no se liquidan.
- **Acción:** migración futura que unifique los tres SP.

### Tarea 6 (P1): Rediseño de casillas de la liquidación pedido por el PO
- **Registrado:** 2026-12-03. El PO pide dos descuentos independientes ("Descontar envío domicilio" y "Descontar envío nacional"; apagada = se entrega el total), que entren solo facturas cuyo dinero se recibió (RECIBIDA / E. TERMINAL) y un listado por empresa de lo pendiente desde la última liquidación. Pendiente de definición del dueño → canalizar con `/dev` (Spec + ADR). Ver [[Analisis - Liquidacion-Estado-Actual|Análisis de Liquidación]].

### Tarea 7 (P1): Recepción masiva — validar monto y unificar filtros (deuda del Fix 008)
- **Registrado:** 2026-12-03 — origen: [[Fix - recepcion-asignada-temporal|Fix - recepcion-asignada-temporal]].
- **M1:** `sp_Factura_Delivery_Recibir_Masivo` marca RECIBIDA aunque el monto no cubra el pendiente (pone 0 a las que no alcanzan); `CN_Factura_Asignacion.cs:185-188` solo exige monto > 0. Con la 008 alcanza a facturas no entregadas. Solución: antes del cursor comparar `@EFECTIVO_TOTAL + @TRANSF_TOTAL` con `SUM(TOTAL - (PAGO+EFECTIVO+TRANSFERENCIA))` y rechazar si no cubre.
- **m1:** `sp_Factura_Delivery_Asignacion_Consultar_Total` usa `F.PAGO<F.TOTAL`; el cursor del masivo `F.TOTAL>(PAGO+EFECTIVO+TRANSFERENCIA)` → unificar.

### Tarea 8 (P1): Migración 009 — volver a exigir solo E. CLIENTE en la recepción
- **Disparador:** cuando los mensajeros marquen Entregada desde el celular. Revertir la 008 con una 009 (no aplicar el down en ambientes compartidos) y la guarda JS "TEMPORAL (migración 008)" de `Home_A_F_D_Asignacion.js`; mensaje "Delivery no tiene facturas entregadas".

---

## 3. Posibles Pendientes / Backlog Exploratorio (A Evaluar)

### Posible Pendiente: Integración de *Max Price* en WhatsApp Marketing Messages API (Meta)
- **Registrado:** 2026-12-02
- **Estado:** Posible pendiente (evaluación futura — no bloquea el flujo actual de delivery)
- **Referencia oficial:** `developers.facebook.com/docs/whatsapp/pricing/marketing-messages`
- **Esfuerzo estimado (Meta):** 4–5 semanas de integración (variable según alcance).
- **6 componentes técnicos clave del flujo:**
  1. **Template API:** Crear plantillas de marketing vía Business Management API (`POST /WABA_ID/message_templates`; también en WhatsApp Manager).
  2. **Template Duplication API:** Duplicar una plantilla aprobada con un `max_price` distinto sin requerir nueva aprobación (*solo para un número limitado de negocios en tier alto/medio de confianza*).
  3. **Sending API:** Enviar mensajes con puja `max_price` por entrega (`POST /PHONE_ID/marketing_messages`).
  4. **Estimation API:** Obtener estimaciones de entrega y costo en múltiples niveles de puja (`GET /WABA_ID/reachestimate`).
  5. **Pricing Webhook:** Recibir el costo cobrado por mensaje en el callback del webhook (`delivery` y `read`).
  6. **Self-serve Enrollment API:** Inscripción autónoma de integradores directos a la función *max price* vía API (`POST /BUSINESS_ID/whatsapp_business_messaging_pricing_options`).
- **Nota de aplicabilidad para SLS:** Solo aplica a campañas de **Marketing** (no a notificaciones utilitarias/transaccionales de entrega ni soporte). Evaluar prioridad únicamente si SLS decide habilitar envíos masivos promocionales con control de puja por mensaje.

### Sugerencia pendiente por analizar: "Devolver al comercio" en Facturas API (08/12/2026)
- **Estado:** pendiente de análisis. El dueño decidió **no** implementarla por ahora (D-O4-5, 08/12/2026).
- **Propuesta:** convertir el botón "Eliminar factura" de Facturas API (`sp_Api_Factura_Eliminar_Admin`, que pone FACTURA_API en 5 = "Devolucion" sin tocar FACTURA_DELIVERY) en "Devolver al comercio", que también saque la factura de SLS si no está asignada.
- **Motivo:** hoy una factura "eliminada" en la API sigue viva y asignable en SLS (caso CE-ORD-0121).
- **Referencia:** [[ADR 005 - Anexo O4 resultados produccion]] §9 · [[ADR 005 - Bot WhatsApp coordinacion de entrega]] §20.

---

[[SLS|← Volver al Índice de SLS]] · [[Proyectos|Todos los proyectos]]

---

## Pendientes de verificar — Bot WhatsApp (agregado 09/12/2026)

### Antes y durante la prueba en producción (v2.7.0)
- [ ] **Permiso de escritura en `App_Data`:** tras desplegar el PR #75 en development con `WhatsApp_Bot_Activo=true`, comprobar en site4now que se creó `App_Data\Comprobantes`. Si no aparece, dar permiso de escritura al App Pool en `App_Data`.
- [ ] **Copias de seguridad:** incluir `App_Data\Comprobantes` en los respaldos del hosting; los comprobantes no están en la base.
- [ ] **Publicar la app de Meta** (2099122854349954): verificar el correo de contacto y la llamada de prueba de `business_management` (script `Prueba-BusinessManagement.ps1`; Meta tarda hasta 24 h en contarla). Publicarla solo cuando la 2.7.0 esté en producción con `WhatsApp_Bot_TelefonosPermitidos` configurado.
- [ ] **Prueba con teléfonos permitidos:** seguir la lista de 14 pasos de [[QA/QA - Formas de pago y comprobantes]], incluida la descarga real de un comprobante desde Meta y el despliegue sin borrar la carpeta.
- [ ] **Retención de comprobantes (R1):** decidir cuánto tiempo se conservan; hoy no se borra nada.

### Mejoras futuras a evaluar (tras ver el bot con clientes reales)
- [ ] **WhatsApp Flows (decisión del dueño 09/12/2026: evaluar más adelante):** el bot sale a producción con plantillas, botones y mensajes. Revisar con datos reales dónde se traban los clientes y, si conviene algo más pulido, empezar por:
  1. **Encuesta de satisfacción con Flow** (estrellas + comentario): la mejora más vistosa y menos costosa; no necesita servidor propio.
  2. **Cambio de fecha u hora con selector de fecha:** si las horas dependen de las rutas, necesita un endpoint propio con cifrado.
  3. **Completar datos faltantes** (nombre, dirección, referencia) en un solo formulario.
  - La ubicación sigue por el pin normal de WhatsApp. Cada caso sería una funcionalidad nueva con su spec y ADR.

### Pendientes por confirmar — primer aviso rápido y encendido (agregado 11/12/2026)
- [ ] **Carga del bot por despertares (#111, v2.11.8):** el worker se despierta al cerrar cualquier conexión de `ConexionAutor` en los 9 CD de factura, también las de solo lectura de las pantallas. Con uso continuo hace su ronda completa (bandeja, pagos, encuestas, alertas, purga) hasta cada 2 s en lugar de cada 30 s. Tras desplegar, vigilar la carga de la base; si hay lentitud, limitar el despertar a los métodos de escritura (guardados y cambios de estado). Revisión de código: hallazgo Menor opcional.
- [ ] **Casos SQL de la migración 028** (`mssql_database/tests/028_primer_aviso_rapido_casos.sql`): no ejecutados contra una base; correrlos en local o pruebas antes de producción.
- [ ] **Tiempo real del primer aviso:** tras desplegar, medir con `scripts/sql/latencia-primer-contacto.sql` (sin versionar) que T1 sale ~30 s tras DESPACHADA. La primera ejecución salió vacía: confirmar si fue por `@NFactura` o por un fallo del script.
- [ ] **Plantilla `delivery_coordination_first_v2` editada en Meta (11/12/2026):** encabezado «Hola {{customer_name}}, somos Smart Logistic Solution»; confirmar que Meta la aprueba y que el primer aviso sale con el nuevo texto.
- [ ] **Encendido del bot para todos:** confirmar migración 027 aplicada → quitar `WhatsApp_Bot_TelefonosPermitidos` → reactivar las órdenes congeladas por «celular no permitido» (18 el 11/12) → decidir sobre las facturas en PENDIENTE sin orden del bot (242 el 11/12).

Relacionado: [[Proyectos/Smart Logic Solutions/Inicio]]
