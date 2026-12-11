(/** Initialize group placement forms and keep per-member decisions synchronized with quota choices. */ () => {
  document.querySelectorAll('[data-group-placement]').forEach(/** Bind the acceptance, field and group-default controls for one group placement form. */ form => {
    const rows = [...form.querySelectorAll('[data-placement-member]')];
    const defaults = form.querySelector('[data-group-defaults]');
    const complaint = form.querySelector('[data-options-error]');
    const cache = new Map();
    let revision = 0;

    /**
     * Index a section's [data-field] controls by their dataset key.
     *
     * @param {HTMLElement} section Form section containing the relevant data attributes.
     * @returns {Object<string, HTMLElement>} Lookup of configured controls by data-field key.
     */
    const fields = section => Object.fromEntries([...section.querySelectorAll('[data-field]')]
      .map(/** Create a key and element pair from a placement field. */ field => [field.dataset.field, field]));
    /**
     * Read the start and end values from a placement section.
     *
     * @param {HTMLElement} section Form section containing the relevant data attributes.
     * @returns {string[]} Start and end field values in order.
     */
    const dateRange = section => {
      const { start_date, end_date } = fields(section);
      return [start_date.value, end_date.value];
    };
    /**
     * Fetch subdivision options for strictly ordered dates and reuse the in-flight request by date pair.
     *
     * @param {string} start Start date in the placement form.
     * @param {string} end End date in the placement form.
     * @returns {Promise<Object[]>} Subdivision options or an empty list for incomplete dates.
     */
    const optionsFor = (start, end) => {
      if (!start || !end || start >= end) return Promise.resolve([]);
      const key = `${start}:${end}`;
      if (!cache.has(key)) {
        const url = new URL(form.dataset.optionsUrl, window.location.origin);
        url.search = new URLSearchParams({ start_date: start, end_date: end });
        cache.set(key, fetch(url, { headers: { Accept: 'application/json' } }).then(/** Read subdivisions from a successful options response or reject the request. */ async response => {
          if (!response.ok) throw new Error('Gagal memuat pilihan penempatan');
          return (await response.json()).subdivisions;
        }).catch(/** Evict a failed date-pair request so the next refresh can retry it. */ error => {
          cache.delete(key);
          throw error;
        }));
      }
      return cache.get(key);
    };
    /**
     * Replace a select's options and restore its current or staged selection if present.
     *
     * @param {HTMLSelectElement} select Select whose options are replaced.
     * @param {string} placeholder Label for the empty option.
     * @param {Object[]} entries Option entries carrying identifiers, names and availability.
     */
    const selectOptions = (select, placeholder, entries) => {
      const selected = select.dataset.selected ?? select.value;
      window.destroySelect2?.(select);
      select.replaceChildren(new Option(placeholder, ''), ...entries.map(/** Convert a resource entry to an option and disable unavailable entries. */ entry => {
        const option = new Option(entry.label ?? entry.name, entry.id);
        if (entry.quota) {
          option.dataset.optionLabel = `${entry.division} / ${entry.name}`;
          option.dataset.quota = entry.quota;
        }
        option.disabled = Boolean(entry.unavailable);
        return option;
      }));
      select.value = selected;
      if (select.selectedIndex === -1) select.value = '';
      delete select.dataset.selected;
      window.initSelect2?.(select);
    };
    /**
     * Read the member's [data-accepted] checkbox state.
     *
     * @param {HTMLElement} row Member, product or table row element for this operation.
     * @returns {boolean} Current acceptance checkbox state.
     */
    const checked = row => row.querySelector('[data-accepted]').checked;
    /**
     * Require placement fields for accepted members and the rejection reason for rejected members.
     *
     * @param {HTMLElement} row Member, product or table row element for this operation.
     */
    const updateRequiredFields = row => {
      const accepted = checked(row);
      Object.values(fields(row)).forEach(/** Enable and require a placement field only when the member is accepted. */ field => {
        field.disabled = !accepted;
        field.required = accepted;
      });
      const reason = row.querySelector('[data-rejection-reason]');
      reason.hidden = accepted;
      reason.disabled = accepted;
      reason.required = !accepted;
    };
    /**
     * Combine existing placements and accepted rows to find the peak occupancy for this schedule.
     *
     * @param {Object} subdivision Subdivision availability and eligible resource options.
     * @param {HTMLElement} row Member, product or table row element for this operation.
     * @returns {{used: number, remaining: number}} Peak form usage and minimum available slots.
     */
    const quotaFor = (subdivision, row) => {
      const [rowStart, rowEnd] = dateRange(row);
      const formChanges = {};
      for (const other of rows) {
        if (other === row || !checked(other)) continue;
        const otherFields = fields(other);
        const selected = otherFields.subdivision_id.dataset.selected ?? otherFields.subdivision_id.value;
        const [start, end] = dateRange(other);
        if (String(subdivision.id) !== selected || !start || !end || start >= end || start > rowEnd || end < rowStart) continue;

        const firstDay = start > rowStart ? start : rowStart;
        const lastDay = end < rowEnd ? end : rowEnd;
        const afterEnd = new Date(Date.parse(lastDay) + 86400000).toISOString().split('T')[0];
        formChanges[firstDay] = (formChanges[firstDay] ?? 0) + 1;
        formChanges[afterEnd] = (formChanges[afterEnd] ?? 0) - 1;
      }

      const existingChanges = subdivision.usage_changes;
      const dates = new Set([...Object.keys(existingChanges), ...Object.keys(formChanges)]);
      let existing = 0;
      let planned = 0;
      let used = 0;
      let peak = 0;
      for (const date of [...dates].sort()) {
        existing += existingChanges[date] ?? 0;
        planned += formChanges[date] ?? 0;
        used = Math.max(used, planned);
        peak = Math.max(peak, existing + planned);
      }
      return { used, remaining: Math.max(0, subdivision.capacity - peak) };
    };
    /**
     * Rebuild subdivision, supervisor and location selects and flag an unavailable member subdivision.
     *
     * @param {HTMLElement} section Form section containing the relevant data attributes.
     * @param {Object[]} subdivisions Subdivision options returned by the server for the section.
     */
    const render = (section, subdivisions) => {
      const { subdivision_id, supervisor_id, attendance_location_id } = fields(section);
      const options = subdivisions.map(/** Build a subdivision label and availability flag using quota and other rows in this form. */ subdivision => {
        const { used, remaining } = section === defaults
          ? { used: 0, remaining: subdivision.remaining }
          : quotaFor(subdivision, section);
        let quota = subdivision.has_quota ? `sisa ${remaining}` : 'kuota belum tersedia';
        if (used) quota += `, dipakai form ini: ${used}`;
        return {
          ...subdivision,
          quota,
          label: `${subdivision.division} / ${subdivision.name} (${quota})`,
          unavailable: section !== defaults && (!subdivision.has_quota || remaining === 0),
        };
      });
      selectOptions(subdivision_id, 'Pilih sub-bidang', options);
      const selected = options.find(/** Find the selected subdivision option for dependent resources. */ option => String(option.id) === subdivision_id.value);
      supervisor_id.dataset.lookupSubdivision = subdivision_id.value;
      selectOptions(supervisor_id, form.dataset.supervisorPlaceholder, selected?.supervisors ?? []);
      selectOptions(attendance_location_id, 'Pilih lokasi presensi', selected?.locations ?? []);
      subdivision_id.setCustomValidity(selected?.unavailable ? 'Kuota penempatan tidak cukup. Pilih sub-bidang atau periode lain.' : '');
    };
    /**
     * Fetch options for all member and default sections, render only the latest response and expose any current error.
     *
     * @returns {Promise<void>} Resolves after the control state has been updated.
     */
    const refresh = async () => {
      const current = ++revision;
      const sections = [...rows, defaults];
      try {
        const results = await Promise.all(sections.map(/** Read dates for the section and fall back to the first member's dates for blank group defaults. */ section => {
          const dates = dateRange(section);
          return optionsFor(...(section === defaults ? dates.map(/** Replace a missing group default date with the corresponding first member date. */ (date, i) => date || dateRange(rows[0])[i]) : dates));
        }));
        if (current !== revision) return;
        complaint.hidden = true;
        sections.forEach(/** Render one section using the response for its position in the batch. */ (section, index) => render(section, results[index]));
      } catch {
        if (current === revision) complaint.hidden = false;
      }
    };

    rows.forEach(updateRequiredFields);
    form.addEventListener('change', /** On placement field or acceptance change, update relevant requirements and refresh quota options. */ event => {
      const row = event.target.closest('[data-placement-member]');
      if (row && event.target.matches('[data-accepted]')) updateRequiredFields(row);
      if (event.target.matches('[data-accepted], [data-field]')) refresh();
    });
    form.addEventListener('click', /** On a group apply click, copy nonempty defaults to the chosen members and refresh. */ event => {
      const button = event.target.closest('[data-apply-group]');
      if (!button) return;
      const values = fields(defaults);
      rows.filter(/** Include all rows or only accepted members according to [data-apply-group]. */ row => button.dataset.applyGroup === 'all' || checked(row)).forEach(/** Stage default select values and write nonempty defaults into the member's other fields. */ row => {
        for (const [key, field] of Object.entries(fields(row))) {
          if (!values[key].value) continue;
          if (field.tagName === 'SELECT') field.dataset.selected = values[key].value;
          else {
            field.value = values[key].value;
            if (field.type === 'date') field.dispatchEvent(new Event('date:sync'));
          }
        }
      });
      refresh();
    });
    refresh();
  });
})();
