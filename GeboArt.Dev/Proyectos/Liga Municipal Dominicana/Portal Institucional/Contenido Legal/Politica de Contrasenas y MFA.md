---
tags: [portal-institucional-lmd, legal, borrador]
tipo: contenido-legal
fecha: 2026-11-19
autor: copywriter
estado: borrador para revisión de Jurídica
---
# Política de Contraseñas y MFA (esqueleto)

> **BORRADOR — requiere revisión de Jurídica LMD.** Esqueleto según NORTIC A2:2023, apartado 5.05.o. No es texto final. Índice: [[Proyectos/Liga Municipal Dominicana/Portal Institucional/Portal Institucional]] · Relacionados: [[Politica de Gestion de Portales Web]] · [[Checklist HU-T4 Paquete Documental A2]]

Requisito: cambio de credenciales por defecto, autenticación multifactor (MFA), mínimo de 8 caracteres combinados, gestor de contraseñas, mínimo privilegio, traspaso y acta de lectura `[Seguro]` (matriz de brechas, G4). El documento no afirma controles que no estén implementados: cada regla lleva su estado de implementación.

**Código:** `[por confirmar]` · **Versión:** 0.1 · **Aprobación:** `[por confirmar]` · **Revisión:** anual `[propuesta]`

---

## 1. Propósito y alcance
Proteger el acceso a los sistemas de los portales de la LMD: administrador de WordPress, servidor y hosting, base de datos, repositorio de código, herramientas de analítica y cuentas de servicios de terceros. Aplica a personal, contratistas y proveedores con acceso.

## 2. Reglas de contraseñas

| # | Regla | Estado de implementación |
|---|---|---|
| 1 | Cambiar de inmediato toda credencial por defecto o entregada por el proveedor | `[por confirmar]` |
| 2 | Longitud mínima de **8 caracteres** combinando mayúsculas, minúsculas, números y símbolos (recomendado: 12 o más o frase de contraseña) | `[por confirmar]` |
| 3 | Contraseña única por sistema; prohibido reutilizar | `[por confirmar]` |
| 4 | No compartir contraseñas ni enviarlas por correo o mensajería | `[por confirmar]` |
| 5 | Cambio inmediato ante sospecha de compromiso, baja o traspaso de funciones | `[por confirmar]` |
| 6 | Uso de un **gestor de contraseñas** aprobado por TIC: `[nombre por confirmar]` | `[por confirmar]` |
| 7 | Bloqueo temporal tras intentos fallidos repetidos | `[por confirmar]` |

## 3. Autenticación multifactor (MFA)
- MFA **obligatorio** para: administradores y editores de WordPress, panel del hosting, proveedor de dominio y DNS, repositorio de código, cuenta de Google Analytics y cualquier acceso remoto privilegiado.
- Factores aceptados: aplicación de autenticación o llave de seguridad. Mensajes de texto solo como último recurso `[por confirmar]`.
- Códigos de recuperación guardados en el gestor, no en correos.
- Estado: `[por confirmar si el administrador de WordPress tiene MFA hoy]`.

## 4. Privilegios mínimos
- Cada persona tiene la cuenta y el rol mínimos para su función (por ejemplo, Editor para contenido; Administrador solo para quien administra).
- Cuentas nominales; prohibido el uso de cuentas genéricas compartidas.
- Revisión de cuentas y roles al menos cada `[por definir; propuesta trimestral]`.
- La URL del administrador se modifica y se oculta el escritorio cuando corresponda (A2 5.02.a.ii) `[por confirmar]`.

## 5. Secretos técnicos (claves y tokens)
- Las claves de API y los tokens **no se guardan en la base de datos ni en el código ni en la documentación**. Se definen como constantes en `wp-config.php` o como variables de entorno del servidor, con acceso restringido (decisión DS-11 del [[ADR-Hibrido]]).
- Rotación: toda clave o token que estuvo almacenado en la base de datos se rota y se documenta en acta; plan y fecha: `[por confirmar con TIC y el dueño del proyecto]`.
- Prohibido pegar secretos en tickets, chats o notas.

## 6. Altas, traspasos y bajas
1. Alta: solicitud del jefe inmediato, aprobación de TIC, rol mínimo, MFA activado.
2. Traspaso: entrega de credenciales institucionales mediante el gestor y acta firmada; cambio de contraseña al recibir.
3. Baja o fin de contrato: desactivación el mismo día; revocación de tokens y accesos de terceros; rotación de las claves compartidas.

## 7. Acta de lectura y aceptación
Cada persona con acceso lee la política y firma un acta de aceptación al recibir el acceso y tras cada actualización.

| Nombre | Cargo | Sistemas | Fecha | Firma |
|---|---|---|---|---|
| `[por confirmar]` | | | | |

## 8. Incidentes
Reporte inmediato de contraseñas comprometidas, pérdida de dispositivos o accesos sospechosos a `[canal por confirmar]`. Procedimiento de respuesta: `[por definir con el área de seguridad]`.

## 9. Responsables

| Rol | Titular |
|---|---|
| Aprobación | `[por confirmar]` |
| Administración de accesos | `[por confirmar]` |
| Seguridad de la información | `[por confirmar]` |
| Auditoría del cumplimiento | `[por confirmar]` |
