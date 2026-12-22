/* Block library for the visual editor. Markup reuses the classes the site already styles. */
window.cmsBlocks = function (layoutClass, base) {
  'use strict';
  const icon = (d) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">${d}</svg>`;
  const cta = (where) => `<a href="${base}/#contact" class="btn btn-primary" data-track="cta" data-cta-location="${where}">Talk to Our Team</a>`;
  const cta2 = (where) => `<a href="${base}/#ai-brief" class="btn btn-outline" data-track="cta" data-cta-location="${where}">Scope Your Project</a>`;
  // Pages without a wrapper need their own full-width band; the others already have margins.
  const band = (html) => (layoutClass ? html : `<section class="cms-section"><div class="container">${html}</div></section>`);
  const h2 = (t) => (layoutClass ? `<h2>${t}</h2>` : `<h2 class="section-title">${t}</h2>`);
  const p = (t) => `<p class="svc-body-text">${t}</p>`;
  const faqItem = (q, i) => `<div class="faq-item"><button type="button" class="faq-q" aria-expanded="false" id="faq-q-${i}" aria-controls="faq-a-${i}"><span>${q}</span></button><div class="faq-a" id="faq-a-${i}" role="region" aria-labelledby="faq-q-${i}"><div class="faq-a-inner"><p>Write the answer here.</p></div></div></div>`;
  const card = '<div class="svc-feature-card"><h3>Feature name</h3><p>One plain sentence about what it does for the customer.</p></div>';
  const step = (n) => `<div class="step"><div class="step-num">${n}</div><div class="step-label"><strong>Step name</strong>What happens in this step</div></div>`;
  const story = '<article class="cs-card"><p class="cs-meta">Product · Industry</p><h3>What changed for the client</h3><div class="cs-story"><p><strong>Problem</strong><span>What was slow or going wrong.</span></p><p><strong>Solution</strong><span>What you built.</span></p><p><strong>Result</strong><span>What is different now.</span></p></div></article>';
  const resource = `<article class="resource-card"><p class="res-cat">Topic</p><h3><a href="${base}/blog/">Article title</a></h3><p>Why someone should read it.</p></article>`;
  const why = (n) => `<div class="why-card"><div class="why-num" aria-hidden="true">0${n}</div><div><h3>Reason</h3><p>Back it up in one or two sentences.</p></div></div>`;
  const row = '<tr><td><strong>Factor</strong></td><td>Your option</td><td>The alternative</td></tr>';
  const img = `<img src="${base}/assets/img/og-image.jpg" alt="" loading="lazy" class="cms-img">`;

  return {
    sections: [
      ['hero', 'Hero', icon('<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M8 12h8M9.5 16h5"/>'),
        `<div class="svc-hero"><p class="page-label">Label</p><h1>Main heading</h1><p class="lead">Say in one or two sentences what this is and who it is for.</p><div class="hero-actions">${cta('page-hero')}${cta2('page-hero')}</div></div>`],
      ['text', 'Text', icon('<path d="M4 6h16M4 10h16M4 14h16M4 18h9"/>'), h2('Heading') + p('Write your text here.')],
      ['features', 'Feature cards', icon('<rect x="3" y="5" width="5" height="14" rx="1"/><rect x="9.5" y="5" width="5" height="14" rx="1"/><rect x="16" y="5" width="5" height="14" rx="1"/>'), h2('What it covers') + `<div class="svc-feature-grid">${card.repeat(3)}</div>`],
      ['checklist', 'Checklist', icon('<path d="M4 7l2 2 3-3M4 15l2 2 3-3M12 8h8M12 16h8"/>'), h2('What is included') + '<ul class="svc-includes"><li>First item</li><li>Second item</li><li>Third item</li></ul>'],
      ['image-text', 'Image and text', icon('<rect x="3" y="6" width="8" height="12" rx="1"/><path d="M14 8h7M14 12h7M14 16h5"/>'), `<div class="cms-cols cms-cols-mid"><div>${img}</div><div><h2>Heading</h2>${p('Write your text here.')}</div></div>`],
      ['faq', 'FAQ', icon('<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.4 2.3c-.6.3-.9.8-.9 1.7M12 16.5v.1"/>'), h2('Frequently asked questions') + `<div class="faq-list">${faqItem('First question?', 0)}${faqItem('Second question?', 1)}</div>`],
      ['table', 'Comparison table', icon('<rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 10h18M3 14.5h18M10 5v14"/>'), h2('How the options compare') + `<div class="dnd-comparison-table-wrapper"><table class="dnd-comparison-table"><thead><tr><th>Factor</th><th>Option A</th><th>Option B</th></tr></thead><tbody>${row.repeat(3)}</tbody></table></div>`],
      ['steps', 'Process steps', icon('<circle cx="5" cy="12" r="2.5"/><circle cx="12" cy="12" r="2.5"/><circle cx="19" cy="12" r="2.5"/>'), `<div class="how-we-work"><h2 class="hww-title">How it works</h2><div class="hww-steps">${step(1)}${step(2)}${step(3)}</div></div>`],
      ['stories', 'Case studies', icon('<path d="M4 5h16v14H4zM8 9h8M8 12h8M8 15h5"/>'), h2('Case studies') + `<div class="cms-cols">${story}${story}</div>`],
      ['why', 'Numbered reasons', icon('<path d="M5 6v5M4 18h3l-3-3.5A1.7 1.7 0 1 1 7 13M11 8h9M11 16h9"/>'), h2('Why us') + `<div class="why-grid">${why(1)}${why(2)}${why(3)}${why(4)}</div>`],
      ['resources', 'Resource cards', icon('<path d="M5 4h10l4 4v12H5zM9 12h6M9 16h6"/>'), h2('Read more') + `<div class="resources-grid">${resource.repeat(3)}</div>`],
      ['cta', 'Call to action', icon('<rect x="3" y="7" width="18" height="10" rx="5"/><path d="M8 12h8"/>'), `<div class="svc-cta-strip"><h2>Ready to talk it through?</h2><p>Tell us about your workflow and we will respond within 48 hours.</p><div class="cta-actions">${cta('page-final')}${cta2('page-final')}</div></div>`],
    ].map(([id, label, media, html]) => ({ id: 's-' + id, label, media, html: band(html) })),
    elements: [
      ['h2', 'Heading', icon('<path d="M6 5v14M18 5v14M6 12h12"/>'), '<h2>Heading</h2>'],
      ['p', 'Paragraph', icon('<path d="M4 7h16M4 12h16M4 17h10"/>'), '<p class="cms-text">Write your text here.</p>'],
      ['list', 'List', icon('<path d="M9 7h11M9 12h11M9 17h11M5 7v.1M5 12v.1M5 17v.1"/>'), '<ul class="cms-list"><li>First item</li><li>Second item</li></ul>'],
      ['image', 'Image', icon('<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M5 17l5-5 3 3 3-3 4 4"/>'), img],
      ['button', 'Button', icon('<rect x="3" y="8" width="18" height="8" rx="4"/>'), `<a href="${base}/#contact" class="btn btn-primary" data-track="cta" data-cta-location="page-body">Button text</a>`],
      ['buttons', 'Button pair', icon('<rect x="2" y="9" width="9" height="6" rx="3"/><rect x="13" y="9" width="9" height="6" rx="3"/>'), `<div class="cms-buttons">${cta('page-body')}${cta2('page-body')}</div>`],
      ['cols', 'Two columns', icon('<rect x="3" y="5" width="8" height="14" rx="1"/><rect x="13" y="5" width="8" height="14" rx="1"/>'), '<div class="cms-cols"><div><h3>Left</h3><p class="cms-text">Text</p></div><div><h3>Right</h3><p class="cms-text">Text</p></div></div>'],
      ['card', 'Card', icon('<rect x="5" y="4" width="14" height="16" rx="2"/><path d="M8 9h8M8 13h6"/>'), card],
      ['question', 'FAQ question', icon('<path d="M4 6h16v10H9l-4 4v-4H4z"/>'), faqItem('New question?', 90)],
      ['box', 'Highlight box', icon('<path d="M5 4v16M9 7h11v10H9z"/>'), '<div class="highlight-box"><p>Something worth pointing out.</p></div>'],
      ['line', 'Divider', icon('<path d="M3 12h18"/>'), '<hr class="cms-divider">'],
    ].map(([id, label, media, html]) => ({ id: 'e-' + id, label, media, html })),
  };
};
