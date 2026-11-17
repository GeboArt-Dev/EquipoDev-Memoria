---
tags: [checkin, qa, cortes-diarios, adr021, visual-dod]
tipo: qa
proyecto: CheckIn
feature: Cortes-Diarios-Automatizados-ADR021
referencia: "[[CheckIn]]"
fecha: 2026-11-17
veredicto: APROBADO
---

# Certificación de Calidad (QA) — Cortes Diarios Automatizados por Sucursal (ADR 021)

Documento formal de auditoría y control de calidad emitido para la funcionalidad **Cortes Diarios Automatizados por Sucursal** conforme a los contratos establecidos en [[ADR 021 - Integracion Novedades Asistencia RD Cortes Diarios TSS y API Publica]] y la especificación [[Spec - Novedades-AsistenciaRD-Cortes-TSS-y-API]].

---

## 1. Resumen Ejecutivo de la Certificación

- **Veredicto Final**: **APROBADO**
- **Cobertura de Criterios (Q1 a Q4)**: 100% de criterios cubiertos mediante tests unitarios, de componentes y de integración end-to-end.
- **Suite de Pruebas Ejecutada**:
  - Pruebas dedicadas de la feature: **60 tests** (43 tests unitarios/componentes + 17 tests de integración QA E2E en `tests/qa-adr021-daily-cut.test.ts`).
  - Suite de regresión global: **2,392 tests aprobados** (2,387 tests de vitest unitario/integración + 5 tests de vitest Flight real).
  - Regresiones detectadas: **0 regresiones**.

---

## 2. Tabla de Verificación de Criterios de Aceptación (Gherkin / ADR 021)

| Criterio Gherkin / Contrato | Test Asociado | Resultado |
|---|---|---|
| **Q1.1: Conciliación Asistencia Puntual**<br>Dado un colaborador con turno 08:00–17:00 y marcajes idénticos, cuando se computa el corte diario, entonces status es `ON_TIME`, 8h regulares, 1h extra al 35% y 0 tardanza. | `tests/qa-adr021-daily-cut.test.ts > Q1 Caso Feliz` | **OK** |
| **Q1.2: Detección de Tardanza con Tolerancia**<br>Dado un colaborador con entrada a las 08:25 (> tolerancia de 15 min), cuando se computa el corte, entonces status es `LATE` y `minutesLate = 25`. | `tests/qa-adr021-daily-cut.test.ts > Q1 Caso Límite 1` | **OK** |
| **Q1.3: Jornada Mixta Nocturna y Horas Extras**<br>Dado un turno 14:00–23:00 (9h), cuando se computa el corte, entonces registra 8h regulares, 1h extra al 35% y 2h nocturnas (ventana 21:00–23:00 AST). | `tests/qa-adr021-daily-cut.test.ts > Q1 Caso Límite 2` | **OK** |
| **Q1.4: Feriado Legal Dominicano (Art. 205 CT)**<br>Dado un turno laborado en fecha marcada como feriado oficial, entonces se imputa recargo del 100% en `overtime100 = 8h`. | `tests/qa-adr021-daily-cut.test.ts > Q1 Caso Límite 3` | **OK** |
| **Q1.5: Ausencia Injustificada vs Permiso Justificado**<br>Dados dos colaboradores programados sin marcaje, uno con solicitud aprobada de permiso y otro sin ella, entonces status es `JUSTIFIED_LEAVE` y `ABSENT` respectivamente, contabilizando solo 1 ausencia en KPI. | `tests/qa-adr021-daily-cut.test.ts > Q1 Caso Límite 4` | **OK** |
| **Q2.1: Buffer PDF Vectorizado con Membrete**<br>Dada la emisión del PDF de corte, cuando se genera el documento con `pdfkit`, entonces retorna un buffer binario que inicia con `%PDF-` y supera los 1,000 bytes. | `tests/qa-adr021-daily-cut.test.ts > Q2 Caso Feliz` | **OK** |
| **Q2.2: Anonimización de Cédula (Ley 172-13)**<br>Dada una cédula dominicana de 11 dígitos, cuando se proyecta en el reporte o función `maskCedula`, entonces se transforma estrictamente al patrón `***-****NNN-C`. | `tests/qa-adr021-daily-cut.test.ts > Q2 Caso Límite 1` | **OK** |
| **Q2.3: No-Repudio e Integridad SHA-256**<br>Dado el contenido generado del corte, cuando se computa el hash criptográfico SHA-256, entonces produce una cadena determinista de 64 caracteres hexadecimales. | `tests/qa-adr021-daily-cut.test.ts > Q2 Caso Límite 2` | **OK** |
| **Q2.4: Resiliencia ante Caracteres Especiales y Textos Extremos**<br>Dado un colaborador con nombres compuestos largos y caracteres especiales dominicanos, cuando se renderiza el PDF, no se producen desbordamientos ni excepciones de ejecución. | `tests/qa-adr021-daily-cut.test.ts > Q2 Caso Límite 3` | **OK** |
| **Q3.1: Despacho Transaccional de Correo con Adjunto**<br>Dado un corte generado con lista de destinatarios, cuando se envía vía `sendDailyCutEmail` (Resend), entonces se envía el correo HTML con adjunto y retorna identificador de mensaje. | `tests/qa-adr021-daily-cut.test.ts > Q3 Caso Feliz` | **OK** |
| **Q3.2: Resiliencia ante Caída del Proveedor de Correo**<br>Dado un fallo de red o timeout del proveedor SMTP/Resend, cuando se procesa el corte, entonces la transacción y persistencia en DB concluyen con `success: true` y el error queda confinado en `errorLog`. | `tests/qa-adr021-daily-cut.test.ts > Q3 Caso Límite 1` | **OK** |
| **Q3.3: Reintento de Envío con Recuperación de Buffer**<br>Dado un corte almacenado previamente, cuando el administrador invoca `resendDailyCutEmailAction`, entonces recupera el PDF de almacenamiento (o lo regenera) y reintenta el despacho exitosamente. | `tests/qa-adr021-daily-cut.test.ts > Q3 Caso Límite 2` | **OK** |
| **Q4.1: Streaming Seguro de PDF Autenticado**<br>Dado un administrador autenticado, cuando solicita `GET /api/admin/cortes/[id]/pdf` para un corte de su empresa, entonces recibe status 200 con cabeceras `Content-Type: application/pdf` y `Content-Disposition`. | `tests/qa-adr021-daily-cut.test.ts > Q4 Caso Feliz` | **OK** |
| **Q4.2: Barrera de Acceso para Supervisores de Sucursal**<br>Dado un usuario con rol SUPERVISOR asignado a la Sucursal A, cuando intenta generar o descargar el corte de la Sucursal B, entonces la solicitud es rechazada con código `UNAUTHORIZED` y status `403`. | `tests/qa-adr021-daily-cut.test.ts > Q4 Caso Límite 1` | **OK** |
| **Q4.3: Aislamiento Multi-Tenant Estricto (Anti-Fuga)**<br>Dado un usuario de la Empresa Tenant A, cuando intenta descargar un corte perteneciente a la Empresa Tenant B, entonces el endpoint responde `404 Not Found` previniendo ataques de enumeración. | `tests/qa-adr021-daily-cut.test.ts > Q4 Caso Límite 2` | **OK** |
| **Q4.4: Protección Criptográfica de Endpoint Cron**<br>Dado el endpoint `POST /api/cron/daily-cut`, cuando se invoca sin cabecera o con secreto erróneo, responde `401 UNAUTHORIZED_CRON_SECRET` mediante validación en tiempo constante con `timingSafeEqual`. | `tests/qa-adr021-daily-cut.test.ts > Q4 Caso Límite 3` | **OK** |

---

## 3. Verificación de Calidad Visual (Visual Definition of Done)

Se auditó minuciosamente la superficie visual en `/admin/cortes` (`cortes-view.tsx` y subcomponentes) bajo los estándares de FlyonUI, Tailwind CSS v4 y WCAG 2.1 AA:

1. **Arquitectura de Layout y App Shell**:
   - Integración nativa dentro del shell administrativo (`lg:pl-[260px]`).
   - Módulo registrado formalmente en `MODULES` (`src/lib/admin/modules.ts`) con icono `cuts` (`FileText`), accesible para roles `SUPER_ADMIN`, `ADMIN` y `HR`.
   - Topbar flotante y cabecera de página con `PageHeader`, breadcrumbs e indicador contextual de estado.

2. **Bento Grid y Tarjetas KPI**:
   - 4 tarjetas modulares de alta jerarquía visual en `DailyCutBento`:
     - *Asistencia General*: porcentaje con barra de capacidad y tonos semánticos (`success` si $\ge 90\%$, `warning` si $\ge 70\%$, `error` si $< 70\%$).
     - *Programados vs Presentes*: conteo exacto de presentes vs programados con tono `brand`.
     - *Tardanzas y Ausencias*: total de incidencias con badge amarillo o verde con tono `warning`/`success`.
     - *Cómputo Horas*: desglose de horas regulares, extras y nocturnas con tono `info`.

3. **5 Estados de Interfaz**:
   - **Carga (Loading)**: Indicadores `isPending` y estados deshabilitados con spinner en botones de generación, reenvío y filtros.
   - **Vacío (Empty State)**: Componente `EmptyState` en tabla con icono `FileText`, título instructivo y sugerencia de acción cuando no hay cortes para el filtro seleccionado.
   - **Error**: Alertas visuales accesibles con componente `Alert tone="error"` ante fallos de conexión o errores en reenvío, permitiendo descarte manual.
   - **Éxito**: Alertas `Alert tone="success"` con mensaje de confirmación y lista de destinatarios tras el despacho satisfactorio.
   - **Deshabilitado (Disabled)**: Botones con estados bloqueados reactivamente mientras se ejecutan mutaciones asíncronas para evitar dobles envíos.

4. **Accesibilidad y WCAG 2.1 AA**:
   - Atributos `aria-label` en tablas y secciones Bento.
   - Enmascaramiento de datos personales de colaboradores en cliente y servidor conforme a la Ley 172-13.
   - Contrastes tipográficos validados contra paleta adaptativa (`bg-bg`, `bg-surface`, `text-fg`, `border-border/80`).

---

## 4. Registro de Bugs Detectados durante el Proceso de QA

| ID | Hallazgo / Discrepancia | Comportamiento Esperado | Severidad | Estado |
|---|---|---|---|---|
| **BUG-QA-021-1** | En el test inicial de conciliación Q1 se esperaba que un marcaje de 08:00 a 17:00 (9h brutas) computara 9h ordinarias. | El motor de cálculo limita estrictamente la jornada ordinaria diaria a `dailyNormalHours` (8h según el Art. 147 del Código de Trabajo RD), imputando la hora 9 como `overtime35 = 1h`. | Menor (Alineación de test) | **Resuelto** (Test actualizado con validación estricta de Art. 147 CT). |
| **BUG-QA-021-2** | En el mock de base de datos para `resendDailyCutEmailAction`, la propiedad `cutDate` no estaba definida en el stub de `findUnique`. | `resendDailyCutEmailAction` ejecuta `dateFromDb(cut.cutDate)` para formatear el nombre del archivo PDF y la cabecera. Si no está presente, lanzaba `TypeError`. | Media (Ambiente de test) | **Resuelto** (Mock completado con campos requeridos por el contrato). |
| **BUG-QA-021-3** | Invocación de `sendDailyCutEmail` en modo test (`NODE_ENV === "test"`) retornaba stub sin invocar cliente Resend. | El servicio cuenta con un fallback seguro para evitar consumo de API keys en tests locales. Se parametrizó `process.env.NODE_ENV = "production"` en los tests dedicados para auditar el cliente Resend y el manejo de excepciones. | Menor (Configuración) | **Resuelto** (Test suite parametrizada adecuadamente). |

---

## 5. Veredicto Final

# **APROBADO**

La funcionalidad **Cortes Diarios Automatizados por Sucursal (ADR 021)** cumple plenamente con los criterios de aceptación, garantías de no-repudio legal, seguridad multi-tenant estricta y calidad visual exigidos por el estándar de desarrollo de CheckIn.
