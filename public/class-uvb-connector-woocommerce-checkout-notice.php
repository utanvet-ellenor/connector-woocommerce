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

    private function getMarkup(): string
    {
        if ($this->rendered || !$this->shouldDisplay()) {
            return '';
        }

        $this->rendered = true;
        $isHungarian = strtolower(substr(get_locale(), 0, 2)) === 'hu';
        $brand = $isHungarian ? 'Utánvét Ellenőr' : 'ProteCOD';
        $logoUrl = plugin_dir_url(__FILE__) . 'images/' . ($isHungarian ? 'utanvet-ellenor' : 'protecod') . '.svg';
        $reviewContactUrl = self::getReviewContactUrl();
        $links = [
            [
                'url' => $reviewContactUrl,
                'label' => str_starts_with($reviewContactUrl, 'mailto:')
                    ? __('Customer service: request a human review', 'uvb-connector-woocommerce')
                    : __('Customer service contact details in our privacy notice', 'uvb-connector-woocommerce'),
            ],
            [
                'url' => self::getShopPrivacyUrl(),
                'label' => __('Our shop’s privacy notice', 'uvb-connector-woocommerce'),
            ],
            [
                'url' => $isHungarian ? 'https://utanvet-ellenor.hu/adatkezelesi-tajekoztato' : 'https://protecod.com/privacy-policy',
                /* translators: %s: service brand name. */
                'label' => sprintf(__('%s privacy notice', 'uvb-connector-woocommerce'), $brand),
            ],
            [
                'url' => $isHungarian ? 'https://utanvet-ellenor.hu/adatvedelmi-kozpont' : 'https://protecod.com/privacy-center',
                /* translators: %s: service brand name. */
                'label' => sprintf(__('%s privacy center', 'uvb-connector-woocommerce'), $brand),
            ],
        ];

        ob_start();
        require plugin_dir_path(__DIR__) . 'templates/checkout-notice.php';
        return (string) ob_get_clean();
    }
}
