import { installOnce, onElementAdded } from './helpers';

const SLIDER = '.ea-slider-input';

// the filled part of the track of <twig:ea:Slider> and its optional value output; Firefox
// paints the fill natively, other browsers read it from a CSS property (setProperty() is
// allowed under a strict CSP, unlike inline style attributes)
const update = (input) => {
    const min = Number(input.min || 0);
    const max = Number(input.max || 100);
    const fill = max > min ? (Number(input.value) - min) / (max - min) : 0;
    input.style.setProperty('--ea-slider-fill', String(fill));

    const output = input.closest('.ea-slider')?.querySelector('.ea-slider-value');
    if (output) {
        const decimals = output.dataset.eaSliderDecimals;
        output.value =
            undefined === decimals ? input.value : String(Number(Number(input.value).toFixed(Number(decimals))));
    }
};

export function initSliders() {
    installOnce('slider', () => {
        const onValueChange = (event) => {
            if (event.target.matches?.(SLIDER)) {
                update(event.target);
            }
        };
        document.addEventListener('input', onValueChange);
        document.addEventListener('change', onValueChange);

        // the 'reset' event fires before the form restores its initial values; sliders can be
        // outside of their form (thanks to the 'form' attribute)
        document.addEventListener('reset', (event) =>
            setTimeout(() => {
                document.querySelectorAll(SLIDER).forEach((input) => {
                    if (input.form === event.target) {
                        update(input);
                    }
                });
            })
        );

        onElementAdded(SLIDER, update);
    });
}
