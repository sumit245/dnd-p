(() => {
  'use strict';

  const form = document.getElementById('hmsWalkthroughForm');
  if (!form) return;

  const button = form.querySelector('[type="submit"]');
  const status = form.querySelector('[role="status"]');
  const service = form.elements.service.value;
  const page_path = window.location.pathname;
  const track = (event, extra = {}) => {
    const payload = { demo_slug: 'hms', service, page_path, form_id: 'hms_walkthrough', ...extra };
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ event, ...payload });
    if (window.DND_GA4_ID && typeof window.gtag === 'function') {
      try { window.gtag('event', event, { ...payload, send_to: window.DND_GA4_ID }); } catch (_) {}
    }
  };

  let started = false;
  let submitting = false;
  form.addEventListener('input', (event) => {
    if (started || !['name', 'company', 'email', 'message'].includes(event.target.name) ||
        !event.target.value.trim()) return;
    started = true;
    track('hms_walkthrough_form_start');
  });

  // The shared smooth-scroll handler handles anchors. Move focus as well so
  // keyboard and screen-reader users land on the form heading.
  document.querySelectorAll('a[href="#hms-walkthrough"]').forEach((link) => {
    link.addEventListener('click', () => {
      document.getElementById('hms-walkthrough-title')?.focus({ preventScroll: true });
    });
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submitting) return;
    const fields = new FormData(form);
    const value = (key) => String(fields.get(key) || '').trim();
    const message = value('message');
    if (!value('name') || !value('email') || message.length < 10) {
      status.className = 'form-status error';
      status.textContent = 'Enter your name, email and at least 10 characters about the workflows you want to see.';
      return;
    }

    const website = value('website');
    const payload = {
      name: value('name'), company: value('company'), email: value('email'), service, website,
      message: 'Source: HMS demo walkthrough form.\n\n' + message
    };
    track('contact_form_submit_attempt');
    submitting = true;
    button.disabled = true;
    button.textContent = 'Sending…';
    status.className = 'form-status';
    status.textContent = '';
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 20000);
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify(payload),
        signal: controller.signal
      });
      const result = await response.json();
      if (!response.ok || result?.success !== true) throw new Error('Submission not confirmed');
      status.className = 'form-status success';
      status.textContent = 'Thanks, we received your request. We’ll email you to arrange a walkthrough.';
      if (!website) track('contact_form_submit_success');
      form.reset();
      started = false;
    } catch (error) {
      status.className = 'form-status error';
      status.textContent = error.name === 'AbortError'
        ? 'We couldn’t confirm your request. Your details are still here. Please try again or contact us directly.'
        : 'We couldn’t send your request. Your details are still here. Please try again or contact us directly.';
      track('contact_form_submit_error', { error_type: error.name === 'AbortError' ? 'timeout' : 'server_or_network' });
    } finally {
      clearTimeout(timer);
      submitting = false;
      button.disabled = false;
      button.textContent = 'Request walkthrough';
    }
  });
})();
