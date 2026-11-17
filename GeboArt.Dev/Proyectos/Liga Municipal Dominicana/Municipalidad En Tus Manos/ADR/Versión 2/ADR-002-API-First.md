---
tipo: adr
proyecto: "Municipalidad En Tus Manos"
estado: no determinado
fecha: null
tags: [municipalidad-en-tus-manos, adr]
adaptado: 2026-10-26
---

# ADR-002

## Título

Adopción de Arquitectura API First

## Estado

Aceptado

---

## Contexto

Múltiples organismos deberán consumir y compartir información municipal.

---

## Decisión

Toda funcionalidad deberá exponerse mediante APIs.

---

## Estándares

### REST

Comunicación estándar.

### GraphQL

Consultas complejas.

### WebSockets

Datos en tiempo real.

---

## Beneficios

- Reutilización.

- Integración.

- Escalabilidad.

- Automatización.

---

## Ejemplo

Portal Ciudadano

↓

API Gateway

↓

Microservicios

Aplicación Móvil

↓

API Gateway

↓

Microservicios

Copiloto IA

↓

API Gateway

↓

Microservicios