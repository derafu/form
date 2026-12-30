// chips-input.js - The widget of a field of chips.

/**
 * Whether the events are already listened to.
 */
let listening = false;

/**
 * The input where the texts of a field of chips are written, if the target of
 * an event is one.
 *
 * @param {EventTarget} target - The target of the event.
 * @returns {HTMLInputElement|null}
 */
function chipsInputOf(target) {
    return target instanceof HTMLInputElement && target.matches('.derafu-form-chips-input')
        ? target
        : null;
}

/**
 * Turns what is written in the input of a field of chips into chips.
 *
 * A chip is added with Enter or with a comma, and when the text is pasted each
 * part between commas or lines is a chip. The text that is left in the input
 * when the form is sent is a chip too. A text that is empty, that is already in
 * the field, or that is over the maximum of the field is not added. Backspace
 * in the empty input removes the last chip.
 *
 * Each chip has a hidden input (`name[]`) and a button that removes it, whose
 * name says which chip it removes, as the server draws them. When a chip
 * is added or removed, the input sends the event `change`, as a control does
 * when its value changes (the rules of the form follow it).
 *
 * The events are listened to in the document, so a field of chips that is added
 * to the page later (the row that is added to a collection) works too.
 */
export const ChipsInput = {
    /**
     * Listens to the events of the fields of chips, once, and updates the state
     * of the fields that are in the page.
     *
     * @param {ParentNode} root - Where to look for the fields to update.
     */
    init(root = document) {
        if (!listening) {
            listening = true;

            document.addEventListener('keydown', event => {
                const input = chipsInputOf(event.target);
                if (input === null) {
                    return;
                }
                const widget = input.closest('.derafu-form-chips-widget');

                if (event.key === 'Enter' || event.key === ',') {
                    event.preventDefault();
                    ChipsInput.add(widget, input.value);
                    input.value = '';
                } else if (event.key === 'Backspace' && input.value === '') {
                    const chips = widget.querySelectorAll('.derafu-form-chip');
                    if (chips.length > 0) {
                        ChipsInput.remove(chips[chips.length - 1].querySelector('button'));
                    }
                }
            });

            document.addEventListener('paste', event => {
                const input = chipsInputOf(event.target);
                if (input === null) {
                    return;
                }
                const text = (event.clipboardData || window.clipboardData).getData('text');
                if (/[,\n]/.test(text)) {
                    event.preventDefault();
                    const widget = input.closest('.derafu-form-chips-widget');
                    text.split(/[,\n]/).forEach(part => ChipsInput.add(widget, part));
                }
            });

            // In the capture, so the chips are in the form before the listeners
            // of the form itself see the submission.
            document.addEventListener('submit', event => {
                Array.from(event.target.elements).forEach(element => {
                    const input = chipsInputOf(element);
                    if (input !== null) {
                        ChipsInput.add(input.closest('.derafu-form-chips-widget'), input.value);
                        input.value = '';
                    }
                });
            }, true);
        }

        root.querySelectorAll('.derafu-form-chips-widget').forEach(widget => ChipsInput.update(widget));
    },

    /**
     * Adds a chip to a field.
     *
     * @param {HTMLElement} widget - The field of chips.
     * @param {string} text - The text of the chip.
     * @returns {boolean} Whether the chip was added.
     */
    add(widget, text) {
        const value = text.trim();
        if (value === '' || ChipsInput.values(widget).includes(value)) {
            return false;
        }

        const max = widget.dataset.maxItems;
        if (max !== '' && ChipsInput.values(widget).length >= parseInt(max)) {
            return false;
        }

        const chip = document.createElement('span');
        chip.className = 'derafu-form-chip badge d-inline-flex align-items-center text-bg-secondary';

        const label = document.createElement('span');
        label.className = 'derafu-form-chip-text';
        label.textContent = value;

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = widget.dataset.name + '[]';
        hidden.value = value;

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn-close btn-close-white ms-1';
        remove.style.fontSize = '.6em';
        // The name of the button says which chip it removes: the server gives
        // it with the placeholder {value} (a function, so that a "$" in the
        // text is kept as it is).
        const name = (widget.dataset.removeLabel ?? '').replaceAll('{value}', () => value);
        remove.setAttribute('aria-label', name);
        remove.title = name;
        remove.addEventListener('click', () => ChipsInput.remove(remove));

        chip.append(label, hidden, remove);
        widget.insertBefore(chip, widget.querySelector('.derafu-form-chips-input'));
        ChipsInput.update(widget);
        ChipsInput.changed(widget);

        return true;
    },

    /**
     * Removes the chip of a button.
     *
     * @param {HTMLElement} button - The button of the chip.
     */
    remove(button) {
        const widget = button.closest('.derafu-form-chips-widget');
        button.closest('.derafu-form-chip').remove();
        ChipsInput.update(widget);
        ChipsInput.changed(widget);
    },

    /**
     * Sends the event `change` from the input of a field whose chips changed.
     *
     * @param {HTMLElement} widget - The field of chips.
     */
    changed(widget) {
        widget.querySelector('.derafu-form-chips-input')
            .dispatchEvent(new Event('change', { bubbles: true }));
    },

    /**
     * The values of the chips of a field.
     *
     * @param {HTMLElement} widget - The field of chips.
     * @returns {string[]}
     */
    values(widget) {
        return Array.from(widget.querySelectorAll('.derafu-form-chip input[type="hidden"]'))
            .map(hidden => hidden.value);
    },

    /**
     * Keeps the input required while a field that requires chips has none, and
     * disabled while the field has the maximum of chips.
     *
     * @param {HTMLElement} widget - The field of chips.
     */
    update(widget) {
        const input = widget.querySelector('.derafu-form-chips-input');
        const count = ChipsInput.values(widget).length;
        const max = widget.dataset.maxItems;

        input.required = widget.dataset.required === '1' && count === 0;
        input.disabled = max !== '' && count >= parseInt(max);
    },
};
