(/** Wire certificate draft bulk actions and pending-row polling on the certificate requests table. */ () => {
  const table = document.getElementById('certificate-requests-table');
  const wrapper = table.closest('[data-datatable-wrapper]');
  wrapper.addEventListener('click', /** On a bulk generate click, submit the selected IDs or current filters in a CSRF-protected POST form. */ (event) => {
    const button = event.target.closest('[data-bulk-generate]');
    const selection = table._bulkState;
    if (!button || !selection || (!selection.selectAll && !selection.ids.size)) return;

    const form = document.createElement('form');
    form.action = table.dataset.bulkEndpoint;
    form.method = 'POST';
    /**
     * Append a hidden field to the bulk draft form.
     *
     * @param {string} name Name of the hidden form field.
     * @param {string} value Value sent in the hidden form field.
     */
    const append = (name, value) => {
      const field = Object.assign(document.createElement('input'), { type: 'hidden', name, value });
      form.append(field);
    };
    append('_token', document.querySelector('meta[name="csrf-token"]').content);
    if (selection.selectAll) {
      append('select_all', '1');
      append('filter[status]', document.getElementById('certificate-status-filter').value);
      append('filter[search]', document.getElementById('certificate-search').value);
    } else {
      selection.ids.forEach(/** Add an explicit placement ID to the bulk request. */ id => append('ids[]', id));
    }
    button.disabled = true;
    document.body.append(form);
    form.submit();
  });

  window.setInterval(/** Every five seconds, reload the visible table in place while a draft row is processing. */ () => {
    if (!document.hidden && table.querySelector('[data-draft-processing]')) {
      table._dataTable?.ajax.reload(null, false);
    }
  }, 5000);
})();
