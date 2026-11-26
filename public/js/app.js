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

  // HR acceptance/edit forms keep choices aligned with the subdivision and quota for the selected period.
  $$('form[data-placement-options]').forEach(form => {
    const start = $('[name=start_date]', form), end = $('[name=end_date]', form), subdivision = $('[name=subdivision_id]', form);
    const supervisor = $('[name=supervisor_id]', form), location = $('[name=attendance_location_id]', form);
    const fillRelated = entry => {
      supervisor.replaceChildren(new Option('Pilih pembina', ''));
      location.replaceChildren(new Option('Pilih lokasi presensi', ''));
      entry?.supervisors.forEach(item => supervisor.add(new Option(item.name, item.id)));
      entry?.locations.forEach(item => location.add(new Option(item.name, item.id)));
      if (form.dataset.defaultSupervisor) supervisor.value = form.dataset.defaultSupervisor;
      if (form.dataset.defaultLocation) location.value = form.dataset.defaultLocation;
    };
    const refresh = async () => {
      if (!start?.value || !end?.value || end.value <= start.value) return;
      const url = new URL(form.dataset.placementOptions, window.location.origin);
      url.searchParams.set('start_date', start.value); url.searchParams.set('end_date', end.value);
      if (form.dataset.placementId) url.searchParams.set('placement_id', form.dataset.placementId);
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!response.ok) return;
      const entries = (await response.json()).subdivisions, wanted = subdivision.value || form.dataset.defaultSubdivision;
      subdivision.replaceChildren(new Option('Pilih sub-bidang', ''));
      entries.forEach(entry => {
        const label = entry.has_quota ? (entry.remaining > 0 ? `sisa ${entry.remaining}` : 'kuota penuh') : 'kuota belum tersedia';
        const option = new Option(`${entry.division} · ${entry.name} (${label})`, entry.id);
        option.disabled = !entry.has_quota || entry.remaining < 1;
        subdivision.add(option);
      });
      const selected = entries.find(entry => String(entry.id) === String(wanted) && entry.has_quota && entry.remaining > 0)
        || entries.find(entry => entry.has_quota && entry.remaining > 0);
      if (selected) subdivision.value = selected.id;
      fillRelated(entries.find(entry => String(entry.id) === subdivision.value));
    };
    start?.addEventListener('change', refresh); end?.addEventListener('change', refresh);
    subdivision?.addEventListener('change', async () => {
      const url = new URL(form.dataset.placementOptions, window.location.origin);
      url.searchParams.set('start_date', start.value); url.searchParams.set('end_date', end.value);
      if (form.dataset.placementId) url.searchParams.set('placement_id', form.dataset.placementId);
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      if (response.ok) fillRelated((await response.json()).subdivisions.find(entry => String(entry.id) === subdivision.value));
    });
    refresh();
  });

  const institution = $('#institution_id'), institutionName = $('#institution_name');
  const syncInstitution = () => {
    if (!institution || !institutionName) return;
    institutionName.disabled = institution.value !== '';
    if (institution.value) institutionName.value = '';
  };
  institution?.addEventListener('change', syncInstitution); syncInstitution();

  // Modal setujui/tolak
  const m = $('#decision-modal');
  if (m) {
    const f = $('form', m), reason = $('#dm-reason', m), err = $('#dm-err', m), place = $('#dm-place', m), sel = $('#dm-field', m);
    const modal = bootstrap.Modal.getOrCreateInstance(m);
    const close = () => modal.hide();
    $$('[data-decision]').forEach(btn => btn.addEventListener('click', () => {
      const rej = btn.dataset.decision === 'reject', pil = btn.dataset.placement;
      $('#dm-decision').value = btn.dataset.decision; $('#dm-subject').value = btn.dataset.subject;
      $('#dm-title').textContent = (rej ? 'Tolak: ' : 'Setujui: ') + btn.dataset.subject;
      $('#dm-rl').textContent = rej ? 'Alasan penolakan (wajib)' : 'Catatan (opsional)';
      $('#dm-ok').className = 'btn ' + (rej ? 'btn-danger' : 'btn-primary'); $('#dm-ok').textContent = rej ? 'Tolak' : 'Setujui';
      reason.value = ''; err.textContent = '';
      place.hidden = rej || !pil; sel.disabled = place.hidden;
      if (!place.hidden) {
        const opt = $$('option', sel).find(o => o.value === pil), full = !opt || opt.dataset.full === '1';
        $('#dm-pil').textContent = pil; $('#dm-pilinfo').innerHTML = full ? '<span class="badge text-bg-danger">Kuota penuh</span>' : '<span class="badge text-bg-success">Tersedia</span>';
        $('#dm-same').disabled = full; $('#dm-same').checked = !full; $('#dm-other').checked = full;
        sel.disabled = !full; if (!full) sel.value = pil;
        if (full) sel.value = ($$('option', sel).find(o => !o.disabled) || {}).value;
      }
      modal.show(); (rej ? reason : $('#dm-ok')).focus();
    }));
    $$('input[name=place_mode]', m).forEach(r => r.addEventListener('change', () => { sel.disabled = $('#dm-same').checked; if ($('#dm-same').checked) sel.value = $('#dm-pil').textContent; }));
    f.addEventListener('submit', e => { if ($('#dm-decision').value === 'reject' && !reason.value.trim()) { e.preventDefault(); err.textContent = 'Alasan wajib diisi.'; } else if (!place.hidden) { sel.disabled = false; } });
    $('#dm-cancel').addEventListener('click', close);
  }

  // Kanban (client-side; simpan perpindahan lewat endpoint saat integrasi, mis. PATCH /tasks/{id})
  let drag; const cnt = () => $$('.col').forEach(c => $('h4 span', c).textContent = $$('.kc', c).length);
  $$('.kc').forEach(c => c.addEventListener('dragstart', () => drag = c));
  $$('.col').forEach(c => { c.addEventListener('dragover', e => e.preventDefault()); c.addEventListener('drop', e => { e.preventDefault(); if (drag) { $('.cl', c).appendChild(drag); cnt(); } }); });
  document.addEventListener('click', e => { const v = e.target.closest('[data-mv]'); if (!v) return; const c = v.closest('.kc'), cs = $$('.col'), i = cs.indexOf(c.closest('.col')) + +v.dataset.mv; if (cs[i]) { $('.cl', cs[i]).appendChild(c); cnt(); } });

  // Slider radius, bobot nilai, skor tertimbang, kunci
  const rs = $('#rs'); if (rs) { const u = () => { $('#rv').textContent = rs.value; $('#rc').style.width = $('#rc').style.height = rs.value * 0.35 + 'px'; }; rs.addEventListener('input', u); u(); }
  const wb = $$('.wb'); if (wb.length) { const u = () => { const s = wb.reduce((a, i) => a + +i.value, 0); $('#wt').innerHTML = s === 100 ? '<span class="badge text-bg-success">Total 100%</span>' : '<span class="badge text-bg-danger">Total ' + s + '% (harus 100)</span>'; }; wb.forEach(i => i.addEventListener('input', u)); u(); }
  const sc = $$('.sc[data-w]'); if (sc.length) { const u = () => { $('#tot').textContent = sc.reduce((a, i) => a + i.value * i.dataset.w / 100, 0).toFixed(1); }; sc.forEach(i => i.addEventListener('input', u)); u(); $('#lk')?.addEventListener('click', () => { sc.forEach(i => i.disabled = true); $('#lk').disabled = true; $('#lst').innerHTML = '<span class="badge text-bg-secondary">Terkunci</span>'; }); }
})();
