<?php
require __DIR__ . '/includes/config.php';
cms_try_render('/portfolio');
require __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/portfolio-media.php';
require_once __DIR__ . '/includes/portfolio-taxonomy.php';

$active = portfolio_requested_industry();
$rows = $pdo->query('SELECT * FROM portfolios ORDER BY sort_order ASC, created_at ASC')->fetchAll();

$visibleCount = 0;
foreach ($rows as $r) {
  if ($active === 'all' || ($r['industry'] ?? '') === $active) {
    $visibleCount++;
  }
}

$page['title'] = 'ERP, CRM & Mobile System Demos | Dashandots';
$page['description'] = '30+ systems running in production: ERP, CRM, transport, mobile apps. Browse projects by industry, try live demos, or start yours.';
$page['keywords'] = 'ERP software portfolio India, custom CRM case studies, transport management system demo, business software demos India';
$page['canonical'] = SITE_URL . '/portfolio';
$page['og_title'] = $page['title'];
$page['og_desc'] = $page['description'];
$page['active_nav'] = 'portfolio';
$page['extra_css'] = ['/assets/css/portfolio.css'];
$page['extra_js'] = ['/assets/js/portfolio.js'];
$page['preload_fonts'] = ['/assets/fonts/ArchivoBlack-Regular.woff2'];

require_once __DIR__ . '/includes/schema-breadcrumb.php';
$page['jsonld'][] = breadcrumb_schema_jsonld(breadcrumb_schema([
  ['name' => 'Portfolio', 'url' => '/portfolio'],
]));

$schemaCollection = [
  'name' => 'Dashandots Portfolio',
  'description' => $page['description'],
  'url' => $page['canonical'],
];

$itemList = [];
foreach ($rows as $i => $r) {
  $link = portfolio_card_link($r);
  if (!$link) {
    continue;
  }
  $itemList[] = [
    '@type' => 'ListItem',
    'position' => count($itemList) + 1,
    'name' => $r['title'],
    'url' => $link['external'] ? $link['href'] : SITE_URL . '/demo/' . rawurlencode($r['slug']),
  ];
}

$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php include __DIR__ . '/includes/head.php'; ?>
  <?php include __DIR__ . '/includes/schema-collection-page.php'; ?>
  <script type="application/ld+json">
<?= json_encode(['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Dashandots portfolio', 'itemListElement' => $itemList], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
  </script>
</head>

<body>

  <?php include __DIR__ . '/includes/header.php'; ?>

  <main id="main-content">
    <div class="pf">
      <div class="pf-wrap">

        <div class="pf-head">
          <div class="pf-sechead">
            <p class="pf-micro pf-meta"><span>[ 01 ]</span> Portfolio</p>
            <h1 class="pf-display">Systems in<br>daily use<span class="pf-accent">.</span></h1>
            <p class="pf-lead">Custom ERP, CRM, logistics, and mobile systems we built for Indian businesses; and still support. Browse by industry or try a live demo.</p>
            <!-- <p class="pf-micro" id="pf-count" aria-live="polite"><?= (int) $visibleCount ?> <?= $visibleCount === 1 ? 'project' : 'projects' ?></p> -->
          </div>
          <div class="pf-filters" role="group" aria-label="Filter portfolio by industry">
            <?php cms_block('portfolio-chips'); ?>
          </div>
        </div>

        <div class="pf-grid" id="pf-grid">
          <?php cms_block('portfolio-tiles', ['rows' => $rows]); ?>

          <!-- CTA plate: always visible, drops into the last gap of the grid -->
          <article class="pf-tile pf-tile--c reveal" data-cta>
            <div class="pf-cta">
              <h2>Need something<br>like this<span>?</span></h2>
              <div>
                <a href="<?= BASE_PATH ?>/#contact" data-track="cta" data-cta-location="portfolio-page">Talk to Our Team</a>
                <a href="<?= BASE_PATH ?>/#ai-brief" data-track="cta" data-cta-location="portfolio-page">Brief Us on Yours</a>
              </div>
            </div>
          </article>
        </div>

        <?php cms_block('portfolio-empty', ['visibleCount' => $visibleCount]); ?>

      </div>

      <section class="pf-notes">
        <h2>How to read this portfolio</h2>
        <p>Every tile above is a system we built and still support. Tiles marked with a demo link open a working build you can click through; the rest are client deployments we cannot open to the public, so they show a screenshot and a short description instead.</p>
        <p>Treat a demo as a look at the interface and the workflow, not a quote. Module scope, integrations, hardware and reporting all get agreed separately for your project.</p>

        <h2>What these systems have in common</h2>
        <ul>
          <li><strong>Built around an existing operation.</strong> Each one replaced a mix of spreadsheets, paper and a packaged tool that had stopped fitting. We map the current process first, then build to it.</li>
          <li><strong>Used daily by non-technical staff.</strong> Operators, drivers, store keepers and front-desk teams are the main users, so the screens are short and the error states matter more than the dashboards.</li>
          <li><strong>Run on your own data.</strong> There is no per-user licence on the custom application, and ownership and handover follow the project agreement.</li>
          <li><strong>Supported after go-live.</strong> Most of these have been running for more than a year, with changes going in as the business changes.</li>
        </ul>

        <h2>Industries we have built for</h2>
        <p>The filters above cover manufacturing, logistics and transport, healthcare, recycling, travel and professional services. If your industry is not listed, the underlying work is usually close enough to adapt: stock, jobs, approvals and billing behave much the same across sectors.</p>
        <p>For the service behind these builds, see <a href="<?= BASE_PATH ?>/services/erp-development/">ERP and CRM development</a>, <a href="<?= BASE_PATH ?>/services/manufacturing-erp/">manufacturing ERP</a>, <a href="<?= BASE_PATH ?>/services/industry-systems/">industry-specific systems</a> or <a href="<?= BASE_PATH ?>/services/web-mobile-apps/">web and mobile apps</a>.</p>

        <h2>Starting your own</h2>
        <p>Send us the shape of the problem: how many people will use it, what they do now, and which systems it has to talk to. Run it through the <a href="<?= BASE_PATH ?>/#ai-brief">scoping tool</a> for a rough cost and timeline, or <a href="<?= BASE_PATH ?>/#contact">talk to our team</a> directly.</p>
      </section>
    </div>
  </main>

  <?php include __DIR__ . '/includes/footer.php'; ?>
  <?php include __DIR__ . '/includes/scripts.php'; ?>

</body>

</html>