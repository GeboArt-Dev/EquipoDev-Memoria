---
tipo: adr
proyecto: "Municipalidad En Tus Manos"
estado: propuesto
fecha: 2026-11-06
tags: [metm, adr, api-directorio, arquitectura-tema]
---

# ADR 008 - Integración de API REST M2M y Gestión de Tokens en Tema Municipalidad

Enlace al proyecto: [[Municipalidad En Tus Manos 1]]

## 1. Contexto y Problemática

En el marco de la interoperabilidad interinstitucional con la Liga Municipal Dominicana (LMD), se desarrolló inicialmente la API REST M2M (`municipalidades/v1`) como un plugin independiente de WordPress (`metm-api-directorio`).

Al desplegar a producción mediante el mecanismo automatizado del proyecto, la integración técnica falló arrojando HTTP 404 (`rest_no_route`). El diagnóstico reveló una incompatibilidad operativa fundamental:
1. `[Seguro]` El repositorio Git del proyecto y su motor de despliegue continuo (`inc/theme-github-updater.php`) gestionan única y exclusivamente el árbol del tema activo (`wp-content/themes/municipalidad/`).
2. `[Seguro]` Cualquier componente ubicado en `wp-content/plugins/` no es versionado por el repositorio principal ni es desplegado automáticamente por las releases de GitHub.
3. `[Seguro]` La gestión de secretos mediante la edición manual de `wp-config.php` (`METM_API_DIRECTORIO_TOKEN`) introdujo fricción operativa innecesaria, retrasando la entrega del servicio y requiriendo privilegios de administración de archivos en el servidor de hosting.
4. `[Seguro]` El tema `municipalidad` no es un tema cosmético intercambiable, sino una aplicación monolítica institucional que concentra la lógica de negocio, Custom Post Types, taxonomías territoriales y módulos administrativos bajo el menú maestro `METM`.

Ante esto, la Dirección Técnica y el Dueño del Producto determinaron unificar la solución dentro del tema institucional, centralizando la configuración y el ciclo de vida del token criptográfico en el panel existente: **METM > Configuración Inicial** (`metm-setup-wizard`).

---

## 2. Decisión Arquitectónica

Se aprueba la migración de la API REST M2M (`municipalidades/v1`) y toda su infraestructura asociada desde un plugin aislado hacia el núcleo del tema `municipalidad`, ubicándola bajo la estructura modular `inc/api/`.

Asimismo, se implementa una interfaz gráfica nativa en **METM > Configuración Inicial** con las siguientes capacidades:
1. **Activación Modular (Toggle)**: Conmutador on/off para habilitar o deshabilitar la exposición de endpoints sin requerir desactivar código.
2. **Generación Criptográfica de Tokens M2M**: Generador de tokens de alta entropía (256 bits vía `bin2hex(random_bytes(32))`).
3. **Persistencia Hashing SHA-256**: Almacenamiento exclusivo del hash `hash('sha256', $token)` en `wp_options` (`metm_api_directorio_token_hash`), protegiendo el secreto ante posibles volcados o accesos no autorizados a la base de datos.
4. **Mecanismo de Revelado Único (One-Time Reveal)**: El token en texto claro se presenta en pantalla exactamente una vez tras su generación (mediante transient efímero en memoria de sesión de WP-Admin) con opción de copia al portapapeles. Posteriormente, solo se muestran los últimos 4 caracteres para auditoría (`metm_api_directorio_token_last_4`).
5. **Jerarquía Defensiva con Fallback a `wp-config.php`**: Si la constante `METM_API_DIRECTORIO_TOKEN` estuviese definida a nivel de servidor, el sistema la reconoce como autoridad prioritaria (entorno inmutable/DevOps), informando visualmente al administrador de dicha sobreescritura.
6. **Despliegue Atómico Automatizado**: Cada actualización del tema vía GitHub Updater despliega sincrónicamente tanto la interfaz de administración como los endpoints REST y sus reglas de seguridad.

### Componentes Afectados y Estructura de Archivos

```
wp-content/themes/municipalidad/
├── functions.php                       # Inclusión de inc/api/bootstrap.php
├── inc/
│   ├── theme-setup-wizard.php          # Renderizado de pestaña/tarjeta "API Directorio M2M"
│   └── api/                            # Módulo central de la API M2M
│       ├── bootstrap.php               # Inicializador del módulo API
│       ├── class-api-security.php      # Autenticación M2M, hash SHA-256, timing-attack protection
│       ├── class-api-cache.php         # Transients de 12h e invalidación reactiva
│       ├── class-api-schema.php        # Fallbacks CPTs y taxonomías
│       ├── admin/
│       │   └── class-api-admin.php     # Controlador de acciones admin (generar, revocar, toggle)
│       ├── controllers/
│       │   ├── class-rest-provincias.php
│       │   └── class-rest-entidades.php
│       ├── dto/
│       │   ├── class-provincia-dto.php
│       │   └── class-entidad-dto.php
│       └── services/
│           ├── class-territorio-service.php
│           └── class-entidad-service.php
```

---

## 3. Alternativas Descartadas

| Alternativa | Justificación Técnica del Descarte |
| :--- | :--- |
| **Mantener Plugin Externo y Crear Submódulo Git** | `[Seguro]` Aumenta la complejidad operativa de despliegue en producción. El servidor de producción no clona submódulos Git recursivos; el updater (`theme-github-updater.php`) descarga únicamente el release `.zip` del repositorio del tema. |
| **Almacenar Token en Texto Plano en `wp_options`** | `[Seguro]` Inaceptable según directrices OWASP y estándares gubernamentales dominicanos. Un atacante con acceso a respaldos SQL o SQLi parcial obtendría inmediatamente las credenciales M2M institucionales. |
| **Exigir Configuración Únicamente en `wp-config.php`** | `[Seguro]` Genera dependencia de administradores de sistemas para la rotación de credenciales y rompe el principio de auto-servicio operativo desde el panel de control de WordPress. |

---

## 4. Contratos de Datos y API

### 4.1 Endpoints Expuestos

Namespace canónico: `municipalidades/v1`

| Método | Ruta Canónica | Auth Requerida | Cache Transient | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/wp-json/municipalidades/v1/provincias` | `Bearer <token>` / `X-API-Key` | 12 horas | Listado jerárquico de las 32 provincias y municipios asociados. |
| `GET` | `/wp-json/municipalidades/v1/entidades` | `Bearer <token>` / `X-API-Key` | 12 horas | Directorio paginado de gobiernos locales (ayuntamientos y distritos). |

### 4.2 Parámetros y Filtros (`GET /entidades`)

- `provincia` (string, slug o nombre normalizado).
- `tipo` (string: `ayuntamiento` | `distrito_municipal` | `todos`).
- `per_page` (int, default: 20, max: 100).
- `page` (int, default: 1).

### 4.3 Formato Canónico de Errores

```json
{
  "code": "rest_invalid_token",
  "message": "Credencial de autenticacion invalida o revocada.",
  "data": {
    "status": 401
  }
}
```

```json
{
  "code": "rest_api_disabled",
  "message": "La API del Directorio Municipal se encuentra temporalmente inactiva.",
  "data": {
    "status": 403
  }
}
```

---

## 5. Arquitectura de Seguridad

1. **Entropía Criptográfica**: Generación de credenciales con `random_bytes(32)`, transformadas a hexadecimal mediante `bin2hex()` (cadena de 64 caracteres alfanuméricos).
2. **Almacenamiento Seguro (One-Way Hash)**:
   $$\text{HashGuardado} = \text{hash}(\text{'sha256'}, \text{TokenEnClaro})$$
   En la base de datos se guarda `metm_api_directorio_token_hash`. Nunca se persiste la versión en texto plano.
3. **Validación de Solicitudes (Timing-Attack Safe)**:
   El valor provisto en `Authorization: Bearer <token>` es hasheado con SHA-256 en tiempo de ejecución y comparado mediante:
   ```php
   hash_equals($stored_hash, hash('sha256', $provided_token))
   ```
4. **Protección CSRF en WP-Admin**:
   Todas las operaciones administrativas (toggle on/off, generación de token, revocación) están blindadas con `wp_nonce_field` y validadas con `check_admin_referer('metm_api_directorio_action')`.
5. **Control de Capacidades**: Restricción estricta de gestión a usuarios con capacidad `manage_options`.

---

## 6. Plan de Implementación

### Tareas Asignadas a `backend-dev`
- [ ] Crear la estructura modular `themes/municipalidad/inc/api/`.
- [ ] Portar los DTOs, servicios y controladores REST desde el plugin hacia `inc/api/`.
- [ ] Implementar `class-api-security.php` con soporte dual: validación de hash SHA-256 en `wp_options` y fallback a `METM_API_DIRECTORIO_TOKEN`.
- [ ] Implementar `class-api-admin.php` para manejar las peticiones POST de generación de token (`random_bytes(32)`), revocación y toggle de activación con validación estricta de nonces.
- [ ] Integrar la carga en `functions.php` condicionada a `is_readable`.

### Tareas Asignadas a `frontend-dev`
- [ ] Incorporar la tarjeta "API Directorio M2M (LMD)" en la plantilla `inc/theme-setup-wizard.php`.
- [ ] Renderizar el badge de estado en vivo (`Activo / Inactivo`), URLs canónicas y bloque de credencial.
- [ ] Implementar el panel de revelado único del token con botón interactivo de "Copiar al portapapeles" y modal de confirmación para regeneración/revocación.
- [ ] Asegurar accesibilidad WCAG 2.1 AA y consistencia visual con el sistema de estilos del tema `assets/css/metm-admin.css`.

### Tareas Asignadas a `qa-engineer`
- [ ] Validar la suite de pruebas funcionales para los endpoints `GET /provincias` y `GET /entidades`.
- [ ] Ejecutar prueba de regresión para verificar que la invalidación de caché se dispare al actualizar una entidad municipal.
- [ ] Probar casos extremos de seguridad: token revocado (401), token ausente (401), API deshabilitada por toggle (403), comparación con `hash_equals` resistente a temporización.
- [ ] Probar persistencia del despliegue simulando una actualización de tema vía GitHub Release.

---

## 7. Riesgos y Consecuencias

### Consecuencias Positivas
- `[Seguro]` Despliegue 100% continuo y desatendido: El tema viaja empaquetado con su API sin intervención manual en el servidor.
- `[Seguro]` Facilidad operativa para el usuario/administrador: Generación y rotación de credenciales con un solo clic desde el escritorio de WordPress.
- `[Seguro]` Cumplimiento estricto de seguridad: Los secretos no se graban en texto plano en la base de datos.
- `[Seguro]` Respaldo empresarial: Compatibilidad intacta con infraestructuras que definan la constante en `wp-config.php`.

### Riesgos y Mitigación
- **Riesgo:** Si un administrador recarga la página antes de copiar el token generado, no podrá volver a verlo en texto claro.
  - *Mitigación:* Se añade advertencia explícita en la UI indicando que la clave debe ser copiada de inmediato y se ofrece botón de regeneración instantánea si fuese necesario.
- **Riesgo:** Que el plugin antiguo `metm-api-directorio` siga activo simultáneamente en algún entorno de staging y registre rutas duplicadas.
  - *Mitigación:* El bootstrap del tema incorpora detección defensiva (`class_exists` o comprobación de ruta) para evitar colisión de namespaces REST.

---

ADR listo para aprobación del dueño.
