<?php
require __DIR__ . '/../../includes/config.php';
cms_try_render('/services/data-analytics/');

$page['title']       = 'BI Dashboard & Data Analytics Services India';
$page['description'] = 'BI dashboard development, data analytics and automated business reporting for Indian SMEs and growing businesses.';
$page['keywords']    = 'data analytics services India, BI dashboard development India, business intelligence reporting, data visualization dashboards, AI analytics solutions';
$page['canonical']   = SITE_URL . '/services/data-analytics/';
$page['og_title']    = 'Data Analytics Services & BI Dashboard Development | Dashandots Technology';
$page['og_desc']     = $page['description'];

$page['active_nav']  = 'services';
$serviceFaqs = require __DIR__ . '/../../includes/service-faqs.php';
$faqs = $serviceFaqs['data-analytics'] ?? [];
$faqSchema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn(array $faq): array => ['@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']]], $faqs)];
$page['jsonld'][] = '<script type="application/ld+json">' . json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';

require_once __DIR__ . '/../../includes/service-schema.php';
$serviceSchema = service_schema([
  'slug'        => 'data-analytics',
  'name'        => 'Data Analytics Services and BI Dashboard Development',
  'serviceType' => [
    'Data analytics services',
    'Business intelligence dashboard development',
    'Data visualization',
    'AI analytics solutions',
    'Automated reporting',
  ],
  'description' => $page['description'],
  'catalogName' => 'Data analytics and BI services',
  'offers'      => [
    'Executive KPI dashboard development',
    'Business intelligence reporting automation',
    'Data warehouse and ETL pipeline setup',
    'AI analytics and predictive forecasting',
  ],
]);

require_once __DIR__ . '/../../includes/schema-breadcrumb.php';
$page['jsonld'][] = service_schema_jsonld($serviceSchema);
$page['jsonld'][] = breadcrumb_schema_jsonld(breadcrumb_schema([
  ['name' => 'Services', 'url' => '/#services'],
  ['name' => 'Data Analytics & BI Dashboards', 'url' => '/services/data-analytics/'],
]));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require __DIR__ . '/../../includes/head.php'; ?>
</head>
<body>
<?php require __DIR__ . '/../../includes/header.php'; ?>

<main id="main-content">
  <div class="svc-page">

    <!-- HERO -->
    <div class="svc-hero">
      <p class="page-label">Services &rsaquo; Data Analytics &amp; BI Dashboards</p>
      <h1>Data analytics services and BI dashboard development for clearer business decisions</h1>
      <p class="lead">Business intelligence (BI) combines data from operational systems into reports that help teams make decisions. Dashandots develops dashboards, data pipelines and reporting workflows for finance, sales, inventory and operations, with agreed metric definitions and refresh intervals.</p>
      <div class="hero-actions">
        <a href="<?= BASE_PATH ?>/#ai-brief" class="btn btn-primary" data-track="cta" data-cta-location="analytics-hero">Scope Your Dashboard</a>
        <a href="<?= BASE_PATH ?>/#contact" class="btn btn-outline" data-track="cta" data-cta-location="analytics-hero">Talk to Our Team</a>
      </div>
    </div>

    <!-- THE PROBLEM -->
    <h2>The data analytics problem most growing businesses face</h2>
    <p class="svc-body-text">Business data often sits across ERP, e-commerce, CRM, accounting, and operational systems. By the time reports are consolidated manually, leadership is working from delayed information. We unify those sources, automate the data pipelines, and present decision-ready insights in real-time BI dashboards.</p>

    <div class="svc-feature-grid">
      <div class="svc-feature-card">
        <h3>Single source of truth</h3>
        <p>We aggregate data from your ERP, CRM, sales tools, and databases into one clean data warehouse: eliminating the "which report is correct?" problem.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Dashboards with Clear Refresh Times</h3>
        <p>View key performance indicators (KPIs) by company, branch or team. Refresh frequency depends on source-system access and business needs; display the last successful update so users can judge data freshness.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Business intelligence reporting automation</h3>
        <p>Daily, weekly, and monthly reports delivered to the right inboxes automatically, reducing manual exports, missed deadlines, and reporting errors.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Predictive forecasting</h3>
        <p>ML models trained on your historical data to forecast demand, predict churn, flag slow-moving inventory, and surface sales opportunities before they expire.</p>
      </div>
      <div class="svc-feature-card">
        <h3>AI analytics and assisted workflows</h3>
        <p>LLM-powered features inside your internal tools: auto-summarise customer notes, classify tickets, extract data from documents, draft personalised communications.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Anomaly detection</h3>
        <p>Automatic alerts when metrics deviate from expected ranges (unusual spikes in returns, drops in conversion, cost overruns) before they become crises.</p>
      </div>
    </div>

    <!-- SOLUTIONS -->
    <h2>Data analytics and business intelligence solutions we build</h2>
    <ul class="svc-includes">
      <li>Executive KPI dashboards for revenue, margins, and operational metrics</li>
      <li>Sales pipeline analytics and predictive forecasting</li>
      <li>Inventory &amp; supply chain analytics</li>
      <li>Customer behaviour &amp; cohort analysis</li>
      <li>Fleet &amp; logistics performance dashboards</li>
      <li>Financial business intelligence reporting for P&amp;L, cash flow, and budget vs actuals</li>
      <li>HR &amp; workforce analytics</li>
      <li>Marketing attribution &amp; campaign performance tracking</li>
      <li>Extract, transform and load (ETL) pipelines &amp; data warehouse setup</li>
      <li>AI document processing (invoices, purchase orders, contracts)</li>
      <li>Chatbot &amp; NLP-powered internal tools</li>
      <li>Custom ML model development &amp; deployment</li>
    </ul>

    <div class="svc-cta-strip">
      <p class="page-label">Common dashboard starting points</p>
      <h2>Start with the report your leadership asks for every week.</h2>
      <p>Most dashboard builds begin by automating one painful report: sales pipeline, stock aging, branch profitability, dispatch performance, finance summary, or customer follow-up health.</p>
      <div class="hero-actions" style="justify-content:center; margin-top:24px">
        <a href="<?= BASE_PATH ?>/#contact" class="btn btn-primary" data-track="cta" data-cta-location="analytics-mid">Scope my dashboard</a>
        <a href="<?= BASE_PATH ?>/portfolio" class="btn btn-outline" data-track="cta" data-cta-location="analytics-mid">See Dashboard Proof</a>
      </div>
    </div>

    <h2>How do you know a dashboard is reporting the right numbers?</h2>
    <p>Define each metric before building charts: its source, calculation, time period, filters and owner. For example, an orders report and an invoiced-revenue report answer different questions. Validate a sample against the source records, reconcile exceptions and show when data was refreshed. This creates an acceptance check for the dashboard rather than relying on its appearance.</p>

    <!-- TECH STACK -->
    <h2>Technology &amp; tools we use</h2>
    <div class="svc-feature-grid">
      <div class="svc-feature-card">
        <h3>Data visualisation</h3>
        <p>Custom React dashboards with Recharts, D3.js, or Apache ECharts; or Metabase / Grafana for teams that prefer no-code dashboards.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Data engineering</h3>
        <p>Python (Pandas, SQLAlchemy), Apache Airflow for pipeline orchestration, PostgreSQL &amp; MySQL as data warehouses, Redis for real-time caching.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Machine learning</h3>
        <p>Scikit-learn, XGBoost, TensorFlow, and PyTorch for predictive models. MLflow for experiment tracking and model versioning.</p>
      </div>
      <div class="svc-feature-card">
        <h3>AI &amp; LLM Integration</h3>
        <p>OpenAI GPT, Anthropic Claude, and open-source LLMs (Mistral, LLaMA) via API: embedded into your workflows, not bolted on as a chatbot nobody uses.</p>
      </div>
    </div>

    <!-- HOW WE WORK -->
    <h2>Our engagement process</h2>
    <ul class="svc-includes">
      <li>Data audit; we map every data source, its format, quality, and access method</li>
      <li>KPI workshop; we work with leadership to define what success metrics matter most</li>
      <li>Pipeline architecture: design the ETL flow from sources to clean, queryable data</li>
      <li>Dashboard &amp; report prototyping: Figma mockups reviewed before any coding</li>
      <li>Build &amp; integrate: connect all data sources, build the visualisation layer</li>
      <li>Training &amp; handover; your team knows how to use and extend everything we build</li>
    </ul>

    <!-- CTA -->
    <div class="svc-cta-strip">
      <p class="page-label">Make decisions from current data</p>
      <h2>What could you do with clearer visibility into your operations?</h2>
      <p>Tell us what questions you can't answer today. We'll design a data solution that puts those answers in front of your team every morning.</p>
      <div class="hero-actions" style="justify-content:center; margin-top:24px">
        <a href="<?= BASE_PATH ?>/#contact" class="btn btn-primary" data-track="cta" data-cta-location="analytics-final">Talk to Our Team</a>
        <a href="<?= BASE_PATH ?>/#ai-brief" class="btn btn-outline" data-track="cta" data-cta-location="analytics-final">Scope Your Project</a>
      </div>
    </div>

  </div>
<?php include __DIR__ . '/../../includes/render-service-faqs.php'; ?>
</main>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
<?php require __DIR__ . '/../../includes/scripts.php'; ?>
</body>
</html>
