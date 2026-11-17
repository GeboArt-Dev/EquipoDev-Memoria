---
tipo: revision-codigo
proyecto: CheckIn
etapa_respira: Implementacion
fecha: 2026-11-17
certeza_epistemica: "[Seguro]"
tags: [checkin, code-review, devfix, seguridad, prisma, auth]
---

# Informe de Revisión de Código (Code Review) — Devfix Login User (`column existe does not exist`)

- **Iniciativa / Incidencia**: Remediación `PrismaClientKnownRequestError: The column existe does not exist in the current database` en `loginAdmin` (`src/app/login/actions.ts:23:16`)
- **Fecha**: 2026-11-17
- **Revisor**: `code-reviewer` (Equipo CheckIn)
- **Referencia ADR**: [[GeboArt.Dev/Proyectos/CheckIn/ADR/ADR 020 - Etapa 3A Novedades de Terminacion, Contratos Versionados y Desactivacion de Sucursales|ADR 020 §5.14 y §9]]
- **Referencia QA**: [[GeboArt.Dev/Proyectos/CheckIn/QA/QA - devfix-login-user-column-existe|Certificación QA - devfix-login-user-column-existe]]
- **Estado**: **APROBADO — LISTO PARA MERGE**

---

## 1. Veredicto Ejecutivo
[Seguro] Se aprueba sin reservas la remediación del devfix de autenticación tras auditar exhaustivamente la integridad del esquema Prisma, el despliegue de migraciones aditivas, el blindaje de seguridad anti-timing/anti-enumeración y la no-regresión de la suite global (161 archivos vitest y 2,390 tests en verde).

Veredicto Final: **LISTO PARA MERGE**

---

## 2. Verificación de Criterios de Aceptación (Definition of Done)

| Criterio de Control | Estado | Evidencia Observada |
|---|---|---|
| **Ejecución Test de Regresión Específico** | [VERDE] Cumple | `tests/qa-devfix-login-user.test.ts` (3 tests pasados en 98ms). Cubre `db.user.findUnique`, acción `loginAdmin` y verificación DDL en `information_schema`. |
| **Suite Global de Pruebas (`npm test`)** | [VERDE] Cumple | 161 archivos pasados, 2,390 tests unitarios/integración en verde, 0 fallos; `test:flight` 2/2 archivos pasados (5 tests). |
| **Apego a Contratos ADR 020 (§5.14 / §9)** | [VERDE] Cumple | Columnas aditivas `hrGrantedAt`, `hrRevokedAt` y `hrGrantNote` en tabla `User` migradas vía `20261113000000_e3a_columns` conforme al contrato. |
| **Integridad y Sincronización Prisma** | [VERDE] Cumple | `npx prisma migrate status` reporta: *17 migrations found in prisma/migrations. Database schema is up to date!* |
| **Seguridad de Autenticación (OWASP)** | [VERDE] Cumple | `loginAdmin` (`src/app/login/actions.ts`) mantiene comparación temporal constante mediante hash dummy (`DUMMY_HASH`), mitigando timing attacks y enumeración de usuarios. |
| **Manejo de Errores y Aislamiento** | [VERDE] Cumple | Errores de credenciales devuelven mensaje genérico sin filtrar detalles de esquema, trazas de Prisma o excepciones P2022 al cliente. |

---

## 3. Análisis de Causa Raíz (RCA) y Validación de Parche

- **Síntoma**: `PrismaClientKnownRequestError: The column existe does not exist in the current database` en `loginAdmin` (`src/app/login/actions.ts:23:16`).
- **Mecanismo del Fallo**: El motor Rust de Prisma Client generó una consulta SQL seleccionando todos los campos del modelo `User`, incluyendo las columnas añadidas en ADR 020 (`hrGrantedAt`, `hrRevokedAt`, `hrGrantNote`). Al ejecutarse en una base de datos local desactualizada, PostgreSQL retornó el error en español: `no existe la columna «hrGrantedAt»`. La expresión regular interna de Prisma (diseñada para mensajes en inglés `column "..." does not exist`) capturó erróneamente la palabra `existe` como el nombre de la columna faltante.
- **Remediación**:
  1. Ejecución de `npx prisma migrate deploy`, aplicando la migración aditiva `20261113000000_e3a_columns` y garantizando paridad física con `schema.prisma`.
  2. Adición del test de regresión automatizado `tests/qa-devfix-login-user.test.ts` para prevenir regresiones por desincronización de esquema en el pipeline CI/CD.

---

## 4. Registro de Hallazgos Bloqueantes
0 hallazgos bloqueantes detectados.

---

## 5. Observaciones No Bloqueantes y Mantenibilidad
- El test de regresión `tests/qa-devfix-login-user.test.ts` consulta adecuadamente `information_schema.columns` para auditar la existencia real en PostgreSQL de las columnas de concesión de RRHH, asegurando una barrera a nivel DDL contra desincronizaciones inadvertidas en entornos locales o CI.

---

## 6. Veredicto Final
**LISTO PARA MERGE**
