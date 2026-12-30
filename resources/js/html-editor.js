// html-editor.js - Function to initialize the HTML editor.

/**
 * Initialize the HTML editor using the Summernote library.
 *
 * Each field gets its editor once, also the fields of the rows that are added
 * later to a collection (the event `derafu-form:row-added`), so calling it
 * again does not repeat the editors. The editors of a row that is removed are
 * destroyed (the event `derafu-form:row-removed`): nothing of them is left in
 * the page. The dialogs of the editor are in the body of the page, out of the
 * form (`dialogsInBody`), so their controls are not sent. The editor of a field
 * that is disabled (by its own attribute or by a fieldset that contains it, as
 * the rules of the form do) is disabled too, while the field is. Summernote uses
 * the tooltips of Bootstrap, which Bootstrap gives to jQuery on
 * DOMContentLoaded: call it from then on.
 *
 * @param {string} selector - The selector for the HTML editor.
 * @param {object} options - The options for the HTML editor.
 */
function initHtmlEditor(selector = '.derafu-form-html-editor', options = {}) {
    prepareHtmlEditors(document, selector, options);
    document.addEventListener('derafu-form:row-added', event => {
        prepareHtmlEditors(event.target, selector, options);
    });
    document.addEventListener('derafu-form:row-removed', event => {
        event.target.querySelectorAll(selector).forEach(field => {
            if (htmlEditors.has(field)) {
                $(field).summernote('destroy');
                htmlEditors.delete(field);
            }
        });
    });
    new MutationObserver(() => {
        document.querySelectorAll(selector).forEach(field => {
            if (htmlEditors.has(field)) {
                followDisabled(field);
            }
        });
    }).observe(document, { subtree: true, attributes: true, attributeFilter: ['disabled'] });
}

/**
 * The fields that already have an editor.
 *
 * @type {WeakSet<Element>}
 */
const htmlEditors = new WeakSet();

/**
 * Whether the editor of each field is disabled.
 *
 * @type {WeakMap<Element, boolean>}
 */
const disabledEditors = new WeakMap();

/**
 * Disables or enables the editor of a field as the field is. Only a change is
 * applied: the editor itself changes the attribute `disabled` of its buttons.
 *
 * @param {Element} field - The field.
 */
function followDisabled(field) {
    const disabled = field.matches(':disabled');
    if (disabledEditors.get(field) === disabled) {
        return;
    }
    disabledEditors.set(field, disabled);
    $(field).summernote(disabled ? 'disable' : 'enable');
}

/**
 * Creates the editor of each field of a part of the page that has none.
 *
 * @param {ParentNode} root - Where the fields are.
 * @param {string} selector - The selector of the fields.
 * @param {object} options - The options for the HTML editor.
 */
function prepareHtmlEditors(root, selector, options) {
    const fields = [
        ...(root instanceof Element && root.matches(selector) ? [root] : []),
        ...root.querySelectorAll(selector),
    ];
    fields.forEach(field => {
        if (htmlEditors.has(field)) {
            return;
        }
        htmlEditors.add(field);

        const label = field.parentElement.querySelector('label');
        if (label) {
            label.style.display = 'none';
        }

        // Summernote hides the original control, and a hidden control can not be
        // focused: with `required` the browser would block the submit and show
        // nothing. The server asks for the value.
        field.required = false;

        // Summernote is a jQuery plugin and requires $ for initialization.
        $(field).summernote({ ...htmlEditorDefaults(field), ...options });
        disabledEditors.delete(field);
        followDisabled(field);
    });
}

/**
 * The default options of the editor of a field.
 *
 * @param {Element} field - The field.
 * @returns {object}
 */
function htmlEditorDefaults(field) {
    return {
        placeholder: '...',
        // The dialogs (link, image) are not in the form: they are not sent.
        dialogsInBody: true,
        height: Math.max(field.offsetHeight, 350),
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'underline', 'clear','strikethrough', 'superscript', 'subscript', 'fontname']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['fontsize', ['fontsize']],
            ['view', ['codeview']],
        ],
        callbacks: {
            onChange: function(contents) {
                field.value = contents;
            }
        }
    };
}

// Export the functions for use in other modules.
export { initHtmlEditor };
