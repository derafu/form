// range-input.js - The value that is shown next to a slider.

/**
 * Whether the event is already listened to.
 */
let listening = false;

/**
 * Keeps the value that is shown next to each slider equal to the value of the
 * slider while it is moved.
 *
 * The value is in an element with `data-range-value-for` and the id of the
 * slider, as the server draws it.
 *
 * The event is listened to in the document, so a slider that is added to the
 * page later (the row that is added to a collection) works too.
 */
export const RangeInput = {
    /**
     * Listens to the moves of the sliders of the page, once.
     */
    init() {
        if (listening) {
            return;
        }
        listening = true;

        document.addEventListener('input', event => {
            const input = event.target;
            if (!(input instanceof HTMLInputElement) || input.type !== 'range' || input.id === '') {
                return;
            }
            document.querySelectorAll('[data-range-value-for]').forEach(output => {
                if (output.dataset.rangeValueFor === input.id) {
                    output.textContent = input.value;
                }
            });
        });
    },
};
