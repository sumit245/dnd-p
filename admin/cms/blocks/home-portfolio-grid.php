<?php
/** Homepage portfolio cards. Rendered through cms_block(); shared by the PHP template and the CMS. */
require_once __DIR__ . '/../../../includes/portfolio-media.php';
require_once __DIR__ . '/../../../includes/portfolio-taxonomy.php';
$portfolios ??= cms_portfolio_rows();
?>
        <?php
        // One stylesheet rule per tile instead of a style attribute on every card
        // (SEO audit: "Remove Inline Styles"). The colour is data, so it cannot
        // live in a static class, but it does not need to be an inline attribute.
        $tileColors = [];
        foreach (($portfolios ?? []) as $p) {
          $slug = (string) ($p['slug'] ?? '');
          if ($slug === '') {
            continue;
          }
          $tileColors[$slug] = portfolio_tile_color($p);
        }
        ?>
        <?php if ($tileColors !== []): ?>
          <style>
            <?php foreach ($tileColors as $slug => $color): ?>
              .portfolio-card[data-tile="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>"] {
                --c:
                  <?= htmlspecialchars($color, ENT_QUOTES, 'UTF-8') ?>
              }

            <?php endforeach; ?>
          </style>
        <?php endif; ?>
        <div class="portfolio-grid">
          <?php if (!empty($portfolios)): ?>
            <?php foreach ($portfolios as $index => $portfolio): ?>
              <?php
              $delayClass = $index > 0 ? 'reveal-delay-' . min($index % 3, 3) : '';
              $badge = trim((string) ($portfolio['badge'] ?? '')) !== '' ? $portfolio['badge'] : strtoupper($portfolio['slug']);
              $category = $portfolio['category'] ?? $portfolio['slug'];
              $cardLink = portfolio_card_link($portfolio);
              ?>
              <article class="portfolio-card reveal <?php echo $delayClass; ?>"
                data-type="<?php echo htmlspecialchars($category); ?>"
                data-industry="<?php echo htmlspecialchars($portfolio['industry'] ?? ''); ?>"
                data-tile="<?php echo htmlspecialchars($portfolio['slug'] ?? ''); ?>" <?php echo $index >= PORTFOLIO_HOME_MAX ? ' hidden' : ''; ?>>
                <div class="port-thumb port-thumb--bare">
                  <span class="port-type port-type--above"><?php echo htmlspecialchars($badge); ?></span>
                  <?php if (!empty($portfolio['image_path']) && portfolio_image_meta($portfolio['image_path'])): ?>
                    <?php
                    echo portfolio_picture_html(
                      $portfolio['image_path'],
                      $portfolio['title'] . ' mockup',
                      [
                        'loading' => 'lazy',
                      ]
                    );
                    ?>
                  <?php else: ?>
                    <div class="port-initials" aria-hidden="true">
                      <span><?php echo htmlspecialchars(portfolio_initials($portfolio)); ?></span>
                      <em><?php echo htmlspecialchars($portfolio['client_name'] ?: $portfolio['title']); ?></em>
                    </div>
                  <?php endif; ?>
                </div>
                <div class="port-body">
                  <h3><?php echo htmlspecialchars($portfolio['title']); ?></h3>
                  <p class="port-cat"><?php echo htmlspecialchars($badge); ?></p>
                  <p><?php echo htmlspecialchars($portfolio['short_description']); ?></p>
                  <?php if ($cardLink && !$cardLink['external']): ?>
                    <a href="<?php echo htmlspecialchars($cardLink['href']); ?>" class="port-demo-link" data-track="demo"
                      data-demo-slug="<?php echo htmlspecialchars($portfolio['slug']); ?>">
                      <?php echo htmlspecialchars($cardLink['label']); ?> &rarr;
                    </a>
                  <?php elseif ($cardLink): ?>
                    <a href="<?php echo htmlspecialchars($cardLink['href']); ?>" class="port-demo-link" target="_blank"
                      rel="noopener noreferrer" data-track="cta" data-cta-location="portfolio-home">
                      <?php echo htmlspecialchars($cardLink['label']); ?> &rarr;
                    </a>
                    <span class="port-access">Private system</span>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="u-empty-note">New portfolio updates
              coming soon.</p>
          <?php endif; ?>
        </div>
