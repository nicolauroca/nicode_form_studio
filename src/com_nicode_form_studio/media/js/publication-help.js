/** Only called after a confirmed write; failed publication keeps the prior state. */
export function updatePublicationHelp(root, published, focus = false) {
  const panel = root.querySelector('[data-nfs-publish-next]');
  if (!panel) return;
  panel.hidden = !published;
  panel.open = published && focus;
  if (published && focus) panel.querySelector('summary')?.focus();
}
