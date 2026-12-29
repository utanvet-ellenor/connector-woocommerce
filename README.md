=== Utánvét Ellenőr | ProteCOD ===
Contributors: ottoradics
Tags: cash on delivery,check,filter,utánvét,ellenőr,büntetés,protecod,szűrés
Tested up to: 7.2.0
Requires PHP: 8.1
License: GPLv3
License URI: http://www.gnu.org/licenses/gpl.html

Connect your WooCommerce site to our SaaS available at https://utanvet-ellenor.hu
[Register](https://utanvet-ellenor.hu/register) to obtain API keys.

== Description ==

### Installation
[Register](https://utanvet-ellenor.hu/register) to obtain API keys, then set them in the plugin's settings. The reputation threshold parameter is there to let you customize how strict should the filtering be. This is a number between -1 and +1.

### What is ProteCOD?

It is a SaaS provided by Utánvét Ellenőr Kft. from Hungary: a service which will let shop owners filter orders with Cash on Delivery coming from known fraudulent e-mail addresses.

ProteCOD is the international brand; in Hungarian, the service is called Utánvét Ellenőr.

### How does it work?

The idea behind the service is the following:
* Someone orders with Cash on Delivery payment method, but later refuses to accept the package from the courier.
* The shop owner flags this order with the custom order status `Rendelést nem vette át`.
* The plugin listens for orders entering this status.
* Once an order ends up in this status, the plugin sends the order's customer and delivery data to our service, accompanied by a `-1`.
* If the courier could hand over the package successfully, the shop owner flags the order with the stock order status `completed`. In this case the plugin sends the order's customer and delivery data to our service, accompanied by a `+1`.
* When someone with the same e-mail address would like to order (from the same or from another shop), this plugin can disable Cash on Delivery from available payment methods:
  * The user enters his e-mail address and leaves the `billing_email` input field.
  * The plugin sends the entered customer and delivery data to our service for verification.
  * The service returns a JSON response and if the customer reputation provided in this payload does not meet the minimum value set by the shop owner in the plugin settings (`Reputation threshold`), the plugin will disable the Cash on Delivery payment method.

### Checkout results and payment retries

Successful checks are cached for 30 minutes. Reusing a result does not extend its expiry, and placing an order does not delete it. Another order with the same customer data and settings in the same session can reuse the result during that period.

Before an order is created, server-side checkout validation reuses a matching result or performs the check if none exists. The order stores the full API response, the payment restriction decision, and the check time in `_uvb_connector_woocommerce_check_result`, with `schema_version` set to `1`. The existing `_uvb_connector_woocommerce_flag` field still stores the reason for compatibility with older integrations.

Draft orders use the current checkout result from the 30-minute cache or a new check. Their preliminary decision and reason are replaced when checkout saves the result; an unavailable check clears obsolete draft annotations.

After an order is placed, payment retries use its saved decision even after the checkout cache expires. These orders retain their original reason. If an older order has no saved decision, a payment retry checks it and saves the result for subsequent attempts. Thank-you pages and empty carts do not start frontend checks.

The saved result includes fingerprints of both the checked customer data and the order data at the time of saving. This lets an unchanged order reuse its decision when WooCommerce has replaced a virtual cart's shipping address with billing data. Checkout submissions still match against the checked customer data; later order changes do not update either fingerprint without a matching check.

### Checkout privacy notice

The checkout page shows a privacy notice below the email field, spanning its container’s width. The logo sits beside a short explanation of the automated assessment. It works with the classic checkout shortcode and the WooCommerce Checkout block’s contact information section, and also appears on the order payment form. If a classic checkout template omits the email field, the notice appears after the billing fields.

Only clicking **Details** opens information about the data sent, automated assessment, possible cash on delivery restrictions, profiling, joint controllership, legitimate interest, objections and human review. The pointer cursor and keyboard focus indicator appear on that label. Hungarian storefronts use the Utánvét Ellenőr logo and links; other locales use ProteCOD. The text is translatable, with English and Hungarian included. The classic checkout disclosure works without JavaScript; with JavaScript, Escape, the close button and clicking outside also close it.

The badge is disabled by default, including after updating an existing installation. To display it, enable **Show the privacy badge at checkout** under **Settings > ProteCOD > Checkout privacy notice** and save the settings. Customer checks remain active regardless of this setting.

Once enabled, the notice uses existing WordPress and WooCommerce settings automatically, with no additional contact fields to fill in:

- The shop’s privacy link comes from the published page selected in **Settings > Privacy**. The notice refers customers there for the shop operator’s exact legal name. WordPress’s site title and WooCommerce’s email sender name are not reliable sources for a legal business name.
- Human review requests use WooCommerce’s enabled **Reply-to address**, or its **From address** when no usable reply address is set. WooCommerce defaults the sender address to the WordPress administration email if that option has never been saved. The plugin skips invalid email addresses and common `no-reply` addresses; if neither address is usable, it links to the shop’s privacy notice for contact details.
- Changes to these existing settings take effect automatically in the checkout notice. The plugin stores no separate copies or overrides.

The notice also links to the service’s privacy notice and privacy center. If the shop has no published privacy policy page configured, its privacy link is omitted; the plugin cannot supply a missing shop policy or infer the operator’s legal name. The existing policy and email contact must contain the shop’s correct, current information.

The linked privacy information must describe the shop’s actual data processing and human review process. Someone with authority to change the decision must handle review requests. These documents and the review workflow remain the shop operator’s responsibility.

The notice does not request consent or record its display, opening or reading. It sends no acknowledgement requests and stores no notice-related data in the session, logs or orders. Customer checks, caching and payment decisions run independently of whether the notice is enabled or visible.

Customer checks keep their existing timing. Prefilled fields can trigger frontend checks after page load, cart checks can precede checkout, native Store API address updates can check customer data, and an older order’s payment page can perform its first check during server rendering. The checkout notice alone therefore does not guarantee prior display on every transmission path.

#### Customizing the notice text

Use the `uvb_connector_woocommerce_checkout_notice_texts` filter in a custom plugin or your child theme's `functions.php` to change individual parts of the notice. It receives the translated text array and the current storefront locale:

```php
add_filter('uvb_connector_woocommerce_checkout_notice_texts', static function (array $texts, string $locale): array {
    if (strtolower(substr($locale, 0, 2)) === 'hu') {
        $texts['detailsLabel'] = 'Adatkezelési részletek';
    }

    return $texts;
}, 10, 2);
```

Change the entries you need and return the complete array. Values must be plain strings: the template escapes HTML and attribute values when rendering. The filter applies to classic checkout, Checkout blocks, manual placement and the order payment form.

Available keys:

| Part of the notice | Keys |
| --- | --- |
| Collapsed notice and controls | `intro`, `detailsLabel`, `title`, `closeLabel` |
| Data sharing and assessment | `dataSharing`, `assessment` |
| Assessment categories | `collectedLabel`, `collectedDescription`, `uncollectedLabel`, `uncollectedDescription`, `scoreLabel`, `scoreDescription`, `restrictionLabel`, `restrictionDescription`, `reasonLabel`, `reasonDescription` |
| Explanatory paragraphs | `missingReports`, `paymentRestriction`, `controllers`, `legalBasis`, `rights` |
| Links | `linksIntro`, `shopPrivacyLabel`, `reviewContactLabel`, `servicePrivacyLabel`, `privacyCenterLabel` |

Link destinations, layout and visibility keep their existing behavior. Entries you leave unchanged receive future translation and content updates; overridden entries need to be maintained in your custom code.

To customize more fields, use this complete callback in place of the short example above. It includes every supported key, using the bundled neutral Hungarian wording as a starting point. Keep only the assignments you want to change; remove the others so those fields continue to receive plugin updates.

```php
add_filter('uvb_connector_woocommerce_checkout_notice_texts', static function (array $texts, string $locale): array {
    if (strtolower(substr($locale, 0, 2)) !== 'hu') {
        return $texts;
    }

    // Collapsed notice and controls.
    $texts['intro'] = 'Az utánvét elérhetőségét a csatlakozott webáruházak korábbi csomagátvételi visszajelzései alapján, automatizáltan értékeljük.';
    $texts['detailsLabel'] = 'Részletek';
    $texts['title'] = 'Utánvétes fizetés és adatkezelés';
    $texts['closeLabel'] = 'Tájékoztató bezárása';

    // Data sharing and assessment.
    $texts['dataSharing'] = 'Webáruházunk az utánvétes fizetés kockázatainak csökkentése érdekében az Utánvét Ellenőr szolgáltatását használja. Már a rendelés leadása előtt továbbítjuk az Utánvét Ellenőr Kft. részére a vásárló e-mail-címét, valamint a rendelkezésre álló telefonszámot, országkódot, irányítószámot és a szállítási (számlázási) cím két címmezőjét. A kézbesítést követően a csomag átvételéről vagy át nem vételéről is visszajelzést küldünk, a rendelés azonosítójával és a fenti adatokkal együtt.';
    $texts['assessment'] = 'A szolgáltatás a csatlakozott webáruházak visszajelzései alapján automatizált értékelést végez, amely profilalkotásnak minősül. Az értékelés az alábbi információkat tartalmazza:';

    // Assessment categories.
    $texts['collectedLabel'] = 'Átvett csomagok:';
    $texts['collectedDescription'] = 'a sikeres csomagátvételek száma.';
    $texts['uncollectedLabel'] = 'Át nem vett csomagok:';
    $texts['uncollectedDescription'] = 'a sikertelen csomagátvételek száma.';
    $texts['scoreLabel'] = 'Megbízhatósági érték:';
    $texts['scoreDescription'] = 'az átvett és át nem vett csomagok különbségének az összes visszajelzett csomaghoz viszonyított aránya, −1 és +1 közötti értékben.';
    $texts['restrictionLabel'] = 'Korlátozási javaslat:';
    $texts['restrictionDescription'] = 'az utánvétes fizetés korlátozására vonatkozó igen/nem jelzés.';
    $texts['reasonLabel'] = 'Az eredmény indoka:';
    $texts['reasonDescription'] = 'például a küszöbérték alatti pontszám, az előzmények hiánya vagy az e-mail-cím ellenőrzésének eredménye.';

    // Explanatory paragraphs.
    $texts['missingReports'] = 'Az előzmények hiánya vagy a technikai hiba nem minősül sikertelen csomagátvételnek.';
    $texts['paymentRestriction'] = 'Az értékelés és webáruházunk fizetési feltételei alapján előfordulhat, hogy az utánvétes fizetés nem választható. A rendelés más elérhető fizetési móddal folytatható. A fizetési lehetőségekről webáruházunk dönt.';
    $texts['controllers'] = 'Webáruházunk üzemeltetője és az Utánvét Ellenőr Kft. közös adatkezelők. Webáruházunk felel a vásárlók tájékoztatásáért, az adatok továbbításáért és a fizetési feltételek meghatározásáért, az Utánvét Ellenőr Kft. pedig az értékelés elkészítéséért és a központi adatbázis működtetéséért. Az érintetti kérelmek kezelésében együttműködünk.';
    $texts['legalBasis'] = 'Az adatkezelés jogalapja az át nem vett csomagokból eredő költségek és kockázatok csökkentéséhez fűződő jogos érdekünk.';
    $texts['rights'] = 'A vásárló az adatvédelmi jogait bármelyik adatkezelőnél gyakorolhatja, így különösen tiltakozhat az adatkezelés ellen, kérheti adatai helyesbítését, valamint az értékelés vagy a fizetési korlátozás emberi felülvizsgálatát.';

    // Link introduction and labels. Destinations stay unchanged.
    $texts['linksIntro'] = 'További információk és joggyakorlás:';
    $texts['shopPrivacyLabel'] = 'Webáruházunk adatkezelési tájékoztatója';
    $texts['reviewContactLabel'] = 'Ügyfélszolgálat – emberi felülvizsgálat kérése';
    $texts['servicePrivacyLabel'] = 'Utánvét Ellenőr adatkezelési tájékoztatója';
    $texts['privacyCenterLabel'] = 'Utánvét Ellenőr adatvédelmi központja';

    return $texts;
}, 10, 2);
```

#### Moving the notice in a theme

For a custom position, turn off automatic placement in your child theme’s `functions.php` or a custom plugin:

```php
add_filter('uvb_connector_woocommerce_checkout_notice_auto_placement', '__return_false');
```

Then insert this action at the desired position in your classic checkout template, before the customer submits their details:

```php
do_action('uvb_connector_woocommerce_checkout_notice');
```

You can also attach it to an existing WooCommerce action instead of editing a template. For example, to show it above the billing fields:

```php
add_action('woocommerce_before_checkout_billing_form', static function () {
    do_action('uvb_connector_woocommerce_checkout_notice');
}, 5);
```

The automatic-placement filter also turns off the default position on the order payment form and in Checkout blocks. The custom action still respects the admin display setting and checkout-only visibility, and renders the notice once per request. If your theme customizes the payment form too, insert the same action there.

For the WooCommerce Checkout block, keep automatic placement enabled and change its parent area with this filter:

```php
add_filter('uvb_connector_woocommerce_checkout_notice_block_parent', static function ($parent) {
    return 'woocommerce/checkout-billing-address-block';
});
```

The default parent is `woocommerce/checkout-contact-information-block`. Use a supported WooCommerce Checkout inner-block area that your layout displays; the notice appears after that area’s fields. PHP template actions can also place the notice outside the Checkout block, with automatic placement turned off. Content inserted directly into the block’s React-managed markup can disappear when the checkout updates.

### Customer notification

When enabled, the plugin sends a WooCommerce email notification to the customer's billing email address when an order enters the `Rendelést nem vette át` status. The notification is disabled by default and can be enabled and customized under **WooCommerce > Settings > Emails > Át nem vett csomag**.

### Privacy implications

To perform customer reputation checks and record delivery outcomes, the plugin sends customer and delivery data to the ProteCOD service over HTTPS. Depending on the data available during checkout or on the order, this may include:
* E-mail address
* Phone number
* Country code and postal code
* Delivery address
* Order ID and delivery outcome when reporting a completed or rejected delivery

These data are processed in accordance with the applicable ProteCOD privacy and GDPR documentation. Store owners are responsible for informing their customers about this data processing and ensuring that they have an appropriate legal basis for using the service.
* In order to use our services, you MUST notify your users that "Automated individual decision-making" might be applied during checkout. For more information, please see GDPR Art. 22.

> Note: this is not a legal advice. Consult your attourney before using this service in production.
