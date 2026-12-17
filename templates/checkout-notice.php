<?php
/** @var string $brand */
/** @var string $logoUrl */
/** @var array $links */
if (!defined('ABSPATH')) {
    exit;
}
?>
<details class="uvb-checkout-notice">
    <summary class="uvb-checkout-notice__summary" aria-controls="uvb-checkout-notice-panel" aria-labelledby="uvb-checkout-notice-label">
        <img class="uvb-checkout-notice__logo" src="<?php echo esc_url($logoUrl); ?>" alt="<?php echo esc_attr($brand); ?>" width="100" height="32">
        <span class="uvb-checkout-notice__intro">
            <?php esc_html_e('Cash on delivery availability is assessed automatically using parcel collection reports from partner shops.', 'uvb-connector-woocommerce'); ?>
        </span>
        <span class="uvb-checkout-notice__action">
            <span class="uvb-checkout-notice__label" id="uvb-checkout-notice-label"><?php esc_html_e('Details', 'uvb-connector-woocommerce'); ?></span>
        </span>
    </summary>
    <div class="uvb-checkout-notice__panel" id="uvb-checkout-notice-panel" role="region" aria-labelledby="uvb-checkout-notice-title">
        <div class="uvb-checkout-notice__heading">
            <strong id="uvb-checkout-notice-title"><?php esc_html_e('Cash on delivery and your data', 'uvb-connector-woocommerce'); ?></strong>
            <button type="button" class="uvb-checkout-notice__close" aria-label="<?php esc_attr_e('Close information', 'uvb-connector-woocommerce'); ?>">&times;</button>
        </div>
        <p><?php echo esc_html(__('Our shop uses ProteCOD to reduce the risks associated with cash on delivery. Before you place your order, we send Utánvét Ellenőr Kft. your email address and, when available, your phone number, country code, postal code and the two address lines of your shipping (billing) address. After delivery, we also report whether the parcel was collected, together with the order identifier and the data listed above.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('The service performs an automated assessment based on reports from partner shops. This constitutes profiling. The assessment includes the following information:', 'uvb-connector-woocommerce')); ?></p>
        <dl class="uvb-checkout-notice__categories">
            <dt><?php echo esc_html(__('Collected parcels:', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('The number of successful parcel collections.', 'uvb-connector-woocommerce')); ?></dd>
            <dt><?php echo esc_html(__('Uncollected parcels:', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('The number of unsuccessful parcel collections.', 'uvb-connector-woocommerce')); ?></dd>
            <dt><?php echo esc_html(__('Reliability score:', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('The difference between the number of collected and uncollected parcels, divided by the total number of reported parcels, expressed as a value between −1 and +1.', 'uvb-connector-woocommerce')); ?></dd>
            <dt><?php echo esc_html(__('Restriction recommendation:', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('A yes/no indication of whether cash on delivery should be restricted.', 'uvb-connector-woocommerce')); ?></dd>
            <dt><?php echo esc_html(__('Reason for the result:', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('For example, a score below the threshold, the absence of previous reports or the result of an email address check.', 'uvb-connector-woocommerce')); ?></dd>
        </dl>
        <p><?php echo esc_html(__('A lack of previous reports or a technical error does not count as an unsuccessful parcel collection.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('Based on the assessment and our shop’s payment terms, cash on delivery may be unavailable. You can continue your order with another available payment method. Our shop decides which payment methods to offer.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('Our shop operator and Utánvét Ellenőr Kft. are joint controllers. Our shop is responsible for informing customers, transmitting the data and setting payment terms, while Utánvét Ellenőr Kft. is responsible for carrying out the assessment and operating the central database. We cooperate in handling requests from data subjects.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('The legal basis for processing is our legitimate interest in reducing the costs and risks arising from uncollected parcels.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('You may exercise your data protection rights with either controller. In particular, you can object to the processing, request correction of your data, and ask for a human review of the assessment or payment restriction.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('Further information and how to exercise your rights:', 'uvb-connector-woocommerce')); ?></p>
        <ul class="uvb-checkout-notice__links">
            <?php foreach ($links as $link) : ?>
                <?php if (!$link['url']) { continue; } ?>
                <li><a href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($link['label']); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</details>
