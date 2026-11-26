---
tags: [portal-institucional-lmd, pendientes]
---
# Pendientes: Portal Institucional LMD

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]]

- [x] ✅ **Compuerta Nivel 3 [BLK-RESPIRA-PortalInstitucionalLMD-20261119]** (2026-11-19) | Etapa: **PLANIFICACIÓN** | Cuenta: **Portal Institucional LMD**

## Condiciones para pasar a Production (Nivel 3; ninguna ejecutada; origen: Review S5, 2026-11-22)
- [ ] H-1: cerrar que el tema padre ya no lea `theme_mods` legados (ADR 005/003) antes de HU-T9.
- [ ] TIC: definir en wp-config.php de lmd.gob.do la constante del token de METM (decisión: solo constante) y confirmar que el directorio responde 200 con ella antes de borrar `lmd_directory_api_key`.
- [x] Esquema de autenticación METM confirmado por el dueño: `Authorization: Bearer` (2026-11-22; ver [[Decision - Token METM y Actualizador 2026-11-22]]).
- [ ] TIC: rotar el token de GitHub y borrar `LMD_github_token` y `lmd_directory_api_key` de la BD de producción; definir la constante `LMD_THEME_GITHUB_TOKEN` solo si se activa el actualizador.
- [x] Despliegue decidido: zip del release con SHA-256 y actualizador automático desde releases (a completar; activación en producción = Nivel 3).
