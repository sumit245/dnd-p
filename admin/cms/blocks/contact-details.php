<?php
/** Contact details from .env. Rendered through cms_block(); shared by the PHP template and the CMS. */
?>
              <?php if (defined('SITE_EMAIL') && SITE_EMAIL !== ''): ?>
                <div class="contact-detail">
                  <div class="cd-icon" aria-hidden="true"><svg viewBox="0 0 22 22" xmlns="http://www.w3.org/2000/svg"
                      fill="none" stroke="#C8293E" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="2" y="5" width="18" height="13" rx="2" />
                      <path d="M2 7 L11 13 L20 7" />
                    </svg></div>
                  <div>
                    <div class="cd-label">Email</div>
                    <div class="cd-value"><?= site_email_link('Email us', true, 'contact-info') ?></div>
                  </div>
                </div>
              <?php endif; ?>
              <?php if (defined('SITE_PHONE') && SITE_PHONE !== ''): ?>
                <div class="contact-detail">
                  <div class="cd-icon" aria-hidden="true"><svg viewBox="0 0 22 22" xmlns="http://www.w3.org/2000/svg"
                      fill="none" stroke="#C8293E" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                      <path
                        d="M6 2 L10 6 L8 9 C9.5 12 12 14.5 15 16 L18 14 L22 18 C20.5 21 17.5 21.5 14 20 C8 17.5 4.5 14 2 8 C.5 4.5 3 2.8 6 2 Z" />
                    </svg></div>
                  <div>
                    <div class="cd-label">Phone</div>
                    <div class="cd-value"><a
                        href="tel:<?= htmlspecialchars(preg_replace('/\s+/', '', SITE_PHONE), ENT_QUOTES, 'UTF-8') ?>"
                        data-track="phone" data-cta-location="contact-info"><?= htmlspecialchars(SITE_PHONE) ?></a></div>
                  </div>
                </div>
              <?php endif; ?>
              <?php if (defined('SITE_WHATSAPP_URL') && SITE_WHATSAPP_URL !== ''): ?>
                <div class="contact-detail">
                  <div class="cd-icon" aria-hidden="true"><svg viewBox="0 0 22 22" xmlns="http://www.w3.org/2000/svg"
                      fill="none" stroke="#C8293E" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M11 2 A8 8 0 0 1 19 10 A8 8 0 0 1 7 17 L3 18 L4 14 A8 8 0 0 1 11 2 Z" />
                      <path d="M8 8 C8.5 11 10.5 13 14 14" />
                    </svg></div>
                  <div>
                    <div class="cd-label">WhatsApp</div>
                    <div class="cd-value"><a href="<?= htmlspecialchars(SITE_WHATSAPP_URL, ENT_QUOTES, 'UTF-8') ?>"
                        target="_blank" rel="noopener" data-track="whatsapp" data-cta-location="contact-info">Talk to a
                        software consultant</a></div>
                  </div>
                </div>
              <?php endif; ?>
              <?php if (defined('SITE_ADDRESS') && SITE_ADDRESS !== ''): ?>
                <div class="contact-detail">
                  <div class="cd-icon" aria-hidden="true"><svg viewBox="0 0 22 22" xmlns="http://www.w3.org/2000/svg"
                      fill="none" stroke="#C8293E" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M11 2 C7.5 2 5 4.7 5 8 C5 12.5 11 20 11 20 C11 20 17 12.5 17 8 C17 4.7 14.5 2 11 2 Z" />
                      <circle cx="11" cy="8" r="2.5" />
                    </svg></div>
                  <div>
                    <div class="cd-label">Location</div>
                    <div class="cd-value" itemscope itemtype="https://schema.org/PostalAddress"><?php
                    // Structured parts when SITE_STREET is configured; otherwise the single
                    // SITE_ADDRESS display string, so nothing is lost before the parts are set.
                    if (SITE_STREET !== ''): ?><span
                          itemprop="streetAddress"><?= htmlspecialchars(SITE_STREET) ?></span>, <?php
                            if (SITE_LOCALITY !== ''): ?><span
                            itemprop="addressLocality"><?= htmlspecialchars(SITE_LOCALITY) ?></span>, <?php endif;
                            if (SITE_REGION !== ''): ?><span
                            itemprop="addressRegion"><?= htmlspecialchars(SITE_REGION) ?></span><?php endif;
                            if (SITE_POSTAL_CODE !== ''): ?> <span
                            itemprop="postalCode"><?= htmlspecialchars(SITE_POSTAL_CODE) ?></span><?php endif;
                            if (SITE_COUNTRY_NAME !== ''): ?>, <span
                            itemprop="addressCountry"><?= htmlspecialchars(SITE_COUNTRY_NAME) ?></span><?php endif;
                    else: ?><span itemprop="streetAddress"><?= htmlspecialchars(SITE_ADDRESS) ?></span><?php
                       if (SITE_POSTAL_CODE !== ''): ?> <span
                            itemprop="postalCode"><?= htmlspecialchars(SITE_POSTAL_CODE) ?></span><?php endif;
                    endif; ?></div>
                  </div>
                </div>
              <?php endif; ?>
              <?php if (defined('SITE_FOUNDER_NAME') && SITE_FOUNDER_NAME !== ''): ?>
                <div class="contact-detail founder-detail">
                  <div class="cd-icon" aria-hidden="true"><svg viewBox="0 0 22 22" xmlns="http://www.w3.org/2000/svg"
                      fill="none" stroke="#C8293E" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="11" cy="7" r="4" />
                      <path d="M3 20 C4.5 15 17.5 15 19 20" />
                    </svg></div>
                  <div>
                    <div class="cd-label">Founder-led discovery</div>
                    <div class="cd-value">
                      <?= htmlspecialchars(SITE_FOUNDER_NAME) ?> · <?= htmlspecialchars(SITE_FOUNDER_TITLE) ?>
                      <?php if (defined('SITE_FOUNDER_LINKEDIN') && SITE_FOUNDER_LINKEDIN !== ''): ?>
                        <br><a href="<?= htmlspecialchars(SITE_FOUNDER_LINKEDIN, ENT_QUOTES, 'UTF-8') ?>" target="_blank"
                          rel="noopener">View LinkedIn</a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
