---
tipo: qa
proyecto: "Equipo-Dev"
estado: aprobado
fecha: 2026-12-05
tags: [equipo-dev, qa, release]
---

# QA - Firma del instalador v0-9-1

[[Proyectos/Equipo-Dev/Inicio]] · [[Proyectos/Equipo-Dev/ADR/ADR 010 - Firma Authenticode y atestacion de releases|ADR 010]] · [[Proyectos/Equipo-Dev/Fixes/Fix - GH_REPO en job publish|Fix GH_REPO]]

**Veredicto: APROBADO**

## Tests
- Total 120 → 121; pasan 113 → 114; 0 fallan; 7 skip.

## Prueba local de firma
- Script alterado: `HashMismatch`.
- El `.cer` se exporta sin clave privada.

## Revisión de código
APROBADA con 6 menores; 5 corregidos: Resolve-Path en el README, `-DeleteKey` en README y workflow, `StartsWith` Ordinal y test de versión dinámico. Pendiente: environment protegido (ver ADR 010).

## Verificación posterior a la publicación
- Run `47518501532`: los 3 jobs en success.
- 5 assets publicados; `gh attestation verify` rc=0 en los 5.
- Authenticode: firmante `CN=GeboArt.Dev`, thumbprint `E3FCCA7011277839BCC16077554CE8B2D382A18D` igual al del `.cer`, timestamp de DigiCert, Status `UnknownError` (raíz no confiable, esperado).
- SHA256 del ZIP `63d00d65e83be0a8a597ce2584c37cc12215ea47831ce3066981ebd9d586c0a8`: coincide.
- Solo quedan los releases v0.9.1 y v0.9.0.
