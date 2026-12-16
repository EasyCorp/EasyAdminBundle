import { installOnce, onElementAdded } from './helpers';

// copies a text to the clipboard when clicking an element with a 'data-ea-copy-value'
// attribute (the text to copy) or a 'data-ea-copy-target' attribute (the CSS selector of the
// element to copy), like the buttons rendered by the CopyButton component
const TRIGGER_SELECTOR = '[data-ea-copy-value], [data-ea-copy-target]';
const COPIED_CLASS = 'ea-copy-button-copied';
const FAILED_CLASS = 'ea-copy-button-failed';
const STATE_DURATION = 2000;
const resetTimeouts = new WeakMap();
const lastCopies = new WeakMap();

export function initCopyButtons() {
    installOnce('copy-button', () => {
        document.addEventListener('click', (event) => {
            const trigger = event.target.closest?.(TRIGGER_SELECTOR);
            if (!trigger || trigger.matches(':disabled, [disabled], [aria-disabled="true"]')) {
                return;
            }

            // copy buttons rendered as links, or inside links, copy the text without navigating
            if (null !== trigger.closest('a[href]')) {
                event.preventDefault();
            }

            const text = textToCopy(trigger);
            const copyId = {};
            lastCopies.set(trigger, copyId);

            // browsers "copy" empty texts successfully, but there's nothing to paste afterwards
            const result = '' === text ? Promise.resolve(false) : copy(text, trigger);
            result.then((isCopied) => {
                // with several fast clicks, the copies can finish in a different order
                const isLastCopy = copyId === lastCopies.get(trigger);

                if (!isCopied) {
                    if (isLastCopy) {
                        showState(trigger, FAILED_CLASS, trigger.getAttribute('data-ea-copy-failed-label'));
                    }
                    trigger.dispatchEvent(
                        new CustomEvent('ea.copy-button.failed', { detail: { text }, bubbles: true })
                    );

                    return;
                }

                if (isLastCopy) {
                    showState(trigger, COPIED_CLASS, trigger.getAttribute('data-ea-copy-copied-label'));
                }
                trigger.dispatchEvent(new CustomEvent('ea.copy-button.copied', { detail: { text }, bubbles: true }));
            });
        });

        // screen readers may ignore the first message of a region created at the same time
        onElementAdded(TRIGGER_SELECTOR, statusRegion);
    });
}

function textToCopy(trigger) {
    if (trigger.hasAttribute('data-ea-copy-value')) {
        return trigger.getAttribute('data-ea-copy-value');
    }

    const selector = trigger.getAttribute('data-ea-copy-target');
    let target = null;
    try {
        target = document.querySelector(selector);
    } catch (error) {
        console.error(`The "${selector}" target of the copy button is not a valid CSS selector.`, error);

        return '';
    }

    if (null === target) {
        console.error(`The "${selector}" target of the copy button doesn't match any element of the page.`);

        return '';
    }

    const isFormField =
        target instanceof HTMLInputElement ||
        target instanceof HTMLTextAreaElement ||
        target instanceof HTMLSelectElement;

    // innerText returns the text as displayed: it keeps the whitespace of <pre> elements,
    // turns <br> and blocks into new lines and ignores the indentation of the HTML code;
    // only HTML elements define it, so SVG and MathML elements copy their textContent
    return isFormField ? target.value : (target.innerText ?? target.textContent);
}

// no async/await here: Babel would add its regenerator runtime to the file
function copy(text, trigger) {
    // navigator.clipboard only exists in secure contexts (HTTPS and localhost), so backends
    // served over plain HTTP use the legacy copy command
    if (!navigator.clipboard?.writeText) {
        return Promise.resolve(copyWithLegacyCommand(text, trigger));
    }

    return navigator.clipboard.writeText(text).then(
        () => true,
        (error) => {
            // the browser denied access to the clipboard; the legacy command may still work
            console.warn('The text could not be copied with the Clipboard API.', error);

            return copyWithLegacyCommand(text, trigger);
        }
    );
}

function copyWithLegacyCommand(text, trigger) {
    const previouslyFocusedElement = document.activeElement;
    const field = document.createElement('textarea');
    field.value = text;
    field.readOnly = true;
    field.className = 'ea-copy-button-legacy-field';
    // next to the trigger and not at the end of the page, because modals move the focus
    // back to them when it goes to an element outside of them
    trigger.after(field);
    field.focus({ preventScroll: true });
    field.select();
    // select() is not enough in iOS
    field.setSelectionRange(0, text.length);

    try {
        return document.execCommand('copy');
    } catch (error) {
        console.error('The text could not be copied with the legacy copy command.', error);

        return false;
    } finally {
        field.remove();
        previouslyFocusedElement?.focus?.({ preventScroll: true });
    }
}

// announcing the new message also replaces the pending message of a previous copy, so a
// failure that follows a successful copy is never announced as "Copied"
function showState(trigger, stateClass, message) {
    trigger.classList.remove(COPIED_CLASS, FAILED_CLASS);
    trigger.classList.add(stateClass);
    announce(trigger, message ?? '');

    clearTimeout(resetTimeouts.get(trigger));
    resetTimeouts.set(
        trigger,
        setTimeout(() => {
            resetTimeouts.delete(trigger);
            trigger.classList.remove(stateClass);
        }, STATE_DURATION)
    );
}

// the message is announced from a live region outside the button because, inside it, the
// message would become part of the accessible name of the button; the region is created in
// the open modal, if any, because screen readers ignore the page contents outside of it
function statusRegion(trigger) {
    const container = trigger.closest('dialog, [aria-modal="true"]') ?? document.body;
    let region = container.querySelector(':scope > .ea-copy-button-status');
    if (null === region) {
        region = document.createElement('div');
        region.className = 'ea-copy-button-status visually-hidden';
        region.setAttribute('role', 'status');
        container.append(region);
    }

    return region;
}

function announce(trigger, message) {
    const region = statusRegion(trigger);

    // emptying the region first makes screen readers announce the message again when copying
    // twice; the delay also gives them time to notice a region that was created right now (e.g. in
    // a modal, which is only marked as such while it's open)
    region.textContent = '';
    clearTimeout(resetTimeouts.get(region));
    resetTimeouts.set(
        region,
        setTimeout(() => {
            region.textContent = message;
            resetTimeouts.set(
                region,
                setTimeout(() => {
                    region.textContent = '';
                }, STATE_DURATION)
            );
        }, 100)
    );
}
