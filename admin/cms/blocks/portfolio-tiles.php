<?php
/** Portfolio page tiles. Rendered through cms_block(); shared by the PHP template and the CMS. */
require_once __DIR__ . '/../../../includes/portfolio-media.php';
require_once __DIR__ . '/../../../includes/portfolio-taxonomy.php';
$active = portfolio_requested_industry();
$h = static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$rows ??= cms_portfolio_rows();
?>
          <?php
            // Per-tile custom properties are collected here and emitted as one
            // stylesheet below the grid, so no tile carries a style attribute
            // (SEO audit: "Remove Inline Styles").
            $shown = 0;
            $tileRules = [];
          ?>
          <?php foreach ($rows as $index => $row): ?>
            <?php
            $show = $active === 'all' || ($row['industry'] ?? '') === $active;
            $link = portfolio_card_link($row);
            $imgMeta = !empty($row['image_path']) ? portfolio_image_meta($row['image_path']) : null;
            $hasImg = $imgMeta !== null;
            $delay = $show ? ($shown % 6) * 60 : 0;
            if ($show) {
              $shown++;
            }
            $badge = trim((string) ($row['badge'] ?? '')) !== '' ? $row['badge'] : strtoupper($row['slug']);
            $meta = trim(portfolio_industry_label($row['industry'] ?? null) . ' · ' . ($row['client_name'] ?: 'Live demo'), ' ·');
            $ariaLbl = $link ? $link['label'] . ': ' . $row['title'] : $row['title'];

            // Tile shape (see portfolio.css unit system):
            //   d desktop 4×3 (16:9) · p portrait 2×4 (9:16) · q square 2×2 · l landscape 2×1
            $cat = $row['category'] ?? '';
            $ratio = $hasImg && $imgMeta['height'] > 0 ? $imgMeta['width'] / $imgMeta['height'] : 1;
            if ($cat === 'mobile') {
              $shape = 'p';
            } elseif ($cat === 'graphics') {
              $shape = $ratio >= 1.5 ? 'l' : ($ratio <= 0.8 ? 'p' : 'q');
            } else {
              $shape = 'd'; // desktop systems keep their slot even before a screenshot is uploaded
            }
            $large = in_array($shape, ['d', 'p'], true);
            // Phone plates prefer a single portrait screenshot ({slug}-portrait.png) over the landscape composite.
            $imgPath = $row['image_path'];
            if ($shape === 'p' && $hasImg) {
              $portrait = preg_replace('/\.(png|jpe?g)$/i', '-portrait.$1', $row['image_path']);
              if ($portrait && portfolio_image_meta($portrait)) {
                $imgPath = $portrait;
              }
            }
            $tag = $link ? 'a' : 'div';
            ?>
            <article class="pf-tile pf-tile--<?= $shape ?> reveal" data-industry="<?= $h($row['industry'] ?? '') ?>"
              data-slug="<?= $h($row['slug']) ?>" data-shape="<?= $shape ?>"
              <?php $tileRules[$row['slug']] = '--c:' . portfolio_tile_color($row) . ';--reveal-delay:' . $delay . 'ms'; ?><?= $show ? '' : ' hidden' ?>
              <?= $large ? '' : ' title="' . $h($row['title']) . '"' ?>>
              <<?= $tag ?> class="pf-tile__link"<?= $link ? ' href="' . $h($link['href']) . '"' . ($link['external'] ? ' target="_blank" rel="noopener noreferrer"' : '') . ' aria-label="' . $h($ariaLbl) . '" data-track="' . ($link['external'] ? 'cta' : 'demo') . '" data-cta-location="portfolio-page" data-demo-slug="' . $h($row['slug']) . '"' : ' aria-label="' . $h($row['title']) . '"' ?>>
                <div class="pf-tile__frame">
                  <?php if ($hasImg): ?>
                    <?= portfolio_picture_html($imgPath, $row['title'] . ' screenshot', ['class' => 'pf-media', 'style' => '']) ?>
                  <?php else: ?>
                    <div class="pf-initials" aria-hidden="true">
                      <span><?= $h(portfolio_initials($row)) ?></span>
                      <em><?= $h($row['client_name'] ?: $row['title']) ?></em>
                    </div>
                  <?php endif; ?>
                </div>
                <span class="pf-tile__tl"><?= $h($badge) ?></span>
                <span class="pf-tile__tr"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                <?php if ($large): ?>
                  <div class="pf-tile__cap">
                    <div>
                      <h2 class="pf-tile__title"><?= $h($row['title']) ?></h2>
                      <p class="pf-micro"><?= $h($meta) ?></p>
                    </div>
                    <?php if ($link): ?><span class="pf-link"><?= $h($link['label']) ?> &rarr;</span><?php endif; ?>
                  </div>
                <?php endif; ?>
              </<?= $tag ?>>
            </article>
          <?php endforeach; ?>
          <?php if ($tileRules !== []): ?>
            <style>
              <?php foreach ($tileRules as $slug => $rule): ?>
              .pf-tile[data-slug="<?= $h($slug) ?>"]{<?= $h($rule) ?>}
              <?php endforeach; ?>
            </style>
          <?php endif; ?>
