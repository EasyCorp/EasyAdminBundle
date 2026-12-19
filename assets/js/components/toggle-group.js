import { installOnce } from './helpers';

const ITEM = 'button.ea-toggle-group-item[aria-pressed]';

// toggle group items rendered as buttons store their state in 'aria-pressed' (items rendered
// as links or native inputs need no JavaScript); in groups that allow a single pressed item,
// pressing one item releases the others, and pressing the pressed item releases it too
export function initToggleGroups() {
    installOnce('toggle-group', () => {
        document.addEventListener('click', (event) => {
            const item = event.target.closest?.(ITEM);
            // a canceled click means that some other code doesn't want the item to change, like
            // calling preventDefault() on the click of a native checkbox
            if (!item || item.disabled || event.defaultPrevented) {
                return;
            }

            const group = item.closest('[data-ea-toggle-group]');
            const pressed = 'true' !== item.getAttribute('aria-pressed');
            if (pressed && 'single' === group?.dataset.eaToggleGroup) {
                pressedItems(group).forEach((otherItem) => otherItem.setAttribute('aria-pressed', 'false'));
            }

            item.setAttribute('aria-pressed', pressed ? 'true' : 'false');
            const values = (group ? pressedItems(group) : pressed ? [item] : []).map(({ value }) => value);
            item.dispatchEvent(
                new CustomEvent('ea.toggle-group.change', {
                    bubbles: true,
                    detail: { item, group, pressed, value: item.value, values },
                })
            );
        });
    });
}

// the items of other groups nested inside the group are ignored
function pressedItems(group) {
    return [...group.querySelectorAll(`${ITEM}[aria-pressed="true"]`)].filter(
        (item) => item.closest('[data-ea-toggle-group]') === group
    );
}
