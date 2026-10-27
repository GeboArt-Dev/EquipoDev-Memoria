---
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, qa]
adaptado: 2026-10-26
---

# Auditoria README.TECNICO vs realidad de codigo

Fecha: 2026-04-11
Criterio: presencia de anclas tecnicas (codigo/config/scripts).

## [VIGENTE] 2026-03-17 Comprobante real de pago web (3/3)
- OK token: AZUL_PAGO_CONFIRMAR_WEB -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3631:        public JsonResult AZUL_PAGO_CONFIRMAR_WEB(AzulPagoConfirmarRequest request)
- OK token: TrySendPaymentReceiptEmail -> backend\CapaPresentacionTienda\Controllers\ClienteController.cs:3135:        public bool TrySendPaymentReceiptEmail(PaymentReceiptEmailModel model, out string mensaje)
- OK token: paymentReceiptEmailSent -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:5384:            diagnostic["paymentReceiptEmailSent"] = receiptEmailSent;

## [VIGENTE] 2026-03-17 Correos backoffice unificados (3/3)
- OK token: SendEmail_Delivery_Facturado_Etapa_2 -> backend\CapaPresentacionAdmin\Controllers\PedidosController.cs:1556:                ECC.SendEmail_Delivery_Facturado_Etapa_2(
- OK token: TrySendPickupReadyEmail -> backend\CapaPresentacionAdmin\Controllers\PedidosController.cs:1459:                    bool correoEnviado = correoController.TrySendPickupReadyEmail(correoCliente, codigoRetiro, "Este codigo es valido por 1 semana.", out mensajeCorreo);
- OK token: FACTURA_ENVIO_BUSCAR_WEB -> backend\CapaDatos\CD_Factura_Envio.cs:195:        public List<Factura_Envio> FACTURA_ENVIO_BUSCAR_WEB(string CODIGO)

## [VIGENTE] 2026-03-17 Contenido legal ampliado (3/3)
- OK token: LEGAL_SHIPPING_CONTENT_ES -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:51:        private const string ParamLegalShippingContentEs = "LEGAL_SHIPPING_CONTENT_ES";
- OK token: LEGAL_RETURNS_UPDATED_AT -> backend\CapaPresentacionTienda\Controllers\PublicController.cs:53:        private const string ParamLegalReturnsUpdatedAt = "LEGAL_RETURNS_UPDATED_AT";
- OK token: TIENDA_CONTENIDO_LEGAL_GUARDAR_WEB -> backend\CapaPresentacionAdmin\ecommerce.context.js:20:        legalGuardar: '/Ecommerce/TIENDA_CONTENIDO_LEGAL_GUARDAR_WEB',

## [VIGENTE] 2026-03-16 Trazabilidad WhatsApp + enlaces (4/4)
- OK token: CLIENTE_WHATSAPP_CONTACTO_REGISTRAR_WEB -> backend\CapaDatos\CD_Clientes.cs:3430:        public bool CLIENTE_WHATSAPP_CONTACTO_REGISTRAR_WEB(
- OK token: CLIENTE_WHATSAPP_CONTACTO_CONSULTA_WEB -> backend\CapaNegocio\CN_Clientes.cs:514:        public List<Cliente_Whatsapp_Contacto> CLIENTE_WHATSAPP_CONTACTO_CONSULTA_WEB(int TOP)
- OK token: APP_CLIENTE_WHATSAPP_CONTACTO -> backend\CapaDatos\CD_Clientes.cs:21:        private const string WHATSAPP_CONTACT_TABLE = "dbo.APP_CLIENTE_WHATSAPP_CONTACTO";
- OK file: backend/Database/2026-03-16_cliente_whatsapp_contacto.sql

## [VIGENTE] 2026-03-16 Hotfix SQL USUARIO_CB (4/4)
- OK token: USUARIO_BUSCAR_WEB -> backend\CapaDatos\CD_Usuario.cs:414:        public List<Usuario> USUARIO_BUSCAR_WEB(string USUARIO_ID)
- OK token: ReadBool -> backend\CapaDatos\CD_Usuario.cs:44:        private static bool ReadBool(object value, [CallerMemberName] string caller = null)
- OK token: USUARIO_CB -> backend\CapaEntidad\Usuario.cs:130:        public bool USUARIO_CB { get; set; }
- OK file: backend/Database/2026-03-16_fix_usuario_sp_usuario_cb_runtime.sql

## [VIGENTE] 2026-03-16 Agentes WhatsApp vinculados a vendedores (3/3)
- OK token: WHATSAPP_AGENTES -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:35:        private const string ParamWhatsappAgents = "WHATSAPP_AGENTES";
- OK token: TIENDA_WHATSAPP_AGENTES_CONSULTA_WEB -> backend\CapaPresentacionAdmin\ecommerce.context.js:15:        whatsappAgentesConsulta: '/Ecommerce/TIENDA_WHATSAPP_AGENTES_CONSULTA_WEB',
- OK token: TIENDA_WHATSAPP_AGENTES_GUARDAR_WEB -> backend\CapaPresentacionAdmin\ecommerce.whatsapp.js:1047:                url: (ecommerceUrls.whatsappAgentesGuardar || "/Ecommerce/TIENDA_WHATSAPP_AGENTES_GUARDAR_WEB"),

## [VIGENTE] 2026-03-16 Ambiente global E-commerce (3/3)
- OK token: ECOMMERCE_ENVIRONMENT -> backend\CapaPresentacionAdmin\ecommerce.js:1341:                    ECOMMERCE_ENVIRONMENT: ecommerceEnvironment,
- OK token: ECOMMERCE_FRONTEND_BASE_URL_TEST -> backend\CapaPresentacionTienda\Web.Staging.config:11:		<add key="ECOMMERCE_FRONTEND_BASE_URL_TEST" value="https://tiendabackendtest.kelororiginalclothing.com"
- OK token: AZUL_PAYMENT_MODE -> backend\CapaPresentacionTienda\Web.config:34:	  <add key="AZUL_PAYMENT_MODE" value="TEST" />

## [VIGENTE] 2026-03-10 Flujo sin cuenta WhatsApp + OTP (4/4)
- OK token: CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB -> backend\CapaPresentacionTienda\Controllers\ClienteController.cs:1362:        public JsonResult CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB(
- OK token: CLIENTE_REGISTRO_EXISTENTE_SOLICITAR_OTP_WEB -> backend\CapaPresentacionTienda\Controllers\ClienteController.cs:1105:        public JsonResult CLIENTE_REGISTRO_EXISTENTE_SOLICITAR_OTP_WEB(string CORREO, string CELULAR)
- OK token: CLIENTE_ORIGEN_MARCAR_WEB -> backend\CapaPresentacionTienda\Controllers\ClienteController.cs:1536:            bool origenOk = new CN_Clientes().CLIENTE_ORIGEN_MARCAR_WEB(
- OK file: backend/Database/2026-03-10_cliente_origen_canal.sql

## [PARCIAL] 2026-03-10 Telefono solo numeros (2/3)
- MISS token: OnlyDigits
- OK token: ^\\d{10,15}$ -> backend\CapaPresentacionTienda\Controllers\PublicController.cs:1445:            return Regex.IsMatch(NormalizeText(value), "^\\d{10,15}$");
- OK token: CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB -> backend\CapaPresentacionTienda\Controllers\ClienteController.cs:1362:        public JsonResult CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB(

## [VIGENTE] 2026-03-10 Carga carrito CT[YY]##### (3/3)
- OK token: CATALOGO_CARRITO_CARGAR_PEDIDO_WEB -> backend\CapaNegocio\CN_Catalogo.cs:18:        public bool CATALOGO_CARRITO_CARGAR_PEDIDO_WEB(Catalogo obj, out string Mensaje)
- OK token: TIENDA_CARRITO_WEB -> backend\CapaDatos\CD_Carrito.cs:75:IF OBJECT_ID('dbo.TIENDA_CARRITO_WEB', 'U') IS NULL
- OK token: ExecuteCatalogoCarritoCargarPedido -> backend\CapaDatos\CD_Catalogo.cs:375:        private static bool ExecuteCatalogoCarritoCargarPedido(

## [VIGENTE] 2026-03-19 Secuencia anual carrito (4/4)
- OK token: APP_SECUENCIA_ANUAL -> backend\CapaDatos\CD_Pedidos.cs:2470:        private const string AnnualSequenceTable = "dbo.APP_SECUENCIA_ANUAL";
- OK token: CT -> backend\FrontEnd\package-lock.json:697:      "integrity": "sha512-OWND8ei3VtNC9h7V60qff3SVobHr996CTwgxubgyQYEpg290h9J0buyECNNJexkFm5sOajh5G116RYA1c8ZMSw==",
- OK token: D5 -> backend\CapaClienteTienda\CapaClienteTienda.csproj:11:    <ProjectGuid>{83D957F9-3147-42AD-9611-21E5DD579790}</ProjectGuid>
- OK file: backend/Database/2026-03-19_secuencia_anual_carrito.sql

## [VIGENTE] 2026-03-09 Normalizacion flags permisos (4/4)
- OK token: TraceWarning -> backend\CapaDatos\CD_Usuario.cs:35:            Trace.TraceWarning(
- OK token: USUARIO_BUSCAR_WEB -> backend\CapaPresentacionAdmin\Controllers\AccesoController.cs:76:                oUsuario = new CN_Usuario().USUARIO_BUSCAR_WEB(usuarioBase.CODIGO_ID.ToString()).FirstOrDefault();
- OK token: USUARIO_CONSULTAR_WEB -> backend\CapaNegocio\CN_Usuario.cs:44:        public List<Usuario> USUARIO_CONSULTAR_WEB()
- OK file: backend/Database/2026-03-09_usuario_flags_not_null.sql

## [VIGENTE] 2026-03-06 Login cuenta anulada/inactiva (3/3)
- OK token: ACCOUNT_DEACTIVATED_ADMIN -> backend\CapaDatos\CD_Clientes.cs:3058:                                Mensaje = "ACCOUNT_DEACTIVATED_ADMIN";
- OK token: ANULADO -> backend\CapaPresentacionTienda\Controllers\AccesoController.cs:353:            bool nombreAnulado = string.Equals(NormalizeText(cliente.NOMBRE), "ANULADO", StringComparison.OrdinalIgnoreCase);
- OK token: ACTIVO -> backend\CapaPresentacionTienda\Controllers\ClienteController.cs:687:                .CLIENTE_CONSULTA_ACTIVO_WEB()

## [VIGENTE] 2026-03-05 Recuperacion de clave tokenizada (4/4)
- OK token: CLIENTE_RECUPERAR_CLAVE_SOLICITAR_WEB -> backend\CapaPresentacionTienda\Controllers\ClienteController.cs:2265:        public JsonResult CLIENTE_RECUPERAR_CLAVE_SOLICITAR_WEB(string CORREO)
- OK token: CLIENTE_RECUPERAR_CLAVE_CON_TOKEN_WEB -> backend\CapaPresentacionTienda\Controllers\ClienteController.cs:2361:        public JsonResult CLIENTE_RECUPERAR_CLAVE_CON_TOKEN_WEB(string TOKEN, string CLAVE)
- OK token: APP_CLIENTE_PASSWORD_RESET_TOKEN -> backend\CapaDatos\CD_Clientes.cs:16:        private const string PASSWORD_RESET_TOKEN_TABLE = "dbo.APP_CLIENTE_PASSWORD_RESET_TOKEN";
- OK file: backend/Database/2026-03-05_cliente_password_reset_token.sql

## [VIGENTE] 2026-03-07 Recuperacion clave reactivacion admin (3/3)
- OK token: CLIENTE_ACTIVAR_DESACTIVAR_WEB -> backend\CapaDatos\CD_Clientes.cs:1208:        public bool CLIENTE_ACTIVAR_DESACTIVAR_WEB(Cliente obj, out string Mensaje)
- OK token: BAJA_ACTIVA -> backend\CapaDatos\CD_Clientes.cs:2178:WHERE BAJA_ACTIVA = 1
- OK token: Trace -> backend\CapaDatos\CD_Usuario.cs:35:            Trace.TraceWarning(

## [VIGENTE] 2026-03-07 Pickup / Recogida en tienda (6/6)
- OK token: FACTURA_RECOGIDA_LOCAL_ENTREGAR_WEB -> backend\CapaNegocio\CN_Factura_Recogida.cs:68:        public bool FACTURA_RECOGIDA_LOCAL_ENTREGAR_WEB(Factura_Recogida obj, out string Mensaje)
- OK token: CODIGO_RETIRO -> backend\CapaEntidad\Factura_Recogida.cs:43:        public string CODIGO_RETIRO { get; set; }
- OK token: pickup_override_admin -> backend\CapaDatos\CD_Factura_Recogida.cs:1136:        'pickup_override_admin',
- OK file: backend/Database/2026-03-07_factura_recogida_pickup_code.sql
- OK file: backend/Database/2026-03-18_factura_recogida_pickup_expiracion.sql
- OK file: backend/Database/2026-03-07_factura_recogida_pickup_auditoria.sql

## [VIGENTE] 2026-03-09 Pickups web pagados reutilizan PEDIDOS_WEB (3/3)
- OK token: PEDIDOS_PEDIDO_INSERTAR_RECOGIDA_WEB -> backend\CapaNegocio\CN_Pedidos.cs:131:        public int PEDIDOS_PEDIDO_INSERTAR_RECOGIDA_WEB(Pedidos obj, out string Mensaje)
- OK token: WEB_PICKUP -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:2001:            return "[WEB_PICKUP]|TIENDA_ORDEN=" + NormalizeText(tiendaOrdenCodigo);
- OK token: PEDIDOS_WEB_SYSTEM_USER_ID -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:4382:                string systemUserId = NormalizeText(ReadSetting("PEDIDOS_WEB_SYSTEM_USER_ID", "1"));

## [VIGENTE] 2026-03-04 BannerGallery Home (3/3)
- OK token: TIENDA_BANNER_HOME_CONSULTA_WEB -> backend\CapaPresentacionAdmin\ecommerce.context.js:21:        bannerHomeConsulta: '/Ecommerce/TIENDA_BANNER_HOME_CONSULTA_WEB',
- OK token: TIENDA_BANNER_HOME_PRODUCTO_BUSCAR_WEB -> backend\CapaPresentacionAdmin\ecommerce.context.js:22:        bannerProductoBuscar: '/Ecommerce/TIENDA_BANNER_HOME_PRODUCTO_BUSCAR_WEB',
- OK token: HOME_BANNER_PRODUCT_CODES -> backend\CapaPresentacionTienda\Controllers\PublicController.cs:28:        private const string ParamHomeBannerCodes = "HOME_BANNER_PRODUCT_CODES";

## [VIGENTE] 2026-03-04 E-commerce admin modular (3/3)
- OK token: Ecommerce_Configuraciones -> backend\CapaPresentacionAdmin\Views\Ecommerce\_EcommerceHeader.cshtml:15:                <a href="/Ecommerce/Ecommerce_Configuraciones" id="btnEcommerceConfiguraciones" class="btn btn-outline-dark btn-sm ecommerce-nav-btn"><i class="fas fa-sliders-h me-1"></i>Configuraciones</a>
- OK token: Ecommerce_Contenido -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:2710:        public ActionResult Ecommerce_Contenido()
- OK token: RenderEcommerceModule -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:2172:        private ActionResult RenderEcommerceModule(string module)

## [PARCIAL] 2026-03-05 Parametros tipados/cache publico (2/3)
- OK token: TIENDA_PARAMETRO_TRY_OBTENER_WEB -> backend\CapaNegocio\CN_Configuracion.cs:39:        public bool TIENDA_PARAMETRO_TRY_OBTENER_WEB(string CLAVE, out string VALOR)
- OK token: PUBLIC_CONFIG_VERSION -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:30:        private const string ParamPublicConfigVersion = "PUBLIC_CONFIG_VERSION";
- MISS token: /api/public/config/version

## [VIGENTE] 2026-03-07 AZUL diagnostico comparativo hash (3/3)
- OK token: authHashVariantCurrent -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3517:                diagnostic["authHashVariantCurrent"] = BuildFingerprint(authHash);
- OK token: authHashVariantDocLiteralSha512Utf8 -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3519:                diagnostic["authHashVariantDocLiteralSha512Utf8"] = BuildFingerprint(authHashDocLiteralSha512Utf8);
- OK token: authSeedFingerprint -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3516:                diagnostic["authSeedFingerprint"] = BuildFingerprint(authSeed);

## [VIGENTE] 2026-03-07 AZUL OrderNumber 15 (3/3)
- OK token: BuildOrderNumber -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:1318:        private static string BuildOrderNumber(string clienteId)
- OK token: orderNumberLength -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3479:            diagnostic["orderNumberLength"] = orderNumber.Length;
- OK token: yyMMddHHmmssfff -> backend\CapaPresentacionAdmin\Controllers\Producto_TipoController.cs:40:                    DateTime.UtcNow.ToString("yyyyMMddHHmmssfff", CultureInfo.InvariantCulture),

## [VIGENTE] 2026-03-07 AZUL request/response modes (3/3)
- OK token: AZUL_AUTH_HASH_MODE_REQUEST_TEST -> backend\CapaPresentacionTienda\Web.config:53:	  <add key="AZUL_AUTH_HASH_MODE_REQUEST_TEST" value="HMAC_UTF8_PAYLOAD" />
- OK token: AZUL_AUTH_HASH_MODE_RESPONSE_TEST -> backend\CapaPresentacionTienda\Web.config:55:	  <add key="AZUL_AUTH_HASH_MODE_RESPONSE_TEST" value="HMAC_UNICODE_PAYLOAD_UTF8_KEY" />
- OK token: HMAC_UNICODE_PAYLOAD_UTF8_KEY -> backend\CapaPresentacionTienda\Web.config:55:	  <add key="AZUL_AUTH_HASH_MODE_RESPONSE_TEST" value="HMAC_UNICODE_PAYLOAD_UTF8_KEY" />

## [VIGENTE] 2026-03-09 AZUL retorno local HTTP + diagnostic (3/3)
- OK token: http://localhost:3000 -> backend\CapaPresentacionTienda\Web.config:23:	  <add key="ECOMMERCE_FRONTEND_BASE_URL" value="http://localhost:3000" />
- OK token: AZUL_ALLOWED_BASE_URLS -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3307:            string allowedBaseUrls = ReadSetting("AZUL_ALLOWED_BASE_URLS", string.Empty);
- OK token: diagnostic -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3001:                    diagnostic = new

## [VIGENTE] 2026-03-07 AZUL normalizacion endpoint oficial (3/3)
- OK token: pruebas.azul.com.do/paymentpage/Default.aspx -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:23:        private const string DefaultAzulPaymentUrlTest = "https://pruebas.azul.com.do/paymentpage/Default.aspx";
- OK token: ResolveAzulPaymentUrl -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:519:        private static string ResolveAzulPaymentUrl()
- OK token: paymentpage/Default.aspx -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:23:        private const string DefaultAzulPaymentUrlTest = "https://pruebas.azul.com.do/paymentpage/Default.aspx";

## [VIGENTE] 2026-03-05 Diagnostico previo a redireccion AZUL (3/3)
- OK token: AZUL_DIAGNOSTIC_ENABLED -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3217:                                     NormalizeToggle(ReadSetting("AZUL_DIAGNOSTIC_ENABLED", "0"), "0") == "1";
- OK token: authPayloadFingerprint -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3487:            diagnostic["authPayloadFingerprint"] = BuildFingerprint(authHashInput);
- OK token: authHashFingerprint -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3489:            diagnostic["authHashFingerprint"] = BuildFingerprint(authHash);

## [VIGENTE] 2026-03-07 Ajuste AZUL AuthHash + URL oficial (3/3)
- OK token: strictTestPaymentPage -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3482:            diagnostic["strictTestPaymentPage"] = false;
- OK token: ResolveReturnUrl -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:1205:        private static bool ResolveReturnUrl(
- OK token: allowedBaseUrlsUsed -> backend\CapaPresentacionTienda\Controllers\CarritoController.cs:3349:            diagnostic["allowedBaseUrlsUsed"] = mergedAllowedBaseUrls;

## [VIGENTE] 2026-03-16 Horario laboral checkout WhatsApp (3/3)
- OK token: WHATSAPP_BUSINESS_HOURS_ENABLED -> backend\CapaPresentacionTienda\Controllers\ClienteController.cs:23:        private const string ParamWhatsappBusinessHoursEnabled = "WHATSAPP_BUSINESS_HOURS_ENABLED";
- OK token: WHATSAPP_BUSINESS_HOURS_TIME_ZONE -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:45:        private const string ParamWhatsappBusinessHoursTimeZone = "WHATSAPP_BUSINESS_HOURS_TIME_ZONE";
- OK token: whatsappAvailability -> backend\CapaPresentacionTienda\Controllers\PublicController.cs:1689:                whatsappAvailability = whatsappBusinessHours,

## [VIGENTE] 2026-03-16 Contenido legal editable (4/4)
- OK token: TIENDA_CONTENIDO_LEGAL_CONSULTA_WEB -> backend\CapaPresentacionAdmin\ecommerce.js:926:                url: (ecommerceUrls.legalConsulta || "/Ecommerce/TIENDA_CONTENIDO_LEGAL_CONSULTA_WEB"),
- OK token: TIENDA_CONTENIDO_LEGAL_GUARDAR_WEB -> backend\CapaPresentacionAdmin\ecommerce.js:998:                url: (ecommerceUrls.legalGuardar || "/Ecommerce/TIENDA_CONTENIDO_LEGAL_GUARDAR_WEB"),
- OK token: LEGAL_TERMS_CONTENT_ES -> backend\CapaPresentacionTienda\Controllers\PublicController.cs:42:        private const string ParamLegalTermsContentEs = "LEGAL_TERMS_CONTENT_ES";
- OK file: backend/Database/2026-03-16_tienda_parametro_valor_max.sql

## [PARCIAL] 2026-03-17 Footer administrable (2/3)
- OK token: FOOTER_CONTENT_CONFIG -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:59:        private const string ParamFooterContentConfig = "FOOTER_CONTENT_CONFIG";
- OK token: TIENDA_CONTENIDO_FOOTER_GUARDAR_WEB -> backend\CapaPresentacionAdmin\ecommerce.js:898:                url: (ecommerceUrls.footerGuardar || "/Ecommerce/TIENDA_CONTENIDO_FOOTER_GUARDAR_WEB"),
- MISS token: PublicController.Footer

## [PARCIAL] 2026-03-17 Renombre Oferta_Tienda -> Ecommerce (2/3)
- OK token: class EcommerceController -> backend\CapaPresentacionAdmin\Controllers\EcommerceController.cs:18:    public class EcommerceController : Controller
- OK token: Oferta_TiendaController -> backend\CapaPresentacionAdmin\Controllers\Oferta_TiendaController.cs:6:    public class Oferta_TiendaController : EcommerceController
- MISS token: Views/Ecommerce/Ecommerce.cshtml

