---
tipo: planificacion-recursos-presupuesto
proyecto: "Portal Institucional LMD"
etapa_respira: "Planificacion (Etapa P, tramo account-lead)"
estado: "borrador - pendiente de datos del dueño"
fecha: "2026-11-19"
presupuesto_total_usd: 0.00
presupuesto_nota: "no documentado"
tags: [portal-institucional-lmd, planificacion, presupuesto]
---

# Recursos y Presupuesto: Portal Institucional LMD

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Cuenta: [[LMD]] · Revelación: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] · Sistema: [[ADR-Hibrido]] · Decisiones: [[Decision - Aprobacion Revelacion 2026-11-19]] · [[Decision - Aprobacion Estructura 2026-11-19]] · [[Decision - Aprobacion ADR Sistema 2026-11-19]]

Taxonomía: `[Seguro]` verificado en el vault o en el código · `[Probable]` inferido con evidencia parcial · `[Especulando]` hipótesis sin evidencia.

**Diagnóstico:** el presupuesto, los honorarios, el contrato y el alcance económico del Portal Institucional no están documentados en ninguna parte del vault, y sin ellos no se puede fijar un plan económico ni comprometer fechas con costo. `[Seguro]` ([[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] §2.4 y §5.3, "Pendientes de la cuenta" punto 1).

## 1. Lo que se sabe y lo que no se sabe

### 1.1 Se sabe

| Dato | Estado | Fuente |
|---|---|---|
| Meta: recertificar NORTIC (orden A2:2023 + B2, E1:2026, renovación A3, A4 al final) | `[Seguro]` | [[Decision - Aprobacion Revelacion 2026-11-19]] |
| Alcance técnico: `lmd.gob.do` (WordPress, temas padre e hijo). `/transparencia` (Joomla) fuera por ahora | `[Seguro]` | Ídem |
| Responsable y punto focal: el dueño | `[Seguro]` | [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] |
| Plan Hibrido-360 aprobado; ADR Híbrido aprobado el 2026-11-19 | `[Seguro]` | Decisiones del 2026-11-19 |
| Analítica: GA4 con Consent Mode v2 y banner de cookies obligatorio. Sin alojamiento propio. Sustituye la recomendación de Matomo | `[Seguro]` | [[Decision - Aprobacion ADR Sistema 2026-11-19]] |
| Hitos objetivo (hoy `[Especulando]`): P0 cierra 2026-12-31; P1 y solicitud A2+B2 el 2027-02-28; solicitud A3 a más tardar 2027-03-01; E1 2027-03-31; P2 desde 2027-04 | `[Especulando]` | [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] §5 |
| Plazo duro: la A3-2014 vence el 01/04/2027 | `[Seguro]` según el dueño; estado por verificar a mano en OGTIC | [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] §1 |
| Hosting existente: servidor de producción srvadm01 de la LMD | `[Seguro]` en el índice de cuenta | [[LMD]] |
| Costo de licencias del ADR: fuentes Poppins (SIL OFL), Bootstrap 5.2.1 (MIT) y Kit SDD de OGTIC, todos sin costo de licencia declarado | `[Probable]` | [[ADR-Hibrido]] §2.3 |

### 1.2 No se sabe (no se inventa ninguna cifra)

- Presupuesto aprobado, moneda, fuente de fondos y si es global o por ola. `[Seguro]` ausencia.
- Contrato, honorarios, modalidad (precio fijo, horas o retainer) y condiciones de pago. `[Seguro]` ausencia.
- Si la LMD paga honorarios o el trabajo es interno del dueño. `[Seguro]` ausencia.
- Fechas contractuales de entrega. Los hitos de arriba son propuestas del equipo, no compromisos.
- Costos y plazos del trámite "Cómo solicitar" de la OGTIC (pregunta abierta de la Revelación).
- Si hay object cache disponible o contratable en el hosting (Q6 del ADR) y su costo.
- Disponibilidad real de Comunicaciones, Jurídica y TIC de la LMD.

Cualquier cifra que aparezca más adelante en este documento es una celda en blanco. No hay estimaciones de horas ni de costo.

## 2. Plantilla de presupuesto (lista para completar)

Moneda: ______ · Tarifa hora de referencia: ______ · Fuente de fondos: ______ · Fecha de aprobación: ______

Columnas: horas estimadas (H), tarifa, costo estimado, costo aprobado, observaciones.

| # | Rubro | Alcance de referencia (vault) | Horas | Tarifa | Costo estimado | Costo aprobado | Obs. |
|---|---|---|---|---|---|---|---|
| 1 | Desarrollo ola P0 (sin código: configuración, contenido, documentos) | P0-1 a P0-6 de [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]] §5.1 | | | | | |
| 2 | Desarrollo ola P1 (código: EP-10 a EP-20) | Frontera padre/hijo, integridad, directorio, activos, portada D4, SEO, seguridad, medición, cabecera y pie ([[ADR-Hibrido]] §6) | | | | | |
| 3 | Desarrollo ola P2 (EP-30 a EP-37) | OpenAPI, boletín, dataset, saneamiento, A4 | | | | | |
| 4 | QA (EP-18: PHPUnit, tests node, axe, validador HTML, Lighthouse CI) | Requiere entorno aislado autorizado | | | | | |
| 5 | Diseño y contenido | Logo oficial (Comunicaciones), dirección de arte, copy, indicadores con fuente (EP-05), documentos del paquete NORTIC | | | | | |
| 6 | Licencias y servicios | Ver 2.1 | | | | | |
| 7 | Tiempo del dueño (punto focal, aprobaciones Nivel 3, gestión ante LMD y OGTIC) | | | | | | |
| 8 | Contingencia | Porcentaje por decidir: ____ % | | | | | |
| | **Total** | | | | | | |

### 2.1 Detalle del rubro 6, licencias y servicios

| Concepto | Costo conocido | Celda a completar | Nota |
|---|---|---|---|
| GA4 (propiedad y Consent Mode v2) | Licencia gratuita `[Seguro]` según [[Decision - Aprobacion ADR Sistema 2026-11-19]] | | Sin costo de licencia; el tiempo de configuración va en el rubro 2 |
| Fuentes web (Poppins autoalojada, SIL OFL 1.1) | Sin costo de licencia `[Seguro]` | | [[ADR-Hibrido]] §2.3 |
| Iconos (sprite SVG de Remix Icon, versión por fijar con licencia verificada; alternativa Tabler MIT) | Sin costo declarado, sujeto a verificar `LICENSE` | | Riesgo R9, `[Especulando]` |
| Hosting (srvadm01, existente) | No documentado como costo del proyecto | | No se imputa costo nuevo salvo cambio de plan |
| Object cache (Redis o Memcached) | No documentado | | Opcional; Nivel 3 si tiene costo (Q6 del ADR) |
| Proveedor de boletín (P2) | No documentado | | Candidatas sin preferencia hasta conocer presupuesto; todo costo mayor a 0 es Nivel 3 |
| Trámite de certificación en OGTIC | No documentado | | Pregunta abierta |
| Herramientas de desarrollo (PHPUnit, PHPCS, Playwright, axe, Lighthouse CI) | Sin costo de licencia `[Probable]`, no verificado | | Requieren autorización del dueño para instalarse |

## 3. Recursos y roles

Disponibilidad: ninguna está confirmada. Todas las filas quedan en "por confirmar".

| Recurso | Rol en el proyecto | Participación (ola) | Disponibilidad |
|---|---|---|---|
| Dueño | Responsable y punto focal ante LMD y OGTIC. Aprueba specs, ADR y todo Nivel 3 | P0, P1, P2 | Por confirmar (horas/semana: ____) |
| account-lead | Gobernanza de cuenta, sellos, paquete documental, memoria de cuenta, reportes ejecutivos | P0 a P2 | Por confirmar (capacidad del equipo de agentes) |
| architect | ADR, contratos, rotación de secretos, ruta A4 | P0 a P2 | Por confirmar |
| backend-dev | Integridad, directorio, SEO, seguridad, OpenAPI | P1, P2 | Por confirmar |
| frontend-dev | Plantillas, activos, accesibilidad, portada | P1, P2 | Por confirmar |
| ux-designer | Cabecera, pie, toolbar, accesibilidad AA | P1 | Por confirmar |
| qa-engineer y code-reviewer | Validación y veredicto por feature | P1, P2 | Por confirmar; depende de un entorno aislado autorizado |
| data-analyst | Indicadores, medición GA4, métricas A2 5.04.2 | P0 a P2 | Por confirmar |
| strategy-consultant y copywriter | Contenido real, retención (P2) | P0, P2 | Por confirmar |
| Comunicaciones LMD | Logo y paquete de marca, noticias, Plan de Medios Sociales y Plan de Crisis | P0 | Por confirmar. Hay solicitud abierta: [[Solicitud a Comunicaciones - Marca Institucional]] |
| Jurídica LMD | Obligatoriedad de A4 y E1, medición y Ley 172-13, política de privacidad | P0, P1 | Por confirmar |
| TIC LMD | Producción, despliegue manual, rotación de secretos, cabeceras, object cache | P1 | Por confirmar |
| Planificación y OAI LMD | Indicadores con fuente y datos abiertos (A3) | P0 | Por confirmar |
| Equipo METM | Contrato técnico del directorio (EP-03) | P1 | Por confirmar. Cuenta intrainstitucional |

Dependencias críticas de recursos: el logo oficial bloquea EP-20; Jurídica bloquea la medición (EP-04); no hay acceso al backoffice de datos.gob.do, lo que bloquea EP-33.

## 4. Costos recurrentes y riesgos de costo conocidos

### 4.1 Recurrentes (sin cifras)

- Hosting y mantenimiento de srvadm01: existente, costo no documentado para este proyecto. `[Probable]`
- Despliegue manual con checksum (el actualizador de GitHub se desactiva en producción, DS-12): costo en horas de TIC en cada versión. `[Seguro]` por diseño.
- Revisión trimestral de versiones de `sdd-lib` y `official-header` fijadas con SRI (TIC). `[Seguro]` en el ADR.
- Renovación de certificaciones NORTIC: A3 antes del 01/04/2027; costo y vigencia de las demás por confirmar con OGTIC.
- Mantenimiento de indicadores (cada cifra con fuente y fecha de corte) y de sellos con verificación manual fechada: horas de Comunicaciones o Planificación. `[Seguro]` por diseño (DS-08, DS-09).
- GA4: sin licencia, pero con horas de revisión de informes para A2 5.04.3. `[Probable]`

### 4.2 Riesgos de costo

| # | Riesgo | Certeza | Efecto en costo |
|---|---|---|---|
| RC1 | La OGTIC no permite excluir `/transparencia` de A2: aparece una fase Joomla no planificada | `[Probable]` | Alto: horas adicionales no presupuestadas (P2-6 pasaría a P1) |
| RC2 | Reescritura de plantillas por retirar Tailwind (R5) | `[Probable]` | Medio: más horas de frontend y de QA |
| RC3 | Activar el hijo en producción pierde configuración (R1) | `[Probable]` | Alto si ocurre: horas de recuperación; mitigado con migración `--dry-run` |
| RC4 | Sin entorno aislado autorizado no hay pruebas en runtime (R10) | `[Probable]` | Alto: retrabajo tras el deploy |
| RC5 | Jurídica demora la medición (R6) y A2 5.04.3 queda abierto | `[Probable]` | Medio: otra ronda de solicitud |
| RC6 | Object cache o proveedor de boletín con costo (Q6 y P2) | `[Especulando]` | Pendiente de cotizar; Nivel 3 |
| RC7 | Rotación de secretos y acta (EP-02) retrasa EP-16 | `[Probable]` | Medio: depende de TIC |
| RC8 | Plazo A3 al 01/04/2027 con acceso a datos.gob.do inexistente | `[Seguro]` ausencia de acceso | Alto: riesgo de perder la certificación activa |
| RC9 | Licencia de Remix Icon incompatible (R9) | `[Especulando]` | Bajo: cambio a Tabler Icons (MIT) |
| RC10 | Incidencia 404 `rest_no_route` y riesgos de servidor SEC-05, SEC-07 y SEC-08 abiertos | `[Seguro]` según el vault | Medio: horas de TIC fuera del alcance del tema |

## 5. Preguntas al dueño para fijar presupuesto y fechas (máx. 8)

1. ¿Existe un presupuesto aprobado, en qué moneda y de qué fuente de fondos? Si no existe, ¿quién lo aprueba y para cuándo?
2. ¿Hay contrato o carta de encargo con la LMD? ¿Cuál es la modalidad (precio fijo, horas o retainer) y quién factura a quién?
3. ¿El tiempo del dueño se imputa al presupuesto? Si sí, ¿con qué tarifa y cuántas horas por semana tiene disponibles?
4. ¿Las fechas de P0 (2026-12-31), P1 (2027-02-28) y la solicitud de A3 (2027-03-01) son compromisos con la LMD y la OGTIC o solo metas internas?
5. ¿Cuál es el porcentaje de contingencia a reservar y quién autoriza usarlo?
6. ¿Hay un tope de costo para servicios nuevos (object cache, proveedor de boletín en P2, trámite OGTIC) a partir del cual se requiere su aprobación expresa?
7. ¿Autoriza un entorno aislado con herramientas de desarrollo (PHPUnit, axe, Lighthouse CI) y el costo de horas de QA asociado?
8. ¿Qué personas de Comunicaciones, Jurídica, TIC y Planificación están asignadas, con qué horas, y hasta qué fecha deben entregar logo, planes y documentos?

## 6. Estimación de presupuesto_total_usd

`presupuesto_total_usd: 0.00` con la nota **no documentado**. No se encontró ninguna cifra de presupuesto, honorarios ni contrato del Portal Institucional en el vault: revisados [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Perfil-Cliente]], [[ADR-Hibrido]], las tres notas de `Decisiones/`, [[LMD]], `Municipalidad En Tus Manos\Cuenta\Memoria-Cuenta-LMD-Integracion-M2M.md` y [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional|Portal Institucional]].

Nota de segregación de cuentas: el único presupuesto documentado en el vault (`Municipalidad En Tus Manos\Planificacion\Backlog-y-Presupuesto.md`, `presupuesto_total_usd: 0.00` con costo de infraestructura y licencias `$0.00 USD` para METM) pertenece a otro proyecto y **no se extrapola** al Portal Institucional.

## 7. Próximo paso

Con las respuestas 1 a 8 se completa la plantilla de §2 y se actualiza `presupuesto_total_usd`. Hasta entonces, toda acción con costo o compromiso legal es Nivel 3 y requiere confirmación del dueño. Producción sigue en solo lectura.
