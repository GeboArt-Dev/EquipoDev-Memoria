---
tags: [smart-logic-solutions, qa]
---
# QA - Invitaciones empresa y mensajero (v2.4.3, devfix)
Proyecto: [[Proyectos/Smart Logic Solutions/Inicio]] · Fix: [[Fixes/Fix - Invitaciones empresa y mensajero]]

## Ejecución
- MSBuild Debug: compila sin errores.
- Suite C# (script de dev = pasos del CI `backend-iis-deploy.yml`: mismas referencias y csc Roslyn): 95 APROBADOS, 0 FALLIDOS (incluye Invitacion 001-004).
- Suite JS (`node --test` Etiquetas+Notas+Liquidacion, igual que CI): 106 pass, 0 fail.

## Verificación
| Criterio | Test asociado | Resultado |
|---|---|---|
| (a) Solo Correo/Clave => config válida (smtp.gmail.com, 587, SSL, remitente=Correo); empresa (EmpresasController l.41) y mensajero (DeliveryController l.95/169 vía Delivery_Invitar) llaman a `Correo_Invitacion.Enviar` | Test_Invitacion_001 + traza estática | OK |
| (b) SLS_SMTP_* tienen prioridad | Test_Invitacion_002 | OK |
| (c) Sin credenciales/placeholders => EsValida=false, mensaje con ambas opciones; ambos controladores devuelven el mensaje sin romper la creación (empresa: resultado=false con "se guardó"; mensajero: resultado=true, correoEnviado=false + enlace) | Test_Invitacion_003 + traza | OK |
| Claves Correo/Clave en template de secretos | Test_Invitacion_004 | OK |
| (d) Tests fallarían con la lógica anterior | Razonado: `ResolverConfig`/`MensajeNoConfigurado` no existen (no compila); la lógica vieja exigía SLS_SMTP_HOST => 001 daría inválida | OK |
| (e) Notas coherentes con VERSION 2.4.2; nota 2.4.3 > versión actual no se considera vigente | notas-version.test.js "2.4.3" (notaVigente("2.4.2")=2.4.1) y 2.4.1 ajustado | OK |
| (f) CI compila los tests nuevos | Mismas referencias que el workflow; usa solo System.Configuration/Web ya referenciadas | OK |

## Casos borde (análisis de código; sin tests automáticos)
- Solo SLS_SMTP_HOST + Correo/Clave: usuario/clave salen de Correo/Clave, host del override. Válido (comportamiento correcto).
- Solo SLS_SMTP_USUARIO sin SLS_SMTP_CLAVE (o viceversa): mezcla SLS_SMTP_USUARIO con la `Clave` general; credenciales inconsistentes, fallaría en autenticación SMTP, no en "no configurado". Severidad baja.
- Puerto no numérico => 587. OK.
- SSL="false" (insensible a mayúsculas) => false; cualquier otro valor ("0", "no") => true. Aceptable.
- Placeholders PEGAR_AQUI*/CONFIGURAR_* tratados como vacío. OK.

## Bugs / observaciones
1. (Trivial, cosmético) Comentario de cabecera en `Correo_Invitacion.cs` dice `_secretsppSettings.secrets.config` (falta `\a`).
2. (Baja) Mezcla parcial SLS_SMTP_USUARIO/CLAVE descrita arriba; sin test. No bloqueante.
3. (Baja) Sin test de los casos borde de puerto/SSL.

## Veredicto: **APROBADO**
