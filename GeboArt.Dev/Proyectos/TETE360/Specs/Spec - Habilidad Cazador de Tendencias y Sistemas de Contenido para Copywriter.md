---
tags: [tete360, spec]
proyecto: TETE360
tipo: spec
fecha: 2026-10-29
estado: aprobado
aprobado_por: CEO
fecha_aprobacion: 2026-10-29
decisiones_ceo:
  formato_implementacion: "Opción 2: Skill modular reutilizable /trend-hunter accesible para copywriter y el equipo"
  gatillado_busqueda: "De forma automática en cada lote de guiones/producción de contenido"
  persistencia_benchmarking: "En la carpeta privada del cliente en Obsidian: Cuentas/<cliente>/Benchmarking.md"
autor: product-owner
origen: solicitud-ceo
version: 1.0.0
---

# Spec - Habilidad Cazador de Tendencias y Sistemas de Contenido para Copywriter

Proyecto: [[TETE360]]

## 1. Diagnóstico de Negocio y Calibración Epistémica

El agente `copywriter` actual opera bajo un esquema estático de redacción de respuesta directa limitado a la memoria histórica interna y carece de capacidades autónomas de búsqueda en tiempo real, detección de tendencias algorítmicas, benchmarking de competidores y frameworks modulares de producción en masa.

- `[Seguro]` El agente `copywriter` actual (`agents/copywriter.md`) no tiene la herramienta `search_web` en su manifiesto de herramientas, lo que le impide inspeccionar en vivo plataformas publicitarias, bibliotecas de anuncios (Meta Ad Library, TikTok Creative Center) y cambios en los motores de distribución algorítmica.
- `[Seguro]` Incorporar tendencias virales y audios en boga sin un filtro estricto de seguridad de marca (*Brand Safety*) vulnera directamente las directrices de cuentas prémium (como se observa en `Cuentas/My-Tete-Shop/perfil-marca.md`, que prohíbe expresamente el uso de "lenguaje promocional agresivo o modismos pasajeros").
- `[Probable]` Implementar sistemas modulares de creación (como la Matriz Multidimensional de Ganchos x Objeciones x Formatos y Lotes de Guiones Modulares) multiplicará por al menos 3x la velocidad de producción de creativos y elevará la tasa de éxito en pruebas A/B en las etapas de Estructura e Implementación de la metodología RESPIRA®.
- `[Especulando]` Los algoritmos de recomendación orgánica de TikTok e Instagram Reels priorizan factores de retención (Watch Time y Completion Rate) y distribución privada (Saves y Shares por DM) por encima de los likes tradicionales, por lo que estandarizar estructuras de guion orientadas a estos factores generará una reducción estimada del 20% al 35% en el costo por reproducción completa (CPCV).

---

## 2. Objetivo

Proveer al rol de redacción publicitaria y creación de contenido (`copywriter`) de capacidades avanzadas de detección de tendencias culturales/virales en tiempo real, adaptación técnica a las actualizaciones algorítmicas de las principales plataformas (TikTok, Reels, Shorts, LinkedIn), benchmarking sistemático de competidores y frameworks metodológicos de escalado de contenido (lotes de guiones y matrices de ganchos), garantizando un filtro infranqueable de salvaguarda de marca (*Brand Safety*) alineado con la memoria de cuenta de Obsidian.

---

## 3. Historias de Usuario

### HU1: Cazador de Tendencias (Trend Hunter) y Curaduría de Relevancia
Como **Copywriter / Creador de Contenido**,
quiero **detectar patrones narrativos emergentes, dinámicas virales, conceptos en alza y formatos culturales vigentes en redes sociales**,
para **incorporar relevancia y actualidad a los ángulos de comunicación sin desvirtuar la identidad ni el prestigio de la marca cliente**.

### HU2: Inteligencia Algorítmica y Optimización por Plataforma (Instagram, TikTok, YouTube Shorts, LinkedIn)
Como **Redactor de Contenido y Formatos Cortos**,
quiero **estructurar los textos y guiones según las mecánicas técnicas de distribución de cada plataforma: en Instagram (Reels de alta retención, secuencias de Historias conversacionales con stickers y Carruseles educativos de alto swipe/save), en TikTok y YouTube Shorts (retención 0-3s, bucles continuos y SEO nativo), y en LinkedIn (dwell time y storytelling)**,
para **maximizar el alcance orgánico, el engagement algorítmico y la eficiencia del gasto publicitario**.

### HU3: Benchmarking Sistemático de Competencia y Deconstrucción Creativa
Como **Estratega Creativo y Copywriter**,
quiero **monitorear y descomponer los creativos de mayor tracción y permanencia de competidores clave (ángulos, ganchos, llamadas a la acción y ofertas)**,
para **detectar brechas de mercado (*content gaps*), contrarrestar sus ofertas y superar su rendimiento en pruebas comparativas**.

### HU4: Frameworks y Sistemas de Creación Modular en Escala
Como **Líder de Redacción Publicitaria**,
quiero **aplicar frameworks estructurados de creación (Matriz de Ganchos x Objeciones x Formatos, Pirámide de Repropósito y Lotes de Guiones Modulares)**,
para **producir rápidamente múltiples variantes A/B listas para testeo y distribución multicanal con mínima fricción operativa**.

### HU5: Brand Safety y Salvaguarda de Tono de Voz
Como **Director de Cuenta y Guardián de Marca**,
quiero **que toda propuesta derivada de tendencias pase por un filtro vinculante de coherencia contra `Cuentas/<cliente>/perfil-marca.md`**,
para **evitar la adopción de memes vulgares, modismos efímeros o promesas exageradas que degraden el posicionamiento o violen las políticas publicitarias**.

### HU6: Persistencia en la Memoria Colectiva de Obsidian
Como **Operador de Tête Creative Agency**,
quiero **que los hallazgos de tendencias, aprendizajes algorítmicos y análisis de competidores se persistan de forma estandarizada en la bóveda de Obsidian**,
para **acumular inteligencia institucional reutilizable en futuras campañas y proyectos**.

---

## 4. Criterios de Aceptación (Gherkin)

### Escenario 1: Detección de Tendencias con Filtro de Brand Safety
- **Dado** que se solicita al copywriter conceptualizar contenido aprovechando tendencias del sector para una cuenta cliente,
- **Cuando** el agente consulta la web e identifica tendencias emergentes,
- **Entonces** debe cruzar cada tendencia con las restricciones de tono de voz de `Cuentas/<cliente>/perfil-marca.md`,
- **Y** debe descartar explícitamente cualquier tendencia que use modismos vulgares o formatos ajenos a la personalidad de la marca,
- **Y** para cada tendencia aprobada debe documentar: Fenómeno/Formato, Justificación de ajuste a la marca, y Propuesta de adaptación concreta.

### Escenario 2: Adaptación Algorítmica Multiplataforma para Video Corto (Short-form Video)
- **Dado** que se requiere un guion para TikTok Ads o Reels,
- **Cuando** el copywriter redacta el entregable en tabla de 4 columnas (Tiempo, Visual, Audio/Locución, Texto en Pantalla / CTA),
- **Entonces** los primeros 3 segundos (0-3s) deben contener obligatoriamente un gancho dual (visual y auditivo contrastante) para batir el umbral de retención,
- **Y** el guion debe incluir al menos una instrucción explícita orientada a la métrica clave de la plataforma (ej. bucle continuo para TikTok/Shorts, o llamada a guardar/compartir en privado para Instagram Reels),
- **Y** debe incluir una lista de 3 a 5 palabras clave para el SEO nativo de búsqueda en la descripción y texto en pantalla.

### Escenario 3: Benchmarking de Competidores y Deconstrucción de Creativos
- **Dado** que se identifican 2 o más competidores directos en la cuenta del cliente,
- **Cuando** se ejecuta la tarea de benchmarking,
- **Entonces** el agente debe deconstruir al menos 3 creativos activos de referencia analizando:
  1. Gancho inicial (categoría de gancho: curiosidad, dolor, contrarian, prueba social).
  2. Mecánica del cuerpo (demostración, historia, caso de éxito, comparativa).
  3. Oferta irresistible y Llamada a la Acción (CTA).
  4. Tiempo estimado en circulación (indicador de rentabilidad o escalabilidad).
- **Y** debe formular una contra-estrategia con al menos 2 variantes A/B que ataquen los puntos débiles identificados en la competencia.

### Escenario 4: Generación de Lote Modular mediante Matriz de Ganchos x Objeciones
- **Dado** un producto o servicio de una cuenta activa con propuesta de valor definida,
- **Cuando** se solicita un lote de producción de creativos publicitarios,
- **Entonces** el agente debe generar una matriz de al menos 4 ganchos diferentes combinados con 2 objeciones críticas y 2 formatos visuales distintos,
- **Y** debe estructurar un lote modular de guiones donde un cuerpo central constante pueda combinarse con 3 ganchos iniciales y 2 llamadas a la acción finales (produciendo 6 variaciones posibles con un solo rodaje base).

### Escenario 5: Registro y Memoria en Obsidian
- **Dado** que finaliza una sesión de investigación de benchmarking y tendencias,
- **Cuando** el agente consolida los resultados,
- **Entonces** debe generar o actualizar un archivo en `<vault>/Proyectos/<proyecto>/Cuentas/<cliente>/Benchmarking.md` o `<vault>/Proyectos/<proyecto>/Aprendizajes/`,
- **Y** debe usar etiquetas estandarizadas `tags: [<proyecto>, benchmarking, tendencias]` y enlaces bidireccionales `[[<proyecto>]]` y `[[<cliente>]]`.

### Escenario 6: Filtrado Estricto de Formatos por Plataformas Acordadas en el Briefing
- **Dado** que un cliente cuenta con su archivo `Perfil-Cliente.md` con el bloque `plataformas_acordadas` definido en la etapa de Revelación / Briefing,
- **Cuando** el copywriter o el sistema genera copys, guiones o carruseles,
- **Entonces** debe consultar previamente qué plataformas y formatos están explícitamente autorizados para esa cuenta,
- **Y** debe restringir su entrega únicamente a los formatos canónicos correspondientes (ej. si solo se acordó Instagram, producir exclusivamente Reels, Stories o Carruseles; si no se acordó TikTok o LinkedIn, omitir esos formatos),
- **Y** si se le solicita un formato de una plataforma no acordada, debe emitir una advertencia antes de proceder indicando que dicho canal no forma parte del plan contratado.

---

## 5. Análisis de Alternativas de Implementación Técnica

| Criterio | Opción 1: Potenciar Agente `copywriter` Directamente | Opción 2: Crear Skill Modular `trend-hunter` / `content-engine` | Opción 3: Crear Subagente Satélite `content-strategist` |
|---|---|---|---|
| **Mecanismo** | Modificar `agents/copywriter.md` agregando `search_web`, directrices de algoritmos, benchmarking y frameworks de contenido. | Crear una skill en `skills/trend-hunter/SKILL.md` que encapsule frameworks, prompts y flujos de búsqueda para ser invocada por cualquier agente. | Crear un agente independiente `agents/trend-hunter.md` enfocado exclusivamente en investigación de mercado, competidores y algoritmos. |
| **Consumo de Contexto (Tokens)** | Alto: el agente carga todas las instrucciones de benchmarking y algoritmos incluso para redactar un simple email o botón CTA. | Mínimo / Óptimo: la skill solo se carga bajo demanda cuando la tarea requiere cazar tendencias o hacer benchmarking. | Medio: el subagente se ejecuta de forma independiente y pasa únicamente el informe sintetizado al copywriter. |
| **Reutilización Transversal** | Baja: reservado exclusivamente a las tareas ejecutadas por el agente copywriter. | Máxima: utilizable por `copywriter`, `creative-director`, `performance-buyer` y `strategy-consultant`. | Alta: cualquier rol u orquestador puede lanzar al satélite para generar inteligencia previa. |
| **Complejidad y Acoplamiento** | Baja implementación inicial, pero genera un agente monolítico difícil de auditar y mantener. | Arquitectura limpia y modular, 100% alineada con las directrices de la Metodología RESPIRA®. | Requiere coordinar comunicación entre dos subagentes en la orquestación (esperas y pasamanos). |
| **Recomendación Técnica** | **Desaconsejada como solución única** (solo añadir `search_web` básico). | **Recomendada como Núcleo Operativo (Opción Preferida)**: máxima agilidad, bajo costo en tokens y reutilización. | **Recomendada como Evolución Futura** si el volumen de auditoría de competencia justifica un rol permanente. |

---

## 6. Prioridad MoSCoW

### Must Have (Obligatorio en esta iteración)
- Inclusión de la herramienta de navegación/búsqueda web (`search_web`) para habilitar la inspección en vivo de tendencias y bibliotecas de anuncios.
- Incorporación de frameworks metodológicos: Matriz de Ganchos x Objeciones x Formatos y Lote Modular de Guiones (Hooks A/B/C/D + Cuerpo Constante + CTAs A/B).
- Salvaguarda mandatoria de *Brand Safety*: cruce obligatorio contra `Cuentas/<cliente>/perfil-marca.md` antes de validar cualquier tendencia.
- Adaptación a factores algorítmicos críticos (retención 0-3s, completion rate, saves/shares y SEO nativo en TikTok, Reels, Shorts y LinkedIn).

### Should Have (Debe tenerse)
- Empaquetamiento de las capacidades bajo una Skill especializada reutilizable (`trend-hunter` o `content-engine`).
- Framework de Pirámide de Repropósito de Contenido (de contenido pilar a micro-formatos).
- Plantilla estandarizada de persistencia de benchmarking en `<vault>/Proyectos/<proyecto>/Cuentas/<cliente>/Benchmarking.md`.

### Could Have (Podría incluirse si no hay fricción)
- Taxonomía predefinida de 50 ganchos psicológicos probados (Curiosidad, Contrarian, FOMO, Revelación, Empatía profunda) indexada en la memoria institucional.
- Matriz de compatibilidad de formatos por plataforma en Obsidian (`Memoria-Institucional/Matriz-Formatos-Algoritmos.md`).

### Won't Have (Fuera de alcance en esta iteración)
- Scraping automatizado continuo en segundo plano (24/7 background crawlers).
- Integración directa vía API de pago a herramientas de terceros (ej. SpyFu, AdSpy, Semrush, TikTok Creative API) que requieran credenciales privadas no disponibles.
- Generación o renderizado automatizado de video o audio sintético con IA.
- Publicación o programación directa de publicaciones en plataformas sin compuerta de aprobación Nivel 3.

---

## 7. Métricas de Éxito

1. **Rigor en Variantes A/B**: 100% de los entregables de copywriting y guiones incluyen un mínimo de 2 variaciones de ganchos iniciales y 2 llamadas a la acción con justificación algorítmica explícita.
2. **Índice de Aprobación de Marca (Brand Safety)**: 0 incidentes de uso de tendencias o modismos incompatibles con los perfiles de marca registrados en Obsidian.
3. **Eficiencia en Producción de Guiones**: Reducción del 40% en el tiempo necesario para generar un paquete de 6 guiones publicitarios mediante el framework de lotes modulares.
4. **Cumplimiento de Especificaciones de Retención**: 100% de los guiones de video corto incorporan especificaciones precisas para los primeros 3 segundos (gancho visual + gancho verbal + texto de retención).

---

## 8. Preguntas Abiertas para la CEO / Dueño

1. **Formato Arquitectónico Preferido**: ¿Desea implementar estas habilidades como una **Skill modular reutilizable** (`trend-hunter` o `content-engine`) accesible para todo el equipo creativo y de performance, o prefiere inyectar las instrucciones directamente en el prompt del subagente `copywriter`?
2. **Nivel de Automatización de Búsqueda**: Dado que la búsqueda en vivo (`search_web`) consume llamadas externas, ¿debe el agente activarla en cada solicitud de creativo o únicamente cuando el usuario/briefing solicite expresamente un enfoque de tendencia o benchmarking?
3. **Gobernanza de la Inteligencia Competitiva**: ¿Los archivos de benchmarking deben guardarse de forma aislada por cliente (`Cuentas/<cliente>/Benchmarking.md`) o consolidarse en una biblioteca compartida de la agencia (`Memoria-Institucional/Benchmarking/`) para que otras cuentas del mismo nicho puedan beneficiarse de los aprendizajes?

---
*Spec lista para aprobación del dueño.*
