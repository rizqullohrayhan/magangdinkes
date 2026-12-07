(/** Initialize final report product type controls and the add-product repeater. */ () => {
  /**
   * Show the matching file or link field, preserving an existing file when no replacement is required.
   *
   * @param {HTMLElement} fields Product fields container with its type control.
   */
  const updateType = fields => {
    const type = fields.querySelector('[data-product-type]').value;
    fields.querySelectorAll('[data-for-product]').forEach(/** Synchronize visibility, disabled state and required state for one product input group. */ group => {
      const active = group.dataset.forProduct === type;
      const input = group.querySelector('input');
      group.hidden = !active;
      input.disabled = !active;
      input.required = active && (type !== 'file' || !fields.hasAttribute('data-existing-file'));
    });
  };

  document.querySelectorAll('[data-product-edit] [data-product-fields], [data-product-rows] [data-product-fields]').forEach(updateType);
  document.addEventListener('change', /** On product type change, update the closest product fields. */ event => {
    if (event.target.matches('[data-product-type]')) updateType(event.target.closest('[data-product-fields]'));
  });

  const form = document.querySelector('[data-product-repeater]');
  if (!form) return;
  const list = form.querySelector('[data-product-rows]');
  const add = form.querySelector('[data-product-add]');
  const template = form.querySelector('[data-product-template]');
  const available = Number(form.dataset.remaining);
  /** Reindex product rows and enforce the remaining capacity and one-row minimum in the UI. */
  const renumber = () => {
    const rows = [...list.querySelectorAll('[data-product-row]')];
    add.disabled = rows.length >= available;
    rows.forEach(/** Refresh each product title and enable removal only when more than one row remains. */ (row, index) => {
      row.querySelector('[data-product-title]').textContent = `Produk ${index + 1}`;
      row.querySelector('[data-product-remove]').disabled = rows.length <= 1;
      row.querySelectorAll('[name]').forEach(/** Rewrite the products field index to match its row position. */ input => {
        input.name = input.name.replace(/^products\[[^\]]+\]/, `products[${index}]`);
      });
    });
  };
  add.addEventListener('click', /** On add click, clone the product template, synchronize its type and focus the new row. */ () => {
    if (add.disabled) return;
    const row = template.content.firstElementChild.cloneNode(true);
    list.append(row);
    updateType(row.querySelector('[data-product-fields]'));
    renumber();
    window.initSelect2?.(row);
    row.querySelector('input').focus();
  });
  list.addEventListener('click', /** On a delegated remove click, delete a removable product row and reindex. */ event => {
    const remove = event.target.closest('[data-product-remove]');
    if (!remove || remove.disabled) return;
    const row = remove.closest('[data-product-row]');
    window.destroySelect2?.(row);
    row.remove();
    renumber();
  });
  renumber();
})();
