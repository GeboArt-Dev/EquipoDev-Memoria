---
tags: [portal-institucional-lmd, spec]
fecha: 2026-11-21
estado: lista para ADR
epicas: [EP-16, EP-18 (parcial), EP-11 (parcial)]
historias: [HU-16.1, HU-16.2, HU-16.3, HU-11.5, HU-18.1, HU-18.2, HU-T8]
sprint: S3 a S8
requiere_ux: no
---
# Spec - Secretos, actualizador, pruebas y artefacto de release

Proyecto: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Índice: [[Indice de Specs P1]] · ADR de sistema: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Sistema/ADR-Hibrido|ADR-Hibrido]] (DS-11, DS-12; §2.8, §2.12, §2.14) · Decisión: [[Decision - Autonomia de Ejecucion 2026-11-19]]

## 1. Objetivo
- **Problema** `[Seguro]`: la clave de METM y el token de GitHub se leen de `wp_options`; el token se imprime en el panel de administración y se adjunta a cualquier petición hacia GitHub, aunque venga de otro plugin; la clave se envía en dos cabeceras. El artefacto incluye `tests/`, y no hay entorno aislado para pruebas en runtime.
- **Beneficiarios**: TIC (menor exposición y control de versiones), la LMD (cumple A4 6.03.f) y QA (valida en runtime sin tocar producción).

## 2. Historias de usuario, criterios y prioridad

### HU-16.1 · Secretos solo en constantes y una sola cabecera de autenticación · **Must** · S5
Como TIC, quiero que ningún secreto se lea de la base de datos, para reducir la exposición.
- **CA-09** · Dada la búsqueda de lecturas de secretos desde opciones, cuando se ejecuta, entonces hay 0 coincidencias.
- **CA-09** · Dada la opción antigua presente y sin la constante, cuando se consulta METM, entonces la petición sale sin cabecera de autenticación (caso PHPUnit 14).
- Dada una petición a METM, cuando se inspecciona, entonces lleva exactamente 1 cabecera de autenticación, la confirmada en HU-03.1.
- Dadas las constantes antiguas aceptadas temporalmente, cuando se usan, entonces Salud del sitio muestra un aviso de obsolescencia.

### HU-16.2 · Actualizador de GitHub desactivado en producción · **Must (flexible)** · S7
Como TIC, quiero que el tema no se instale solo desde GitHub, para controlar cada versión.
- Dado el actualizador desactivado por constante, cuando WordPress busca actualizaciones, entonces se hacen 0 peticiones al repositorio.
- Dado el panel de administración, cuando se inspecciona, entonces hay 0 campos que impriman el token; solo se indica "Configurado por constante: sí/no".
- Dada una petición de otro plugin hacia GitHub, cuando se inspecciona, entonces no lleva el token del tema.

### HU-16.3 · Entradas saneadas y recomendación de cabeceras · **Should** · S8
Como TIC, quiero entradas saneadas y una recomendación de cabeceras de servidor, para cerrar los hallazgos del ADR §2.12.
- Dados los formularios de organigrama y de carta reporte, cuando se revisan, entonces cada lectura de datos enviados pasa por `wp_unslash` antes de sanearse.
- Dada la recomendación, cuando se entrega a TIC, entonces lista CSP en modo solo informe, HSTS, nosniff, Referrer-Policy y Permissions-Policy.

### HU-11.5 · Artefacto sin código de pruebas · **Must (flexible)** · S7
Como TIC, quiero un artefacto de producción sin código de pruebas, para cumplir A4 6.03.f.
- **CA-20** · Dado el zip de la versión, cuando se lista su contenido, entonces hay 0 rutas `tests/` y 0 fixtures.

### HU-18.1 · Entorno aislado y base de pruebas PHP · **Must** · S3
Como qa-engineer, quiero un entorno aislado autorizado, para validar en runtime sin tocar producción.
- **CA-19** · Dada la autorización escrita del dueño (Q5), cuando se monta el entorno, entonces la suite PHP ejecuta al menos 1 caso en verde con METM simulado, y `php -l` da 0 errores en todo PHP modificado.
- Sin autorización, cuando se cierra S3, entonces R10 queda registrado en el vault y el plan sigue con `php -l` y las pruebas de node, sin afirmar validación en runtime.

### HU-18.2 · Pruebas de node reubicadas · **Must (flexible)** · S8
Como qa-engineer, quiero las pruebas de node en una sola carpeta, para ejecutarlas de forma uniforme.
- Dados los 3 scripts de node, cuando se ejecutan desde `tests/js/`, entonces terminan con código de salida 0.

### HU-T8 · Empaquetado del release P1 · **Must** · S7
Como TIC, quiero un zip verificable con su guía, para desplegar con control.
- Dado el tag de la versión, cuando se genera el zip, entonces se publica su SHA-256, la guía de despliegue incluye vuelta atrás (reactivar el padre) y purga de caché, y la versión SemVer coincide en el README y en `style.css`.

## 3. Fuera de alcance
- **Ejecutar** la rotación de secretos y borrar las opciones antiguas (HU-16.4, Nivel 3, dueño + TIC + METM).
- Desactivar el actualizador en producción y desplegar (HU-T9, Nivel 3).
- Actualizador endurecido (HU-35.4, Won't) y retiro del módulo.
- Configurar cabeceras en el servidor (lo hace TIC).
- Instalar dependencias de desarrollo fuera de un entorno aislado autorizado.
- Pruebas de accesibilidad de extremo a extremo (HU-18.3, en [[Spec - cabecera-pie-migas-y-herramientas]]) y de rendimiento (HU-18.4, en [[Spec - activos-base-y-portada-d4]]).

## 4. Dependencias
- HU-02.1 (plan de rotación) y HU-03.1 (cabecera de METM confirmada).
- Autorización del dueño para el entorno aislado (Q5).
- [[Spec - frontera-padre-hijo-y-opciones-del-tema]] (estructura del padre).

## 5. Riesgos
| # | Riesgo | Certeza · Impacto | Mitigación |
|---|---|---|---|
| R7 | La rotación rompe METM en producción | `[Probable]` · Alto | Prueba en staging y ventana coordinada (HU-16.4) |
| R10 | No hay entorno aislado autorizado | `[Probable]` · Alto | `php -l` y pruebas de node; CA-18 y CA-19 declarados como no verificados |
| RS-11 | Las constantes no están definidas en producción al desplegar | `[Probable]` · Alto | Inventario HU-01.1 (sí/no, sin valores); Salud del sitio lo reporta |

## 6. Interfaz
**No requiere UX.** Solo cambia un texto informativo del panel de administración del actualizador.

## 7. Métrica de éxito
- CA-09, CA-19 y CA-20 en verde: 3 de 3 (CA-19 solo con entorno aislado).
- 0 secretos en `wp_options`, en el código y en los documentos del vault.
- 1 cabecera de autenticación por petición a METM.
- SHA-256 publicado para el 100 % de los zips de release.

## 8. Preguntas abiertas
1. Q5: ¿autoriza el dueño el entorno aislado con dependencias de desarrollo antes del 2026-12-18?
2. ¿Se conservará el actualizador en el código (opción A) o se retira (opción C) en P2?

Spec lista para aprobación del dueño.
