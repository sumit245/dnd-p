<?php
/** Message shown when a filter matches nothing. Rendered through cms_block(); shared by the PHP template and the CMS. */
require_once __DIR__ . '/../../../includes/portfolio-media.php';
require_once __DIR__ . '/../../../includes/portfolio-taxonomy.php';
if (!isset($visibleCount)) {
    $active = portfolio_requested_industry();
    $visibleCount = count(array_filter(cms_portfolio_rows(), static fn(array $r): bool => $active === 'all' || ($r['industry'] ?? '') === $active));
}
?>
        <p class="pf-empty pf-micro" id="pf-empty" <?= $visibleCount > 0 ? ' hidden' : '' ?>>No projects in this industry
          yet. We've built systems in adjacent industries; ask us.</p>
