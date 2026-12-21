<?php if (!defined("BASE_PATH")) return; ?>
<section id="hms-walkthrough" class="hms-walkthrough" aria-labelledby="hms-walkthrough-title">
  <div class="hms-walkthrough-card">
    <h2 id="hms-walkthrough-title" tabindex="-1">Book a walkthrough for your hospital</h2>
    <p>Tell us which workflows you want to see, such as appointments, billing or pharmacy. We’ll email you to arrange a walkthrough. Please don’t include patient information.</p>
    <form id="hmsWalkthroughForm" method="post" action="<?= htmlspecialchars(BASE_PATH . '/contact-handler.php', ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="service" value="Hospital Management System (HMS)">
      <div class="hp-field" aria-hidden="true">
        <label for="hms-website">Website</label>
        <input id="hms-website" name="website" tabindex="-1" autocomplete="off">
      </div>
      <div class="form-group">
        <label for="hms-name">Your name</label>
        <input id="hms-name" name="name" autocomplete="name" maxlength="120" required>
      </div>
      <div class="form-group">
        <label for="hms-company">Hospital or clinic (optional)</label>
        <input id="hms-company" name="company" autocomplete="organization" maxlength="180">
      </div>
      <div class="form-group">
        <label for="hms-email">Work email</label>
        <input id="hms-email" name="email" type="email" autocomplete="email" maxlength="254" required>
      </div>
      <div class="form-group">
        <label for="hms-message">Which workflows would you like to see?</label>
        <textarea id="hms-message" name="message" minlength="10" maxlength="2000" required></textarea>
      </div>
      <button class="form-submit" type="submit">Request walkthrough</button>
      <p class="form-status" role="status" aria-live="polite" aria-atomic="true"></p>
      <noscript><p>You can also use <?= site_email_link('our enquiry email', true, 'demo') ?>.</p></noscript>
    </form>
  </div>
</section>
