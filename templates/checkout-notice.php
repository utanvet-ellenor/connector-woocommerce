<?php
/** @var string $brand */
/** @var string $logoUrl */
/** @var array<string, string> $texts */
/** @var array $links */
if (!defined('ABSPATH')) {
    exit;
}
?>
<details class="uvb-checkout-notice">
    <summary class="uvb-checkout-notice__summary" aria-controls="uvb-checkout-notice-panel" aria-labelledby="uvb-checkout-notice-label">
        <img class="uvb-checkout-notice__logo" src="<?php echo esc_url($logoUrl); ?>" alt="<?php echo esc_attr($brand); ?>" width="100" height="32">
        <span class="uvb-checkout-notice__intro">
            <?php echo esc_html($texts['intro']); ?>
        </span>
        <span class="uvb-checkout-notice__action">
            <span class="uvb-checkout-notice__label" id="uvb-checkout-notice-label"><?php echo esc_html($texts['detailsLabel']); ?></span>
        </span>
    </summary>
    <div class="uvb-checkout-notice__panel" id="uvb-checkout-notice-panel" role="region" aria-labelledby="uvb-checkout-notice-title">
        <div class="uvb-checkout-notice__heading">
            <strong id="uvb-checkout-notice-title"><?php echo esc_html($texts['title']); ?></strong>
            <button type="button" class="uvb-checkout-notice__close" aria-label="<?php echo esc_attr($texts['closeLabel']); ?>">&times;</button>
        </div>
        <p><?php echo esc_html($texts['dataSharing']); ?></p>
        <p><?php echo esc_html($texts['assessment']); ?></p>
        <dl class="uvb-checkout-notice__categories">
            <dt><?php echo esc_html($texts['collectedLabel']); ?></dt>
            <dd><?php echo esc_html($texts['collectedDescription']); ?></dd>
            <dt><?php echo esc_html($texts['uncollectedLabel']); ?></dt>
            <dd><?php echo esc_html($texts['uncollectedDescription']); ?></dd>
            <dt><?php echo esc_html($texts['scoreLabel']); ?></dt>
            <dd><?php echo esc_html($texts['scoreDescription']); ?></dd>
            <dt><?php echo esc_html($texts['restrictionLabel']); ?></dt>
            <dd><?php echo esc_html($texts['restrictionDescription']); ?></dd>
            <dt><?php echo esc_html($texts['reasonLabel']); ?></dt>
            <dd><?php echo esc_html($texts['reasonDescription']); ?></dd>
        </dl>
        <p><?php echo esc_html($texts['missingReports']); ?></p>
        <p><?php echo esc_html($texts['paymentRestriction']); ?></p>
        <p><?php echo esc_html($texts['controllers']); ?></p>
        <p><?php echo esc_html($texts['legalBasis']); ?></p>
        <p><?php echo esc_html($texts['rights']); ?></p>
        <p><?php echo esc_html($texts['linksIntro']); ?></p>
        <ul class="uvb-checkout-notice__links">
            <?php foreach ($links as $link) : ?>
                <?php if (!$link['url']) { continue; } ?>
                <li><a href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($link['label']); ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</details>
