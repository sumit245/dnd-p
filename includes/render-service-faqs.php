<?php if (!empty($faqs)): ?>
  <section class="service-faq-section" aria-labelledby="service-faq-heading">
    <div class="container">
      <h2 id="service-faq-heading">Frequently asked questions</h2>
      <div class="faq-list">
        <?php foreach ($faqs as $i => $faq): ?>
          <div class="faq-item">
            <button type="button" class="faq-q" aria-expanded="false" id="service-faq-q-<?= $i ?>" aria-controls="service-faq-a-<?= $i ?>">
              <span><?= htmlspecialchars($faq['q'], ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <div class="faq-a" id="service-faq-a-<?= $i ?>" role="region" aria-labelledby="service-faq-q-<?= $i ?>">
              <div class="faq-a-inner"><p><?= htmlspecialchars($faq['a'], ENT_QUOTES, 'UTF-8') ?></p></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
<?php endif; ?>
