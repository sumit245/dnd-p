/* Sortable link lists on the Menus screen. The form posts them as one JSON field. */
(() => {
  'use strict';
  const data = JSON.parse(document.getElementById('menu-data').textContent);
  const root = document.getElementById('menu-editor');
  const form = document.getElementById('menus');
  const el = (tag, props = {}, ...kids) => { const n = Object.assign(document.createElement(tag), props); n.append(...kids.filter(Boolean)); return n; };
  let dragged = null;
  let dirty = false;

  const button = (text, label, onclick, disabled = false) => { const b = el('button', { type: 'button', className: 'btn btn-secondary mini', onclick, disabled }, text); b.setAttribute('aria-label', label); return b; };
  const change = (fn) => { fn(); dirty = true; draw(); };

  const linkList = (items) => {
    const box = el('div', { className: 'menu-list' });
    items.forEach((item, i) => {
      const input = (key, label, list) => {
        const n = el('input', { className: 'form-control', value: item[key] || '', required: true, oninput: () => { item[key] = n.value; dirty = true; } });
        n.setAttribute('aria-label', label);
        n.placeholder = label;
        if (list) n.setAttribute('list', 'site-links');
        return n;
      };
      const row = el('div', { className: 'menu-row' });
      const grip = el('span', { className: 'grip', draggable: true, textContent: '⠿', title: 'Drag to sort' });
      grip.ondragstart = (e) => { dragged = { items, i }; e.dataTransfer.setData('text/plain', ''); e.dataTransfer.setDragImage(row, 10, 10); };
      grip.ondragend = () => { dragged = null; };
      row.ondragover = (e) => { if (dragged) { e.preventDefault(); row.classList.add('over'); } };
      row.ondragleave = () => row.classList.remove('over');
      row.ondrop = (e) => { e.preventDefault(); if (dragged) change(() => { const [moved] = dragged.items.splice(dragged.i, 1); items.splice(i, 0, moved); }); };
      row.append(grip, input('label', 'Label'), input('url', 'Link', true),
        button('↑', 'Move up', () => change(() => items.splice(i - 1, 0, items.splice(i, 1)[0])), i === 0),
        button('↓', 'Move down', () => change(() => items.splice(i + 1, 0, items.splice(i, 1)[0])), i === items.length - 1),
        button('✕', 'Remove ' + (item.label || 'link'), () => change(() => items.splice(i, 1))));
      box.append(row);
    });
    box.append(button('Add link', 'Add link', () => { change(() => items.push({ label: '', url: '' })); }));
    return box;
  };

  function draw() {
    const columns = data.footer.map((col, i) => {
      const title = el('input', { className: 'form-control', value: col.title, required: true, oninput: () => { col.title = title.value; dirty = true; } });
      title.setAttribute('aria-label', 'Footer column title');
      return el('fieldset', {}, el('legend', { textContent: 'Footer column ' + (i + 1) }), el('div', { className: 'menu-row head' }, title,
        button('Remove column', 'Remove column ' + col.title, () => { if (confirm('Remove this column and its links?')) change(() => data.footer.splice(i, 1)); }, data.footer.length === 1)), linkList(col.links));
    });
    root.replaceChildren(
      el('fieldset', {}, el('legend', { textContent: 'Header' }), linkList(data.header)),
      el('fieldset', {}, el('legend', { textContent: 'Phone menu' }), linkList(data.mobile)),
      ...columns,
      data.footer.length < 5 ? button('Add footer column', 'Add footer column', () => change(() => data.footer.push({ title: '', links: [{ label: '', url: '' }] }))) : null || '');
  }
  form.addEventListener('submit', () => { form.elements.menus.value = JSON.stringify(data); dirty = false; });
  window.addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });
  draw();
})();
