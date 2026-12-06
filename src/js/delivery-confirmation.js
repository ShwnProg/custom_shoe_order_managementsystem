(() => {
  const started = performance.now();
  document.querySelectorAll('[data-delivery-dialog]').forEach(dialog => {
    if (dialog.dataset.deliveryBound) return;
    dialog.dataset.deliveryBound = 'true';
    const trigger = document.querySelector(`[data-delivery-open="${dialog.id}"]`);
    const date = dialog.querySelector('[data-delivery-date]');
    const base = Date.parse(dialog.dataset.serverNow + 'Z');
    const busy = () => dialog.querySelector('form').getAttribute('aria-busy') === 'true';
    function open() {
      const now = new Date(base + performance.now() - started).toISOString().slice(0,16);
      date.max = now;
      if (!dialog.hasAttribute('data-delivery-retry')) date.value = now;
      dialog.showModal();
    }
    trigger?.addEventListener('click', open);
    dialog.querySelectorAll('[data-delivery-close]').forEach(button => button.addEventListener('click', () => { if (!busy()) dialog.close(); }));
    dialog.addEventListener('cancel', event => { if (busy()) event.preventDefault(); });
    dialog.addEventListener('close', () => trigger?.focus());
    dialog.addEventListener('click', event => {
      if (event.target !== dialog || busy()) return;
      const box = dialog.getBoundingClientRect();
      if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close();
    });
    if (dialog.hasAttribute('data-delivery-retry')) open();
  });
})();
