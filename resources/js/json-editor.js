// json-editor.js - Function to initialize the JSON editor.

/**
 * The editors that were initialized, by the field that each one replaces.
 *
 * @type {WeakMap<Element, object>}
 */
const editors = new WeakMap();

/**
 * What each editor is created with: its container, its options, and whether it
 * is disabled.
 *
 * @type {WeakMap<Element, {container: HTMLElement, options: object, disabled: boolean}>}
 */
const setups = new WeakMap();

/**
 * Initialize the JSON editor using the JSONEditor library.
 *
 * Each field gets its editor once, also the fields of the rows that are added
 * later to a collection (the event `derafu-form:row-added`), so calling it
 * again does not repeat the editors. The editors of a row that is removed are
 * destroyed (the event `derafu-form:row-removed`). The editor of a field that is
 * disabled (by its own attribute or by a fieldset that contains it, as the rules
 * of the form do) can not be edited and has no menu, while the field is.
 *
 * @param {string} selector - The selector for the input(s) to replace.
 * @param {object} options  - The options for the JSON editor.
 */
function initJsonEditor(selector = '.derafu-form-json-editor', options) {
    // Build the default options.
    const defaultOptions = {
        language: 'en',
        modes: ['tree', 'code', 'preview'],
        mode: 'code',
        showErrorTable: ['code', 'preview'],
        enableSort: false,
        enableTransform: false,
        onError: function(err) {
            console.error('JSONEditor error:', err);
        },
    };

    // Merge the default options with the provided options.
    if (options === undefined) {
        options = defaultOptions;
    } else {
        options = { ...defaultOptions, ...options };
    }

    prepareJsonEditors(document, selector, options);
    document.addEventListener('derafu-form:row-added', event => {
        prepareJsonEditors(event.target, selector, options);
    });
    document.addEventListener('derafu-form:row-removed', event => {
        event.target.querySelectorAll(selector).forEach(field => {
            editors.get(field)?.destroy();
            editors.delete(field);
            setups.delete(field);
        });
    });
    new MutationObserver(() => {
        document.querySelectorAll(selector).forEach(field => {
            if (editors.has(field)) {
                followDisabled(field);
            }
        });
    }).observe(document, { subtree: true, attributes: true, attributeFilter: ['disabled'] });
}

/**
 * The options of the editor of a field: the ones that it was given, in a mode,
 * and without edition nor menu when the field is disabled.
 *
 * @param {object} options - The options of the editor.
 * @param {string} mode - The mode of the editor.
 * @param {boolean} disabled - Whether the field is disabled.
 * @returns {object}
 */
function editorOptions(options, mode, disabled) {
    return disabled
        ? { ...options, mode, onEditable: () => false, mainMenuBar: false }
        : { ...options, mode };
}

/**
 * Creates the editor of a field again when the field is disabled or enabled,
 * in the same mode and with the same text: the editor takes whether it can be
 * edited when it is created (as when it changes its mode). Only a change is
 * applied: the editor itself changes the attribute `disabled` of its buttons.
 *
 * @param {Element} field - The field.
 */
function followDisabled(field) {
    const setup = setups.get(field);
    const disabled = field.matches(':disabled');
    if (setup === undefined || setup.disabled === disabled) {
        return;
    }
    setup.disabled = disabled;

    const current = editors.get(field);
    const mode = current.getMode();
    const text = current.getText();
    current.destroy();

    const editor = new JSONEditor(setup.container, editorOptions(setup.options, mode, disabled));
    editor.setText(text);
    editors.set(field, editor);
}

/**
 * Creates the editor of each field of a part of the page that has none.
 *
 * @param {ParentNode} root - Where the fields are.
 * @param {string} selector - The selector of the fields.
 * @param {object} options - The options for the JSON editor.
 */
function prepareJsonEditors(root, selector, options) {
    const fields = [
        ...(root instanceof Element && root.matches(selector) ? [root] : []),
        ...root.querySelectorAll(selector),
    ];
    fields.forEach(function(field) {
        if (editors.has(field)) {
            return;
        }

        // Parse the current value of the field as the initial JSON content.
        // Fall back to an empty object if the value is empty or invalid.
        let initialJson = {};
        const rawValue = field.value.trim();
        if (rawValue) {
            try {
                initialJson = JSON.parse(rawValue);
            } catch (e) {
                console.warn('initJsonEditor: could not parse initial JSON value.', e);
            }
        }

        // Create the container div and insert it right after the field.
        const container = document.createElement('div');
        container.classList.add('derafu-form-json-editor-container');

        // Match the container height to the field's rendered height (which
        // already reflects the "rows" attribute plus padding/border).
        const minHeight = 350;
        const fieldHeight = field.offsetHeight || 0;
        container.style.height = Math.max(fieldHeight, minHeight) + 'px';

        field.insertAdjacentElement('afterend', container);

        // Hide the original field (kept in the DOM so the form can submit it).
        field.style.display = 'none';

        // A hidden control can not be focused, so with `required` the browser
        // would block the submit and show nothing. The server asks for the value.
        field.required = false;

        // Hide the label if it exists, by looking for a label child within the
        // field's parent element.
        const label = field.parentElement.querySelector('label');
        if (label) {
            label.style.display = 'none';
        }

        // Build the options with the onChange callback wired to sync the field.
        const fieldOptions = {
            ...options,
            onChange: function() {
                try {
                    // Get the current JSON from the editor and write it back.
                    const json = editors.get(field).get();
                    field.value = JSON.stringify(json);
                } catch (e) {
                    // The content may be temporarily invalid while the user is typing
                    // (especially in 'code' mode). Silently ignore until it's valid.
                }

                // If the caller also supplied an onChange, invoke it too.
                if (typeof options.onChange === 'function') {
                    options.onChange.apply(this, arguments);
                }
            },
        };

        // Initialize JSONEditor on the container div.
        const disabled = field.matches(':disabled');
        setups.set(field, { container, options: fieldOptions, disabled });
        const editor = new JSONEditor(container, editorOptions(fieldOptions, fieldOptions.mode, disabled), initialJson);
        editors.set(field, editor);
    });
}

/**
 * Get the JSONEditor instance that replaces a field.
 *
 * @param {Element} field - The field (input or textarea) that was replaced.
 * @returns {object|undefined} The editor, or undefined if the field has none.
 */
function getJsonEditor(field) {
    return editors.get(field);
}

/**
 * Set the content of the editor that replaces a field.
 *
 * The editor does not notify the changes that are made by code, so the field is
 * updated here as well: the form submits what the field has.
 *
 * @param {Element} field - The field (input or textarea) that was replaced.
 * @param {*} json - The JSON value to show in the editor.
 * @throws {Error} If the field has no editor.
 */
function setJsonEditorValue(field, json) {
    const editor = editors.get(field);
    if (editor === undefined) {
        throw new Error('setJsonEditorValue: the field has no JSON editor.');
    }

    editor.set(json);
    field.value = JSON.stringify(json);
}

// Export the functions for use in other modules.
export { initJsonEditor, getJsonEditor, setJsonEditorValue };
