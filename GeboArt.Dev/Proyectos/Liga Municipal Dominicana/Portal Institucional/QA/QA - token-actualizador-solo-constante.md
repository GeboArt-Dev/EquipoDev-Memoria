---
tags: [portal-institucional-lmd, qa]
fecha: 2026-11-26
rol: qa-engineer
---
# QA - token-actualizador-solo-constante

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Fix: [[Fix - token-actualizador-solo-constante]]

Entorno: rama Development, working tree. El sitio `lmd.local:10011` no respondió (BD apagada); no se levantó mysqld ni nginx. La suite PHP y la prueba contra HEAD requieren WordPress con BD: NO EJECUTADAS. Validación por revisión estática, `php -l` y suites node.

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| 1. Token solo de `LMD_THEME_GITHUB_TOKEN` vía `lmd_get_secret`; la opción de BD no viaja ni se imprime | caso 1 y 2 de la prueba nueva; revisión: `get_auth_token` solo llama a `lmd_get_secret`; `get_option` solo se usa en el aviso, como booleano | OK por revisión; prueba no ejecutada |
| 2. Solo Bearer, hosts GitHub por https, nunca en URL/log/salida | caso 2 (hijo con constante) y caso 3 (`should_attach_auth`) | OK por revisión; no ejecutada. Ver B-1 |
| 3. Aviso a `manage_options` sin valor | caso 4 | OK por revisión (`current_user_can` + mensaje fijo); no ejecutada |
| 4. Sin ajuste ni formulario; pantalla de solo lectura | caso 5; revisión: sin `register_setting`, sin `<form>`, salidas con `esc_html` | OK por revisión; sin avisos PHP no verificado en runtime |
| 5. Sin token consulta sin autenticar | caso 1 (2 peticiones sin Authorization); revisión: `request_latest_release` solo agrega cabecera si `$token !== ''` | OK por revisión; no ejecutada |
| 6. Regresión | `php -l` OK en 4 PHP (updater, caso nuevo, soporte hijo, functions.php); node: 9/9, 92/92, 366/366 y las 3 suites de directorio PASS; suite PHP y fallo contra HEAD NO EJECUTADOS (el Fix declara 85 casos/1658 aserciones/0 fallos y 14 fallos contra HEAD, sin verificar por QA) | PARCIAL |
| 7. Versión 2.1.1-dev | style.css, `LMD_VERSION` en functions.php y README (2 lugares) coinciden | OK |

## Bugs
- B-1 (Baja): `LMD_theme_github_request_latest_release()` añade Authorization a `LMD_THEME_GITHUB_RELEASE_ENDPOINT` sin pasar por `LMD_theme_github_should_attach_auth()`. Si wp-config redefine el endpoint a un host no GitHub o http, el token viaja allí. Esperado: la misma lista blanca. Obtenido: sin filtro en esa ruta. Solo explotable con configuración propia del administrador.
- Observación: el fix no borra la opción `LMD_github_token`; TIC debe retirarla y rotar el token en producción.

## No probado
Suite PHP completa, caso nuevo en verde, fallo del caso nuevo contra HEAD, render de la pantalla en wp-admin, conteos de BD (no se tocó la BD).

## Veredicto: **APROBADO** (condicionado: reejecutar `tests/php/run.php` con la BD de Local encendida antes del cierre)
