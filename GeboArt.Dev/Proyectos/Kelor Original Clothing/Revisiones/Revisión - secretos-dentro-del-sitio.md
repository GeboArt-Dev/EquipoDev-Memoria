---
tags: [kelor, revision]
---

# Revisión: secretos dentro del sitio (fix 1.2.1)

Proyecto: [[KOC]] · Fix: [[Fix - secretos-dentro-del-sitio|Fix - secretos-dentro-del-sitio]] · QA: [[QA - secretos-dentro-del-sitio|QA - secretos-dentro-del-sitio]]

- **Fecha**: 2026-10-29
- **Rama**: `fix/secretos-dentro-del-sitio` (backend), sin commit
- **Veredicto**: **APROBADO**, 0 bloqueantes. Condición operativa: cambiar las variables de GitHub antes del merge.
- Nota guardada por el orquestador: el code-reviewer es de solo lectura.

## Hallazgos y estado

| ID | Severidad | Hallazgo | Estado |
|---|---|---|---|
| I-1 | Importante | El workflow no comprobaba que `SECRETOS_ARCHIVO_*` llevara solo el nombre del archivo. Si se fusionaba con el valor antiguo, la regresión pasaba sin que nada avisara. | **Aplicado**: el despliegue y el rollback fallan si el valor contiene `\`, `/` o `:`. Test `DeployStaging_RechazaVariableConRuta_EnDespliegueYRollback`. Se probó con Windows PowerShell: acepta `admin-staging.config` y rechaza `..\_secretos\...`, `h:\...` y `sub/...`. |
| I-2 | Importante | El `-skip` solo se añadía si el paquete declaraba `SecretosArchivo`, así que un rollback a un paquete anterior borraba el archivo. | **Aplicado**: el `-skip` va siempre que la variable no esté vacía. Test `DeployStaging_SkipDeSecretos_NoDependeDeQueElPaqueteDeclareElParametro`. |
| S-1 | Sugerencia | La descripción de `parameters.xml` decía "fuera de wwwroot". | **Aplicado** en Admin y en Tienda. |
| S-2 | Sugerencia | Ningún test aseguraba que `deploy_production` no cambiaba, y el regex `[^}]*` era frágil. | **Aplicado**: test `DeployProduction_NoUsaElArchivoDeSecretos`, y los tests ahora buscan literales en lugar de `[^}]*`. |
| S-3 | Sugerencia | `frontend/package.json` mezcla el cambio de versión con el script `warm:images` del dueño. | Pendiente del dueño al hacer commit en el frontend; el fix no hace commit en el frontend. |
| S-4 | Sugerencia | Comprobar en el servidor que `/admin-staging.config` y `/tienda-staging.config` responden 403/404. | Pendiente del dueño: desde fuera, Cloudflare Access tapa la respuesta. |

## Comprobado por el reviewer
- **IIS no sirve el archivo:** ningún `Web.config` desbloquea `.config` (no hay handlers, `fileExtensions`, `allowUnlisted` ni `location`).
- **No se versiona:** `.gitignore:386` (`*-staging.config`) cubre los archivos, confirmado con `git check-ignore`.
- **Sin secretos:** el escáner da 0 hallazgos y el diff no contiene valores.
- **El `-skip` está bien:**
  - genera `\\admin-staging\.config$`, que coincide solo con el archivo;
  - llega intacto a msdeploy vía `Start-Process`, igual que el de `machineKey`.
- **Reglas cumplidas:** sin atribución a IA y `deploy_production` sin tocar (R-PROD).

## Tras aplicar I-1, I-2, S-1 y S-2 (orquestador)
- **Tests nuevos:** los 5 de `WorkflowSecretosTests` pasan. Sobre el workflow anterior fallan 3; los 2 que pasan (regla del regex y producción) no dependen del cambio.
- **Suite completa:** 461/461 en verde.
- **Escáner:** 0 hallazgos. Hubo un falso positivo S03 por el nombre de una constante del test, que se renombró.
