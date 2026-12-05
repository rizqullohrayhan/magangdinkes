(function () {
  const b = document.body, $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  try { if (localStorage.getItem('sb') === '1') b.classList.add('collapsed'); } catch (e) {}
  $('#col')?.addEventListener('click', () => { b.classList.toggle('collapsed'); try { localStorage.setItem('sb', b.classList.contains('collapsed') ? 1 : 0); } catch (e) {} });
  $('#burger')?.addEventListener('click', () => b.classList.add('open'));
  $('#scrim')?.addEventListener('click', () => b.classList.remove('open'));
  $$('.grp').forEach(g => g.addEventListener('click', () => { const o = g.getAttribute('aria-expanded') === 'true'; g.setAttribute('aria-expanded', !o); g.nextElementSibling.classList.toggle('show', !o); }));

  // Captcha refresh
  $$('[data-captcha-refresh]').forEach(btn => btn.addEventListener('click', async () => {
    const r = await fetch(btn.dataset.captchaRefresh, { headers: { Accept: 'application/json' } });
    btn.closest('.cap').querySelector('.capq').textContent = (await r.json()).q; btn.closest('.cap').querySelector('input').value = '';
  }));

  $$('[data-application-members]').forEach(section => {
    const list = $('[data-member-list]', section);
    const add = $('[data-add-member]', section);
    const template = $('[data-member-template]', section);
    const update = () => {
      const rows = $$('[data-member-row]', list);
      add.disabled = rows.length >= Number(section.dataset.max);
      rows.forEach((row, index) => {
        $('[data-member-title]', row).textContent = index === 0 ? 'Ketua / Penanggung Jawab' : `Anggota ${index + 1}`;
        $('[data-remove-member]', row).hidden = index === 0;
        $$('[name]', row).forEach(field => {
          field.name = field.name.replace(/^members\[[^\]]+\]/, `members[${index}]`);
        });
      });
    };
    add.addEventListener('click', () => {
      list.append(template.content.cloneNode(true));
      update();
      $('[data-member-row]:last-child input', list)?.focus();
    });
    list.addEventListener('click', event => {
      const button = event.target.closest('[data-remove-member]');
      if (button && !button.hidden) {
        button.closest('[data-member-row]').remove();
        update();
      }
    });
    update();
  });

  // Public application quota options follow the requested dates. A full subdivision remains selectable by applicants.
  $$('form[data-quota-options]').forEach(form => {
    const start = $('[name=requested_start_date]', form), end = $('[name=requested_end_date]', form), subdivision = $('[name=preferred_subdivision_id]', form);
    const refresh = async () => {
      if (!start?.value || !end?.value || end.value <= start.value) return;
      const url = new URL(form.dataset.quotaOptions, window.location.origin);
      url.searchParams.set('start_date', start.value); url.searchParams.set('end_date', end.value);
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!response.ok) return;
      const current = subdivision.value, groups = (await response.json()).groups;
      subdivision.replaceChildren(new Option('Pilih sub-bidang', ''));
      Object.entries(groups).forEach(([division, entries]) => {
        const group = document.createElement('optgroup'); group.label = division;
        entries.forEach(entry => {
          const suffix = !entry.has_quota ? 'kuota belum tersedia' : (entry.remaining > 0 ? `sisa ${entry.remaining}` : 'kuota penuh');
          const option = new Option(`${entry.name} — ${suffix}`, entry.id);
          group.append(option);
        });
        subdivision.append(group);
      });
      if ([...subdivision.options].some(option => option.value === current)) subdivision.value = current;
    };
    start?.addEventListener('change', refresh); end?.addEventListener('change', refresh);
  });

  // Placement edits refresh the available resources for the selected dates.
  $$('form[data-placement-options]').forEach(form => {
    const start = $('[name=start_date]', form), end = $('[name=end_date]', form), subdivision = $('[name=subdivision_id]', form);
    const supervisor = $('[name=supervisor_id]', form), location = $('[name=attendance_location_id]', form);
    const submit = $('[type=submit]', form), error = $('[data-placement-options-error]', form);
    let entries = [];
    let revision = 0;
    const fillRelated = (supervisorId, locationId) => {
      const entry = entries.find(item => String(item.id) === subdivision.value);
      supervisor.replaceChildren(new Option(form.dataset.supervisorPlaceholder, ''));
      location.replaceChildren(new Option('Pilih lokasi presensi', ''));
      entry?.supervisors.forEach(item => supervisor.add(new Option(item.name, item.id)));
      entry?.locations.forEach(item => location.add(new Option(item.name, item.id)));
      supervisor.value = supervisorId ?? '';
      location.value = locationId ?? '';
    };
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
        subdivision.replaceChildren(new Option('Pilih sub-bidang', ''));
        entries.forEach(entry => {
          const label = entry.has_quota ? `sisa ${entry.remaining}` : 'kuota belum tersedia';
          const option = new Option(`${entry.division} / ${entry.name} (${label})`, entry.id);
          option.disabled = !entry.has_quota || entry.remaining < 1;
          subdivision.add(option);
        });
        const keep = [...subdivision.options].some(option => option.value === selected && !option.disabled);
        subdivision.value = keep ? selected : '';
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
    subdivision.addEventListener('change', () => fillRelated(supervisor.value, location.value));
  });

  const institution = $('#institution_id'), institutionName = $('#institution_name');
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
    document.addEventListener('click', event => {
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
    f.addEventListener('submit', event => {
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
