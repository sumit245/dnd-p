<!-- ═══════════════════════════════ FOOTER ═══════════════════════════════ -->
<?php require_once __DIR__ . '/assets.php'; ?>
<?php $menus = cms_global('menus', CMS_SHARED_DEFAULTS['menus']); ?>
<footer>
  <div class="container">
    <div class="footer-grid">
      <div>
        <div class="footer-brand">
          <picture>
            <source srcset="<?= asset_url('/assets/logo-64.webp') ?>" type="image/webp">
            <img src="<?= asset_url('/assets/logo-64.png') ?>" alt="Dashandots Technology logo" width="64" height="64">
          </picture>
          Dashandots Technology
        </div>
        <p class="footer-desc"><?= htmlspecialchars($menus['footer_text']) ?></p>
        <div class="footer-social">
          <a href="https://www.linkedin.com/company/102707174/" target="_blank" rel="noopener noreferrer"
            class="footer-soc-link" aria-label="LinkedIn">
            <svg viewBox="0 0 24 24" fill="currentColor">
              <path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z" />
              <rect x="2" y="9" width="4" height="12" />
              <circle cx="4" cy="4" r="2" />
            </svg>
          </a>
          <a href="https://twitter.com/dashandots" target="_blank" rel="noopener noreferrer" class="footer-soc-link"
            aria-label="Twitter">
            <svg viewBox="0 0 24 24" fill="currentColor">
              <path
                d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
            </svg>
          </a>
        </div>
      </div>
      <?php foreach ($menus['footer'] as $colIndex => $column): ?>
      <div class="footer-col">
        <h4><?= htmlspecialchars($column['title']) ?></h4>
        <ul>
          <?php foreach ($column['links'] as $item): ?>
          <li><a href="<?= cms_href($item['url']) ?>"><?= htmlspecialchars($item['label']) ?></a></li>
          <?php endforeach; ?>
          <?php if ($colIndex === array_key_last($menus['footer'])): // contact links come from .env ?>
          <?php if (defined('SITE_EMAIL') && SITE_EMAIL !== ''): ?>
            <li><?= site_email_link('Email', false, 'footer') ?></li>
          <?php endif; ?>
          <?php if (defined('SITE_PHONE') && SITE_PHONE !== ''): ?>
            <li><a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', SITE_PHONE), ENT_QUOTES, 'UTF-8') ?>" data-track="phone" data-cta-location="footer">Call</a></li>
          <?php endif; ?>
          <?php if (defined('SITE_WHATSAPP_URL') && SITE_WHATSAPP_URL !== ''): ?>
            <li><a href="<?= htmlspecialchars(SITE_WHATSAPP_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" data-track="whatsapp" data-cta-location="footer">WhatsApp</a></li>
          <?php endif; ?>
          <?php endif; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="footer-bottom">
      <p class="footer-copy">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.
        &nbsp;·&nbsp; <a href="<?= BASE_PATH ?>/privacy-policy">Privacy Policy</a> &nbsp;·&nbsp; <a
          href="<?= BASE_PATH ?>/terms">Terms</a><?php if (defined('ANALYTICS_ENABLED') && ANALYTICS_ENABLED && CONSENT_BANNER_ENABLED): ?> &nbsp;·&nbsp; <a
          href="#" data-consent-open>Cookie settings</a><?php endif; ?></p>
      <p class="footer-tagline"><?= htmlspecialchars($menus['footer_tagline']) ?></p>
    </div>
  </div>
</footer>

<?php include __DIR__ . '/consent-banner.php'; ?>

<!-- Back to top -->
<button class="back-to-top" id="backToTop" aria-label="Back to top">
  <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
    aria-hidden="true">
    <polyline points="18,15 12,9 6,15" />
  </svg>
</button>
