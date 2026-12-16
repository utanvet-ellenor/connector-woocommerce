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
        <p><?php echo esc_html(__('Before you place your order, we send your email address and, when available, your phone number, country code, postal code and the two address lines of your delivery address to ProteCOD, operated by Utánvét Ellenőr Kft. If you use your billing address for delivery, we use those address details. Your name, city and payment card details are not part of this check.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('After delivery, we also report whether the parcel was collected, together with the order identifier and the customer and address details listed above.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('The service uses reports of collected and uncollected parcels from this and other partner shops. This automated assessment is profiling. The following results help our shop determine the available payment methods:', 'uvb-connector-woocommerce')); ?></p>
        <dl class="uvb-checkout-notice__categories">
            <dt><?php echo esc_html(__('Collected parcels', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('The number of reported successful deliveries.', 'uvb-connector-woocommerce')); ?></dd>
            <dt><?php echo esc_html(__('Uncollected parcels', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('The number of reported unsuccessful deliveries.', 'uvb-connector-woocommerce')); ?></dd>
            <dt><?php echo esc_html(__('Calculated reliability', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('A value between −1 and +1: collected parcels minus uncollected parcels, divided by all reported parcels. A higher value means a higher share of successful collections.', 'uvb-connector-woocommerce')); ?></dd>
            <dt><?php echo esc_html(__('Restriction recommendation', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('A yes/no result indicating whether cash on delivery should be restricted under the assessment rules and the threshold set by our shop. Our shop decides which payment methods to offer.', 'uvb-connector-woocommerce')); ?></dd>
            <dt><?php echo esc_html(__('Reason for the result', 'uvb-connector-woocommerce')); ?></dt>
            <dd><?php echo esc_html(__('Explains the assessment or a technical result, such as a score below the threshold, no previous reports or an email address check. No history or a technical failure does not mean an uncollected parcel.', 'uvb-connector-woocommerce')); ?></dd>
        </dl>
        <p><?php echo esc_html(__('Depending on this result and our payment terms, cash on delivery may be unavailable; you can continue with another available payment method. This is not a creditworthiness assessment and does not by itself establish misconduct.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('Our shop operator, identified in our linked privacy notice, and Utánvét Ellenőr Kft. act as joint controllers for this processing.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('Under the joint controllership arrangement, our shop informs you, supplies the checkout and delivery outcome data, sets its payment rules and handles requests for a human review of its decision. Utánvét Ellenőr Kft. operates the central database, calculates the assessment and investigates or corrects the data it holds. We cooperate in handling requests; you may exercise your data protection rights with either controller.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('The legal basis is our legitimate interest in reducing the costs and risks of uncollected cash on delivery parcels. You can object to this processing, request correction of inaccurate data and ask for a human review of the assessment or payment restriction.', 'uvb-connector-woocommerce')); ?></p>
        <p><?php echo esc_html(__('To request a human review, contact our customer service using the link below. Include the email address used at checkout, your order number if you have one, and explain what you dispute. A member of staff with authority to change the decision will review your circumstances.', 'uvb-connector-woocommerce')); ?></p>
        <ul class="uvb-checkout-notice__links">
            <?php foreach ($links as $link) : ?>
                <?php if (!$link['url']) { continue; } ?>
                <li><a href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($link['label']); ?></a></li>
            <?php endforeach; ?>
        </ul>
        <small><?php esc_html_e('The links open in a new tab, so you can continue your order here.', 'uvb-connector-woocommerce'); ?></small>
    </div>
</details>
