<?php include __DIR__ . '/gtm-noscript.php'; ?>
<?php require_once __DIR__ . '/assets.php'; ?>
<?php $menus = cms_global('menus', CMS_SHARED_DEFAULTS['menus']); ?>
<a class="skip-link" href="#main-content">Skip to main content</a>
<!-- ═══════════════════════════════ NAVBAR ═══════════════════════════════ -->
<header>
  <nav class="navbar" id="navbar" aria-label="Primary navigation">
    <div class="nav-inner">
      <a href="<?= BASE_PATH ?>/" class="nav-logo" aria-label="Dashandots Technology home">
        <picture>
          <source srcset="<?= asset_url('/assets/logo-64.webp') ?>" type="image/webp">
          <img src="<?= asset_url('/assets/logo-64.png') ?>" alt="Dashandots Technology logo" width="64" height="64">
        </picture>
        <span>Dashandots</span>
      </a>
      <ul class="nav-links">
        <?php foreach ($menus['header'] as $item): ?>
        <li><a href="<?= cms_href($item['url']) ?>" <?= ($item['key'] ?? '') !== '' && ($page['active_nav'] ?? '') === $item['key'] ? ' class="active"' : '' ?>><?= htmlspecialchars($item['label']) ?></a></li>
        <?php endforeach; ?>
      </ul>
      <div class="nav-actions">
        <?php if (defined('SITE_WHATSAPP_URL') && SITE_WHATSAPP_URL !== ''): ?>
          <a href="<?= htmlspecialchars(SITE_WHATSAPP_URL, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline" target="_blank" rel="noopener noreferrer" data-track="whatsapp" data-cta-location="nav" aria-label="Chat with us on WhatsApp (opens in a new tab)">Chat on WhatsApp</a>
        <?php else: ?>
          <a href="<?= BASE_PATH ?>/portfolio" class="btn btn-outline" data-track="cta" data-cta-location="nav">See Work</a>
        <?php endif; ?>
        <a href="<?= cms_href($menus['cta_url']) ?>" class="btn btn-primary" data-track="cta" data-cta-location="nav"><?= htmlspecialchars($menus['cta_label']) ?></a>
      </div>
      <button class="hamburger" id="hamburgerBtn" type="button" aria-label="Open navigation menu"
        aria-controls="mobileMenu" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>
    </div>
  </nav>
  <div class="mobile-menu" id="mobileMenu" role="dialog" aria-modal="true" aria-label="Mobile navigation" aria-hidden="true">
    <?php foreach ($menus['mobile'] as $item): ?>
    <a href="<?= cms_href($item['url']) ?>" class="mobile-link"><?= htmlspecialchars($item['label']) ?></a>
    <?php endforeach; ?>
    <a href="<?= cms_href($menus['cta_url']) ?>" class="btn btn-primary" data-track="cta" data-cta-location="mobile-menu"><?= htmlspecialchars($menus['cta_label']) ?></a>
  </div>
  <div class="mobile-sticky-cta" aria-label="Quick contact options">
    <?php if (defined('SITE_WHATSAPP_URL') && SITE_WHATSAPP_URL !== ''): ?>
      <a href="<?= htmlspecialchars(SITE_WHATSAPP_URL, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" data-track="whatsapp" data-cta-location="sticky-mobile" aria-label="Chat with us on WhatsApp (opens in a new tab)">WhatsApp</a>
    <?php endif; ?>
    <?php if (defined('SITE_PHONE') && SITE_PHONE !== ''): ?>
      <a href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', SITE_PHONE), ENT_QUOTES, 'UTF-8') ?>" data-track="phone" data-cta-location="sticky-mobile">Call</a>
    <?php endif; ?>
    <a href="<?= BASE_PATH ?>/#ai-brief" data-track="cta" data-cta-location="sticky-mobile" aria-label="Get your project brief">Brief</a>
  </div>
</header>
