---
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, qa]
adaptado: 2026-10-26
---

# Informe de Issues para GitHub - Auth/Registro
Fecha: 2026-02-18
Proyecto: Catalogo-Kelor

## Issue 1 - Endpoints de escritura expuestos sin autenticacion (impacto directo en produccion)

### Titulo sugerido
`[Critical][Security] Endpoints mutables accesibles sin autenticacion permiten escrituras en BD`

### Severidad
Critical

### Descripcion
Se reanalizo el incidente y se confirma que el riesgo no es solo configuracion de ambiente.
Existen endpoints de escritura en el backend MVC accesibles sin autenticacion ni anti-forgery, lo que permite ejecutar operaciones de mutacion directamente contra `https://www.kelororiginalclothing.com`.

### Evidencia tecnica en codigo
- No hay filtro global de autorizacion:
  - `backend/CapaPresentacionTienda/App_Start/FilterConfig.cs:10` solo registra `HandleErrorAttribute`.
- No se observan atributos `[Authorize]` en controladores de tienda/cliente/carrito.
- Endpoints mutables publicados como `[HttpPost]` sin protecciones:
  - `backend/CapaPresentacionTienda/Controllers/ClienteController.cs:118` `CLIENTE_INSERTAR_TIENDA_WEB`
  - `backend/CapaPresentacionTienda/Controllers/ClienteController.cs:130` `CLIENTE_ELIMINAR_TIENDA_WEB`
  - `backend/CapaPresentacionTienda/Controllers/ClienteController.cs:346` `CLIENTE_MODIFICAR_CLAVE_TIENDA_WEB`
  - `backend/CapaPresentacionTienda/Controllers/ClienteController.cs:724` `CLIENTE_TEMPORAL_PAGINA_INSERTAR_WEB`
  - `backend/CapaPresentacionTienda/Controllers/CarritoController.cs:43` `TIENDA_CARRITO_INSERTAR_WEB`

### Evidencia de ejecucion anonima (sin sesion)
Pruebas de 2026-02-19 desde cliente sin cookies/autenticacion:
- `POST /Cliente/CLIENTE_ELIMINAR_TIENDA_WEB` con codigo aleatorio -> `{"resultado":false,"mensaje":"El cliente no existe"}`
- `POST /Carrito/TIENDA_CARRITO_CLIENTE_ELIMINAR_PRODUCTO_WEB` con ids aleatorios -> `{"respuesta":false,"mensaje":""}`
- `POST /Cliente/CLIENTE_TEMPORAL_PAGINA_INSERTAR_WEB` -> `{"resultado":1,"mensaje":"CT7336              "}` (se genero identificador temporal; evidencia de escritura)

### Resultado actual
Un actor no autenticado puede invocar endpoints de mutacion en produccion.

### Resultado esperado
Todo endpoint de escritura debe requerir autenticacion/autorizacion y controles anti-abuso.

### Causa raiz
- Falta de control de acceso en endpoints de escritura.
- Ausencia de validacion anti-CSRF / origen para operaciones mutables.
- Ausencia de separacion fuerte entre entornos (`qa` vs `prod`) en configuracion de frontend.

### Acciones recomendadas
- Backend:
  - Aplicar `[Authorize]` a endpoints mutables que no deban ser publicos.
  - Mantener solo los endpoints realmente anonimos (por ejemplo, cliente temporal) y agregar rate limit + anti-automation.
  - Incorporar anti-forgery/token de sesion para mutaciones desde navegador.
  - Validar `Origin`/`Referer` y registrar auditoria de cambios sensibles.
- Infraestructura:
  - WAF/rate limiting por IP y ruta.
  - Alertas por picos en endpoints mutables.
- Entornos:
  - Definir targets explicitos `local`, `qa`, `prod`.
  - Evitar que `remote` en desarrollo apunte a prod por defecto.

### Criterios de aceptacion
- Ningun endpoint sensible de escritura acepta peticiones anonimas.
- Endpoints anonimos permitidos tienen rate limit y controles de abuso.
- Pruebas de seguridad verifican rechazo 401/403 en mutaciones protegidas.
- Entorno de QA separado y documentado para pruebas funcionales.

---

## Issue 2 - Credenciales en texto plano en URL de activacion

### Titulo sugerido
`[Critical][Security] El correo de activacion incluye password en query string (PWS)`

### Severidad
Critical

### Descripcion
El flujo legacy de activacion envia un enlace con:
`?USER=<correo>&PWS=<clave>&Codigo=<telefono>`
Esto expone credenciales en texto plano via URL.

### Evidencia tecnica
- En backend se construye el enlace asi:
  - `backend/CapaPresentacionTienda/Controllers/ClienteController.cs:540`
  - Formato observado: `https://www.kelororiginalclothing.com/?USER=...&PWS=...&Codigo=...`

### Riesgo
- Exposicion de password en:
  - historial de navegador,
  - logs de servidor/proxy/CDN,
  - herramientas de analitica y referer,
  - capturas o reenvio del enlace.
- Potencial compromiso de cuentas.

### Pasos para reproducir
1. Crear cuenta nueva.
2. Revisar correo de activacion recibido.
3. Verificar query params `USER`, `PWS`, `Codigo` en URL.

### Resultado actual
La clave del usuario viaja en URL.

### Resultado esperado
Nunca transportar credenciales en URL.

### Causa raiz
Diseno legacy de activacion basado en query string con datos sensibles.

### Solucion recomendada
- Reemplazar `USER/PWS/Codigo` por token de activacion de un solo uso:
  - token aleatorio,
  - hash almacenado en DB,
  - expiracion corta (por ejemplo 15-30 min),
  - invalidacion tras uso.
- Endpoint de activacion:
  - `POST /Cliente/ActivarConToken` (sin password).
- El login debe ocurrir despues de activar, ingresando clave en formulario seguro.

### Acciones de contencion inmediatas
- Rotar/forzar cambio de clave para cuentas creadas mediante enlace inseguro.
- Limpiar logs que puedan contener URLs con `PWS`.
- Revocar enlaces de activacion previos.

### Criterios de aceptacion
- No existe ningun flujo que exponga password en URL.
- Activacion funciona exclusivamente por token seguro.
- Auditoria de logs sin datos sensibles en query string.
