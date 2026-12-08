---
tipo: adr
proyecto: "Equipo-Dev"
estado: aprobado
fecha: 2026-12-05
tags: [equipo-dev, adr, seguridad, release]
---

# ADR 010 - Firma Authenticode y atestación de releases

[[Proyectos/Equipo-Dev/Inicio]] · Spec: [[Proyectos/Equipo-Dev/Specs/Spec - Firma del instalador v0-9-1|Spec]] · QA: [[Proyectos/Equipo-Dev/QA/QA - Firma del instalador v0-9-1|QA]]

## Contexto
El instalador y los scripts que descarga y ejecuta el usuario no tenían firma ni prueba de procedencia. Se requiere firma Authenticode para los scripts de Windows y atestación para el `.sh` y el ZIP.

## Decisión
Firma Authenticode con certificado autofirmado (thumbprint público `E3FCCA7011277839BCC16077554CE8B2D382A18D`, `CN=GeboArt.Dev`) con sello de tiempo de DigiCert, más atestación de procedencia de GitHub (`attest-build-provenance`) sobre los 5 assets. Los secretos `CODESIGN_PFX_*` viven en GitHub Secrets; aquí solo figuran sus nombres.

## Alternativas
- **Autofirmado (elegida ahora)**: gratis y inmediata; Windows no confía en la raíz.
- **SignPath Foundation**: gratuito para OSS, confianza real; requiere solicitud y aprobación. Previsto como siguiente paso.
- **Certum OSS**: certificado OSS de bajo costo; trámite y validación de identidad.
- **Azure Trusted Signing**: confianza real pero coste mensual y alta de cuenta Azure.
- Cloudflare: descartada, solo emite certificados TLS.

## Diseño: 3 jobs
1. **build** (ubuntu, `contents: read`): construye los artefactos y los sube con upload-artifact.
2. **sign** (windows): recibe los secretos solo por `env`; falla si faltan; borra el PFX en `finally` y con `-DeleteKey`; comprueba el contenido con `StartsWith` Ordinal; exporta el `.cer` público.
3. **publish** (ubuntu, permisos `contents/id-token/attestations: write`): define `GH_REPO`, ejecuta `attest-build-provenance` sobre los 5 assets y luego `gh release`, con retención de 2.

### Acciones fijadas por SHA
| Acción | Versión | SHA |
|---|---|---|
| checkout | v7.0.1 | `3d3c42e5aac5ba805825da76410c181273ba90b1` |
| setup-node | v7.2.0 | `8fccf151e3ba8038c300f83b40c8fd1e94f9c5ce` |
| attest-build-provenance | v4.2.2 | `4d101475d8b20a2381f78447822ac1eab6504dd8` |
| upload-artifact | v7.0.2 | `cf430e030ddbb5b0abf93d22962f4752f3646cd9` |
| download-artifact | v8.0.2 | `9000827ccba6bdab643e8b6fd33ac0654aef8333` |

## Consecuencias
- Windows muestra "editor desconocido" (Status `UnknownError`, raíz no confiable). Es esperado con autofirmado.
- La garantía real de procedencia es la atestación (`gh attestation verify`).
- La firma queda aislada en un job sin permisos de escritura ni acceso al código del repo más allá del artefacto.

## Riesgo pendiente
Cualquiera con permiso de escritura puede subir un tag `v*` y conseguir que se firme. Mitigación propuesta: un environment `release` protegido que contenga los secretos.
