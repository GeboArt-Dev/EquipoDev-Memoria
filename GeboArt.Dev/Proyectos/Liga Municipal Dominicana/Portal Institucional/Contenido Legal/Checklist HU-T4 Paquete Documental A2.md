---
tags: [portal-institucional-lmd, legal, borrador]
tipo: checklist
fecha: 2026-11-19
autor: copywriter
estado: borrador para revisión de Jurídica
---
# Checklist HU-T4: paquete documental de NORTIC A2:2023

> **BORRADOR — requiere revisión de Jurídica LMD.** Estado al 2026-11-19. Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Fuente: [[Brechas - A2 2023 y B2 2017]] (G1 a G6, P2, C13, C14, S11, S12)

Diagnóstico: de los documentos que la norma exige, **0 están aprobados y firmados**; 7 tienen borrador o esqueleto en esta carpeta, 4 siguen pendientes de redacción y 4 dependen de la institución. `[Seguro]` (matriz de brechas: G1 a G6 en "No verificable", sin rastro en el vault).

**Leyenda de estado:** Borrador listo (redactado, falta revisión y firma) · Esqueleto (estructura, faltan datos) · Pendiente (no existe borrador) · Institucional (lo produce la LMD, no el equipo del portal).

| # | Documento exigido | Numeral | Estado | Borrador | Quién completa y firma | Evidencia para la auditoría | Siguiente paso |
|---|---|---|---|---|---|---|---|
| 1 | Política de Gestión de Portales Web | A2 1.06.a-b | Esqueleto | [[Politica de Gestion de Portales Web]] | MAE, máxima autoridad TIC y Planificación | Documento firmado y publicado | Confirmar responsables y firmar |
| 2 | Resolución de conformación del CIGETIC (Comunicaciones, OAI, Jurídica, TIC, Planificación; coordinador y secretario) | A2 5.03.a-i | Institucional | — | MAE | Resolución firmada | Pedir a la LMD si existe; si no, redactarla (no hay borrador) |
| 3 | Política de accesibilidad con nivel de conformidad (AA propuesto) | B2 1.04.a-e | Esqueleto | [[Declaracion de Accesibilidad]] (declaración pública; la política interna completa falta) | CIGETIC / TIC | Política interna firmada + declaración publicada | Redactar política interna (preámbulo, alcance, objetivos, seguimiento, cláusulas a contratistas) |
| 4 | Política de contraseñas y privilegios con MFA | A2 5.05.o | Esqueleto | [[Politica de Contrasenas y MFA]] | TIC y seguridad | Documento firmado + actas de lectura | Confirmar controles reales; rotar secretos; firmar |
| 5 | Métricas de usabilidad: pruebas moderadas, SUS de 70 % o más, éxito de 80 % o más, al menos una vez al año | A2 5.04.1 | Pendiente | — | Planificación / UX | Informe de pruebas | Planificar prueba (tareas K13 de la [[Matriz de Eventos de Medicion]]) |
| 6 | Métricas de rendimiento (tiempo al título, inicio de renderizado, TTI, DNS, tasa de error, rebote) | A2 5.04.2 | Pendiente | — | TIC | Informes periódicos | Montar medición (Lighthouse en entorno aislado, monitor, GA4) |
| 7 | Herramienta estadística e informes al CIGETIC (visitantes, rebote, fuentes de tráfico, rutas de clic) | A2 5.04.3 | Esqueleto | [[Matriz de Eventos de Medicion]] | Planificación / TIC | Informe mensual o según CIGETIC | Aprobar GA4 con Consent Mode v2; activar tras banner |
| 8 | Política de privacidad (métodos de rastreo y cookies) | A2 4.02.g | Borrador listo | [[Politica de Privacidad]] y [[Politica de Cookies y Banner]] | Jurídica | Página publicada y enlazada en el pie | Revisión de Jurídica; auditar cookies reales |
| 9 | Términos de uso | A2 3.02.f y 4.02.f | Borrador listo | [[Terminos de Uso]] | Jurídica | Página publicada y enlazada en el pie | Revisión de Jurídica |
| 10 | Preguntas frecuentes | A2 4.02.h | Pendiente | — | Comunicaciones / OAI | Página publicada y enlazada en el pie | Redactar con base en consultas reales |
| 11 | Informe anual de pruebas de vulnerabilidad del proveedor | A2 5.05.m | Institucional | — | TIC / proveedor | Informe anual | Solicitar al proveedor de alojamiento |
| 12 | Respaldos automáticos, remotos y cifrados (procedimiento y evidencia) | A2 5.05.k-l | Institucional | — | TIC | Procedimiento y registros de respaldo | Confirmar con TIC y documentar |
| 13 | Resolución de transparencia vigente de DIGEIG y mapa de secciones de `/transparencia` | A2 4.03.a-c | Institucional (fuera de este repositorio) | — | OAI | Confirmación de resolución vigente | Confirmar con DIGEIG qué resolución aplica |
| 14 | Textos institucionales: misión, visión, valores, historia, organigrama descargable, dependencias, marco legal | A2 4.02.a | Esqueleto | [[Datos Institucionales Oficiales]] (misión, visión, valores y reseña disponibles; faltan historia, organigrama, dependencias y marco legal) | Comunicaciones | Páginas publicadas | Pedir los faltantes |
| 15 | Datos de contacto: apartado postal, fax, mapa, línea de atención | A2 4.02.e | Pendiente | — | Comunicaciones | Página Contacto | Confirmar si existen apartado postal, fax y línea de atención |

## Resumen

| Estado | Cantidad |
|---|---|
| Borrador listo | 2 (ítem 8 y 9) |
| Esqueleto | 5 (ítems 1, 3, 4, 7, 14) |
| Pendiente | 4 (ítems 5, 6, 10, 15) |
| Institucional | 4 (ítems 2, 11, 12, 13) |
| Aprobado y firmado | 0 |

## Notas
1. Ningún documento se publica ni se declara vigente hasta tener revisión de Jurídica y firma de la autoridad correspondiente.
2. Los borradores no afirman controles de seguridad ni conformidad de accesibilidad que no estén verificados.
3. La verificación del estado de A2, E1 y A3 en OGTIC es manual y la controla solo OGTIC; no se afirma ninguna vigencia aquí.
4. Los enlaces del pie (Términos de uso, Política de privacidad, Preguntas frecuentes) necesitan URL reales; hoy el valor por defecto es `#` (D12 de la matriz).
