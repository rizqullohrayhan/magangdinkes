(/** Display day-first dates while retaining the original controls for form data and filters. */ () => {
  /** Format the native ISO value for the visible field. */
  const displayDate = iso => iso.split('-').reverse().join('/');

  document.querySelectorAll('input[type="date"]').forEach(/** Enhance one native date field. */ (date, index) => {
    const wrapper = document.createElement('div');
    const group = document.createElement('div');
    const text = document.createElement('input');
    const labels = [...date.labels];

    wrapper.className = 'position-relative';
    group.className = 'input-group flex-nowrap';
    text.type = 'text';
    text.className = date.className;
    text.id = `date-display-${index}`;
    text.placeholder = 'dd/mm/yyyy';
    text.maxLength = 10;
    for (const attribute of ['aria-label', 'aria-labelledby', 'aria-describedby', 'aria-invalid']) {
      if (date.hasAttribute(attribute)) text.setAttribute(attribute, date.getAttribute(attribute));
    }
    if (labels.length === 0 && !text.hasAttribute('aria-labelledby') && !text.hasAttribute('aria-label')) {
      text.setAttribute('aria-label', date.previousElementSibling?.matches('label')
        ? date.previousElementSibling.textContent.trim() : 'Tanggal');
    }
    for (const label of labels) label.htmlFor = text.id;

    date.before(wrapper);
    wrapper.append(date, group);
    group.append(text);
    date.classList.add('visually-hidden');
    date.tabIndex = -1;
    date.setAttribute('aria-hidden', 'true');

    const calendar = document.createElement('button');
    calendar.type = 'button';
    calendar.className = 'btn btn-outline-secondary';
    calendar.setAttribute('aria-label', 'Pilih tanggal dari kalender');
    calendar.textContent = '📅';
    if (typeof date.showPicker === 'function') {
      group.append(calendar);
      calendar.addEventListener('click', /** Open the native calendar from the user's click. */ () => {
        try {
          date.showPicker();
        } catch {
          text.focus();
        }
      });
    }

    /** Copy native state and show validation errors on the focusable text input. */
    const validate = () => {
      text.disabled = date.disabled;
      text.readOnly = date.readOnly;
      text.required = date.required;
      calendar.disabled = date.disabled || date.readOnly;

      let message = '';
      if (text.value && !date.value) message = 'Masukkan tanggal yang valid dengan format dd/mm/yyyy.';
      else if (date.validity.rangeUnderflow) message = `Tanggal paling awal adalah ${displayDate(date.min)}.`;
      else if (date.validity.rangeOverflow) message = `Tanggal paling akhir adalah ${displayDate(date.max)}.`;
      else if (date.validity.stepMismatch) message = date.validationMessage;
      text.setCustomValidity(message);
    };

    /** Refresh the visible date after a calendar selection, reset, or programmatic update. */
    const syncDisplay = () => {
      text.value = displayDate(date.value);
      validate();
    };

    text.addEventListener('input', /** Update the ISO field and notify live filters when its value changes. */ () => {
      const parts = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(text.value.trim());
      const previous = date.value;
      date.value = parts ? `${parts[3]}-${parts[2]}-${parts[1]}` : '';
      validate();
      if (date.value !== previous) date.dispatchEvent(new Event('input', { bubbles: true }));
    });
    text.addEventListener('change', /** Notify existing quota and table listeners when a date edit is committed. */ () => {
      if (!text.validity.valid) return;
      date.dispatchEvent(new Event('change', { bubbles: true }));
    });
    date.addEventListener('change', syncDisplay);
    date.addEventListener('date:sync', syncDisplay);
    date.addEventListener('invalid', /** Use the visible input for feedback when native constraints fail. */ event => event.preventDefault());
    date.form?.addEventListener('reset', /** Refresh after the form restores its default ISO date. */ () => queueMicrotask(syncDisplay));
    window.addEventListener('pageshow', syncDisplay);

    new MutationObserver(validate).observe(date, {
      attributeFilter: ['disabled', 'readonly', 'required', 'min', 'max'],
    });
    syncDisplay();
  });
})();
