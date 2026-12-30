// checkboxes-widget.js - The search and the boxes that check all of a field of checkboxes.

/**
 * Whether the events are already listened to.
 */
let listening = false;

/**
 * The text that is compared in the search: in lower case and without accents,
 * so "configuracion" finds "Configuración".
 *
 * @param {string} text - The text.
 * @returns {string}
 */
function normalize(text) {
    return text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
}

/**
 * The checkboxes of the options of a field (the ones with a name: the search
 * and the boxes that check all have none).
 *
 * @param {ParentNode} root - The field, or one of its groups.
 * @returns {HTMLInputElement[]}
 */
function optionsOf(root) {
    return Array.from(root.querySelectorAll('input[type="checkbox"][name]'));
}

/**
 * The options that a box that checks all changes: the ones that are visible
 * (the search did not hide them) and enabled.
 *
 * @param {ParentNode} root - The field, or one of its groups.
 * @returns {HTMLInputElement[]}
 */
function targetsOf(root) {
    // `:disabled`, so an option of a disabled fieldset is disabled too.
    return optionsOf(root).filter(option => !option.matches(':disabled') && !option.closest('[hidden]'));
}

/**
 * Puts a box that checks all in the state of its options: checked when all of
 * them are, half when some are, and empty when none is.
 *
 * @param {HTMLInputElement|null} box - The box.
 * @param {HTMLInputElement[]} targets - Its options.
 */
function reflect(box, targets) {
    if (box === null) {
        return;
    }
    const checked = targets.filter(option => option.checked).length;
    box.checked = targets.length > 0 && checked === targets.length;
    box.indeterminate = checked > 0 && checked < targets.length;
}

/**
 * The search and the boxes that check all of the fields of checkboxes.
 *
 * The search filters the options by their label: every word that is written
 * must be in it, without minding upper case nor accents. The options that do
 * not match are hidden (they are still sent if they are checked), and so are
 * the groups without a visible option. Enter does not send the form and Escape
 * clears the search.
 *
 * The box that checks all (and the one of each group) checks or unchecks the
 * visible options that are enabled, and shows their state: checked, half or
 * empty. Each option that it changes sends the event `change`, as when it is
 * clicked (the rules of the form follow it). The count shows how many options
 * are checked of all of them, hidden ones included.
 *
 * The events are listened to in the document, so a field that is added to the
 * page later (the row that is added to a collection) works too.
 */
export const CheckboxesWidget = {
    /**
     * Listens to the events of the fields of checkboxes, once, and updates the
     * state of the fields that are in the page.
     *
     * @param {ParentNode} root - Where to look for the fields to update.
     */
    init(root = document) {
        if (!listening) {
            listening = true;

            document.addEventListener('input', event => {
                const search = event.target;
                if (search instanceof HTMLInputElement && search.matches('.derafu-form-checkboxes-search')) {
                    CheckboxesWidget.filter(search.closest('.derafu-form-checkboxes-widget'));
                }
            });

            document.addEventListener('keydown', event => {
                const search = event.target;
                if (!(search instanceof HTMLInputElement) || !search.matches('.derafu-form-checkboxes-search')) {
                    return;
                }
                if (event.key === 'Enter') {
                    event.preventDefault();
                } else if (event.key === 'Escape' && search.value !== '') {
                    event.preventDefault();
                    search.value = '';
                    CheckboxesWidget.filter(search.closest('.derafu-form-checkboxes-widget'));
                }
            });

            document.addEventListener('change', event => {
                const input = event.target;
                if (!(input instanceof HTMLInputElement)) {
                    return;
                }
                const widget = input.closest('.derafu-form-checkboxes-widget');
                if (widget === null) {
                    return;
                }
                if (input.matches('.derafu-form-checkboxes-all')) {
                    CheckboxesWidget.check(targetsOf(widget), input.checked);
                } else if (input.matches('.derafu-form-checkboxes-group-all')) {
                    CheckboxesWidget.check(targetsOf(input.closest('.derafu-form-checkboxes-group')), input.checked);
                }
                CheckboxesWidget.update(widget);
            });

            // After the reset, when the controls already have their values.
            document.addEventListener('reset', event => {
                const form = event.target;
                setTimeout(() => form.querySelectorAll('.derafu-form-checkboxes-widget').forEach(widget => {
                    const search = widget.querySelector('.derafu-form-checkboxes-search');
                    if (search !== null) {
                        search.value = '';
                    }
                    CheckboxesWidget.filter(widget);
                }));
            });
        }

        root.querySelectorAll('.derafu-form-checkboxes-widget').forEach(widget => CheckboxesWidget.update(widget));
    },

    /**
     * Checks or unchecks options, and sends `change` from each one that
     * changed.
     *
     * @param {HTMLInputElement[]} options - The options.
     * @param {boolean} checked - Whether they are checked.
     */
    check(options, checked) {
        options.filter(option => option.checked !== checked).forEach(option => {
            option.checked = checked;
            option.dispatchEvent(new Event('change', { bubbles: true }));
        });
    },

    /**
     * Shows the options of a field that match its search, and hides the rest.
     *
     * @param {HTMLElement} widget - The field of checkboxes.
     */
    filter(widget) {
        const search = widget.querySelector('.derafu-form-checkboxes-search');
        const words = normalize(search?.value ?? '').split(/\s+/).filter(word => word !== '');

        let visible = 0;
        optionsOf(widget).forEach(option => {
            const label = widget.querySelector(`label[for="${CSS.escape(option.id)}"]`);
            const text = normalize(label?.textContent ?? '');
            const matches = words.every(word => text.includes(word));
            option.closest('.form-check').hidden = !matches;
            visible += matches ? 1 : 0;
        });

        widget.querySelectorAll('.derafu-form-checkboxes-group').forEach(group => {
            group.hidden = optionsOf(group).every(option => option.closest('.form-check').hidden);
        });

        const empty = widget.querySelector('.derafu-form-checkboxes-empty');
        if (empty !== null) {
            empty.hidden = visible > 0;
        }

        CheckboxesWidget.update(widget);
    },

    /**
     * Puts the boxes that check all and the count of a field in the state of
     * its options.
     *
     * @param {HTMLElement} widget - The field of checkboxes.
     */
    update(widget) {
        reflect(widget.querySelector('.derafu-form-checkboxes-all'), targetsOf(widget));
        widget.querySelectorAll('.derafu-form-checkboxes-group').forEach(group => {
            reflect(group.querySelector('.derafu-form-checkboxes-group-all'), targetsOf(group));
        });

        const count = widget.querySelector('.derafu-form-checkboxes-count');
        if (count !== null) {
            const options = optionsOf(widget);
            count.textContent = `${options.filter(option => option.checked).length}/${options.length}`;
        }
    },
};
