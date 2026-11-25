---
tags: [metm, fix, backend]
fecha: 2026-11-19
estado: implementado-pendiente-qa
---
# Fix - PARTICIPA asociación al contexto

Proyecto: [[Municipalidad En Tus Manos]]

## RCA
El bloque compartido imprimía Ninja Forms 3/4 sin transportar el post de origen. El envío AJAX no conserva el contexto de la plantilla y no existía ningún filtro del tema para asociarlo. Se verificó el contrato en HTML vivo de metm.local (Villa Elisa, HTTP 200) y código instalado de Ninja Forms.

## Contrato observado y corrección
- Form 4, key participa_recibe_informacion: toda_la_plataforma es genérico; gobierno_local y programa_de_infraestructura_peatonal requieren contexto. Combinarlos con toda_la_plataforma conserva la asociación local.
- Form 3, key participa_expresa_ideas: temas Sugerencias, Proyecto en tu Comunidad, Quejas, Denuncia. Al no existir una opción explícitamente genérica, los cuatro conservan el origen. Esta es una decisión interpretativa documentada.
- block_participa.php incluye post ID y firma wp_hash por contexto en atributos escapados y añade el objeto al model.extra de Ninja Forms antes de serializar. Usa modal activo o único; no escoge arbitrariamente entre contextos ambiguos.
- inc/participa-context.php resuelve el formulario y claves desde la definición guardada, sin confiar en keys enviadas por el navegador. Valida firma, post existente/público/sin contraseña. Contexto inválido produce errores de campo y Ninja Forms aborta antes de acciones.
- Firma determinista, válida para HTML cacheado sin nonce que expire. Es integridad del contexto público, no autenticación de una persona.
- Limpia firma y metadatos de contexto aportados por cliente, genera metm_context_post_id, metm_context_post_type, metm_context_post_title y metm_context_post_url desde WordPress. NF_Actions_Save::process guarda extra en metadatos de la submission (contrato inspeccionado). Formularios ajenos permanecen intactos.

## Evidencia de pruebas
- tests/test-participa-context.php: ROJO antes del parche por handler inexistente (exit 1); VERDE después. Cubre ayuntamiento/junta/post, local/infraestructura, genérico/misto, cuatro temas, clave falsificada, ID alterado, post privado/inexistente y contexto ausente, checkbox 1/on.
- tests/test-participa-transport.cjs: VERDE; prueba transporte model.extra, elección modal activo, formulario único y omisión de otros/ambiguos sin ejecutar envío.
- PHP lint del handler y plantilla: sin errores.
- Contrato live corroborado con GET, sin envíos, correos ni escrituras a base de datos. Persistencia real end-to-end y entrega de correo no verificadas; QA/reviewer aún pendientes al momento de este handoff.

## Archivos del parche backend
inc/participa-context.php; functions.php (include); parts/shared/block_participa.php (atributos y transporte); tests/test-participa-context.php; tests/test-participa-transport.cjs.

Se preservaron cambios anteriores de Gemini. Sin commit ni despliegue. Handoff a frontend-dev y orquestador para QA y revisión final.