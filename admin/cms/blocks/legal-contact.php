<?php /** Email and address lines on the legal pages. Rendered through cms_block(). */ ?><?php if (defined('SITE_EMAIL') && SITE_EMAIL !== ''): ?>Email: <a
            href="mailto:<?= htmlspecialchars(SITE_EMAIL, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(SITE_EMAIL) ?></a><br><?php endif; ?>
        <?php if (defined('SITE_ADDRESS') && SITE_ADDRESS !== ''): ?>Address:
          <?= htmlspecialchars(SITE_ADDRESS) ?><br><?php endif; ?>
