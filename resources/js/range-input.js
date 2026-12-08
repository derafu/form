// range-input.js - The value that is shown next to a slider.

/**
 * Keeps the value that is shown next to each slider equal to the value of the
 * slider while it is moved.
 *
 * The value is in an element with `data-range-value-for` and the id of the
 * slider, as the server draws it.
 */
export const RangeInput = {
    /**
     * Initializes the values of the sliders of the page.
     *
     * @param {ParentNode} root - Where to look for the values.
     */
    init(root = document) {
        root.querySelectorAll('[data-range-value-for]').forEach(output => {
            const input = document.getElementById(output.dataset.rangeValueFor);
            if (!input || input.dataset.rangeInput === 'ready') {
                return;
            }
            input.dataset.rangeInput = 'ready';

            input.addEventListener('input', () => {
                output.textContent = input.value;
            });
        });
    },
};
