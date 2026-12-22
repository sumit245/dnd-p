<?php
require __DIR__ . '/../../includes/config.php';
cms_try_render('/services/ecommerce/');

$page['title']       = 'B2B E-commerce & Portal Development India';
$page['description'] = 'Custom B2B e-commerce, dealer portals and marketplaces in India, with ordering, inventory, payments and ERP integration.';
$page['canonical']   = SITE_URL . '/services/ecommerce/';
$page['og_title']    = 'E-commerce & Portal Development | Dashandots Technology';
$page['og_desc']     = $page['description'];
$page['keywords']    = 'ecommerce development company India, B2B ordering portal development, dealer portal software India, multi-vendor marketplace development, custom online store development India';
$page['active_nav']  = 'services';
$serviceFaqs = require __DIR__ . '/../../includes/service-faqs.php';
$faqs = $serviceFaqs['ecommerce'] ?? [];
$faqSchema = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn(array $faq): array => ['@type' => 'Question', 'name' => $faq['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']]], $faqs)];
$page['jsonld'][] = '<script type="application/ld+json">' . json_encode($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';


require_once __DIR__ . '/../../includes/service-schema.php';
$serviceSchema = service_schema([
  'slug'        => 'ecommerce',
  'name'        => 'E-commerce and Customer Portal Development',
  'serviceType' => [
    'E-commerce development',
    'B2B ordering portal development',
    'Multi-vendor marketplace development',
    'Customer and dealer portal development',
  ],
  'description' => $page['description'],
  'catalogName' => 'E-commerce and portal services',
  'offers'      => [
    'Custom B2C online store development',
    'B2B dealer and distributor ordering portal',
    'Multi-vendor marketplace platform',
    'Customer self-service portal with ERP integration',
    'Payment gateway and GST invoicing integration',
  ],
]);

require_once __DIR__ . '/../../includes/schema-breadcrumb.php';
$page['jsonld'][] = service_schema_jsonld($serviceSchema);
$page['jsonld'][] = breadcrumb_schema_jsonld(breadcrumb_schema([
  ['name' => 'Services', 'url' => '/#services'],
  ['name' => 'E-commerce & Portals', 'url' => '/services/ecommerce/'],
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
      <p class="page-label">Services &rsaquo; E-commerce &amp; Portals</p>
      <h1>E-commerce and B2B customer portal development</h1>
      <p class="lead">Dashandots builds online stores, business-to-business (B2B) ordering portals and multi-vendor marketplaces. We connect product catalogues, customer pricing, orders, payments and inventory around your operating model.</p>
      <div class="hero-actions">
        <a href="<?= BASE_PATH ?>/#ai-brief" class="btn btn-primary" data-track="cta" data-cta-location="ecommerce-hero">Scope Your Store or Portal</a>
        <a href="<?= BASE_PATH ?>/#contact" class="btn btn-outline" data-track="cta" data-cta-location="ecommerce-hero">Talk to Our Team</a>
      </div>
    </div>

    <!-- WHY CUSTOM E-COM -->
    <h2>Beyond template stores</h2>
    <p class="svc-body-text">Start by checking whether a platform's built-in features or extensions cover your catalogue, pricing and fulfilment needs. Custom development becomes useful when important requirements remain, such as dealer approvals, account-specific credit rules or a specialised inventory integration. Compare extension costs and maintenance with a custom build before choosing.</p>

    <div class="svc-feature-grid">
      <div class="svc-feature-card">
        <h3>Customer-specific pricing</h3>
        <p>B2B portals with dealer tiers, customer-group discounts, credit limits, and personalised product catalogues: hidden from competitors and the public.</p>
      </div>
      <div class="svc-feature-card">
        <h3>GST-compliant invoicing</h3>
        <p>Automated CGST/SGST/IGST calculation, HSN code mapping, e-invoice generation, and GSTR-1 export: built for India's tax compliance requirements.</p>
      </div>
      <div class="svc-feature-card">
        <h3>ERP &amp; inventory sync</h3>
        <p>Connect stock and order records to your warehouse or ERP. Agree the refresh interval, stock reservation rules, retries and reconciliation process so staff can identify and resolve mismatches.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Multi-vendor marketplace</h3>
        <p>Seller onboarding, commission management, payout splits, and dispute resolution: the infrastructure to run a platform business.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Conversion-optimised UX</h3>
        <p>Persistent cart, one-click reorder, smart search with filters, guest checkout, and mobile-first design: reducing drop-offs at every stage.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Payment gateway ready</h3>
        <p>Razorpay, PayU, CCAvenue, Stripe, UPI, COD, credit terms: all integrated and tested before go-live, not after.</p>
      </div>
    </div>

    <h2>What should a B2B ordering portal include?</h2>
    <p>Begin with the buyer journey: account approval, catalogue access, customer pricing, order placement and status tracking. Then define returns, payment terms and staff permissions. For example, a dealer's order may need credit approval before stock is reserved; document that rule before designing checkout. If inventory and finance already sit in an ERP, scope the <a href="<?= BASE_PATH ?>/services/erp-development/">ERP integration</a> alongside the portal.</p>

    <!-- WHAT WE BUILD -->
    <h2>Platforms we build</h2>
    <ul class="svc-includes">
      <li>B2C online stores (fashion, FMCG, electronics, D2C brands)</li>
      <li>B2B dealer &amp; distributor portals</li>
      <li>Multi-vendor marketplaces</li>
      <li>Subscription &amp; recurring billing platforms</li>
      <li>Wholesale &amp; bulk ordering portals</li>
      <li>Product configurators (spec-to-order, custom printing)</li>
      <li>Customer self-service portals (orders, returns, invoices)</li>
      <li>Vendor/supplier onboarding portals</li>
      <li>Auction &amp; reverse auction platforms</li>
      <li>WooCommerce customisation &amp; migration</li>
      <li>Headless commerce (Next.js frontend + custom API)</li>
      <li>Mobile shopping apps (iOS &amp; Android)</li>
    </ul>

    <div class="svc-cta-strip">
      <p class="page-label">For B2B and operations-heavy commerce</p>
      <h2>Most portal enquiries start with pricing, ordering, inventory, and invoice pain.</h2>
      <p>If repeat ordering and customer support depend on manual coordination, we can scope a self-service portal that connects products, stock, customer pricing, order status, and billing.</p>
      <div class="hero-actions" style="justify-content:center; margin-top:24px">
        <a href="<?= BASE_PATH ?>/#ai-brief" class="btn btn-primary" data-track="cta" data-cta-location="ecommerce-mid">Brief Us on Your Portal</a>
        <a href="<?= BASE_PATH ?>/#contact" class="btn btn-outline" data-track="cta" data-cta-location="ecommerce-mid">Talk to Our Team</a>
      </div>
    </div>

    <!-- KEY FEATURES -->
    <h2>Features we commonly implement</h2>
    <div class="svc-feature-grid">
      <div class="svc-feature-card">
        <h3>Advanced search &amp; filters</h3>
        <p>Elasticsearch-powered product search with category, price, brand, and attribute filters. Autocomplete, spell-correction, and synonym matching included.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Loyalty &amp; rewards</h3>
        <p>Points programmes, referral systems, coupon engines, and cashback mechanisms to increase repeat purchases and LTV.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Analytics dashboard</h3>
        <p>Real-time sales reporting, funnel visualisation, abandoned cart tracking, and cohort analysis: all in one internal dashboard.</p>
      </div>
      <div class="svc-feature-card">
        <h3>Logistics integration</h3>
        <p>Shiprocket, Delhivery, FedEx, Blue Dart, and custom courier APIs for automated label printing, tracking updates, and NDR management.</p>
      </div>
    </div>

    <!-- TECH STACK -->
    <h2>Technology we use</h2>
    <ul class="svc-includes">
      <li>Laravel + React (full custom builds with maximum flexibility)</li>
      <li>WooCommerce + custom plugins (for businesses with existing WordPress sites)</li>
      <li>Next.js headless commerce (for performance-critical storefronts)</li>
      <li>MySQL + Redis (transactional data + session/cache layer)</li>
      <li>Elasticsearch for product search at scale</li>
      <li>AWS S3 + CloudFront for image and media delivery</li>
      <li>Razorpay, PayU, Stripe, CCAvenue payment integrations</li>
    </ul>

    <!-- CTA -->
    <div class="svc-cta-strip">
      <p class="page-label">Ready to sell smarter?</p>
      <h2>Let's build your store or portal</h2>
      <p>Tell us about your products, your customers, and your current bottlenecks. We'll design a commerce solution that fits your business model precisely.</p>
      <div class="hero-actions" style="justify-content:center; margin-top:24px">
        <a href="<?= BASE_PATH ?>/#contact" class="btn btn-primary" data-track="cta" data-cta-location="ecommerce-final">Talk to Our Team</a>
        <a href="<?= BASE_PATH ?>/#ai-brief" class="btn btn-outline" data-track="cta" data-cta-location="ecommerce-final">Scope Your Project</a>
      </div>
    </div>

  </div>
<?php include __DIR__ . '/../../includes/render-service-faqs.php'; ?>
</main>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
<?php require __DIR__ . '/../../includes/scripts.php'; ?>
</body>
</html>
