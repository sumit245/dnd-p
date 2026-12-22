<?php
/** Founder card; empty until SITE_FOUNDER_NAME is set. Rendered through cms_block(); shared by the PHP template and the CMS. */
?>
            <?php if (defined('SITE_FOUNDER_NAME') && SITE_FOUNDER_NAME !== ''): ?>
              <div class="founder-card">
                <p class="section-label">Founder-led discovery</p>
                <h3><?= htmlspecialchars(SITE_FOUNDER_NAME) ?></h3>
                <p><?= htmlspecialchars(SITE_FOUNDER_TITLE) ?>. High-intent enquiries can start with a founder-led
                  workflow review before detailed scoping.</p>
                <?php if (defined('SITE_FOUNDER_LINKEDIN') && SITE_FOUNDER_LINKEDIN !== ''): ?>
                  <a href="<?= htmlspecialchars(SITE_FOUNDER_LINKEDIN, ENT_QUOTES, 'UTF-8') ?>" target="_blank"
                    rel="noopener">View LinkedIn profile &rarr;</a>
                <?php endif; ?>
              </div>
            <?php endif; ?>
