<?php

class UVBConnectorWooCommerce_Checkout_Notice
{
    private bool $rendered = false;

    public function __construct(private string $version)
    {
    }

    public function enqueueAssets(): void
    {
        if (!$this->shouldDisplay()) {
            return;
        }

        $assetUrl = plugin_dir_url(__FILE__);
        wp_enqueue_style('uvb-checkout-notice', $assetUrl . 'css/checkout-notice.css', [], $this->version);
        wp_enqueue_script('uvb-checkout-notice', $assetUrl . 'js/checkout-notice.js', [], $this->version, true);
    }

    public function render(): void
    {
        echo $this->getMarkup();
    }

    public function renderAutomatically(): void
    {
        if ($this->isAutomaticPlacementEnabled()) {
            $this->render();
        }
    }

    public function appendToEmailField(string $field, string $key): string
    {
        if ($key !== 'billing_email' || !$this->isAutomaticPlacementEnabled()) {
            return $field;
        }

        return $field . $this->getMarkup();
    }

    public function enqueueBlockAssets(): void
    {
        // Checkout endpoints use a classic form even when the page contains a Checkout block.
        if (is_wc_endpoint_url() || !$this->isAutomaticPlacementEnabled()) {
            return;
        }

        $parent = apply_filters('uvb_connector_woocommerce_checkout_notice_block_parent', 'woocommerce/checkout-contact-information-block');
        $markup = $this->getMarkup();
        if (!$markup) {
            return;
        }

        $this->enqueueAssets();
        $assetUrl = plugin_dir_url(__FILE__);
        wp_enqueue_script('uvb-checkout-notice-blocks', $assetUrl . 'js/checkout-notice-blocks.js', [
            'uvb-checkout-notice',
            'wc-blocks-checkout',
            'wp-element',
        ], $this->version, true);
        wp_localize_script('uvb-checkout-notice-blocks', 'uvbCheckoutNoticeBlock', [
            'markup' => $markup,
            'parent' => $parent,
        ]);
    }

    private function isAutomaticPlacementEnabled(): bool
    {
        return (bool) apply_filters('uvb_connector_woocommerce_checkout_notice_auto_placement', true);
    }

    private function shouldDisplay(): bool
    {
        $options = get_option('uvb_connector_woocommerce_options', []);
        $isEnabled = $options['checkout_notice_enabled'] ?? false;
        return $isEnabled && $this->isCheckoutPage();
    }

    private function isCheckoutPage(): bool
    {
        if (is_admin() || !function_exists('WC') || is_cart() || !is_checkout()) {
            return false;
        }

        if (is_checkout_pay_page()) {
            return true;
        }

        return !is_wc_endpoint_url() && WC()->cart && !WC()->cart->is_empty();
    }

    public static function getShopPrivacyUrl(): string
    {
        return esc_url_raw(get_privacy_policy_url(), ['http', 'https']);
    }

    public static function getReviewContactUrl(): string
    {
        $emails = [];
        if (get_option('woocommerce_email_reply_to_enabled', 'no') === 'yes') {
            $emails[] = get_option('woocommerce_email_reply_to_address', '');
        }
        $emails[] = get_option('woocommerce_email_from_address', get_option('admin_email'));

        foreach ($emails as $email) {
            $email = trim($email);
            if (is_email($email) && !preg_match('/^(no[._-]?reply|do[._-]?not[._-]?reply)@/i', $email)) {
                return esc_url_raw('mailto:' . $email, ['mailto']);
            }
        }

        return self::getShopPrivacyUrl();
    }

    /** @return array<string, string> */
    private function getTexts(string $brand): array
    {
        $texts = [
            'intro' => __('Cash on delivery availability is assessed automatically using parcel collection reports from partner shops.', 'uvb-connector-woocommerce'),
            'detailsLabel' => __('Details', 'uvb-connector-woocommerce'),
            'title' => __('Cash on delivery and your data', 'uvb-connector-woocommerce'),
            'closeLabel' => __('Close information', 'uvb-connector-woocommerce'),
            'dataSharing' => __('Our shop uses ProteCOD to reduce the risks associated with cash on delivery. Before you place your order, we send Utánvét Ellenőr Kft. your email address and, when available, your phone number, country code, postal code and the two address lines of your shipping (billing) address. After delivery, we also report whether the parcel was collected, together with the order identifier and the data listed above.', 'uvb-connector-woocommerce'),
            'assessment' => __('The service performs an automated assessment based on reports from partner shops. This constitutes profiling. The assessment includes the following information:', 'uvb-connector-woocommerce'),
            'collectedLabel' => __('Collected parcels:', 'uvb-connector-woocommerce'),
            'collectedDescription' => __('The number of successful parcel collections.', 'uvb-connector-woocommerce'),
            'uncollectedLabel' => __('Uncollected parcels:', 'uvb-connector-woocommerce'),
            'uncollectedDescription' => __('The number of unsuccessful parcel collections.', 'uvb-connector-woocommerce'),
            'scoreLabel' => __('Reliability score:', 'uvb-connector-woocommerce'),
            'scoreDescription' => __('The difference between the number of collected and uncollected parcels, divided by the total number of reported parcels, expressed as a value between −1 and +1.', 'uvb-connector-woocommerce'),
            'restrictionLabel' => __('Restriction recommendation:', 'uvb-connector-woocommerce'),
            'restrictionDescription' => __('A yes/no indication of whether cash on delivery should be restricted.', 'uvb-connector-woocommerce'),
            'reasonLabel' => __('Reason for the result:', 'uvb-connector-woocommerce'),
            'reasonDescription' => __('For example, a score below the threshold, the absence of previous reports or the result of an email address check.', 'uvb-connector-woocommerce'),
            'missingReports' => __('A lack of previous reports or a technical error does not count as an unsuccessful parcel collection.', 'uvb-connector-woocommerce'),
            'paymentRestriction' => __('Based on the assessment and our shop’s payment terms, cash on delivery may be unavailable. You can continue your order with another available payment method. Our shop decides which payment methods to offer.', 'uvb-connector-woocommerce'),
            'controllers' => __('Our shop operator and Utánvét Ellenőr Kft. are joint controllers. Our shop is responsible for informing customers, transmitting the data and setting payment terms, while Utánvét Ellenőr Kft. is responsible for carrying out the assessment and operating the central database. We cooperate in handling requests from data subjects.', 'uvb-connector-woocommerce'),
            'legalBasis' => __('The legal basis for processing is our legitimate interest in reducing the costs and risks arising from uncollected parcels.', 'uvb-connector-woocommerce'),
            'rights' => __('You may exercise your data protection rights with either controller. In particular, you can object to the processing, request correction of your data, and ask for a human review of the assessment or payment restriction.', 'uvb-connector-woocommerce'),
            'linksIntro' => __('Further information and how to exercise your rights:', 'uvb-connector-woocommerce'),
            'shopPrivacyLabel' => __('Our shop’s privacy notice', 'uvb-connector-woocommerce'),
            'reviewContactLabel' => __('Customer service – request a human review', 'uvb-connector-woocommerce'),
            /* translators: %s: service brand name. */
            'servicePrivacyLabel' => sprintf(__('%s privacy notice', 'uvb-connector-woocommerce'), $brand),
            /* translators: %s: service brand name. */
            'privacyCenterLabel' => sprintf(__('%s privacy center', 'uvb-connector-woocommerce'), $brand),
        ];

        /**
         * Filters the translated notice text before the template escapes it.
         *
         * @param array<string, string> $texts Plain-text values keyed by notice section. Return all keys.
         * @param string $locale Current storefront locale.
         */
        return apply_filters('uvb_connector_woocommerce_checkout_notice_texts', $texts, get_locale());
    }

    private function getMarkup(): string
    {
        if ($this->rendered || !$this->shouldDisplay()) {
            return '';
        }

        $this->rendered = true;
        $isHungarian = strtolower(substr(get_locale(), 0, 2)) === 'hu';
        $brand = $isHungarian ? 'Utánvét Ellenőr' : 'ProteCOD';
        $logoUrl = plugin_dir_url(__FILE__) . 'images/' . ($isHungarian ? 'utanvet-ellenor' : 'protecod') . '.svg';
        $texts = $this->getTexts($brand);
        $links = [
            [
                'url' => self::getShopPrivacyUrl(),
                'label' => $texts['shopPrivacyLabel'],
            ],
            [
                'url' => self::getReviewContactUrl(),
                'label' => $texts['reviewContactLabel'],
            ],
            [
                'url' => $isHungarian ? 'https://utanvet-ellenor.hu/adatkezelesi-tajekoztato' : 'https://protecod.com/privacy-policy',
                'label' => $texts['servicePrivacyLabel'],
            ],
            [
                'url' => $isHungarian ? 'https://utanvet-ellenor.hu/adatvedelmi-kozpont' : 'https://protecod.com/privacy-center',
                'label' => $texts['privacyCenterLabel'],
            ],
        ];

        ob_start();
        require plugin_dir_path(__DIR__) . 'templates/checkout-notice.php';
        return (string) ob_get_clean();
    }
}
