---
tags: [CheckIn, decision]
fecha: 2026-12-09
estado: vigente
---
# Decisión - Integrar un motor de validación facial real

Proyecto: [[GeboArt.Dev/Proyectos/CheckIn/CheckIn]]

## Contexto
El 2026-12-09, al redactar la [[GeboArt.Dev/Proyectos/CheckIn/Specs/Spec - antifraude-marcaje|Spec antifraude]], se confirmó en el código que el motor facial en ejecución es el simulado:
- `src/lib/domain/biometrics/service.ts:9` inicializa el servicio con `MockFaceBiometricService`.
- Fuera de los tests no hay ninguna llamada a `setFaceBiometricService`.
- Con selfies reales el motor devuelve siempre score 0.94, coincidencia y prueba de vida correctas.

La antisuplantación del ADR 011 no protege en producción.

## Decisión del dueño
**Integrar un motor facial real** (no salir declarando la función inactiva). Es requisito previo de las specs #24 (marcaje sin conexión) y #25b (antifraude).

## Siguiente paso
El architect emite un ADR que evalúe las opciones de motor:
- coincidencia 1:1 y prueba de vida;
- coste;
- dónde se procesan y guardan los datos (Ley 172-13);
- latencia;
- funcionamiento con el quiosco.

El ADR pasa después por la aprobación del dueño.
