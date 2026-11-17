---
tipo: arquitectura
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, arquitectura]
adaptado: 2026-10-26
---

# Copiloto Municipal

## Objetivo

Permitir consultas inteligentes sobre:

- Municipios
- Presupuestos
- Obras
- Transparencia
- Indicadores

---

## Usuarios

### Ciudadanos

Ejemplo:

Â¿CuÃ¡nto presupuesto tiene mi municipio?

---

### Alcaldes

Â¿QuÃ© obligaciones tengo pendientes?

---

### Regidores

MuÃ©strame los gastos superiores a RD$500,000.

---

# Arquitectura

```text
Usuario
â†“
Copiloto

Copiloto
â†“
RAG

RAG
â†“
Vector Database

Vector Database
â†“
Documentos Municipales
```

---

# TecnologÃ­as

## LLM

- GPT
- Llama
- Qwen
- DeepSeek

## Embeddings

- BGE
- E5
- OpenAI

## Vector Database

- Qdrant
- PgVector

---

# Objetivo Final

Copiloto Nacional de Gobierno Local.
