/* Visual page editor. Data comes from #page-data; saving goes through admin/cms/api.php. */
(() => {
  'use strict';
  const page = JSON.parse(document.getElementById('page-data').textContent);
  const $ = (sel, root = document) => root.querySelector(sel);

  /** Build an element: el('button', {class:'b', onclick:fn}, 'Text', child) */
  const el = (tag, props = {}, ...kids) => {
    const node = document.createElement(tag);
    for (const [k, v] of Object.entries(props)) {
      if (v === false || v == null) continue;
      if (k.startsWith('on')) node.addEventListener(k.slice(2), v);
      else if (k in node && k !== 'list') node[k] = v;
      else node.setAttribute(k === 'className' ? 'class' : k, v === true ? '' : v);
    }
    node.append(...kids.flat().filter((x) => x != null));
    return node;
  };
  const svg = (d) => { const t = document.createElement('template'); t.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">${d}</svg>`; return t.content.firstChild; };
  let toastTimer;
  const toast = (text, bad = false) => {
    const t = $('#toast');
    t.textContent = text;
    t.className = bad ? 'bad' : '';
    t.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { t.hidden = true; }, bad ? 9000 : 4000);
  };

  const api = async (action, body) => {
    const form = body instanceof FormData;
    let res;
    try {
      res = await fetch(`cms/api.php?action=${action}`, {
        method: 'POST',
        headers: { 'X-CSRF-Token': page.csrf, ...(form ? {} : { 'Content-Type': 'application/json' }) },
        body: form ? body : JSON.stringify({ page: page.id, ...body }),
        signal: AbortSignal.timeout(form ? 120000 : 30000), // a stuck request must not block later saves
      });
    } catch (e) {
      throw new Error(e.name === 'TimeoutError' ? 'The server did not answer in time. Your changes are still on screen; try again.' : 'No connection to the server.');
    }
    const data = await res.json().catch(() => ({ error: `The server answered with an error (${res.status}).` }));
    if (!res.ok) throw new Error(data.error || 'Something went wrong.');
    return data;
  };

  /* ── GrapesJS ─────────────────────────────────────────────────────── */
  const editor = grapesjs.init({
    container: '#canvas',
    height: '100%',
    width: 'auto',
    telemetry: false,
    cssIcons: '',
    storageManager: false,
    noticeOnUnload: false,
    avoidInlineStyle: false, // keep style="" where the page has it
    forceClass: false,
    showOffsets: false,
    baseCss: 'html,body{min-height:100%}body{margin:0}',
    protectedCss: '',
    panels: { defaults: [] },
    styleManager: { sectors: [] },
    blockManager: { appendTo: '#blocks', blocks: [] },
    deviceManager: { devices: [{ id: 'desktop', name: 'Desktop', width: '' }, { id: 'tablet', name: 'Tablet', width: '768px' }, { id: 'mobile', name: 'Mobile', width: '375px' }] },
    canvas: { styles: page.css },
    richTextEditor: { actions: ['bold', 'italic', 'link'] },
    parser: { textTags: ['br', 'b', 'i', 'u', 'a', 'ul', 'ol', 'strong', 'em', 'span', 'small', 'code', 'mark', 's', 'sub', 'sup', 'abbr', 'time', 'kbd', 'cite', 'q'] },
  });
  // GrapesJS reads inline styles through the browser, which drops shorthands that use var(). Keep them as written.
  editor.Parser.parserCss.parseStyle = (text) => {
    const style = {};
    for (const decl of String(text).match(/(?:\([^)]*\)|"[^"]*"|'[^']*'|[^;])+/g) || []) {
      const at = decl.indexOf(':');
      if (at > 0) style[decl.slice(0, at).trim()] = decl.slice(at + 1).trim();
    }
    return style;
  };
  const comps = editor.Components;
  const attr = (c, name) => c.getAttributes()[name];
  const isEl = (node) => node.nodeType === 1;

  comps.addType('cms-zone', {
    isComponent: (n) => isEl(n) && n.hasAttribute('data-cms-zone') && { type: 'cms-zone' },
    model: { defaults: { draggable: false, removable: false, copyable: false, selectable: false, hoverable: false, highlightable: false, droppable: true } }, // a loose element dropped here gets a section of its own
  });
  comps.addType('cms-section', {
    isComponent: (n) => isEl(n) && n.hasAttribute('data-cms-section') && { type: 'cms-section' },
    model: { defaults: { name: 'Section', draggable: '[data-cms-zone]', droppable: true, cmsName: 'Section', texts: null } },
  });
  // Protected section: real markup is shown, but it is not made of editable components.
  comps.addType('cms-locked', {
    extend: 'cms-section',
    isComponent: () => false,
    model: { defaults: { name: 'Protected section', droppable: false, removable: false, copyable: false, preview: '', fields: [] } },
    view: {
      init() { this.listenTo(this.model, 'change:preview', this.draw); },
      onRender() { this.draw(); },
      draw() { this.el.classList.add('cms-locked'); this.el.innerHTML = this.model.get('preview'); },
    },
  });
  // Live content (portfolio cards, contact details…): a placeholder that shows the current output.
  const liveType = (type, attribute, content) => comps.addType(type, {
    isComponent: (n) => isEl(n) && n.hasAttribute(attribute) && { type, components: [] },
    model: {
      defaults: { droppable: false, editable: false, selectable: false, hoverable: false, highlightable: false, layerable: false, copyable: false, draggable: false },
      toHTML() { const t = this.get('tagName'); return `<${t} ${attribute}="${attr(this, attribute)}"></${t}>`; },
    },
    view: { onRender() { this.el.contentEditable = 'false'; content(this.el, attr(this.model, attribute)); } },
  });
  const tokens = {};
  liveType('cms-block', 'data-cms-block', (node, name) => { node.innerHTML = page.blocks[name]?.html || ''; });
  liveType('cms-token', 'data-cms-token', (node, name) => { node.textContent = tokens[name] || name; });

  /* ── Sections ─────────────────────────────────────────────────────── */
  const knownIds = new Set(); // ids written by a person, as opposed to ones GrapesJS assigns
  const collectIds = (html) => { for (const m of html.matchAll(/\sid="([^"]*)"/g)) knownIds.add(m[1]); };
  const serialize = (section) => section.getInnerHTML().replace(/\sid="(i[a-z0-9]+(?:-\d+)*)"/g, (m, id) => (knownIds.has(id) ? m : ''));

  const wrapper = () => editor.getWrapper();
  const zones = () => wrapper().components().filter((c) => c.is('cms-zone'));
  const isSection = (c) => !!c && (c.is('cms-section') || c.is('cms-locked'));
  const isLocked = (c) => c.is('cms-locked');
  const sections = () => zones().flatMap((z) => z.components().filter(isSection));
  const sectionOf = (c) => { while (c && !isSection(c)) c = c.parent(); return c; };
  const sectionDef = (s) => ({
    type: s.type === 'locked' ? 'cms-locked' : 'cms-section',
    tagName: 'div',
    classes: page.layoutClass ? [page.layoutClass] : [],
    attributes: { 'data-cms-section': String(s.id || 'new'), ...(s.hidden ? { 'data-cms-hidden': '1' } : {}) },
    cmsName: s.name,
    ...(s.type === 'locked' ? { preview: s.html, fields: s.texts, texts: {} } : { components: s.html }),
  });

  const load = () => {
    const t = document.createElement('template');
    for (const s of page.sections) {
      collectIds(s.html);
      t.innerHTML = s.html;
      t.content.querySelectorAll('[data-cms-token]').forEach((n) => { tokens[n.dataset.cmsToken] = n.textContent; });
    }
    const zone = (name, cls) => ({ type: 'cms-zone', tagName: 'div', classes: cls ? [cls] : [], attributes: { 'data-cms-zone': name }, components: page.sections.filter((s) => s.zone === name).map(sectionDef) });
    const defs = [zone('in', page.layoutClass)];
    if (page.sections.some((s) => s.zone === 'out')) defs.push(zone('out', ''));
    wrapper().set({ droppable: false, selectable: false, hoverable: false, highlightable: false, draggable: false });
    wrapper().components(defs);
    zones().filter((z) => attr(z, 'data-cms-zone') === 'out').forEach((z) => z.components().forEach((s) => s.setClass([])));
  };

  // Lists and tables only take their own kind of child, or the HTML would be invalid.
  const CHILDREN = { ul: ['li'], ol: ['li'], tr: ['td', 'th'], tbody: ['tr'], thead: ['tr'], table: [], picture: [], svg: [], a: ['span', 'img', 'svg', 'strong', 'em', 'div', 'p', 'h2', 'h3', 'h4'] };
  const limitDrops = (root) => root.onAll((c) => {
    const allowed = CHILDREN[String(c.get('tagName')).toLowerCase()];
    if (allowed) c.set('droppable', (child) => allowed.includes(String(child.get('tagName')).toLowerCase()), { silent: true });
  });

  /* ── Saving ───────────────────────────────────────────────────────── */
  let baseline = new Map(); // server id → html last saved
  let ready = false;
  let dirty = false;
  let saving = null;
  let publishing = false;
  let timer;
  let fieldEdits = {}; // seo, title, page_css, schema_json, listing: only what changed

  const setState = (text, bad = false) => { const s = $('#state'); s.textContent = text; s.classList.toggle('bad', bad); };
  const badge = () => {
    const b = $('#badge');
    const changed = page.isLive && (dirty || page.version !== page.publishedVersion);
    b.className = 'badge' + (page.isLive ? (changed ? ' changed' : ' live') : '');
    b.textContent = page.isLive ? (changed ? 'Live, with unpublished changes' : 'Live') : page.isLegacy ? 'Draft; site shows the original page' : 'Draft';
    const p = $('#publish');
    p.disabled = publishing || (page.isLive && !changed);
    p.textContent = publishing ? 'Publishing…' : page.isLive && !changed ? 'Published' : 'Publish';
    p.title = page.isLive && !changed && !publishing ? 'The live page already has every change' : '';
  };
  const touch = () => {
    if (!ready) return;
    dirty = true;
    setState('Unsaved changes');
    badge();
    clearTimeout(timer);
    timer = setTimeout(() => save().catch(() => {}), 2500);
  };

  const save = async () => {
    clearTimeout(timer);
    if (saving) await saving.catch(() => {});
    if (!dirty) return;
    const editing = editor.getEditing?.();
    if (editing) editing.view?.disableEditing ? await editing.view.disableEditing() : editor.RichTextEditor.disable();
    const list = sections();
    const seen = new Set();
    const sent = list.map((c) => {
      let id = Number(attr(c, 'data-cms-section')) || 0;
      if (seen.has(id) || !baseline.has(id)) id = 0; // new, pasted, or restored by undo after it was deleted
      seen.add(id);
      const item = { id, name: c.get('cmsName'), zone: attr(c.parent(), 'data-cms-zone'), is_hidden: attr(c, 'data-cms-hidden') ? 1 : 0 };
      if (isLocked(c)) item.texts = c.get('texts');
      else { const html = serialize(c); if (!id || baseline.get(id) !== html) item.html = html; c.__sentHtml = html; }
      return item;
    });
    const edits = fieldEdits;
    fieldEdits = {};
    dirty = false;
    setState('Saving…');
    saving = api('save', { version: page.version, sections: sent, ...edits });
    try {
      const res = await saving;
      page.version = res.version;
      baseline = new Map();
      ready = false; // the id updates below are not edits
      editor.UndoManager.skip(() => list.forEach((c, i) => {
        baseline.set(res.ids[i], isLocked(c) ? null : c.__sentHtml);
        if (attr(c, 'data-cms-section') !== String(res.ids[i])) c.addAttributes({ 'data-cms-section': String(res.ids[i]) });
      }));
      ready = true;
      page.checks = res.checks;
      drawChecks();
      if (!dirty) setState('Saved');
      if (res.removed.length) toast('Removed for safety: ' + res.removed.slice(0, 3).join('; '), true);
    } catch (e) {
      ready = true;
      dirty = true;
      for (const [k, v] of Object.entries(edits)) fieldEdits[k] = typeof v === 'object' && v ? { ...v, ...fieldEdits[k] } : fieldEdits[k] ?? v;
      setState('Not saved', true);
      toast(e.message, true);
      throw e;
    } finally {
      saving = null;
      badge();
    }
  };

  /* ── Dialogs ──────────────────────────────────────────────────────── */
  const dialog = $('#dialog');
  const openDialog = (title, body, actions = []) => {
    dialog.replaceChildren(
      el('header', {}, el('h2', {}, title), el('button', { class: 'b small', onclick: () => dialog.close() }, 'Close')),
      el('div', { class: 'body' }, body),
      ...(actions.length ? [el('footer', {}, actions)] : []),
    );
    dialog.showModal();
  };
  const ask = (title, label, value, action, note) => new Promise((resolve) => {
    let answer = null;
    const input = el('input', { value, required: true, maxLength: 180 });
    const form = el('form', { method: 'dialog', onsubmit: () => { answer = input.value.trim(); } },
      note ? el('p', { class: 'hint' }, note) : null, el('label', { class: 'f' }, el('span', {}, label), input), el('button', { class: 'b primary' }, action));
    openDialog(title, form);
    input.select();
    dialog.addEventListener('close', () => resolve(answer), { once: true });
  });
  const confirmBox = (title, text, action) => new Promise((resolve) => {
    let yes = false;
    openDialog(title, el('p', {}, text), [el('button', { class: 'b', onclick: () => dialog.close() }, 'Cancel'), el('button', { class: 'b primary', onclick: () => { yes = true; dialog.close(); } }, action)]);
    dialog.addEventListener('close', () => resolve(yes), { once: true });
  });

  const pickImage = async (onPick) => {
    const grid = el('div', { class: 'media' });
    const file = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp' });
    const choose = (m) => { dialog.close(); onPick(m); };
    file.addEventListener('change', async () => {
      if (!file.files[0]) return;
      const form = new FormData();
      form.append('file', file.files[0]);
      try { choose((await api('upload', form)).item); } catch (e) { toast(e.message, true); }
    });
    openDialog('Choose an image', [el('label', { class: 'f' }, el('span', {}, 'Upload a new image (JPG, PNG or WebP)'), file), grid]);
    try {
      const { media } = await api('media', {});
      if (!media.length) grid.append(el('p', { class: 'hint' }, 'No uploads yet.'));
      grid.append(...media.map((m) => el('button', { type: 'button', onclick: () => choose(m) }, el('img', { src: page.base + m.path, alt: '', loading: 'lazy' }), m.alt || m.path.split('/').pop())));
    } catch (e) { toast(e.message, true); }
  };

  const formatHtml = (html) => html.replace(/></g, '>\n<');
  const editHtml = (section) => {
    const area = el('textarea', { class: 'code', value: formatHtml(serialize(section)), spellcheck: false, style: 'min-height:52vh' });
    openDialog('Section HTML', el('label', { class: 'f' }, el('span', {}, 'Scripts, forms and event handlers are removed when saved'), area), [
      el('button', { class: 'b', onclick: () => dialog.close() }, 'Cancel'),
      el('button', { class: 'b primary', onclick: () => { collectIds(area.value); section.components(area.value); dialog.close(); editor.select(section); } }, 'Apply'),
    ]);
  };

  /* ── Section list ─────────────────────────────────────────────────── */
  const rename = async (c) => { const n = await ask('Rename section', 'Name (only shown here)', c.get('cmsName'), 'Rename'); if (n) { c.set('cmsName', n); touch(); draw(); } };
  const toggleHidden = (c) => { attr(c, 'data-cms-hidden') ? c.removeAttributes('data-cms-hidden') : c.addAttributes({ 'data-cms-hidden': '1' }); draw(); };
  const duplicate = (c) => {
    const copy = c.parent().append(sectionDef({ name: c.get('cmsName') + ' (copy)', type: 'html', html: serialize(c) }), { at: c.index() + 1 })[0];
    if (!page.layoutClass || attr(c.parent(), 'data-cms-zone') === 'out') copy.setClass([]);
    editor.select(copy);
    editor.Canvas.scrollTo(copy);
  };
  const shift = (c, by) => {
    const all = sections();
    const other = all[all.indexOf(c) + by];
    if (!other) return;
    if (other.parent() === c.parent()) c.move(c.parent(), { at: other.index() + (by > 0 ? 1 : 0) });
    else c.move(other.parent(), { at: by > 0 ? 0 : other.parent().components().length });
    editor.select(c);
    editor.Canvas.scrollTo(c);
  };

  let dragged = null;
  const drawSections = () => {
    const box = $('#tab-sections');
    const selected = sectionOf(editor.getSelected());
    const iconBtn = (label, d, fn) => el('button', { class: 'ic', title: label, 'aria-label': label, onclick: fn }, svg(d));
    const kids = [el('p', { class: 'hint' }, 'Drag to reorder. Double-click text on the page to edit it.')];
    zones().forEach((z) => {
      if (attr(z, 'data-cms-zone') === 'out') kids.push(el('p', { class: 'zone-label' }, 'Full width, below the page body'));
      z.components().filter(isSection).forEach((c) => {
        const locked = isLocked(c);
        const hidden = !!attr(c, 'data-cms-hidden');
        const row = el('div', { class: `sec${c === selected ? ' sel' : ''}${hidden ? ' off' : ''}`, draggable: true },
          el('span', { class: 'grip', 'aria-hidden': 'true' }, '⠿'),
          el('button', { class: 'nm', title: c.get('cmsName') + (locked ? ' (protected: text only)' : ''), onclick: () => { editor.select(c); editor.Canvas.scrollTo(c, { behavior: 'smooth' }); showTab('edit'); }, ondblclick: () => rename(c),
            onkeydown: (e) => { if (e.altKey && (e.key === 'ArrowUp' || e.key === 'ArrowDown')) { e.preventDefault(); shift(c, e.key === 'ArrowUp' ? -1 : 1); } } }, (locked ? '🔒 ' : '') + c.get('cmsName')),
          iconBtn('Move up', '<path d="M12 19V5M6 11l6-6 6 6"/>', () => shift(c, -1)),
          iconBtn('Move down', '<path d="M12 5v14M6 13l6 6 6-6"/>', () => shift(c, 1)),
          iconBtn(hidden ? 'Show on the site' : 'Hide on the site', hidden ? '<path d="M3 3l18 18M10 6a9 9 0 0 1 11 6 12 12 0 0 1-3 4M6 8a12 12 0 0 0-3 4 9 9 0 0 0 12 5"/>' : '<path d="M3 12s3-6 9-6 9 6 9 6-3 6-9 6-9-6-9-6z"/><circle cx="12" cy="12" r="2.5"/>', () => toggleHidden(c)),
          locked ? null : iconBtn('Delete', '<path d="M5 7h14M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>', () => { c.remove(); toast('Section deleted. Undo brings it back.'); }));
        row.addEventListener('dragstart', (e) => { dragged = c; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', ''); });
        row.addEventListener('dragover', (e) => { if (dragged && dragged !== c) { e.preventDefault(); row.classList.add('over'); } });
        row.addEventListener('dragleave', () => row.classList.remove('over'));
        row.addEventListener('drop', (e) => { e.preventDefault(); if (dragged && dragged !== c) { dragged.move(z, { at: c.index() }); editor.select(dragged); } dragged = null; });
        row.addEventListener('dragend', () => { dragged = null; draw(); });
        kids.push(row);
      });
    });
    box.replaceChildren(...kids);
  };

  /* ── Edit panel ───────────────────────────────────────────────────── */
  const field = (label, input, note) => el('label', { class: 'f' }, el('span', {}, label, note ? el('em', {}, note) : null), input);
  const select = (options, value, onchange) => el('select', { onchange: (e) => onchange(e.target.value) }, options.map(([v, t]) => el('option', { value: v, selected: v === value }, t)));
  const STYLES = [
    ['Alignment', ['cms-left:Left', 'cms-center:Centre', 'cms-right:Right']],
    ['Text size', ['cms-size-s:Small', 'cms-size-m:Medium', 'cms-size-l:Large', 'cms-size-xl:Extra large']],
    ['Text colour', ['cms-text-default:Black', 'cms-text-muted:Grey', 'cms-text-accent:Brand red', 'cms-text-white:White']],
    ['Background', ['cms-bg-white:White', 'cms-bg-soft:Light grey', 'cms-bg-tint:Light red', 'cms-bg-accent:Brand red', 'cms-bg-dark:Black']],
    ['Space above', ['cms-mt-0:None', 'cms-mt-s:Small', 'cms-mt-m:Medium', 'cms-mt-l:Large']],
    ['Space below', ['cms-mb-0:None', 'cms-mb-s:Small', 'cms-mb-m:Medium', 'cms-mb-l:Large']],
    ['Inner space', ['cms-pad-s:Small', 'cms-pad-m:Medium', 'cms-pad-l:Large']],
    ['Width', ['cms-w-narrow:Narrow', 'cms-w-full:Full']],
    ['Columns', ['cms-cols-1:1', 'cms-cols-2:2', 'cms-cols-3:3', 'cms-cols-4:4']],
    ['Show on', ['cms-hide-mobile:Not on phones', 'cms-hide-desktop:Phones only']],
  ];
  const styleFields = (c) => {
    const classes = c.getClasses();
    return el('div', { class: 'two' }, STYLES.filter(([label]) => label !== 'Columns' || c.components().length > 1).map(([label, opts]) => {
      const pairs = opts.map((o) => o.split(':'));
      const current = pairs.find(([v]) => classes.includes(v))?.[0] || '';
      return field(label, select([['', 'Default'], ...pairs], current, (v) => { pairs.forEach(([n]) => c.removeClass(n)); if (v) c.addClass(v); }));
    }));
  };
  const toSite = (url) => (page.base && url.startsWith(page.base + '/') ? url.slice(page.base.length) : url);
  const fromSite = (url) => (url.startsWith('/') && !url.startsWith('//') ? page.base + url : url);

  const tagName = (c) => String(c.get('tagName') || '').toLowerCase();
  const describe = (c) => ({ a: 'Link', img: 'Image', p: 'Paragraph', ul: 'List', ol: 'Numbered list', li: 'List item', button: 'Button', section: 'Section area', table: 'Table', td: 'Table cell', th: 'Table heading', tr: 'Table row', svg: 'Icon', article: 'Card', span: 'Text' }[tagName(c)] || (/^h[1-6]$/.test(tagName(c)) ? 'Heading' : 'Box'));

  const elementPanel = (c) => {
    const tag = tagName(c);
    const out = [el('h2', {}, describe(c))];
    const parent = c.parent();
    out.push(el('div', { class: 'row' },
      el('button', { class: 'b small', onclick: () => editor.select(parent) }, 'Select parent'),
      c.get('copyable') !== false ? el('button', { class: 'b small', onclick: () => { const copy = parent.append(c.clone(), { at: c.index() + 1 })[0]; editor.select(copy); } }, 'Duplicate') : null,
      c.index() > 0 ? el('button', { class: 'b small', onclick: () => { c.move(parent, { at: c.index() - 1 }); editor.select(c); } }, 'Move back') : null,
      c.index() < parent.components().length - 1 ? el('button', { class: 'b small', onclick: () => { c.move(parent, { at: c.index() + 2 }); editor.select(c); } }, 'Move forward') : null,
      el('button', { class: 'b small danger', onclick: () => c.remove() }, 'Delete')));
    if (/^(h[1-4]|p)$/.test(tag)) out.push(field('Text type', select([['h1', 'Main heading (H1)'], ['h2', 'Heading (H2)'], ['h3', 'Subheading (H3)'], ['h4', 'Small heading (H4)'], ['p', 'Paragraph']], tag, (v) => { c.set('tagName', v); editor.select(c); })));
    const link = tag === 'a' ? c : c.closest('a');
    if (link) {
      out.push(field('Link to', el('input', { value: toSite(attr(link, 'href') || ''), list: 'links', onchange: (e) => link.addAttributes({ href: fromSite(e.target.value.trim()) }) })));
      out.push(el('label', { class: 'check' }, el('input', { type: 'checkbox', checked: attr(link, 'target') === '_blank', onchange: (e) => (e.target.checked ? link.addAttributes({ target: '_blank', rel: 'noopener' }) : link.removeAttributes(['target', 'rel'])) }), 'Open in a new tab'));
      if (link.getClasses().includes('btn')) out.push(field('Button look', select([['btn-primary', 'Solid'], ['btn-outline', 'Outline']], link.getClasses().includes('btn-outline') ? 'btn-outline' : 'btn-primary', (v) => { link.removeClass('btn-primary'); link.removeClass('btn-outline'); link.addClass(v); })));
    }
    if (tag === 'img') {
      out.push(el('div', { class: 'row' }, el('button', { class: 'b', onclick: () => replaceImage(c) }, 'Replace image')));
      out.push(field('Alt text', el('textarea', { value: attr(c, 'alt') || '', onchange: (e) => c.addAttributes({ alt: e.target.value.trim() }) }), 'for search and screen readers'));
    }
    // Words drawn inside an SVG cannot be typed into on the page, so they are listed here.
    const drawing = tag === 'svg' ? c : c.closest('svg');
    const words = [];
    drawing?.onAll((x) => { if (x.is('textnode') && x.get('content').trim()) words.push(x); });
    if (words.length) out.push(el('h3', {}, 'Words in this drawing'), ...words.map((x) => field('Label', el('input', { value: x.get('content').trim(), onchange: (e) => { x.set('content', e.target.value); touch(); } }))));
    out.push(el('h3', {}, 'Style'), styleFields(c));
    out.push(field('Anchor name', el('input', { value: knownIds.has(attr(c, 'id')) ? attr(c, 'id') : '', placeholder: 'e.g. pricing', onchange: (e) => { const id = e.target.value.trim().replace(/[^\w-]+/g, '-'); e.target.value = id; if (id) { knownIds.add(id); c.addAttributes({ id }); } else c.removeAttributes('id'); } }), 'link to it with #name'));
    return out;
  };

  const replaceImage = (c) => pickImage((m) => {
    c.addAttributes({ src: page.base + m.path, width: String(m.width), height: String(m.height), ...(m.alt ? { alt: m.alt } : {}) });
    c.removeAttributes(['srcset', 'sizes']);
    const box = c.parent();
    if (tagName(box) === 'picture') box.components().filter((x) => tagName(x) === 'source').forEach((x) => x.remove()); // they would override the new file
    editor.select(c);
  });

  let lockedTimer;
  const lockedPanel = (c) => {
    const texts = c.get('texts');
    const live = () => {
      clearTimeout(lockedTimer);
      lockedTimer = setTimeout(async () => {
        try { c.set('preview', (await api('locked_preview', { section: Number(attr(c, 'data-cms-section')), texts: c.get('texts') })).html); } catch { /* the preview catches up on the next edit */ }
      }, 500);
    };
    return [
      el('h2', {}, c.get('cmsName')),
      el('p', { class: 'hint' }, 'This section runs a form or live list, so its layout is protected. You can change the wording, hide it or move it.'),
      ...c.get('fields').map((f) => {
        const now = texts[f.key] ?? f.value;
        return field(f.label, el(now.length > 60 ? 'textarea' : 'input', { value: now, oninput: (e) => { c.set('texts', { ...c.get('texts'), [f.key]: e.target.value }); touch(); live(); } }));
      }),
    ];
  };

  const MANAGE = { 'home-portfolio-grid': 'portfolios.php', 'portfolio-tiles': 'portfolios.php', 'blog-list': 'blogs.php' };
  const sectionPanel = (c) => {
    const live = c.find('[data-cms-block]').map((b) => attr(b, 'data-cms-block'));
    return [
      el('h2', {}, c.get('cmsName')),
      el('p', { class: 'hint' }, 'Click an element on the page to change it, or double-click text to type.'),
      el('div', { class: 'row' },
        el('button', { class: 'b small', onclick: () => rename(c) }, 'Rename'),
        el('button', { class: 'b small', onclick: () => duplicate(c) }, 'Duplicate'),
        el('button', { class: 'b small', onclick: () => toggleHidden(c) }, attr(c, 'data-cms-hidden') ? 'Show' : 'Hide'),
        el('button', { class: 'b small', onclick: () => editHtml(c) }, 'Edit HTML'),
        el('button', { class: 'b small', onclick: async () => {
          const label = await ask('Save as reusable block', 'Block name', c.get('cmsName'), 'Save', 'It appears under Add on every page. Each use is a separate copy.');
          if (!label) return;
          try { const html = serialize(c); const { key } = await api('saved_block', { label, html }); addSaved({ key, label, html }); toast('Saved. Find it under Add.'); } catch (e) { toast(e.message, true); }
        } }, 'Save as block'),
        el('button', { class: 'b small danger', onclick: () => c.remove() }, 'Delete')),
      ...live.map((name) => el('p', { class: 'hint' }, `Live content: ${page.blocks[name]?.label || name}. `, MANAGE[name] ? el('a', { href: MANAGE[name] }, 'Manage it') : null)),
    ];
  };

  const drawEdit = () => {
    const box = $('#tab-edit');
    const c = editor.getSelected();
    if (box.contains(document.activeElement) && box.__for === c) return; // do not redraw under the cursor
    box.__for = c;
    box.replaceChildren(...(!c ? [el('p', { class: 'hint' }, 'Select something on the page, or pick a section on the left.')]
      : isSection(c) ? (isLocked(c) ? lockedPanel(c) : sectionPanel(c)) : elementPanel(c)).filter(Boolean));
  };

  /* ── SEO, page and history panels ─────────────────────────────────── */
  const setSeo = (key, value) => { page.seo[key] = value; fieldEdits.seo = { ...fieldEdits.seo, [key]: value }; touch(); drawSerp(); };
  const counter = (key, label, min, max, tag = 'input') => {
    const note = el('em');
    const count = () => { const n = page.seo[key].length; note.textContent = `${n} / ${max}`; note.className = n > max || n < min ? 'bad' : ''; };
    const input = el(tag, { value: page.seo[key], oninput: (e) => { setSeo(key, e.target.value); count(); } });
    count();
    return el('label', { class: 'f' }, el('span', {}, label, note), input);
  };
  const plain = (key, label, props = {}, note) => field(label, el('input', { value: page.seo[key], oninput: (e) => setSeo(key, e.target.value), ...props }), note);
  const serp = el('div', { class: 'serp' });
  const checks = el('ul', { class: 'checks' });
  const cut = (t, n) => (t.length > n ? t.slice(0, n - 1).trimEnd() + '…' : t);
  function drawSerp() {
    serp.replaceChildren(
      el('div', { class: 'u' }, page.seo.canonical || page.siteUrl + page.path),
      el('div', { class: 't' }, cut(page.seo.meta_title || page.title, 60)),
      el('div', { class: 'd' }, cut(page.seo.meta_description || 'No description set.', 158)));
  }
  function drawChecks() {
    checks.replaceChildren(...(page.checks.length ? page.checks.map((c) => el('li', { class: c.level }, c.text)) : [el('li', { class: 'ok' }, 'No problems found.')]));
  }
  const drawSeo = () => {
    drawSerp();
    drawChecks();
    const ogImage = el('input', { value: page.seo.og_image, placeholder: 'Default site image', oninput: (e) => setSeo('og_image', e.target.value) });
    $('#tab-seo').replaceChildren(
      el('h2', {}, 'Search result preview'), serp,
      counter('meta_title', 'SEO title', 25, 60), counter('meta_description', 'Meta description', 70, 155, 'textarea'),
      plain('keywords', 'Keywords', {}, 'Google ignores these'),
      field('Search engines', select([['index, follow', 'Show this page'], ['noindex, follow', 'Hide it, follow links'], ['noindex, nofollow', 'Hide it, ignore links'], ...(page.seo.robots === 'noindex' ? [['noindex', 'Hide it']] : [])], page.seo.robots, (v) => setSeo('robots', v))),
      plain('canonical', 'Canonical URL', { placeholder: page.siteUrl + page.path }, 'leave empty for this page'),
      el('h3', {}, 'Checks'), el('p', { class: 'hint' }, 'Updated each time the draft saves.'), checks,
      el('h3', {}, 'When shared on social media'),
      plain('og_title', 'Title', { placeholder: 'Same as the SEO title' }), plain('og_description', 'Description', { placeholder: 'Same as the meta description' }),
      field('Image', ogImage, '1200 × 630'),
      el('button', { class: 'b small', onclick: () => pickImage((m) => { ogImage.value = m.path; setSeo('og_image', m.path); }) }, 'Choose image'));
  };

  const applyPageCss = () => {
    const doc = editor.Canvas.getDocument();
    if (!doc) return;
    let s = doc.getElementById('cms-page-css');
    if (!s) { s = doc.createElement('style'); s.id = 'cms-page-css'; doc.head.append(s); }
    s.textContent = page.pageCss;
  };
  const drawPage = () => {
    const kids = [
      el('h2', {}, 'Page'),
      field('Name in admin', el('input', { value: page.title, oninput: (e) => { page.title = fieldEdits.title = e.target.value; $('#title').textContent = page.title; touch(); } })),
      field('Address', el('input', { value: page.path, readOnly: true })),
      page.isSystem ? el('p', { class: 'hint' }, 'The address of this page is fixed.') : el('div', { class: 'row' }, el('button', { class: 'b small', onclick: changePath }, 'Change address')),
    ];
    if (page.listing) {
      const list = (key, label, type = 'text') => field(label, el(type === 'area' ? 'textarea' : 'input', { ...(type === 'area' ? {} : { type }), value: page.listing[key] || '', oninput: (e) => { page.listing[key] = e.target.value; fieldEdits.listing = { ...fieldEdits.listing, [key]: e.target.value }; touch(); } }));
      kids.push(el('h3', {}, 'Blog list card'), list('title', 'Title'), list('category', 'Category'), list('excerpt', 'Summary', 'area'),
        el('div', { class: 'two' }, list('created_at', 'Published', 'date'), list('updated_at', 'Updated', 'date')), list('read_time', 'Minutes to read', 'number'));
    }
    kids.push(el('h3', {}, 'Advanced'),
      field('CSS for this page', el('textarea', { class: 'code', spellcheck: false, value: page.pageCss, oninput: (e) => { page.pageCss = fieldEdits.page_css = e.target.value; applyPageCss(); touch(); } })),
      field('Structured data (JSON-LD)', el('textarea', { class: 'code', spellcheck: false, value: page.schema, onchange: (e) => {
        try { const v = JSON.parse(e.target.value || '[]'); if (!Array.isArray(v)) throw 0; } catch { toast('Structured data is not a valid JSON list, so it was not saved.', true); return; }
        page.schema = fieldEdits.schema_json = e.target.value; touch();
      } })),
      el('p', { class: 'hint' }, 'FAQ data is added from the questions on the page. {{title}}, {{description}} and {{canonical}} fill in from the SEO tab.'));
    if (page.isLive) kids.push(el('h3', {}, 'Take offline'),
      el('p', { class: 'hint' }, page.isLegacy ? 'Visitors get the original page from before the CMS. Your draft stays here.' : 'Visitors get "not found". Your draft stays here.'),
      el('button', { class: 'b danger', onclick: unpublish }, page.isLegacy ? 'Go back to the original page' : 'Unpublish'));
    $('#tab-page').replaceChildren(...kids);
  };
  const changePath = async () => {
    const path = await ask('Change address', 'New address', page.path, 'Change', page.isLive ? 'This takes effect at once. The old address redirects to the new one.' : 'Use lowercase words separated by hyphens.');
    if (!path || path === page.path) return;
    try { await save(); const r = await api('path', { path }); page.path = r.path; page.version = r.version; badge(); drawPage(); drawSerp(); toast('Address changed to ' + r.path); } catch (e) { toast(e.message, true); }
  };
  const unpublish = async () => {
    if (!await confirmBox('Take this version offline?', page.isLegacy ? 'The original page is shown to visitors straight away.' : 'Visitors will see a "not found" page straight away.', 'Take offline')) return;
    try { await api('unpublish', {}); page.isLive = false; badge(); drawPage(); toast('This version is offline.'); } catch (e) { toast(e.message, true); }
  };
  const drawHistory = async () => {
    const box = $('#tab-history');
    box.replaceChildren(el('p', { class: 'hint' }, 'Loading…'));
    try {
      const { revisions } = await api('revisions', {});
      box.replaceChildren(el('h2', {}, 'Published versions'), el('p', { class: 'hint' }, 'Restoring copies a version into your draft. The site changes only when you publish.'),
        ...(revisions.length ? revisions.map((r) => el('div', { class: 'rev' }, el('div', {}, r.created_at.slice(0, 16), el('small', {}, r.author + (Number(r.live) ? ' · live now' : ''))),
          el('button', { class: 'b small', onclick: async () => {
            if (!await confirmBox('Restore this version?', 'Your current draft is replaced by the version from ' + r.created_at.slice(0, 16) + '.', 'Restore')) return;
            try { clearTimeout(timer); await api('restore', { revision: r.id }); dirty = false; location.reload(); } catch (e) { toast(e.message, true); }
          } }, 'Restore'))) : [el('p', { class: 'hint' }, 'Nothing published yet.')]));
    } catch (e) { box.replaceChildren(el('p', { class: 'hint' }, e.message)); }
  };

  /* ── Wiring ───────────────────────────────────────────────────────── */
  function showTab(name) {
    const btn = $(`[data-tab="${name}"]`);
    btn.parentNode.querySelectorAll('button').forEach((b) => { const on = b === btn; b.setAttribute('aria-selected', on); $('#tab-' + b.dataset.tab).hidden = !on; });
    if (name === 'history') drawHistory();
  }
  let drawQueued = false;
  const draw = () => {
    if (drawQueued) return;
    drawQueued = true;
    requestAnimationFrame(() => {
      drawQueued = false;
      drawSections();
      drawEdit();
      const um = editor.UndoManager;
      $('#undo').disabled = !um.hasUndo();
      $('#redo').disabled = !um.hasRedo();
    });
  };

  const library = window.cmsBlocks(page.layoutClass, page.base);
  const insertSection = (def) => {
    const after = sectionOf(editor.getSelected());
    const zone = after ? after.parent() : zones()[0];
    const added = zone.append(def, after ? { at: after.index() + 1 } : {})[0];
    editor.select(added);
    editor.Canvas.scrollTo(added, { behavior: 'smooth' });
  };
  const addBlock = (b, category, asSection) => {
    collectIds(b.html);
    const def = asSection ? sectionDef({ name: b.label, type: 'html', html: b.html }) : b.html;
    editor.Blocks.add(b.id, { label: b.label, media: b.media, category: { id: category, label: category, open: true }, content: def, select: true, onClick: () => {
      if (asSection) return insertSection(def);
      const sel = editor.getSelected();
      if (!sel || isLocked(sectionOf(sel))) return toast('Select a place on the page first, or drag the block there.', true);
      const added = isSection(sel) ? sel.append(def)[0] : sel.parent().append(def, { at: sel.index() + 1 })[0];
      editor.select(added);
    } });
  };
  const addSaved = (s) => addBlock({ id: s.key, label: s.label, html: s.html, media: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M6 4h12v16l-6-4-6 4z"/></svg>' }, 'Your saved blocks', true);
  library.sections.forEach((b) => addBlock(b, 'Sections', true));
  library.elements.forEach((b) => addBlock(b, 'Elements', false));
  page.saved.forEach(addSaved);

  document.querySelectorAll('.tabs button').forEach((b) => b.addEventListener('click', () => showTab(b.dataset.tab)));
  $('#title').textContent = page.title;
  $('#links').append(...page.links.map((l) => el('option', { value: l })));
  $('#undo').onclick = () => editor.UndoManager.undo();
  $('#redo').onclick = () => editor.UndoManager.redo();
  // The canvas is narrower than a real desktop window, so lay the page out at 1280px and scale it down to fit.
  const WIDTHS = { desktop: 1280, tablet: 768, mobile: 375 };
  const setDevice = (name) => {
    const { clientWidth: w, clientHeight: h } = $('#canvas');
    const width = name === 'desktop' ? Math.max(WIDTHS.desktop, w) : WIDTHS[name];
    const zoom = Math.min(1, w / width);
    editor.Devices.get(name).set({ width: width + 'px', height: Math.floor(h / zoom) + 'px' });
    if (editor.Devices.getSelected()?.id === name) editor.Devices.select(''); // reselect, so a new size is applied
    editor.Devices.select(name);
    editor.Canvas.fitViewport({ gap: 0, zoom: () => zoom * 100 });
    document.querySelectorAll('#devices button').forEach((x) => x.classList.toggle('on', x.dataset.device === name));
  };
  document.querySelectorAll('#devices button').forEach((b) => { b.onclick = () => setDevice(b.dataset.device); });
  window.addEventListener('resize', () => setDevice($('#devices .on').dataset.device));
  $('#save').onclick = () => save().then(() => toast('Draft saved. The live page has not changed.'), () => {});
  $('#preview').onclick = async () => {
    const tab = window.open('', '_blank'); // opened now, or the browser blocks it after the save
    try { await save(); tab.location = 'page-preview.php?id=' + page.id; } catch { tab?.close(); }
  };
  $('#publish').onclick = async () => {
    if (publishing) return;
    publishing = true;
    badge();
    try {
      await save();
      const errors = page.checks.filter((c) => c.level === 'error');
      const first = !page.isLive && page.isLegacy ? 'From now on the site shows this version instead of the original page. You can go back at any time. ' : '';
      const hidden = page.type !== 'error' && page.seo.robots.includes('noindex') ? 'This page is set to be hidden from Google and other search engines, and it leaves the sitemap. To show it, choose "Show this page" under SEO, Search engines. ' : '';
      if ((errors.length || first || hidden) && !await confirmBox('Publish this page?', hidden + first + (errors.length ? 'SEO problems: ' + errors.map((e) => e.text).join(' ') : ''), 'Publish')) return;
      await api('publish', { version: page.version });
      page.isLive = true;
      page.publishedVersion = page.version;
      drawPage();
      toast('Published. The live page is updated.');
    } catch (e) {
      toast(e.message, true);
    } finally {
      publishing = false;
      badge();
    }
  };
  window.addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); $('#save').click(); } });
  window.addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });

  editor.on('load', () => {
    load();
    applyPageCss();
    sections().forEach((c) => baseline.set(Number(attr(c, 'data-cms-section')), isLocked(c) ? null : serialize(c)));
    setDevice('desktop');
    editor.UndoManager.clear();
    editor.Canvas.getDocument().addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); $('#save').click(); } });
    // Attributes that only exist while editing do not count as changes.
    editor.on('component:add component:remove component:update component:styleUpdate undo redo', () => { touch(); draw(); });
    editor.on('component:selected component:deselected', () => { draw(); if (editor.getSelected()) showTab('edit'); });
    editor.on('component:add', (c) => { if (c.is('image') && ready && editor.getSelected() === c) replaceImage(c); });
    limitDrops(wrapper());
    editor.on('component:add', (c) => {
      limitDrops(c);
      if (!ready || !c.parent()?.is('cms-zone') || isSection(c)) return;
      const zone = c.parent();
      const at = c.index();
      const html = c.toHTML().replace(/\sid="i[a-z0-9-]+"/g, '');
      setTimeout(() => {
        c.remove();
        editor.select(zone.append(sectionDef({ name: 'Text', type: 'html', html }), { at })[0].components().at(0));
      });
    });
    ready = true;
    setState('Saved');
    badge();
    drawSeo();
    drawPage();
    draw();
    document.body.dataset.ready = '1';
  });
  // Double-click on an image opens the media library instead of GrapesJS's own asset window.
  editor.Commands.add('open-assets', { run: (ed, _s, opts) => replaceImage(opts?.target || ed.getSelected()) });

  window.cmsEditor = { editor, serialize, sections, save, page }; // for tests and the console
})();
