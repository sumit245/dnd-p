<?php
/** Portfolio page industry filters. Rendered through cms_block(); shared by the PHP template and the CMS. */
require_once __DIR__ . '/../../../includes/portfolio-media.php';
require_once __DIR__ . '/../../../includes/portfolio-taxonomy.php';
$active = portfolio_requested_industry();
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
            <button class="pf-chip<?= $active === 'all' ? ' is-active' : '' ?>" type="button" data-filter="all"
              aria-pressed="<?= $active === 'all' ? 'true' : 'false' ?>">All</button>
            <?php foreach (portfolio_industries() as $slug => $label): ?>
              <button class="pf-chip<?= $active === $slug ? ' is-active' : '' ?>" type="button"
                data-filter="<?= $h($slug) ?>"
                aria-pressed="<?= $active === $slug ? 'true' : 'false' ?>"><?= $h($label) ?></button>
            <?php endforeach; ?>
