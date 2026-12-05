(() => {
  const updateType = fields => {
    const type = fields.querySelector('[data-product-type]').value;
    fields.querySelectorAll('[data-for-product]').forEach(group => {
      const active = group.dataset.forProduct === type;
      const input = group.querySelector('input');
      group.hidden = !active;
      input.disabled = !active;
      input.required = active && (type !== 'file' || !fields.hasAttribute('data-existing-file'));
    });
  };

  document.querySelectorAll('[data-product-edit] [data-product-fields], [data-product-rows] [data-product-fields]').forEach(updateType);
  document.addEventListener('change', event => {
    if (event.target.matches('[data-product-type]')) updateType(event.target.closest('[data-product-fields]'));
  });

  const form = document.querySelector('[data-product-repeater]');
  if (!form) return;
  const list = form.querySelector('[data-product-rows]');
  const add = form.querySelector('[data-product-add]');
  const template = form.querySelector('[data-product-template]');
  const available = Number(form.dataset.remaining);
  const renumber = () => {
    const rows = [...list.querySelectorAll('[data-product-row]')];
    add.disabled = rows.length >= available;
    rows.forEach((row, index) => {
      row.querySelector('[data-product-title]').textContent = `Produk ${index + 1}`;
      row.querySelector('[data-product-remove]').disabled = rows.length <= 1;
      row.querySelectorAll('[name]').forEach(input => {
        input.name = input.name.replace(/^products\[[^\]]+\]/, `products[${index}]`);
      });
    });
  };
  add.addEventListener('click', () => {
    if (add.disabled) return;
    const row = template.content.firstElementChild.cloneNode(true);
    list.append(row);
    updateType(row.querySelector('[data-product-fields]'));
    renumber();
    row.querySelector('input').focus();
  });
  list.addEventListener('click', event => {
    const remove = event.target.closest('[data-product-remove]');
    if (!remove || remove.disabled) return;
    remove.closest('[data-product-row]').remove();
    renumber();
  });
  renumber();
})();
