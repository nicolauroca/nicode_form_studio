export function starterAlias(value) {
  return value.normalize('NFKD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 255).replace(/-$/g, '');
}

export function mountStarterForms(root) {
  if (!root.hasAttribute('data-nfs-starters')) return;
  const catalog = JSON.parse(root.querySelector('[data-nfs-starter-catalog]').textContent);
  const form = root.querySelector('[data-nfs-create]');
  const name = form.elements.namedItem('name'), alias = form.elements.namedItem('alias');
  const locale = form.elements.namedItem('locale'), recipient = form.elements.namedItem('recipient');
  const choose = root.querySelector('[data-nfs-starter-step="choose"]');
  const configure = root.querySelector('[data-nfs-starter-step="configure"]');
  const submit = form.querySelector('[type="submit"]');
  let autoName = '', autoAlias = '', completed = false, dirty = false;
  const selected = () => form.querySelector('[name="starter"]:checked').value;
  const update = () => {
    const id = selected(), blank = id === 'blank';
    const entry = catalog[locale.value].find(item => item.id === id) ?? catalog.ui[0];
    root.querySelector('[data-nfs-starter-title]').textContent = entry.title;
    root.querySelector('[data-nfs-starter-description]').textContent = entry.description;
    const list = root.querySelector('[data-nfs-starter-fields]'); list.replaceChildren();
    for (const field of entry.fields) {
      const item = root.ownerDocument.createElement('li'); item.textContent = field.label; list.append(item);
    }
    const note = root.querySelector('[data-nfs-starter-note]'); note.textContent = entry.note; note.hidden = !entry.note;
    root.querySelector('[data-nfs-starter-mail]').hidden = blank; recipient.disabled = blank;
    locale.disabled = blank;
    if (!name.value || name.value === autoName) { name.value = blank ? '' : entry.title; autoName = name.value; }
    if (!alias.value || alias.value === autoAlias) { alias.value = starterAlias(name.value); autoAlias = alias.value; }
  };
  root.querySelector('[data-nfs-starter-next]').addEventListener('click', () => {
    update(); choose.hidden = true; configure.hidden = false; submit.disabled = false;
    root.querySelector('[data-nfs-starter-title]').focus();
  });
  root.querySelector('[data-nfs-starter-back]').addEventListener('click', () => {
    configure.hidden = true; choose.hidden = false; submit.disabled = true;
    form.querySelector('[name="starter"]:checked').focus();
  });
  name.addEventListener('input', () => {
    if (!alias.value || alias.value === autoAlias) { alias.value = starterAlias(name.value); autoAlias = alias.value; }
  });
  locale.addEventListener('change', update);
  form.addEventListener('input', () => { dirty = true; });
  form.addEventListener('nfs-created', () => { completed = true; });
  root.ownerDocument.defaultView.addEventListener('beforeunload', event => {
    if (dirty && !completed) { event.preventDefault(); event.returnValue = ''; }
  });
}
