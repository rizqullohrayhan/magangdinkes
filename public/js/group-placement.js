(() => {
  document.querySelectorAll('[data-group-placement]').forEach(form => {
    const rows = [...form.querySelectorAll('[data-placement-member]')];
    const defaults = form.querySelector('[data-group-defaults]');
    const complaint = form.querySelector('[data-options-error]');
    const cache = new Map();
    let revision = 0;

    const fields = section => Object.fromEntries([...section.querySelectorAll('[data-field]')]
      .map(field => [field.dataset.field, field]));
    const dateRange = section => {
      const { start_date, end_date } = fields(section);
      return [start_date.value, end_date.value];
    };
    const optionsFor = (start, end) => {
      if (!start || !end || start >= end) return Promise.resolve([]);
      const key = `${start}:${end}`;
      if (!cache.has(key)) {
        const url = new URL(form.dataset.optionsUrl, window.location.origin);
        url.search = new URLSearchParams({ start_date: start, end_date: end });
        cache.set(key, fetch(url, { headers: { Accept: 'application/json' } }).then(async response => {
          if (!response.ok) throw new Error('Gagal memuat pilihan penempatan');
          return (await response.json()).subdivisions;
        }).catch(error => {
          cache.delete(key);
          throw error;
        }));
      }
      return cache.get(key);
    };
    const selectOptions = (select, placeholder, entries) => {
      const selected = select.dataset.selected ?? select.value;
      select.replaceChildren(new Option(placeholder, ''), ...entries.map(entry => {
        const option = new Option(entry.label ?? entry.name, entry.id);
        option.disabled = Boolean(entry.unavailable);
        return option;
      }));
      select.value = selected;
      if (select.selectedIndex === -1) select.value = '';
      delete select.dataset.selected;
    };
    const checked = row => row.querySelector('[data-accepted]').checked;
    const updateRequiredFields = row => {
      const accepted = checked(row);
      Object.values(fields(row)).forEach(field => {
        field.disabled = !accepted;
        field.required = accepted;
      });
      const reason = row.querySelector('[data-rejection-reason]');
      reason.hidden = accepted;
      reason.disabled = accepted;
      reason.required = !accepted;
    };
    const quotaFor = (subdivision, row) => {
      const [rowStart, rowEnd] = dateRange(row);
      let used = 0;
      let remaining = Number(subdivision.remaining);
      for (const window of subdivision.quota_windows) {
        const overlap = rows.filter(other => {
          if (other === row || !checked(other)) return false;
          const otherFields = fields(other);
          const selected = otherFields.subdivision_id.dataset.selected ?? otherFields.subdivision_id.value;
          const [start, end] = dateRange(other);
          return String(subdivision.id) === selected && start && end && start < end
            && start <= window.end && start <= rowEnd && end >= window.start && end >= rowStart;
        }).length;
        used = Math.max(used, overlap);
        remaining = Math.min(remaining, Number(window.remaining) - overlap);
      }
      return { used, remaining: Math.max(0, remaining) };
    };
    const render = (section, subdivisions) => {
      const { subdivision_id, supervisor_id, attendance_location_id } = fields(section);
      const options = subdivisions.map(subdivision => {
        const { used, remaining } = section === defaults
          ? { used: 0, remaining: subdivision.remaining }
          : quotaFor(subdivision, section);
        let quota = subdivision.has_quota ? `sisa ${remaining}` : 'kuota belum tersedia';
        if (used) quota += `, dipakai form ini: ${used}`;
        return {
          ...subdivision,
          label: `${subdivision.division} / ${subdivision.name} (${quota})`,
          unavailable: section !== defaults && (!subdivision.has_quota || remaining === 0),
        };
      });
      selectOptions(subdivision_id, 'Pilih sub-bidang', options);
      const selected = options.find(option => String(option.id) === subdivision_id.value);
      selectOptions(supervisor_id, form.dataset.supervisorPlaceholder, selected?.supervisors ?? []);
      selectOptions(attendance_location_id, 'Pilih lokasi presensi', selected?.locations ?? []);
      subdivision_id.setCustomValidity(selected?.unavailable ? 'Kuota penempatan tidak cukup. Pilih sub-bidang atau periode lain.' : '');
    };
    const refresh = async () => {
      const current = ++revision;
      const sections = [...rows, defaults];
      try {
        const results = await Promise.all(sections.map(section => {
          const dates = dateRange(section);
          return optionsFor(...(section === defaults ? dates.map((date, i) => date || dateRange(rows[0])[i]) : dates));
        }));
        if (current !== revision) return;
        complaint.hidden = true;
        sections.forEach((section, index) => render(section, results[index]));
      } catch {
        if (current === revision) complaint.hidden = false;
      }
    };

    rows.forEach(updateRequiredFields);
    form.addEventListener('change', event => {
      const row = event.target.closest('[data-placement-member]');
      if (row && event.target.matches('[data-accepted]')) updateRequiredFields(row);
      if (event.target.matches('[data-accepted], [data-field]')) refresh();
    });
    form.addEventListener('click', event => {
      const button = event.target.closest('[data-apply-group]');
      if (!button) return;
      const values = fields(defaults);
      rows.filter(row => button.dataset.applyGroup === 'all' || checked(row)).forEach(row => {
        for (const [key, field] of Object.entries(fields(row))) {
          if (!values[key].value) continue;
          if (field.tagName === 'SELECT') field.dataset.selected = values[key].value;
          else field.value = values[key].value;
        }
      });
      refresh();
    });
    refresh();
  });
})();
