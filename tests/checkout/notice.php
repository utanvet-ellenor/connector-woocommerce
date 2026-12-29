<?php

function uvbTestCheckoutNotice(UVBCheckoutTestFixture $fixture): void
{
    $render = static function(): string {
        ob_start();
        (new UVBConnectorWooCommerce_Checkout_Notice('test'))->render();
        return ob_get_clean();
    };
    $privacyUrl = static fn() => 'https://shop.example/privacy#cash-on-delivery';
    $noticeEnabled = null;
    $defaultNotice = static function($options) use (&$noticeEnabled) {
        if ($noticeEnabled === null) {
            unset($options['checkout_notice_enabled']);
        } else {
            $options['checkout_notice_enabled'] = $noticeEnabled;
        }
        return $options;
    };
    add_filter('option_uvb_connector_woocommerce_options', $defaultNotice, 20);
    add_filter('privacy_policy_url', $privacyUrl);
    $emailOptions = [
        'woocommerce_email_reply_to_enabled' => 'no',
        'woocommerce_email_reply_to_address' => 'review@shop.example',
        'woocommerce_email_from_address' => '',
    ];
    foreach (array_keys($emailOptions) as $option) {
        add_filter('pre_option_' . $option, static function() use (&$emailOptions, $option) {
            return $emailOptions[$option];
        });
    }

    // Native checkout submission defines process-wide constants that later scenarios cannot undo.
    if (!defined('WOOCOMMERCE_CHECKOUT') && !defined('WOOCOMMERCE_CART')) {
        $fixture->record('No notice on unrelated pages', $render() === '');
    }
    add_filter('woocommerce_is_checkout', '__return_true');
    $callsBefore = $GLOBALS['uvbTestApiCalls'];
    $fixture->record('The checkout notice stays hidden without explicit enablement', $render() === '');
    $defaultAssets = new UVBConnectorWooCommerce_Checkout_Notice('test');
    $defaultAssets->enqueueAssets();
    $defaultAssets->enqueueBlockAssets();
    $fixture->record('The default-off notice loads no classic or block assets',
        !wp_style_is('uvb-checkout-notice', 'enqueued')
        && !wp_script_is('uvb-checkout-notice', 'enqueued')
        && !wp_script_is('uvb-checkout-notice-blocks', 'enqueued'));
    $noticeEnabled = true;

    $originalLocale = get_locale();
    $originalDeterminedLocale = determine_locale();
    // The plugin bundles Hungarian; no WordPress language pack is needed for these checks.
    $availableLanguages = static fn(array $languages): array => array_merge($languages, ['hu_HU']);
    add_filter('get_available_languages', $availableLanguages);
    try {
        $localeSwitcher = new WP_Locale_Switcher();
    } finally {
        remove_filter('get_available_languages', $availableLanguages);
    }
    $localeSwitcher->init();

    try {
        foreach (['en_US', 'hu_HU'] as $locale) {
            $switched = false;
            try {
                $switched = $localeSwitcher->switch_to_locale($locale);
                if ($locale === 'hu_HU') {
                    load_textdomain('uvb-connector-woocommerce', dirname(__DIR__, 2) . '/languages/uvb-connector-woocommerce-hu_HU.mo', $locale);
                }

                $markup = $render();
                $document = new DOMDocument();
                $document->loadHTML('<?xml encoding="utf-8" ?>' . $markup, LIBXML_NOERROR | LIBXML_NOWARNING);
                $xpath = new DOMXPath($document);
                $image = $xpath->query('//summary/img')->item(0);
                $isHungarian = $locale === 'hu_HU';
                $fixture->record('The logo follows the storefront locale: ' . $locale,
                    $image && $image->getAttribute('alt') === ($isHungarian ? 'Utánvét Ellenőr' : 'ProteCOD')
                    && str_ends_with($image->getAttribute('src'), ($isHungarian ? 'utanvet-ellenor' : 'protecod') . '.svg'));
                $fixture->record('The collapsed badge has a short details label: ' . $locale,
                    trim($xpath->query('//summary//span[@class="uvb-checkout-notice__label"]')->item(0)->textContent) === ($isHungarian ? 'Részletek' : 'Details'));
                $fixture->record('The collapsed notice explains the automated assessment: ' . $locale,
                    str_contains($xpath->query('//summary')->item(0)->textContent, $isHungarian ? 'korábbi csomagátvételi visszajelzései' : 'parcel collection reports from partner shops'));
                $fixture->record('The disclosure explains the payment restriction: ' . $locale,
                    str_contains($markup, $isHungarian ? 'az utánvétes fizetés nem választható' : 'cash on delivery may be unavailable'));
                $links = iterator_to_array($xpath->query('//a'));
                $fixture->record('Both controllers and the privacy center are directly reachable: ' . $locale,
                    count($links) === 4 && $links[0]->getAttribute('href') === $privacyUrl() && $links[1]->getAttribute('href') === $privacyUrl()
                    && $links[2]->getAttribute('href') === ($isHungarian ? 'https://utanvet-ellenor.hu/adatkezelesi-tajekoztato' : 'https://protecod.com/privacy-policy')
                    && $links[3]->getAttribute('href') === ($isHungarian ? 'https://utanvet-ellenor.hu/adatvedelmi-kozpont' : 'https://protecod.com/privacy-center'));

                $originalTexts = [];
                $filterLocale = null;
                $customIntro = '<strong>Custom notice & information</strong>';
                $customCloseLabel = 'Close "information"';
                $textFilter = static function(array $texts, string $locale) use (&$originalTexts, &$filterLocale, $customIntro, $customCloseLabel): array {
                    $originalTexts = $texts;
                    $filterLocale = $locale;
                    $texts['intro'] = $customIntro;
                    $texts['closeLabel'] = $customCloseLabel;
                    $texts['rights'] = 'Custom review instructions';
                    $texts['shopPrivacyLabel'] = '<em>Shop privacy</em>';
                    return $texts;
                };
                add_filter('uvb_connector_woocommerce_checkout_notice_texts', $textFilter, 10, 2);
                try {
                    $customMarkup = $render();
                    $customDocument = new DOMDocument();
                    $customDocument->loadHTML('<?xml encoding="utf-8" ?>' . $customMarkup, LIBXML_NOERROR | LIBXML_NOWARNING);
                    $customXpath = new DOMXPath($customDocument);
                    $fixture->record('Text overrides receive translated defaults and the storefront locale: ' . $locale,
                        $filterLocale === $locale && $originalTexts['detailsLabel'] === ($isHungarian ? 'Részletek' : 'Details')
                        && $originalTexts['servicePrivacyLabel'] === ($isHungarian ? 'Utánvét Ellenőr adatkezelési tájékoztatója' : 'ProteCOD privacy notice'));
                    $fixture->record('Text overrides preserve unmodified content, link destinations and escaping: ' . $locale,
                        trim($customXpath->query('//summary//span[@class="uvb-checkout-notice__intro"]')->item(0)->textContent) === $customIntro
                        && $customXpath->query('//summary//strong')->length === 0
                        && $customXpath->query('//button')->item(0)->getAttribute('aria-label') === $customCloseLabel
                        && $customXpath->query('//a')->item(0)->textContent === '<em>Shop privacy</em>'
                        && $customXpath->query('//a')->item(0)->getAttribute('href') === $privacyUrl()
                        && $customXpath->query('//a/em')->length === 0
                        && $customXpath->query('//strong[@id="uvb-checkout-notice-title"]')->item(0)->textContent === $originalTexts['title']
                        && str_contains($customMarkup, '<p>Custom review instructions</p>'));

                    (new UVBConnectorWooCommerce_Checkout_Notice('test'))->enqueueBlockAssets();
                    $blockData = wp_scripts()->get_data('uvb-checkout-notice-blocks', 'data');
                    $blockSettings = json_decode(substr($blockData, strlen('var uvbCheckoutNoticeBlock = '), -1), true);
                    $fixture->record('Checkout blocks receive the same overridden markup as classic checkout: ' . $locale,
                        ($blockSettings['markup'] ?? null) === $customMarkup);
                } finally {
                    remove_filter('uvb_connector_woocommerce_checkout_notice_texts', $textFilter, 10);
                    wp_dequeue_style('uvb-checkout-notice');
                    wp_dequeue_script('uvb-checkout-notice');
                    wp_dequeue_script('uvb-checkout-notice-blocks');
                    wp_scripts()->add_data('uvb-checkout-notice-blocks', 'data', '');
                }
            } finally {
                if ($switched) {
                    $localeSwitcher->restore_previous_locale();
                }
            }
        }
    } finally {
        remove_filter('locale', [$localeSwitcher, 'filter_locale']);
        remove_filter('determine_locale', [$localeSwitcher, 'filter_locale']);
    }
    $fixture->record('Locale checks restore the original storefront and translation locales',
        get_locale() === $originalLocale && determine_locale() === $originalDeterminedLocale);

    $emailOptions['woocommerce_email_from_address'] = 'hello@shop.example';
    $fixture->record('The existing WooCommerce sender is used when reply-to is disabled',
        UVBConnectorWooCommerce_Checkout_Notice::getReviewContactUrl() === 'mailto:hello@shop.example');
    $emailOptions['woocommerce_email_reply_to_enabled'] = 'yes';
    $fixture->record('An enabled WooCommerce reply-to address takes precedence',
        UVBConnectorWooCommerce_Checkout_Notice::getReviewContactUrl() === 'mailto:review@shop.example');
    $markup = $render();
    $fixture->record('Checkout inherits the review contact without a separate plugin setting',
        str_contains($markup, 'href="mailto:review@shop.example"') && !str_contains($markup, 'href="mailto:hello@shop.example"'));
    $emailOptions['woocommerce_email_reply_to_address'] = 'not-an-email';
    $fixture->record('An invalid reply-to address falls back to the sender',
        UVBConnectorWooCommerce_Checkout_Notice::getReviewContactUrl() === 'mailto:hello@shop.example');
    $emailOptions['woocommerce_email_reply_to_address'] = 'NO-REPLY@shop.example';
    $emailOptions['woocommerce_email_from_address'] = 'do.not.reply@shop.example';
    $fixture->record('No-reply mailboxes fall back to the existing shop privacy page',
        UVBConnectorWooCommerce_Checkout_Notice::getReviewContactUrl() === $privacyUrl());
    $changedPrivacyUrl = static fn() => 'https://shop.example/updated-privacy';
    add_filter('privacy_policy_url', $changedPrivacyUrl, 20);
    $fixture->record('Changing the WordPress privacy page updates both links',
        UVBConnectorWooCommerce_Checkout_Notice::getShopPrivacyUrl() === $changedPrivacyUrl()
        && UVBConnectorWooCommerce_Checkout_Notice::getReviewContactUrl() === $changedPrivacyUrl());
    remove_filter('privacy_policy_url', $changedPrivacyUrl, 20);

    uvbTestPublicHooks();
    $nameField = woocommerce_form_field('billing_first_name', ['return' => true]);
    $fixture->record('Non-email fields do not receive the badge', !str_contains($nameField, 'uvb-checkout-notice'));
    $classicMarkup = woocommerce_form_field('billing_email', ['type' => 'email', 'return' => true]);
    $fixture->record('The classic badge follows the email field outside its paragraph',
        substr_count($classicMarkup, 'class="uvb-checkout-notice"') === 1
        && strpos($classicMarkup, '</p>') < strpos($classicMarkup, '<details'));
    ob_start();
    do_action('woocommerce_after_checkout_billing_form', WC()->checkout());
    $fixture->record('The fallback does not duplicate the email badge', !str_contains(ob_get_clean(), 'class="uvb-checkout-notice"'));
    uvbTestPublicHooks();
    ob_start();
    do_action('woocommerce_after_checkout_billing_form', WC()->checkout());
    $fixture->record('Templates without an email field receive a billing-section fallback',
        str_contains(ob_get_clean(), 'class="uvb-checkout-notice"'));

    add_filter('uvb_connector_woocommerce_checkout_notice_auto_placement', '__return_false');
    uvbTestPublicHooks();
    $automaticField = woocommerce_form_field('billing_email', ['type' => 'email', 'return' => true]);
    ob_start();
    do_action('woocommerce_after_checkout_billing_form', WC()->checkout());
    do_action('before_woocommerce_pay_form');
    $automaticMarkup = ob_get_clean();
    do_action('woocommerce_blocks_enqueue_checkout_block_scripts_before');
    $fixture->record('Custom placement suppresses every automatic position',
        !str_contains($automaticField . $automaticMarkup, 'class="uvb-checkout-notice"')
        && !wp_script_is('uvb-checkout-notice-blocks', 'enqueued'));
    ob_start();
    do_action('uvb_connector_woocommerce_checkout_notice');
    do_action('uvb_connector_woocommerce_checkout_notice');
    $fixture->record('The public template action renders once after automatic positions are skipped',
        substr_count(ob_get_clean(), 'class="uvb-checkout-notice"') === 1);
    remove_filter('uvb_connector_woocommerce_checkout_notice_auto_placement', '__return_false');

    uvbTestPublicHooks();
    (new UVBConnectorWooCommerce_Checkout_Notice('test'))->enqueueAssets();
    do_action('woocommerce_blocks_enqueue_checkout_block_scripts_before');
    $fixture->record('Blocks load the native contact-information extension with shared notice markup',
        wp_script_is('uvb-checkout-notice-blocks', 'enqueued')
        && str_contains(wp_scripts()->get_data('uvb-checkout-notice-blocks', 'data'), 'checkout-contact-information-block'));
    $blockParent = static fn() => 'woocommerce/checkout-billing-address-block';
    add_filter('uvb_connector_woocommerce_checkout_notice_block_parent', $blockParent);
    uvbTestPublicHooks();
    do_action('woocommerce_blocks_enqueue_checkout_block_scripts_before');
    $fixture->record('A theme can change the native Checkout block parent',
        str_contains(wp_scripts()->get_data('uvb-checkout-notice-blocks', 'data'), 'checkout-billing-address-block'));
    remove_filter('uvb_connector_woocommerce_checkout_notice_block_parent', $blockParent);

    $disabledNotice = static function($options) {
        $options['checkout_notice_enabled'] = false;
        return $options;
    };
    add_filter('option_uvb_connector_woocommerce_options', $disabledNotice, 30);
    wp_dequeue_style('uvb-checkout-notice');
    wp_dequeue_script('uvb-checkout-notice');
    wp_dequeue_script('uvb-checkout-notice-blocks');
    $disabled = new UVBConnectorWooCommerce_Checkout_Notice('test');
    $disabled->enqueueAssets();
    $disabled->enqueueBlockAssets();
    uvbTestPublicHooks();
    ob_start();
    do_action('uvb_connector_woocommerce_checkout_notice');
    $fixture->record('The manual template action respects the admin display setting', ob_get_clean() === '');
    $fixture->record('Disabling the badge also skips its assets',
        $render() === '' && $disabled->appendToEmailField('<input>', 'billing_email') === '<input>'
        && !wp_style_is('uvb-checkout-notice', 'enqueued')
        && !wp_script_is('uvb-checkout-notice', 'enqueued')
        && !wp_script_is('uvb-checkout-notice-blocks', 'enqueued'));
    $disabledSettings = new UVBConnectorWooCommerce_Settings();
    ob_start();
    $disabledSettings->checkoutNoticeEnabledCallback();
    $fixture->record('The admin checkbox preserves the disabled state', !str_contains(ob_get_clean(), 'checked='));
    remove_filter('option_uvb_connector_woocommerce_options', $disabledNotice, 30);

    remove_filter('woocommerce_is_checkout', '__return_true');
    add_filter('woocommerce_is_cart', '__return_true');
    uvbTestPublicHooks();
    $fixture->record('The cart does not display the checkout notice',
        apply_filters('render_block_woocommerce/cart', '<div>Cart</div>') === '<div>Cart</div>'
        && $render() === '');
    ob_start();
    do_action('uvb_connector_woocommerce_checkout_notice');
    $fixture->record('The manual template action cannot display the notice on the cart', ob_get_clean() === '');
    remove_filter('woocommerce_is_cart', '__return_true');
    add_filter('woocommerce_is_checkout', '__return_true');

    $GLOBALS['wp']->query_vars['order-received'] = 123;
    $fixture->record('No notice on the thank-you page', $render() === '');
    unset($GLOBALS['wp']->query_vars['order-received']);
    WC()->cart->empty_cart();
    $fixture->record('No notice for an empty cart', $render() === '');
    $GLOBALS['wp']->query_vars['order-pay'] = 123;
    $fixture->record('Payment retries still show information with an empty cart', $render() !== '');
    $paymentNotice = new UVBConnectorWooCommerce_Checkout_Notice('test');
    $paymentNotice->enqueueBlockAssets();
    ob_start();
    $paymentNotice->render();
    $fixture->record('A Checkout block leaves payment-retry notices to the classic payment form',
        str_contains(ob_get_clean(), 'class="uvb-checkout-notice"') && !wp_script_is('uvb-checkout-notice-blocks', 'enqueued'));
    unset($GLOBALS['wp']->query_vars['order-pay']);

    $noticeEnabled = null;
    $settings = new UVBConnectorWooCommerce_Settings();
    $fixture->record('Missing form input cannot implicitly enable the notice', $settings->sanitize([])['checkout_notice_enabled'] === false);
    $fixture->record('The display setting can be saved off and on',
        $settings->sanitize(['checkout_notice_enabled' => '0'])['checkout_notice_enabled'] === false
        && $settings->sanitize(['checkout_notice_enabled' => '1'])['checkout_notice_enabled'] === true);
    ob_start();
    $settings->checkoutNoticeEnabledCallback();
    $fixture->record('The admin checkbox starts unchecked with a hidden unchecked value',
        !str_contains($checkbox = ob_get_clean(), 'checked=') && str_contains($checkbox, 'value="0"'));
    $fixture->record('Rendering information never initiates a reputation check', $GLOBALS['uvbTestApiCalls'] === $callsBefore);
}
