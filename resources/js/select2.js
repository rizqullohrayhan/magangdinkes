import $ from 'jquery';
import installSelect2 from 'select2';
import 'select2/dist/css/select2.css';
import 'select2-bootstrap-5-theme/dist/select2-bootstrap-5-theme.css';
import '../css/select2.css';
import id from './select2.id';

installSelect2(window, $);

const SEARCH_THRESHOLD = 8;
let nextSelectId = 0;
const selector = 'select[data-select2]';

/** Return the enhanced controls inside the supplied root, including the root itself. */
const controls = root => $(root).find(selector).addBack(selector);

/** Render quota text safely as a badge while retaining a readable native option. */
const quotaTemplate = item => {
    const { quota, optionLabel } = item.element?.dataset ?? {};
    if (!quota) return item.text;

    return $('<span class="select2-quota">').append(
        $('<span>').text(optionLabel),
        $('<span class="badge text-bg-secondary">').text(quota),
    );
};

/** Match the option text or the name of its parent division. */
const matchOption = (params, item) => {
    const term = params.term?.trim().toLocaleLowerCase('id');
    if (!term) return item;
    if (item.text?.toLocaleLowerCase('id').includes(term)) return item;
    if (!item.children) return null;

    const children = item.children.map(child => matchOption(params, child)).filter(Boolean);
    return children.length ? { ...item, children } : null;
};

/** Enhance native selects once and keep their existing native change listeners working. */
window.initSelect2 = (root = document) => {
    controls(root).each((_index, select) => {
        const element = $(select);
        if (element.data('select2')?.options) return;

        const previousLabel = select.previousElementSibling;
        if (previousLabel?.tagName === 'LABEL' && !previousLabel.htmlFor && !select.labels?.length) {
            select.id ||= 'select2-field-' + (++nextSelectId);
            previousLabel.htmlFor = select.id;
        }
        const label = select.getAttribute('aria-label') || select.labels?.[0]?.textContent.trim();
        const placeholder = select.dataset.placeholder
            ?? (select.options[0]?.value === '' ? select.options[0].text : undefined);
        const endpoint = select.dataset.ajaxUrl;
        const modal = select.closest('.modal');
        const options = {
            theme: 'bootstrap-5',
            width: '100%',
            language: id,
            placeholder,
            allowClear: !select.required && Boolean(placeholder) && select.dataset.allowClear !== 'false',
            minimumResultsForSearch: endpoint || select.hasAttribute('data-always-search') ? 0 : SEARCH_THRESHOLD,
            ...(modal && { dropdownParent: $(modal) }),
            ...(endpoint && {
                minimumInputLength: 2,
                ajax: {
                    url: endpoint,
                    delay: 250,
                    data: params => ({
                        q: params.term,
                        page: params.page ?? 1,
                        ...(select.dataset.lookupSubdivision && { subdivision_id: select.dataset.lookupSubdivision }),
                    }),
                },
            }),
            matcher: matchOption,
            templateResult: quotaTemplate,
            templateSelection: quotaTemplate,
        };
        // Select2 4.2 also looks up its instance under this name in the DOM dataset.
        const marker = select.getAttribute('data-select2');
        select.removeAttribute('data-select2');
        try {
            element.select2(options);
        } finally {
            select.setAttribute('data-select2', marker);
        }

        const instance = element.data('select2');
        const selection = instance.$selection;
        if (label) selection.attr('aria-label', label);
        if (select.classList.contains('is-invalid') || select.getAttribute('aria-invalid') === 'true') {
            selection.attr('aria-invalid', 'true');
            const description = select.getAttribute('aria-describedby');
            if (description) selection.attr('aria-describedby', description);
        }
        element.on('select2:open.simagangSelect', () => {
            const searchLabel = label ? 'Cari ' + label : 'Cari opsi';
            instance.dropdown.$search?.attr('aria-label', searchLabel);
            instance.selection.$search?.attr('aria-label', searchLabel);
        });
        element.on('change.simagangSelect', event => {
            if (!event.isTrigger) return;
            event.stopImmediatePropagation();
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        element.on('invalid.simagangSelect', () => selection.trigger('focus'));
    });
};

/** Remove generated markup and listeners before removing or rebuilding a select. */
window.destroySelect2 = root => {
    controls(root).each((_index, select) => {
        const element = $(select);
        if (element.data('select2')?.options) element.off('.simagangSelect').select2('destroy');
    });
};

$(function () {
    window.initSelect2();
    $(document).on('preDraw.dt', 'table[data-datatable]', event => {
        if (event.target === event.currentTarget) window.destroySelect2(event.currentTarget);
    });
    $(document).on('draw.dt', 'table[data-datatable]', event => window.initSelect2(event.currentTarget));
});
