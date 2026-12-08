---
tipo: spec
proyecto: "Equipo-Dev"
estado: aprobado
fecha: 2026-12-05
tags: [equipo-dev, spec]
---

# Spec - Firma del instalador v0-9-1

[[Proyectos/Equipo-Dev/Inicio]] · ADR: [[Proyectos/Equipo-Dev/ADR/ADR 010 - Firma Authenticode y atestacion de releases|ADR 010]]

## Necesidad del dueño
Los scripts del release que ejecuta el usuario deben estar firmados.

## Decisiones del dueño
- La firma se hace en GitHub Actions.
- Atestación de procedencia de GitHub para el `.sh` y el ZIP.
- Certificado autofirmado ahora; SignPath Foundation más adelante.
- Cloudflare se descartó: solo emite certificados TLS, no de firma de código.

## Criterios de aceptación
1. Los scripts PowerShell del release llevan firma Authenticode con sello de tiempo.
2. El `.cer` público se publica junto al release; la clave privada nunca sale del job de firma.
3. Los 5 assets del release tienen atestación verificable con `gh attestation verify`.
4. Los secretos `CODESIGN_PFX_*` solo se usan por `env` y el workflow falla si faltan.
5. El PFX se elimina del runner al terminar, incluso ante error.
6. Se conservan solo 2 releases (nuevo + anterior).
7. Tests en verde y un script alterado produce `HashMismatch`.
