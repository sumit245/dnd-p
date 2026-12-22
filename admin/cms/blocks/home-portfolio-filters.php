<?php
/** Homepage portfolio filter buttons. Rendered through cms_block(); shared by the PHP template and the CMS. */
require_once __DIR__ . '/../../../includes/portfolio-media.php';
require_once __DIR__ . '/../../../includes/portfolio-taxonomy.php';
?>
            <?php foreach (PORTFOLIO_HOME_INDUSTRIES as $homeIndustry): ?>
              <button type="button" class="filter-btn" data-filter="<?php echo htmlspecialchars($homeIndustry); ?>"
                aria-pressed="false"><?php echo htmlspecialchars(portfolio_industry_label($homeIndustry)); ?></button>
            <?php endforeach; ?>
