---
tags: [portal-institucional-lmd, decision, entorno]
fecha: 2026-11-21
---
# Decisión - Entorno aislado de pruebas (Q5 resuelta)

Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Plan: [[Backlog-y-Presupuesto]]

**Autorizado por el dueño (2026-11-21):** el sitio local de LMD en **Local (WP Engine)** está activo y es el entorno aislado autorizado para ejecutar el código del tema y las pruebas de integración (CA-18, CA-19 y las demás).

| Dato | Valor |
|---|---|
| Sitio | LMD (`lmd.local`), HTTP en `http://localhost:10011/` |
| Ruta de Local | `D:\LMD\Sitios Web\LMD\site\app\public` |
| Raíz real de WordPress | `D:\LMD\Sitios Web\LMD\site\app\public\app\public` (contiene wp-config.php y wp-content; Local la ve anidada) |
| Tema activo (2026-11-21) | tema padre `liga-municipal-dominicana` (la home carga sus assets); activar el hijo es parte de las pruebas |
| PHP / MySQL | 8.4.27 / 8.0.35 (Local) |
| PHP CLI (Local) | `C:\Users\geboa\AppData\Roaming\Local\lightning-services\php-8.4.27+0\bin\win64\php.exe` |
| Estado verificado | HTTP 200 en `/` y `/wp-json/` (2026-11-21) |

## Reglas de uso
- Solo este entorno local: **no** producción, **no** METM ni otros sitios Local (`metm.local`, `tipa-holistica.local`).
- Cambios de base de datos locales permitidos para pruebas (activar tema hijo, migrar opciones con `--dry-run` primero, importar contenido de prueba). Hacer copia/exportación de la BD local antes de migraciones.
- Sin credenciales en notas; sin datos personales reales.
- Lo que se valide aquí es comportamiento en WordPress local, **no** en producción: debe decirse así en QA.
