---
tipo: spec
proyecto: TETE360
feature: independizar-content-creator
estado: pendiente-aprobacion
fecha: 2026-11-25
semver_objetivo: "0.8.0"
tags: [TETE360, spec, content-creator, copywriter, marketing]
---

# Spec — Independizar y Crear el Agente `content-creator` en TÊTE 360

Proyecto: [[TETE360]]

## Diagnóstico Inicial
[Seguro] Actualmente el agente `copywriter` acumula dos disciplinas distintas bajo una sola definición ("Redactor Publicitario y Creador de Contenido"): redacción persuasiva de respuesta directa (anuncios, landing pages, emails, briefs SEO) y creación de contenido nativo audiovisual (prospección de tendencias `/trend-hunter`, guiones de video corto en 4 columnas, lotes modulares 3x1x2/4x2x2 y formatos orgánicos por red social). [Probable] Esta sobrecarga diluye la especialización de ambos perfiles, genera fricción en el triage de `/origen` y dificulta mantener playbooks y criterios de calidad diferenciados para conversión escrita frente a retención audiovisual y formatos nativos.

---

## 1. Objetivo
Independizar las responsabilidades de creación de contenido nativo y audiovisual en un nuevo agente especialista llamado `content-creator`, dejando a `copywriter` enfocado exclusivamente en redacción persuasiva de respuesta directa y conversión escrita. Beneficia a la CEO, a los operadores de TÊTE 360 y a las cuentas clientes al ofrecer mayor especialización creativa, triage quirúrgico más preciso y menor contaminación de contexto en los flujos de marketing.

---

## 2. Matriz de Fronteras de Responsabilidad

| Dimensión | `creative-director` (Dirección Creativa y Arte) | `copywriter` (Redactor Publicitario / Respuesta Directa) | `content-creator` (Creador de Contenido Nativo) — NUEVO |
|---|---|---|---|
| **Misión Principal** | Definir el concepto rector (Big Idea), dirección estética, identidad visual y supervisión de sofisticación de marca. | Redactar textos persuasivos escritos de alta conversión para pauta, web, email y posicionamiento orgánico. | Idear, prospectar tendencias y producir contenido nativo audiovisual/social optimizado para retención, alcance y engagement. |
| **Entregables Exclusivos** | Big Idea, guías de dirección de arte (paleta, tipografía, estilo fotográfico/visual), revisión estética final. | Primary text, headlines y descripciones de anuncios pagos (Meta/Google/TikTok/LinkedIn); copys de landing pages y microcopys de formularios; secuencias de email/CRM; artículos y páginas web desde `/seo brief`. | Prospección de tendencias y audios virales; benchmarking competitivo (`Benchmarking.md`); guiones de video corto en 4 columnas (Reels, TikTok, Shorts); matrices 4x2x2 y lotes modulares 3x1x2; formatos nativos (Stories interactivas, Carruseles, scripts UGC, calendarios editoriales). |
| **Métricas Objetivo** | Coherencia de marca, diferenciación conceptual, cero estética genérica. | CTR de anuncios escritos, tasa de conversión (CVR) en landings, tasa de apertura y clic en email, tráfico orgánico SEO. | Retención 0–3s, watch time medio, saves, shares por DM, swipe-rate en carruseles, volumen de piezas por rodaje. |
| **Comando / Flujo Líder** | Etapa E (`/estructura` — Big Idea y arte). | Etapa I (`/implementacion` — textos de conversión) y soporte en `/seo brief`. | `/trend-hunter` (`tendencias`, `benchmark`, `lote`) y Etapa I (`/implementacion` — piezas audiovisuales y nativas). |
| **Estándares Compartidos Obligatorios** | Pre-flight check en memoria, calibración epistémica (`[Seguro]`/`[Probable]`/`[Especulando]`). | Pre-flight check, `plataformas_acordadas`, mínimo 2 variantes A/B, Brand Safety ($BSS \ge 85$, $S_{comp} == 100$), playbooks propios. | Pre-flight check, `plataformas_acordadas`, mínimo 2 variantes A/B en ganchos/formatos, Brand Safety ($BSS \ge 85$, $S_{comp} == 100$), playbooks propios. |

---

## 3. Historias de Usuario

- **HU-01 (Creación del agente `content-creator`)**: Como CEO / operador de TÊTE 360, quiero disponer de un agente independiente `content-creator` con identidad, capacidades de investigación de tendencias y estándares de calidad propios, para producir guiones audiovisuales y formatos nativos sin sobrecargar al `copywriter`.
- **HU-02 (Reenfoque del agente `copywriter`)**: Como CEO / operador de TÊTE 360, quiero que `copywriter` quede enfocado estrictamente en redacción persuasiva de respuesta directa (anuncios escritos, landing pages, emails/CRM y redacción SEO), para elevar la precisión de conversión y evitar duplicidad de responsabilidades con `content-creator`.
- **HU-03 (Playbooks de Oro diferenciados)**: Como auditor de calidad (`qa-director`) y operador, quiero que `content-creator` cuente con sus 3 playbooks canónicos (`gold-standard`, `anti-patrones`, `checklist-calidad`) y que los playbooks de `copywriter` reflejen su alcance reenfoquado, para garantizar estándares verificables e independientes por disciplina.
- **HU-04 (Reasignación de liderazgo en `/trend-hunter`)**: Como operador de marketing, quiero que el comando `/trend-hunter` (`tendencias`, `benchmark`, `lote`) sea liderado por `content-creator` en articulación con `creative-director` y `qa-director`, para que la prospección de tendencias y lotes audiovisuales recaiga en el especialista correcto.
- **HU-05 (Actualización de orquestación, etapas RESPIRA® y catálogo)**: Como AI COO (`operations-director`) y usuario de TÊTE 360, quiero que `/origen`, `/estructura`, `/implementacion`, `/comandos`, `marketing-rules` y la documentación oficial reflejen a `content-creator` y su frontera con `copywriter`, para que el triage y las cadenas multi-agente seleccionen el rol exacto en cada requerimiento.
- **HU-06 (Empaquetado, distribución multi-harness y pruebas de regresión)**: Como mantenedor de TÊTE 360, quiero que `content-creator` quede integrado en todos los paquetes oficiales (Antigravity, Claude Desktop/Code y OpenAI Codex) y cubierto por la suite de pruebas automatizadas, para asegurar disponibilidad homogénea y cero regresiones al liberar la versión `v0.8.0`.

---

## 4. Criterios de Aceptación (Gherkin)

### HU-01 — Agente independiente `content-creator`
- **Dado** que un usuario o el orquestador requiere contenido nativo o audiovisual (Reels, TikTok, Shorts, Carruseles, Stories, UGC o prospección de tendencias),
- **Cuando** invoca al agente `content-creator`,
- **Entonces** el agente existe como rol independiente en el catálogo de marketing con:
  1. Paso 0 obligatorio de Pre-flight Check en `Aprendizajes/Hipotesis-Validadas.md`, `Perfil-Cliente.md` (`plataformas_acordadas`) y `perfil-marca.md`.
  2. Capacidad habilitada de búsqueda en vivo de tendencias y competencia.
  3. Reglas obligatorias de guion en tabla de 4 columnas (Tiempo, Visual, Audio, Texto/SEO) con gancho dual `0-3s`, frameworks modulares `4x2x2` y `3x1x2`, y mínimo 2 variantes A/B.
  4. Cumplimiento vinculante de Brand Safety ($BSS \ge 85$ y $S_{comp} == 100$) y taxonomía epistémica (`[Seguro]`, `[Probable]`, `[Especulando]`).

### HU-02 — Reenfoque de `copywriter`
- **Dado** el perfil actualizado del agente `copywriter`,
- **Cuando** se inspecciona su descripción, responsabilidades y entregables,
- **Entonces** ya no figura como "Creador de Contenido" ni líder de `/trend-hunter`, y su alcance queda delimitado al 100% a textos persuasivos de respuesta directa (anuncios escritos, landing pages, secuencias de email/CRM y redacción editorial desde briefs SEO), conservando la regla obligatoria de mínimo 2 variantes A/B, Pre-flight Check y Brand Safety ($BSS \ge 85$, $S_{comp} == 100$).

### HU-03 — Playbooks de Oro (ADR 008)
- **Dado** el estándar de especialización canónica (ADR 008),
- **Cuando** se valida la cobertura de playbooks de ambos roles,
- **Entonces** existen los 3 documentos canónicos (`gold-standard`, `anti-patrones` con severidad bloqueante y `checklist-calidad`) dedicados a `content-creator` (enfocados en guiones 4 columnas, formatos nativos, hooks duales 0–3s y lotes 3x1x2), y los 3 playbooks de `copywriter` están depurados para evaluar únicamente entregables de copywriting persuasivo escrito.

### HU-04 — Liderazgo de `/trend-hunter`
- **Dado** un usuario que ejecuta `/trend-hunter <cliente>: [tendencias | benchmark | lote]`,
- **Cuando** el flujo determina el rol líder (tanto en modo subagentes como en modo secuencial in-process),
- **Entonces** delega como rol líder a `content-creator` (cadena: `content-creator` $\rightarrow$ `creative-director` $\rightarrow$ `qa-director`), emite los banners simétricos de `content-creator` en modo monohilo y conserva íntegras las validaciones de `plataformas_acordadas` y Brand Safety.

### HU-05 — Orquestación, Etapas RESPIRA® y Catálogo
- **Dado** el ecosistema operativo de TÊTE 360 (`/origen`, `/estructura`, `/implementacion`, `/comandos`, `marketing-rules`, `operations-director` y `README.md`),
- **Cuando** se consulta el catálogo de roles o se ejecuta un triage con `/origen --no-respira`,
- **Entonces**:
  1. El catálogo registra 11 agentes de marketing (17 roles totales en TÊTE 360).
  2. `/origen` y `operations-director` diferencian explícitamente el despacho a `content-creator` (video corto, UGC, tendencias, redes sociales) frente a `copywriter` (anuncios escritos, landings, email, SEO).
  3. `/implementacion` incluye tanto a `copywriter` como a `content-creator` en la producción paralela de marketing antes del Doble QA.
  4. `/estructura` reconoce el aporte de `content-creator` en pilares y formatos de contenido por plataforma.

### HU-06 — Empaquetado Multi-Harness y Pruebas
- **Dado** el proceso de empaquetado oficial y validación de calidad de TÊTE 360,
- **Cuando** se ejecutan la suite de pruebas (`npm test`), el escaneo de seguridad (`npm run security:scan`) y la compilación de paquetes (`npm run package`),
- **Entonces**:
  1. El 100% de las pruebas existentes y nuevas pruebas específicas de `content-creator` pasan sin errores.
  2. El escaneo Zero-Secrets reporta 0 hallazgos.
  3. Los 3 paquetes distribuibles (Antigravity, Claude Desktop/Code y OpenAI Codex) incluyen el agente `content-creator` y sus playbooks correctamente formateados.

---

## 5. Prioridad MoSCoW

| Historia | Prioridad | Justificación |
|---|---|---|
| **HU-01** Agente independiente `content-creator` | **Must** | Núcleo de la decisión de negocio solicitada por el dueño. |
| **HU-02** Reenfoque de `copywriter` | **Must** | Sin desacoplar a `copywriter`, ambos agentes colisionarían en alcance y triage. |
| **HU-03** Playbooks de Oro diferenciados | **Must** | Obligatorio para mantener coherencia con ADR 008 y la auditoría de `qa-director`. |
| **HU-04** Reasignación de `/trend-hunter` | **Must** | `/trend-hunter` es el flujo principal que motivó la separación de contenido. |
| **HU-05** Orquestación, RESPIRA® y Catálogo | **Must** | Garantiza descubrimiento, despacho correcto y documentación sincronizada. |
| **HU-06** Empaquetado Multi-Harness y Pruebas | **Must** | Requisito de Definition of Done y reglas de release de TÊTE 360. |

---

## 6. Impacto en Skills, Comandos, Reglas y Versión SemVer

### 6.1. Matriz de Impacto Funcional
- **Agentes**: Nuevo `content-creator`; actualización de `copywriter` y `operations-director` (y validación en `qa-director` si requiere referencia explícita).
- **Playbooks**: Nuevos 3 playbooks para `content-creator`; ajuste de enfoque en los 3 playbooks de `copywriter`.
- **Skills / Comandos**:
  - `trend-hunter`: Rol líder pasa de `copywriter` a `content-creator`.
  - `implementacion`: Se agrega `content-creator` en Marketing y Creatividad junto a `copywriter`.
  - `estructura`: Se incorpora `content-creator` en definición de pilares/formatos de contenido.
  - `origen`, `comandos`, `marketing-rules`: Actualización de cadenas, triage y tabla de roles.
  - `seo`: Sin cambio de liderazgo (mantiene `seo-specialist` $\rightarrow$ `copywriter` en `/seo brief`, sujeto a Pregunta Abierta #3).
- **Documentación y Reglas Globales**: `README.md`, `CHANGELOG.md` y reglas globales sincronizadas en harnesses (actualización de conteo de 16 a 17 roles y cadena de `/trend-hunter`).
- **Distribución**: Paquetes `.zip` de Antigravity, Claude y Codex + sincronización local.

### 6.2. Alcance de Versión SemVer
- `[Seguro]` Versión actual verificada en `package.json`: **`0.7.11`**.
- `[Seguro]` Incremento correspondiente: **MINOR $\rightarrow$ `0.8.0`**, al introducir una capacidad nueva (nuevo agente especialista independiente y su suite de playbooks) con cambios retrocompatibles en los comandos existentes.

---

## 7. Fuera de Alcance (Esta Iteración)
- Creación de un nuevo comando slash exclusivo distinto a `/trend-hunter` (ej. `/content-calendar` o `/ugc`): se evaluará en una iteración posterior si la operación lo demanda.
- Integraciones directas con APIs de publicación automática en redes sociales (Instagram Graph API, TikTok Content Posting API, YouTube Data API).
- Generación automatizada de archivos multimedia binarios (edición de video, renderizado de imágenes o síntesis de voz).
- Cambios en la lógica interna de cálculo del Brand Safety Score (`BSS >= 85`) o de la rúbrica QA (se reutilizan los estándares vigentes).

---

## 8. Métricas de Éxito
1. **Cobertura de Roles**: 17/17 agentes registrados y empaquetados sin errores en los 3 harnesses (Antigravity, Claude, Codex), con 11/11 roles de marketing diferenciados.
2. **Cero Solapamiento Documental**: 0 referencias residuales a `copywriter` como "Creador de Contenido" o rol líder de `/trend-hunter` en agentes, skills, playbooks y `README.md`.
3. **Cobertura de Playbooks**: 100% (3/3) de playbooks canónicos presentes para `content-creator` y 100% (3/3) depurados para `copywriter`.
4. **Calidad y Regresión**: 100% de tests en verde en `npm test` (incluyendo casos específicos para `content-creator`) y 0 hallazgos en `npm run security:scan`.

---

## 9. Preguntas Abiertas (Para Aprobación del Dueño)
1. **Ubicación en el organigrama de departamentos**: ¿Deseas crear un nuevo departamento independiente en la tabla de la agencia (ej. *"Creación de Contenido y Formatos Nativos"* $\rightarrow$ `content-creator`, pasando de 10 a 11 departamentos), o ubicar a `content-creator` junto a `copywriter` dentro del departamento existente *"Redacción y Contenido"*?
2. **Frontera de guiones para anuncios en video pago (Paid Video Ads)**: ¿Confirmas que **todo guion audiovisual en 4 columnas** (tanto orgánico/UGC como anuncios en video para Meta/TikTok Ads con matrices 4x2x2 y 3x1x2) pasa al 100% a `content-creator` mientras `copywriter` redacta el texto acompañante del anuncio (Primary Text, Headline, Descripción y CTA)? *(Recomendación PO `[Probable]`: Sí, evita duplicar las reglas de guion de 4 columnas en dos agentes).*
3. **Relación con `/seo brief`**: ¿`/seo brief` sigue delegando únicamente en `copywriter` (artículos y páginas web), o deseas habilitar opcionalmente a `content-creator` cuando se requiera adaptar el brief a formatos de Social SEO (TikTok/Instagram/YouTube)?

---

Spec lista para aprobación del dueño.
