---
tags: [portal-institucional-lmd, decision, seguridad]
fecha: 2026-11-22
---
# Decisión - Token de METM, esquema de autenticación y actualizador del tema

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Origen: [[Review - Sprint 4 ADR 001]] (condiciones para Production) · Pendientes: [[GeboArt.Dev/Proyectos/Smart Logic Solutions/Pendientes]]

Respuestas del dueño (2026-11-22) a las condiciones operativas de Production:

1. **Inventario del token de METM:** el dueño delega la decisión al equipo. Decisión: el cliente LMD lee el token **solo de una constante en `wp-config.php`** (nombre vigente en el tema: `METM_API_DIRECTORIO_TOKEN`) a través de `lmd_get_secret()`; nunca de la base de datos ni de opciones. En producción, TIC define la constante en `wp-config.php` de lmd.gob.do (Nivel 3) y borra `lmd_directory_api_key`.
2. **Esquema de autenticación hacia METM:** **`Authorization: Bearer <token>`**, según la documentación del servicio M2M de METM (namespace `municipalidades/v1`, solo lectura; endpoints `/provincias`, `/entidades`, `/entidades/{id}`). No se necesita `LMD_METM_AUTH_SCHEME`. METM solo guarda el hash SHA-256 del token; el valor en claro nunca se versiona ni se anota.
3. **Token de GitHub:** sirve para el **actualizador automático del tema desde los releases publicados en el repositorio** (API de GitHub), no para el directorio.
4. **Actualizador automático: SÍ se quiere.** Decisión del dueño: replicar y adaptar la lógica que ya funciona en METM (`municipalidad/inc/theme-github-updater.php`) en el tema de LMD. Esto **sustituye** la decisión previa de dejarlo como "Won't"/apagado indefinido: el actualizador de LMD (reescrito en 8b96dcb: apagado por defecto, token solo por constante, sin imprimirlo, solo a api.github.com) se mantiene como base segura y se le completa la función de actualizar desde releases. Condiciones: token como constante (no en BD), hash/SHA-256 del zip del release verificado antes de instalar, solo releases de la rama estable (no prereleases), sin autoactualizar a versiones mayores sin aviso, rechazo de `..`/`%2e`, pérdida de cabecera Authorization en redirecciones a otro host, y **activación en producción = Nivel 3** (la decide el dueño/TIC).
5. **Despliegue:** el artefacto es el **zip del release con SHA-256** (ADR 004, release P1 = 2.0.0), publicado en el repositorio; el actualizador lo consume.

## Efecto en el plan
- HU-16.2 (actualizador endurecido) pasa de "Won't" a **Should/Must** y se adelanta a lo que alcance S6-S7.
- Pendientes de Production: cerrados los puntos 2 y 5 de decisión; quedan las acciones de TIC (definir constantes y rotar/borrar secretos).
