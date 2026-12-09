/** Progressive product-info menu. Never reads or persists form values. */
export function mountProductMenu(root) {
  const menu = root.querySelector('.nicode-adminbar-menu');
  if (!menu) return;
  const summary = menu.querySelector('summary');
  root.addEventListener('keydown', event => {
    if (event.key === 'Escape' && menu.open) {
      menu.open = false; summary.focus(); event.preventDefault();
    }
  });
  root.ownerDocument.addEventListener('click', event => {
    if (menu.open && !menu.contains(event.target)) menu.open = false;
  });
}
for (const root of globalThis.document?.querySelectorAll('[data-nfs-shell]') ?? []) mountProductMenu(root);
