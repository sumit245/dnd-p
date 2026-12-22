<?php
require_once __DIR__ . '/../includes/config.php';
cms_try_render('/blog/');
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/portfolio-media.php';

$blogs = cms_blog_rows();

$page['title'] = 'Blog & Insights | ' . SITE_NAME;
$page['description'] = 'Read our latest insights, case studies, and guides on custom software development, ERP, CRM, and digital transformation for SMEs.';
$page['canonical'] = SITE_URL . '/blog/';
$page['og_title'] = 'Blog & Insights | ' . SITE_NAME;
$page['og_desc'] = 'Insights, guides and case studies on ERP, CRM, TMS and custom software development. Expert perspectives from Dashandots Technology, India.';
$page['og_image'] = SITE_URL . '/assets/img/og-image.jpg';
$page['active_nav'] = 'blog';
// Listing styles used to sit in a <style> block in this file. Inline, they were
// 7KB of every response and uncacheable, which is also what pushed this page
// under Semrush's text-to-HTML ratio threshold (0.04 on 15 Nov 2026).
$page['extra_css'] = ['/assets/css/blog.css'];

$schemaCollection = [
    'name' => 'Blog & Insights | ' . SITE_NAME,
    'description' => 'Insights, case studies, and guides on ERP, CRM, TMS, and custom software for growing businesses.',
    'url' => SITE_URL . '/blog/',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include __DIR__ . '/../includes/head.php'; ?>
<?php include __DIR__ . '/../includes/schema-collection-page.php'; ?>
<?php
$firstLcpImage = '';
if (!empty($blogs[0]['feature_image'])) {
    $firstLcpImage = absolute_public_url($blogs[0]['feature_image']);
}
?>
<?php if ($firstLcpImage !== ''): ?>
    <link rel="preload" as="image" href="<?= htmlspecialchars($firstLcpImage, ENT_QUOTES, 'UTF-8') ?>">
<?php endif; ?>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main id="main-content" tabindex="-1">
        <section class="blog-header">
            <div class="container">
                <p class="section-label" style="justify-content:center;">Insights</p>
                <h1 class="blog-title">Blog & Case Studies</h1>
                <p style="font-size: 18px; color: var(--text-2); max-width: 600px; margin: 0 auto;">Thoughts, guides, and stories about building technology for growing businesses.</p>
            </div>
        </section>

        <section class="container">
            <div class="blog-grid">
                <?php cms_block('blog-list', ['blogs' => $blogs]); ?>
            </div>

            <div class="blog-intro">
                <h2>What we write about</h2>
                <p>We build custom business software for Indian SMEs. These articles come out of that work, not from a content calendar. Expect practical pieces on scoping, build decisions and the parts of a rollout that usually go wrong.</p>
                <p>Three themes run through most of what we publish:</p>
                <ul>
                    <li><strong>Buying and scoping.</strong> How to tell a packaged product from a custom build, what drives the cost of each, and which questions to settle before anyone writes code. Our <a href="<?= BASE_PATH ?>/services/erp-development/">ERP and CRM development service</a> covers the same ground in more detail.</li>
                    <li><strong>Delivery practice.</strong> Data migration, user testing with the people who will actually use the system, cutover planning, and what support looks like after go-live.</li>
                    <li><strong>Tooling and AI.</strong> Where AI-assisted development genuinely saves time on a client project, and where it adds risk that a human review has to catch.</li>
                </ul>

                <h2>Who these articles are for</h2>
                <p>Owners, operations heads and IT leads at growing companies: the people who have to approve a system, live with it, and answer for it when it breaks. We write for readers evaluating a build, not for a developer audience.</p>
                <p>Where a piece touches something we sell, we say so and link to it. Nothing here is a case study unless it is labelled as one.</p>

                <h2>Looking for something specific?</h2>
                <p>If you want to see working systems rather than read about them, the <a href="<?= BASE_PATH ?>/portfolio">portfolio</a> has live demos of the ERP, CRM, logistics and mobile systems we have built. To talk through a project of your own, <a href="<?= BASE_PATH ?>/#contact">get in touch</a> or run your requirement through the <a href="<?= BASE_PATH ?>/#ai-brief">scoping tool</a> for a rough cost and timeline.</p>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
<?php include __DIR__ . '/../includes/scripts.php'; ?>
</body>
</html>
