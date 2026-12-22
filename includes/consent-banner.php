<?php
/**
 * Cookie / analytics consent UI (shown until a choice is stored in localStorage).
 */
if (!defined('CONSENT_BANNER_ENABLED') || !CONSENT_BANNER_ENABLED) {
    return;
}
if (!defined('ANALYTICS_ENABLED') || !ANALYTICS_ENABLED) {
    return;
}
$consentText = cms_global('consent', CMS_SHARED_DEFAULTS['consent']);
?>
<div id="consentBanner" class="consent-banner" role="dialog" aria-labelledby="consentTitle" aria-describedby="consentDesc" aria-hidden="true" hidden>
  <div class="consent-banner-inner">
    <p id="consentTitle" class="consent-banner-title"><?= htmlspecialchars($consentText['title']) ?></p>
    <p id="consentDesc" class="consent-banner-text">
      <?= htmlspecialchars($consentText['text']) ?>
      <a href="<?= BASE_PATH ?>/privacy-policy#cookies">Privacy policy</a>
    </p>
    <div class="consent-banner-actions">
      <button type="button" class="btn btn-ghost btn-sm" id="consentReject" data-consent="reject"><?= htmlspecialchars($consentText['reject']) ?></button>
      <button type="button" class="btn btn-primary btn-sm" id="consentAccept" data-consent="accept"><?= htmlspecialchars($consentText['accept']) ?></button>
    </div>
  </div>
</div>
