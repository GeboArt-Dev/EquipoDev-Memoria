---
tipo: qa
proyecto: "Kelor Original Clothing"
estado: no determinado
fecha: null
tags: [kelor-original-clothing, qa]
adaptado: 2026-10-26
---

# Auditoria README Frontend vs realidad de codigo

Fecha: 2026-04-11
Criterio: presencia de anclas tecnicas principales (codigo/rutas/config).

## [VIGENTE] 2026-04-08 WhatsApp solo desde enlace de agente (3/3)
- OK token: wa_src -> frontend\components\cart\CartCheckoutView.tsx:1806:      readSearchParam(searchParams, ["wa_src", "wa_source"])
- OK token: WhatsappEntryPage -> frontend\app\[locale]\w\[alias]\page.tsx:25:export default async function WhatsappEntryPage({ params, searchParams }: PageProps) {
- OK token: KELOR_WA_SOURCE -> frontend\proxy.ts:8:const whatsappSourceCookieName = "KELOR_WA_SOURCE";

## [VIGENTE] 2026-03-17 Modelo de comprobante y certificacion AZUL (3/3)
- OK token: modelo-comprobante -> frontend\lib\routes.ts:77:    es: "modelo-comprobante",
- OK token: CompliancePage -> frontend\app\[locale]\[slug]\page.tsx:4:import CompliancePage from "@/components/compliance/CompliancePage";
- OK token: getCompliancePage -> frontend\components\compliance\CompliancePage.tsx:13:  getCompliancePage,

## [VIGENTE] 2026-03-10 Carrito sin cuenta + registro existente (3/3)
- OK token: existingRegisterRequestOtp -> frontend\src\services\endpoints.ts:68:    existingRegisterRequestOtp: "Cliente/CLIENTE_REGISTRO_EXISTENTE_SOLICITAR_OTP_WEB",
- OK token: CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB -> frontend\src\services\endpoints.ts:71:    whatsappRegisterOrder: "Cliente/CLIENTE_WHATSAPP_REGISTRO_PEDIDO_WEB",
- OK token: whatsappExistingCustomer -> frontend\components\cart\CartCheckoutView.tsx:439:    whatsappExistingCustomer: "I bought before at KELOR",

## [VIGENTE] 2026-03-16 Agentes WhatsApp por vendedor (3/3)
- OK token: KELOR_WA_ALIAS -> frontend\proxy.ts:7:const whatsappAliasCookieName = "KELOR_WA_ALIAS";
- OK token: AGENTE_ALIAS -> frontend\components\cart\CartCheckoutView.tsx:3930:        AGENTE_ALIAS: resolvedWhatsappAgent?.alias ?? "",
- OK token: VENDEDOR_ID -> frontend\components\cart\CartCheckoutView.tsx:3931:        VENDEDOR_ID: resolvedWhatsappAgent?.vendedorId

## [VIGENTE] 2026-03-10 Regla telefono solo numeros (3/3)
- OK token: normalizePhoneDigits -> frontend\src\lib\auth-store.ts:135:function normalizePhoneDigits(phone: string) {
- OK token: replace(/\D/g -> frontend\src\hooks\usePriceTierAccess.ts:139:    const onlyDigits = normalized.replace(/\D/g, "");
- OK token: ^\d{10,15}$ -> frontend\components\cart\CartCheckoutView.tsx:1633:        if (!/^\d{10,15}$/.test(item.telefono)) return false;

## [VIGENTE] 2026-03-07 Pickup / Recogida (3/3)
- OK token: checkoutModes -> frontend\components\cart\CartCheckoutView.tsx:63:  checkoutModes?: string[];
- OK token: defaultCheckoutMode -> frontend\app\[locale]\[slug]\page.tsx:523:        defaultCheckoutMode={publicConfig.defaultCheckoutMode}
- OK token: TIPO_DIRECCION -> frontend\components\cart\CartCheckoutView.tsx:1279:    normalizeCheckoutMode(record.TIPO_DIRECCION) ||

## [VIGENTE] 2026-03-05 Recuperacion de clave (3/3)
- OK token: AuthPasswordRecoveryView -> frontend\app\[locale]\[slug]\page.tsx:8:import AuthPasswordRecoveryView from "@/components/auth/AuthPasswordRecoveryView";
- OK token: requestPasswordReset -> frontend\src\lib\auth-store.ts:647:export async function requestPasswordReset(
- OK token: resetPasswordWithToken -> frontend\components\auth\AuthPasswordRecoveryView.tsx:11:  resetPasswordWithToken,

## [VIGENTE] 2026-03-06 Login cuenta anulada (2/2)
- OK token: ACCOUNT_DEACTIVATED_ADMIN -> frontend\app\api\auth\refresh\route.ts:25:  if (normalized.includes("ACCOUNT_DEACTIVATED_ADMIN")) {
- OK token: account_deactivated_admin -> frontend\components\auth\AuthEntryView.tsx:231:    case "account_deactivated_admin":

## [VIGENTE] 2026-03-06 Baja de cuenta web en perfil (3/3)
- OK token: CLIENTE_BAJA_WEB_SOLICITAR_OTP -> frontend\src\services\endpoints.ts:78:    selfDeactivateOtpRequest: "Cliente/CLIENTE_BAJA_WEB_SOLICITAR_OTP",
- OK token: CLIENTE_BAJA_WEB_CONFIRMAR -> frontend\src\services\endpoints.ts:79:    selfDeactivateConfirm: "Cliente/CLIENTE_BAJA_WEB_CONFIRMAR",
- OK token: Dar de baja cuenta -> frontend\components\account\AccountProfileView.tsx:204:    deactivateAccount: "Dar de baja cuenta",

## [VIGENTE] 2026-03-04 Pasarela AZUL PaymentPage (3/3)
- OK token: payments/azul/prepare -> frontend\src\services\endpoints.ts:6:    azulPrepare: "payments/azul/prepare",
- OK token: payments/azul/confirm -> frontend\src\services\endpoints.ts:7:    azulConfirm: "payments/azul/confirm",
- OK token: azulDebug -> frontend\components\cart\CartCheckoutView.tsx:1864:  const azulDebugMode = React.useMemo(

## [VIGENTE] 2026-03-05 Configuracion publica tipada (3/3)
- OK token: cartBulkPricingEnabled -> frontend\src\services\public-config.ts:10:  cartBulkPricingEnabled?: boolean;
- OK token: api/public/config/version -> frontend\src\services\public-version.ts:11:  config: "api/public/config/version",
- OK token: versionToken -> frontend\src\services\public-config.ts:228:    const versionToken = String(versionResponse?.version ?? "").trim();

## [VIGENTE] 2026-03-16 Disponibilidad horaria WhatsApp (3/3)
- OK token: whatsappAvailability -> frontend\components\cart\CartCheckoutView.tsx:76:  whatsappAvailability?: {
- OK token: availableNow -> frontend\src\services\public-config.ts:21:    availableNow?: boolean;
- OK token: WHATSAPP -> frontend\components\cart\CartCheckoutView.tsx:837:  checkoutChannel: "" | "WEB" | "WHATSAPP";

## [VIGENTE] 2026-03-16 Contenido legal editable (3/3)
- OK token: legalContent -> frontend\src\services\public-config.ts:32:  legalContent?: {
- OK token: legalContentUpdatedAt -> frontend\app\[locale]\[slug]\page.tsx:666:            ? publicConfig.legalContentUpdatedAt?.terms
- OK token: simple-markdown -> frontend\components\compliance\CompliancePage.tsx:5:import { renderSimpleMarkdown } from "@/src/lib/simple-markdown";

## [VIGENTE] 2026-03-17 Footer administrable (3/3)
- OK token: api/public/footer -> frontend\src\services\content.ts:95:      ? `api/public/footer?locale=${encodeURIComponent(String(locale))}&v=${encodeURIComponent(versionToken)}`
- OK token: SocialLinks -> frontend\components\SocialLinks.tsx:3:type SocialLinksProps = {
- OK token: footer?locale -> frontend\src\services\content.ts:95:      ? `api/public/footer?locale=${encodeURIComponent(String(locale))}&v=${encodeURIComponent(versionToken)}`

