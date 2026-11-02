---
tags: [kelor, qa]
---

# QA - Fix secretos dentro del sitio (1.2.1)

Proyecto: [[KOC]] · Fix: [[Fix - secretos-dentro-del-sitio|Fix - secretos-dentro-del-sitio]] · ADR (DA-11): [[ADR 014 - externalizar-secretos-backend|ADR 014]] · Guía: [[Guía - secretos backend|Guía - secretos backend]]

- **Fecha**: 2026-10-29
- **Rama**: `fix/secretos-dentro-del-sitio` (backend, sin commit)
- **Alcance**: workflow `backend-iis-deploy.yml`, test de regresión y READMEs. No se leyeron archivos con credenciales ni se imprimieron valores.

## Tabla de verificación

| Criterio | Test / evidencia | Resultado |
|---|---|---|
| 1. `-skip` en despliegue y rollback de `deploy_staging`, solo dentro de `if ($declaraSecretos)` | `WorkflowSecretosTests.DeployStaging_ProtegeArchivoDeSecretos_EnDespliegueYRollback` (2 ocurrencias) y `..._SoloCuandoElPaqueteDeclaraElParametro` (2 bloques `if`); `git diff`: solo 2 hunks (líneas 340 y 416), `deploy_production` (desde línea 451) sin cambios | OK |
| 2. La expresión protege solo el archivo de secretos | Expresión literal ejecutada con Windows PowerShell (`expr.ps1` en scratchpad; `\` verificado con `od -c`). Resultado: `absolutePath=\admin-staging\.config$`; coincide con `...\adminbackendtest\admin-staging.config`; NO coincide con `Web.config`, `machineKey.secrets.config`, `xadmin-staging.config`, `admin-staging.config.bak` ni `adminXstaging.config` | OK |
| 3. Test falla sin el cambio y pasa con él; suite verde | Con el workflow de HEAD: 2/2 fallan (esperado 2, obtenido 0). Workflow restaurado (SHA-256 idéntico `f1075a79...6f80`, mismo diff). Con el cambio: 458/458 en verde | OK |
| 4. Escáner sin hallazgos | `escanear-secretos.ps1 -Modo arbol`: 0 hallazgos | OK |
| 5. Documentación coherente | README.USO.md (variables con solo el nombre, Upload frente a Copy), README.TECNICO.md (limitación del smoke test con Cloudflare Access), README.md backend y README raíz (1.2.1), `frontend/package.json` 1.2.1, Guía §4 y §5 (Upload, nombre solo, login manual, T-01 = NO) | OK (con observaciones menores) |

## Bugs encontrados

Ninguno bloqueante ni funcional.

| ID | Severidad | Ubicación | Hallazgo |
|---|---|---|---|
| O-1 | Baja | `README.USO.md:64-65` | La limitación del smoke test (Cloudflare Access) y la comprobación manual del login tras cada despliegue solo están en `README.TECNICO.md:17` y en la Guía §4; el README de uso (el que lee quien despliega) no las menciona. |
| O-2 | Baja | Guía §4 (vault) | Numeración duplicada ("3." dos veces) y el párrafo final solo cita `-setParam`, sin mencionar el `-skip` añadido. |
| O-3 | Baja | `WorkflowSecretosTests.cs` | No hay test que fije que `deploy_production` queda sin `-skip` (verificado solo por `git diff`). Además el regex `[^}]*` depende de que el bloque `if` no contenga `}` internas. |
| O-4 | Informativa | `README.md` raíz, línea 5 | El texto histórico de 1.2.0 sigue diciendo "fuera de wwwroot"; la entrada 1.2.1 lo corrige. Coherente como historial. |

## Limitación conocida (no es defecto del fix)
El smoke test de staging sigue sin detectar que la app no lea sus secretos (Cloudflare Access da 401/403 y se trata como OK). Pendiente: service token de Cloudflare. Hasta entonces, verificar el login de Admin a mano tras cada despliegue. El comportamiento en site4now con el archivo dentro del sitio fue comprobado por el dueño de forma manual (login OK), no por QA.

## Veredicto final

**APROBADO**
