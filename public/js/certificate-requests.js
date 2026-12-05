(() => {
  const table = document.getElementById('certificate-requests-table');
  const wrapper = table.closest('[data-datatable-wrapper]');
  wrapper.addEventListener('click', (event) => {
    const button = event.target.closest('[data-bulk-generate]');
    const selection = table._bulkState;
    if (!button || !selection || (!selection.selectAll && !selection.ids.size)) return;

    const form = document.createElement('form');
    form.action = table.dataset.bulkEndpoint;
    form.method = 'POST';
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
      selection.ids.forEach(id => append('ids[]', id));
    }
    button.disabled = true;
    document.body.append(form);
    form.submit();
  });

  window.setInterval(() => {
    if (!document.hidden && table.querySelector('[data-draft-processing]')) {
      table._dataTable?.ajax.reload(null, false);
    }
  }, 5000);
})();
