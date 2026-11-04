---
tipo: diagnostico-estrategico
proyecto: Municipalidad
etapa_respira: Revelacion
fecha: 2026-11-04
estado: diagnostico-documental
roles: [strategy-consultant, account-lead]
---
# Rendimiento de METM: prioridad institucional y criterios de aceptación

## Evidencia y alcance

Revisión documental actual de README.md:8-55, README.USO.MD:40-64, README.TECNICO.MD:103-114 y docs/specs/api-directorio-municipal.md:8-21,74-91,112-120. Consultados Perfil-Cliente.md e índice del proyecto en esta bóveda. No existe carpeta Aprendizajes en el proyecto inspeccionado. La cifra de 393 puntos es una declaración del README, no un conteo actualizado de registros. Esta revisión no midió tiempos ni verificó comportamiento en navegador.

El valor del portal es facilitar consulta y transparencia territorial: encontrar un gobierno local, consultar su ficha, autoridades y recursos, y acceder a información oficial. Ciudadanos e investigadores están identificados en README; administradores y editores en la guía de uso; LMD como consumidor M2M en la especificación. No hay evidencia aquí de embudo comercial, ventas, presupuesto de pauta ni CRM. Se conserva Amarillo por falta de evidencia en esos ejes sin atribuirles un fallo técnico.

## Prioridad propuesta

| Orden | Recorrido | Resultado que importa | Comprobación |
| --- | --- | --- | --- |
| 1 | Entrada al mapa y filtros territoriales | Encontrar la entidad sin espera excesiva | Medir carga inicial, tiempo hasta mapa utilizable y respuesta de filtros en móvil y escritorio |
| 2 | Ficha de ayuntamiento y junta | Leer identidad, autoridad y recursos sin bloqueo | Comparar una ficha de cada tipo, con secciones extensas e imágenes representativas |
| 3 | Exportación y consulta de recursos | Conservar exactitud de datos y registro del descargo | Verificar filtros, conteos, totales y descarga; no sacrificar integridad por velocidad |
| 4 | Administración editorial | Publicar cambios sin tareas manuales repetidas | Comprobar invalidación/pre-cálculo al guardar y tras importaciones autorizadas |
| 5 | Directorio M2M para LMD | Respuesta estable y datos recientes | Preservar autenticación, nulabilidad y frescura máxima de 300 segundos |

El orden es una hipótesis de prioridad basada en los recorridos documentados, no en analítica de uso. El trabajo técnico debe priorizar hallazgos medidos dentro de estos recorridos. No se propone comprar infraestructura ni un plugin de caché antes de conocer el cuello de botella.

## Criterios de aceptación para las mejoras

1. Registrar antes/después con mismas URL, datos, dispositivo, condiciones de red, sesión y estado de caché; separar caché fría/caliente. Conservar número de ejecuciones y dispersión; una captura aislada no representa p95 ni experiencia real de usuarios.
2. Cada optimización debe reducir el trabajo que pretendía eliminar (consultas duplicadas, bytes transferidos, recursos bloqueantes o tiempo de procesamiento) y no empeorar el recorrido comparable. Fijar la meta cuantitativa con la línea base del analista; no inventar porcentaje de mejora.
3. Mapa y filtros conservan entidades, combinaciones y resultados, con respuesta visible de carga/error/vacío. Ayuntamientos y juntas conservan sus diferencias y enlaces oficiales.
4. Datos financieros, totales, exportación y registro de descargo mantienen sus resultados. Cambios de carga diferida deben preservar teclado, foco y acceso al contenido.
5. Si se toca caché del directorio, conservar autenticación M2M y frescura máxima de cinco minutos, incluyendo cambios relacionados y retiro de publicación. El frontend del tema y API del directorio requieren verificaciones distintas.
6. QA confirma funciones afectadas en un WordPress real representativo. Compilar o aprobar tests aislados no certifica velocidad ni integración real. El reviewer verifica alcance y riesgos antes del cierre.

## Perspectiva de account-lead

Alcance propuesto: medición reproducible, corrección de cuellos de botella comprobados y validación de regresión del portal existente. Mantener separados cambios de infraestructura, despliegue y nueva funcionalidad. La iniciativa Programa de Apoyo a Gobiernos Locales del perfil previo no forma parte de esta optimización.

Plan Starter técnico focalizado para establecer evidencia y resolver carga evitable; no constituye cotización ni contratación. No se dispone de métricas de tráfico, presupuesto ni compromiso de SLA. El orquestador comunica autorización posterior del usuario para continuar mejoras y realizar commits al cierre; no equivale a despliegue.

No hay pregunta que bloquee el diagnóstico local. Para certificar producción se necesita identificar su entorno y disponer de observabilidad representativa; no inferir disponibilidad ni rendimiento de producción desde el checkout.

## Interacción real

Esta salida corresponde a un subagente strategy-consultant con revisión secuencial de contexto account-lead. No se lanzó un segundo subagente account-lead. Coordinación con architect para verificar la ruta de bóveda; entrega a operations-director para consolidación y a QA para criterios. Sin cambios en código, compilaciones, despliegues ni commits por este agente.
