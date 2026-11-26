---
tags: [portal-institucional-lmd, legal, borrador]
tipo: contenido-legal
fecha: 2026-11-19
autor: copywriter
estado: borrador para revisión de Jurídica
---
# Política de Gestión de Portales Web (esqueleto)

> **BORRADOR — requiere revisión de Jurídica LMD.** Esqueleto según NORTIC A2:2023, apartado 1.06. No es texto final; los responsables son `[por confirmar]`. Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Relacionados: [[Politica de Contrasenas y MFA]] · [[Declaracion de Accesibilidad]] · [[Checklist HU-T4 Paquete Documental A2]] · [[Brechas - A2 2023 y B2 2017]]

Requisito: A2 1.06.a-b. La política debe estar **firmada por la Máxima Autoridad Ejecutiva (MAE), la máxima autoridad de TIC y Planificación** `[Seguro]` (matriz de brechas, G1). Hoy no existe rastro de este documento.

**Código del documento:** `[por confirmar]` · **Versión:** 0.1 (borrador) · **Fecha de aprobación:** `[por confirmar]` · **Próxima revisión:** `[por confirmar; propuesta anual]`

---

## 1. Propósito
Establecer las reglas para planificar, publicar, mantener y proteger los portales web de la Liga Municipal Dominicana (LMD), conforme a las normas NORTIC de la OGTIC.

## 2. Alcance
Portales y sitios web bajo responsabilidad de la LMD. En este proyecto:

| Portal | Descripción | Situación |
|---|---|---|
| lmd.gob.do | Portal institucional (WordPress) | En alcance |
| `/transparencia` | Portal de transparencia (sistema aparte) | `[por confirmar si entra en la política]` |
| METM (Municipalidad en tus Manos) | Plataforma propia de la LMD, enlazada desde el directorio | `[por confirmar]` |
| datos.gob.do (organización LMD) | Datos abiertos publicados | `[por confirmar]` |

## 3. Marco normativo
NORTIC A2:2023 (portales web), B2:2017 (accesibilidad), A3 (datos abiertos), A4 (interoperabilidad) y E1:2026 (medios sociales) según aplique `[por confirmar cuáles son vinculantes para la LMD]`; Ley No. 172-13 (datos personales); Ley No. 49 de 1938 (creación de la LMD); otras `[Jurídica]`.

## 4. Roles y responsabilidades

| Rol | Responsabilidad | Titular |
|---|---|---|
| Máxima Autoridad Ejecutiva (MAE) | Aprueba y firma la política; patrocina el cumplimiento | `[por confirmar]` |
| Máxima autoridad de TIC | Firma; responde por infraestructura, seguridad y despliegue | `[por confirmar]` |
| Planificación y Desarrollo | Firma; alinea el portal con el plan institucional; informes de métricas | `[por confirmar]` |
| Comunicaciones | Responsable de **contenido**: noticias, textos institucionales, imágenes, fuentes y actualización mensual (A2 4.02.d) | `[por confirmar]` |
| Responsable de servicios | Fichas de servicios según NORTIC A5 (A2 4.02.b) | `[por confirmar]` |
| Desarrollo | Mantiene los temas y plugins; aplica el Sistema de Diseño Dominicano (SDD) | `[por confirmar: interno o proveedor]` |
| Seguridad de la información | Respaldos, vulnerabilidades, antimalware, WAF e informes | `[por confirmar]` |
| Webmaster | Administra el CMS, usuarios, roles y publicación | `[por confirmar]` |
| Oficina de Acceso a la Información (OAI) | Contenido de transparencia y solicitudes | `[por confirmar]` |
| Jurídica | Revisa términos, privacidad, cookies y marcas | `[por confirmar]` |
| CIGETIC | Revisa cambios mayores, métricas y mejora continua (A2 1.06.a.ii y 5.03) | `[por confirmar: debe constituirse por resolución]` |

## 5. Gobierno del contenido
1. Todo dato con cifra lleva **fuente y fecha de corte**; sin ellas no se publica.
2. No hay secciones vacías ni en mantenimiento en la navegación (A2 4.01.h).
3. Flujo de publicación: autor → revisión → aprobación → publicación. Responsables y plazos: `[por confirmar]`.
4. Noticias: título, fecha, lugar, imagen y fuente o autor; al menos una al mes.
5. Registro de correcciones y canal de "Reportar un dato incorrecto"; plazo de atención `[por definir]`.
6. Cambios mayores al portal o a la estructura se consultan al CIGETIC antes de ejecutarlos (A2 1.06.a.ii).

## 6. Servicios en línea
Cada servicio se publica con su ficha (requisitos, procedimiento, horario, costo, tiempos y canales). Responsable: `[por confirmar]`.

## 7. Desarrollo y cambios técnicos
- Sistema de Diseño Dominicano (SDD) como base visual (A2 1.05, 1.06.a.iii).
- Tema hijo activo, lógica en el tema padre; control de versiones y revisión de código antes de producción.
- Entornos separados para pruebas; nada se despliega a producción sin aprobación del responsable de TIC.
- Plugins con soporte vigente y última versión estable.
- Dependencias externas fijadas y reducidas al mínimo.

## 8. Seguridad
Remite a la [[Politica de Contrasenas y MFA]]. Controles a documentar y evidenciar, **sin afirmarlos antes de confirmarlos**: HTTPS con TLS moderno, antimalware, IDS/IPS, WAF, respaldos automáticos cifrados y remotos, informe anual de pruebas de vulnerabilidad, errores sin datos sensibles (A2 5.05). Estado de cada control: `[por confirmar con TIC]`.

## 9. Accesibilidad, privacidad y medición
- Accesibilidad: nivel AA (WCAG 2.2), según la [[Declaracion de Accesibilidad]].
- Privacidad y cookies: [[Politica de Privacidad]] y [[Politica de Cookies y Banner]].
- Medición: Google Analytics 4 con consentimiento previo (Consent Mode v2); informes al CIGETIC (A2 5.04.3), pruebas de usabilidad (SUS de 70 % o más y tasa de éxito de 80 % o más, al menos una vez al año, A2 5.04.1) y métricas de rendimiento (A2 5.04.2).

## 10. Continuidad
Disponibilidad, respaldos y plan de recuperación: `[por confirmar con TIC]`. Mantenimiento programado solo del sitio completo, con aviso y código HTTP 503 con `Retry-After`.

## 11. Cumplimiento, revisión y vigencia
La política se revisa al menos una vez al año o ante cambios normativos. Su incumplimiento se trata según `[por confirmar: régimen interno]`.

## 12. Firmas

| Cargo | Nombre | Fecha | Firma |
|---|---|---|---|
| Máxima Autoridad Ejecutiva | `[por confirmar]` | `[por confirmar]` | |
| Máxima autoridad de TIC | `[por confirmar]` | `[por confirmar]` | |
| Planificación y Desarrollo | `[por confirmar]` | `[por confirmar]` | |
