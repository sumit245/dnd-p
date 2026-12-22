<?php /** " or email us at name@example.com", or nothing when no public email is set. Rendered through cms_block(). */ ?><?php if (defined('SITE_EMAIL') && SITE_EMAIL !== ''): ?>
          or email us at <a
            href="mailto:<?= htmlspecialchars(SITE_EMAIL, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(SITE_EMAIL) ?></a><?php endif; ?>