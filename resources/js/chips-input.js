// chips-input.js - The widget of a field of chips.

/**
 * Turns what is written in the input of a field of chips into chips.
 *
 * A chip is added with Enter or with a comma, and when the text is pasted each
 * part between commas or lines is a chip. The text that is left in the input
 * when the form is sent is a chip too. A text that is empty, that is already in
 * the field, or that is over the maximum of the field is not added. Backspace
 * in the empty input removes the last chip.
 *
 * Each chip has a hidden input (`name[]`), as the server draws it.
 */
export const ChipsInput = {
    /**
     * Initializes the fields of chips of the page.
     *
     * @param {ParentNode} root - Where to look for the fields.
     */
    init(root = document) {
        root.querySelectorAll('.derafu-form-chips-widget').forEach(widget => {
            if (widget.dataset.chipsInput === 'ready') {
                return;
            }
            widget.dataset.chipsInput = 'ready';

            const input = widget.querySelector('.derafu-form-chips-input');

            input.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ',') {
                    event.preventDefault();
                    ChipsInput.add(widget, input.value);
                    input.value = '';
                } else if (event.key === 'Backspace' && input.value === '') {
                    const chips = widget.querySelectorAll('.derafu-form-chip');
                    if (chips.length > 0) {
                        chips[chips.length - 1].remove();
                        ChipsInput.update(widget);
                    }
                }
            });

            input.addEventListener('paste', event => {
                const text = (event.clipboardData || window.clipboardData).getData('text');
                if (/[,\n]/.test(text)) {
                    event.preventDefault();
                    text.split(/[,\n]/).forEach(part => ChipsInput.add(widget, part));
                }
            });

            input.form?.addEventListener('submit', () => {
                ChipsInput.add(widget, input.value);
                input.value = '';
            });

            ChipsInput.update(widget);
        });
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
        remove.setAttribute('aria-label', '×');
        remove.addEventListener('click', () => ChipsInput.remove(remove));

        chip.append(label, hidden, remove);
        widget.insertBefore(chip, widget.querySelector('.derafu-form-chips-input'));
        ChipsInput.update(widget);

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
