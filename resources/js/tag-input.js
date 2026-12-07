// tag-input.js - The widget of a field of tags.

/**
 * Turns what is written in the input of a field of tags into tags.
 *
 * A tag is added with Enter or with a comma, and when the text is pasted each
 * part between commas or lines is a tag. The text that is left in the input
 * when the form is sent is a tag too. A tag that is empty, that is already in
 * the field, or that is over the maximum of the field is not added. Backspace
 * in the empty input removes the last tag.
 *
 * Each tag is a chip with a hidden input (`name[]`), as the server draws it.
 */
export const TagInput = {
    /**
     * Initializes the fields of tags of the page.
     *
     * @param {ParentNode} root - Where to look for the fields.
     */
    init(root = document) {
        root.querySelectorAll('.derafu-form-tag-widget').forEach(widget => {
            if (widget.dataset.tagInput === 'ready') {
                return;
            }
            widget.dataset.tagInput = 'ready';

            const input = widget.querySelector('.derafu-form-tag-input');

            input.addEventListener('keydown', event => {
                if (event.key === 'Enter' || event.key === ',') {
                    event.preventDefault();
                    TagInput.add(widget, input.value);
                    input.value = '';
                } else if (event.key === 'Backspace' && input.value === '') {
                    const chips = widget.querySelectorAll('.derafu-form-tag');
                    if (chips.length > 0) {
                        chips[chips.length - 1].remove();
                        TagInput.update(widget);
                    }
                }
            });

            input.addEventListener('paste', event => {
                const text = (event.clipboardData || window.clipboardData).getData('text');
                if (/[,\n]/.test(text)) {
                    event.preventDefault();
                    text.split(/[,\n]/).forEach(part => TagInput.add(widget, part));
                }
            });

            input.form?.addEventListener('submit', () => {
                TagInput.add(widget, input.value);
                input.value = '';
            });

            TagInput.update(widget);
        });
    },

    /**
     * Adds a tag to a field.
     *
     * @param {HTMLElement} widget - The field of tags.
     * @param {string} text - The text of the tag.
     * @returns {boolean} Whether the tag was added.
     */
    add(widget, text) {
        const tag = text.trim();
        if (tag === '' || TagInput.values(widget).includes(tag)) {
            return false;
        }

        const max = widget.dataset.maxItems;
        if (max !== '' && TagInput.values(widget).length >= parseInt(max)) {
            return false;
        }

        const chip = document.createElement('span');
        chip.className = 'derafu-form-tag badge d-inline-flex align-items-center text-bg-secondary';

        const label = document.createElement('span');
        label.className = 'derafu-form-tag-text';
        label.textContent = tag;

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = widget.dataset.name + '[]';
        hidden.value = tag;

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn-close btn-close-white ms-1';
        remove.style.fontSize = '.6em';
        remove.setAttribute('aria-label', '×');
        remove.addEventListener('click', () => TagInput.remove(remove));

        chip.append(label, hidden, remove);
        widget.insertBefore(chip, widget.querySelector('.derafu-form-tag-input'));
        TagInput.update(widget);

        return true;
    },

    /**
     * Removes the tag of a button of a chip.
     *
     * @param {HTMLElement} button - The button of the chip.
     */
    remove(button) {
        const widget = button.closest('.derafu-form-tag-widget');
        button.closest('.derafu-form-tag').remove();
        TagInput.update(widget);
    },

    /**
     * The tags of a field.
     *
     * @param {HTMLElement} widget - The field of tags.
     * @returns {string[]}
     */
    values(widget) {
        return Array.from(widget.querySelectorAll('.derafu-form-tag input[type="hidden"]'))
            .map(hidden => hidden.value);
    },

    /**
     * Keeps the input required while a field that requires tags has none, and
     * disabled while the field has the maximum of tags.
     *
     * @param {HTMLElement} widget - The field of tags.
     */
    update(widget) {
        const input = widget.querySelector('.derafu-form-tag-input');
        const count = TagInput.values(widget).length;
        const max = widget.dataset.maxItems;

        input.required = widget.dataset.required === '1' && count === 0;
        input.disabled = max !== '' && count >= parseInt(max);
    },
};
