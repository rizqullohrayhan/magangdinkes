(/** Initialize sidebar controls, CAPTCHA refresh, application forms and the shared decision modal. */ function () {
  const b = document.body, $ = /**
   * Find the first element matching a CSS selector within the supplied root.
   * @param {string} s CSS selector to match.
   * @param {Document|Element} r Scope for the selector.
   * @returns {Element|null} First matching element, if present.
   */ (s, r = document) => r.querySelector(s), $$ = /**
   * Collect matching elements into an array within the supplied root.
   * @param {string} s CSS selector to match.
   * @param {Document|Element} r Scope for the selector.
   * @returns {Element[]} Matching elements in document order.
   */ (s, r = document) => [...r.querySelectorAll(s)];
  try { if (localStorage.getItem('sb') === '1') b.classList.add('collapsed'); } catch (e) {}
  $('#col')?.addEventListener('click', /** On #col click, toggle the collapsed sidebar and remember the choice when localStorage is available. */ () => { b.classList.toggle('collapsed'); try { localStorage.setItem('sb', b.classList.contains('collapsed') ? 1 : 0); } catch (e) {} });
  $('#burger')?.addEventListener('click', /** On #burger click, open the mobile sidebar. */ () => b.classList.add('open'));
  $('#scrim')?.addEventListener('click', /** On #scrim click, close the mobile sidebar. */ () => b.classList.remove('open'));
  $$('.grp').forEach(/** Bind each .grp control to its adjacent group panel. */ g => g.addEventListener('click', /** On group click, toggle aria-expanded and the adjoining panel visibility. */ () => { const o = g.getAttribute('aria-expanded') === 'true'; g.setAttribute('aria-expanded', !o); g.nextElementSibling.classList.toggle('show', !o); }));

  // Captcha refresh
  $$('[data-captcha-refresh]').forEach(/** Bind each [data-captcha-refresh] button to the current CAPTCHA widget. */ btn => btn.addEventListener('click', /** On refresh click, fetch a new challenge, update .capq and clear the answer input. */ async () => {
    const r = await fetch(btn.dataset.captchaRefresh, { headers: { Accept: 'application/json' } });
    btn.closest('.cap').querySelector('.capq').textContent = (await r.json()).q; btn.closest('.cap').querySelector('input').value = '';
  }));

  $$('[data-application-members]').forEach(/** Wire member rows, template and add controls within [data-application-members]. */ section => {
    const list = $('[data-member-list]', section);
    const add = $('[data-add-member]', section);
    const template = $('[data-member-template]', section);
    let nextMemberKey = 0;
    /** Synchronize member row labels, names and add availability after a change. */
    const update = () => {
      const rows = $$('[data-member-row]', list);
      add.disabled = rows.length >= Number(section.dataset.max);
      rows.forEach(/** Label the first row as leader and keep its remove control hidden. */ (row, index) => {
        $('[data-member-title]', row).textContent = index === 0 ? 'Ketua / Penanggung Jawab' : `Anggota ${index + 1}`;
        $('[data-remove-member]', row).hidden = index === 0;
        $$('[name]', row).forEach(/** Rewrite the member field index to match its row position. */ field => {
          field.name = field.name.replace(/^members\[[^\]]+\]/, `members[${index}]`);
        });
      });
    };
    add.addEventListener('click', /** On add click, clone the member template, reindex and focus the new row. */ () => {
      const row = template.content.firstElementChild.cloneNode(true);
      const key = 'added-' + (++nextMemberKey);
      row.querySelectorAll('[id], [for]').forEach(field => {
        for (const attribute of ['id', 'for']) {
          if (field.hasAttribute(attribute)) {
            field.setAttribute(attribute, field.getAttribute(attribute).replace('__INDEX__', key));
          }
        }
      });
      list.append(row);
      update();
      window.initSelect2?.(row);
      $('[data-member-row]:last-child input', list)?.focus();
    });
    list.addEventListener('click', /** On a delegated remove click, remove a nonleader member row and reindex. */ event => {
      const button = event.target.closest('[data-remove-member]');
      if (button && !button.hidden) {
        const row = button.closest('[data-member-row]');
        window.destroySelect2?.(row);
        row.remove();
        update();
      }
    });
    update();
  });

  // Public application quota options follow the requested dates. A full subdivision remains selectable by applicants.
  $$('form[data-quota-options]').forEach(/** Bind requested-date changes for a public application quota form. */ form => {
    const start = $('[name=requested_start_date]', form), end = $('[name=requested_end_date]', form), subdivision = $('[name=preferred_subdivision_id]', form);
    /**
     * Fetch options for strictly ordered dates and preserve the selected subdivision if still listed.
     *
     * @returns {Promise<void>} Resolves after the control state has been updated.
     */
    const refresh = async () => {
      if (!start?.value || !end?.value || end.value <= start.value) return;
      const url = new URL(form.dataset.quotaOptions, window.location.origin);
      url.searchParams.set('start_date', start.value); url.searchParams.set('end_date', end.value);
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!response.ok) return;
      const current = subdivision.value, groups = (await response.json()).groups;
      window.destroySelect2?.(subdivision);
      subdivision.replaceChildren(new Option('Pilih sub-bidang', ''));
      Object.entries(groups).forEach(/** Build an option group for one division returned by the quota endpoint. */ ([division, entries]) => {
        const group = document.createElement('optgroup'); group.label = division;
        entries.forEach(/** Add the subdivision and available quota text, including full or unconfigured options. */ entry => {
          const suffix = !entry.has_quota ? 'kuota belum tersedia' : (entry.remaining > 0 ? `sisa ${entry.remaining}` : 'kuota penuh');
          const option = new Option(`${entry.name} — ${suffix}`, entry.id);
          option.dataset.optionLabel = entry.name;
          option.dataset.quota = suffix;
          group.append(option);
        });
        subdivision.append(group);
      });
      if ([...subdivision.options].some(/** Check whether the previous subdivision is still present after refresh. */ option => option.value === current)) subdivision.value = current;
      window.initSelect2?.(subdivision);
    };
    start?.addEventListener('change', refresh); end?.addEventListener('change', refresh);
  });

  // Placement edits refresh the available resources for the selected dates.
  $$('form[data-placement-options]').forEach(/** Wire a placement edit form to period-specific quota, supervisor and location options. */ form => {
    const start = $('[name=start_date]', form), end = $('[name=end_date]', form), subdivision = $('[name=subdivision_id]', form);
    const supervisor = $('[name=supervisor_id]', form), location = $('[name=attendance_location_id]', form);
    const submit = $('[type=submit]', form), error = $('[data-placement-options-error]', form);
    let entries = [];
    let revision = 0;
    /**
     * Replace supervisor and attendance location choices for the selected subdivision and restore supplied values.
     *
     * @param {string|null|undefined} supervisorId Supervisor selection to restore when available.
     * @param {string|null|undefined} locationId Attendance location selection to restore when available.
     */
    const fillRelated = (supervisorId, locationId) => {
      const entry = entries.find(/** Find the quota response entry for the selected subdivision ID. */ item => String(item.id) === subdivision.value);
      window.destroySelect2?.(supervisor);
      window.destroySelect2?.(location);
      supervisor.dataset.lookupSubdivision = subdivision.value;
      supervisor.replaceChildren(new Option(form.dataset.supervisorPlaceholder, ''));
      location.replaceChildren(new Option('Pilih lokasi presensi', ''));
      entry?.supervisors.forEach(/** Append one eligible supervisor to the select. */ item => supervisor.add(new Option(item.name, item.id)));
      entry?.locations.forEach(/** Append one eligible attendance location to the select. */ item => location.add(new Option(item.name, item.id)));
      supervisor.value = supervisorId ?? '';
      location.value = locationId ?? '';
      window.initSelect2?.(supervisor);
      window.initSelect2?.(location);
    };
    /**
     * Fetch placement options, excluding the current placement, and apply only the latest response. Disable submit until valid options load.
     *
     * @returns {Promise<void>} Resolves after the control state has been updated.
     */
    const refresh = async () => {
      const current = ++revision;
      const selected = form.dataset.defaultSubdivision ?? subdivision.value;
      const supervisorId = form.dataset.defaultSupervisor ?? supervisor.value;
      const locationId = form.dataset.defaultLocation ?? location.value;
      submit.disabled = true;
      error.hidden = true;
      if (!start.value || !end.value || end.value <= start.value) return;
      const url = new URL(form.dataset.placementOptions, window.location.origin);
      url.searchParams.set('start_date', start.value);
      url.searchParams.set('end_date', end.value);
      url.searchParams.set('placement_id', form.dataset.placementId);
      try {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Gagal memuat pilihan penempatan');
        const data = await response.json();
        if (current !== revision) return;
        entries = data.subdivisions;
        window.destroySelect2?.(subdivision);
        subdivision.replaceChildren(new Option('Pilih sub-bidang', ''));
        entries.forEach(/** Create a subdivision option and disable it when quota is missing or exhausted. */ entry => {
          const label = entry.has_quota ? `sisa ${entry.remaining}` : 'kuota belum tersedia';
          const option = new Option(`${entry.division} / ${entry.name} (${label})`, entry.id);
          option.dataset.optionLabel = `${entry.division} / ${entry.name}`;
          option.dataset.quota = label;
          option.disabled = !entry.has_quota || entry.remaining < 1;
          subdivision.add(option);
        });
        const keep = [...subdivision.options].some(/** Check that the prior subdivision remains available and enabled. */ option => option.value === selected && !option.disabled);
        subdivision.value = keep ? selected : '';
        window.initSelect2?.(subdivision);
        fillRelated(supervisorId, locationId);
        delete form.dataset.defaultSubdivision;
        delete form.dataset.defaultSupervisor;
        delete form.dataset.defaultLocation;
        submit.disabled = false;
      } catch {
        if (current === revision) error.hidden = false;
      }
    };
    start.addEventListener('change', refresh);
    end.addEventListener('change', refresh);
    subdivision.addEventListener('change', /** On subdivision change, refresh dependent supervisor and location lists. */ () => fillRelated(supervisor.value, location.value));
  });

  const institution = $('#institution_id'), institutionName = $('#institution_name');
  /** Disable and clear the free-text institution when an institution ID is chosen. */
  const syncInstitution = () => {
    if (!institution || !institutionName) return;
    institutionName.disabled = institution.value !== '';
    if (institution.value) institutionName.value = '';
  };
  institution?.addEventListener('change', syncInstitution); syncInstitution();

  // Shared decision modal targets a real module route supplied by each row.
  const m = $('#decision-modal');
  if (m) {
    const f = $('form', m), reason = $('#dm-reason', m), err = $('#dm-error', m);
    const modal = window.bootstrap?.Modal && bootstrap.Modal.getOrCreateInstance(m);
    // The shared modal can be rendered by partials with different markup. Only
    // wire the dynamic decision behavior when its required controls are present.
    if (!f || !reason || !err || !modal) return;
    document.addEventListener('click', /** On a decision trigger click, configure the form action, method override, reason field and modal focus. */ event => {
      const button = event.target.closest('[data-decision][data-action]');
      if (!button) return;
      const rejected = button.dataset.decision === 'reject';
      f.action = button.dataset.action;
      f.querySelector('[data-bulk-selection]')?.replaceChildren();
      const requestedMethod = (button.dataset.method || 'POST').toUpperCase();
      f.method = 'POST';
      let methodOverride = f.querySelector('[name="_method"]');
      if (requestedMethod !== 'POST') {
        methodOverride ||= Object.assign(document.createElement('input'), { type: 'hidden', name: '_method' });
        methodOverride.value = requestedMethod;
        if (!methodOverride.isConnected) f.append(methodOverride);
      } else {
        methodOverride?.remove();
      }
      const decision = $('#dm-decision', m), title = $('#dm-title', m), reasonLabel = $('#dm-reason-label', m), submit = $('#dm-submit', m);
      if (!decision || !title || !reasonLabel || !submit) return;
      decision.value = button.dataset.decision;
      reason.name = button.dataset.reasonField || 'note';
      reason.value = '';
      reason.required = rejected && button.dataset.reasonRequired !== 'false';
      title.textContent = button.dataset.decisionTitle || `${rejected ? 'Tolak: ' : 'Setujui: '}${button.dataset.subject || 'Permohonan'}`;
      reasonLabel.textContent = button.dataset.reasonLabel || (rejected ? 'Alasan penolakan (wajib)' : 'Catatan (opsional)');
      submit.className = `btn ${rejected ? 'btn-danger' : 'btn-primary'}`;
      submit.disabled = false;
      submit.textContent = button.dataset.submitLabel || (rejected ? 'Tolak' : 'Setujui');
      err.textContent = '';
      modal.show();
      (rejected ? reason : submit).focus();
    });
    f.addEventListener('submit', /** On decision submit, block an empty required rejection reason or disable the submit button. */ event => {
      if ($('#dm-decision', m)?.value === 'reject' && reason.required && !reason.value.trim()) {
        event.preventDefault();
        err.textContent = 'Alasan wajib diisi.';
      } else {
        const submit = $('#dm-submit', m);
        if (submit) { submit.disabled = true; submit.textContent = 'Memproses…'; }
      }
    });
  }

})();
