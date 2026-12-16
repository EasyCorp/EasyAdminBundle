import { installOnce } from './helpers';

// the Avatar component renders its initials (or icon) below the image. CSS alone hides
// broken images in Chrome and Firefox, but Safari paints its broken image icon over the
// initials, so broken images are marked with a class that hides them. Loaded images are
// marked too, so they get an opaque background and the initials don't show through
// their transparent areas
const IMAGE_SELECTOR = '.ea-avatar-image';
const BROKEN_CLASS = 'ea-avatar-image-broken';
const LOADED_CLASS = 'ea-avatar-image-loaded';

export function initAvatarImages() {
    installOnce('avatar', () => {
        // 'load' and 'error' events don't bubble, so they are listened to in the capture phase
        document.addEventListener('error', (event) => markImage(event.target, false), true);
        document.addEventListener('load', (event) => markImage(event.target, true), true);

        // images that finished loading (or failing) before this script ran don't fire those events again
        for (const image of document.querySelectorAll(IMAGE_SELECTOR)) {
            if (!image.complete) {
                continue;
            }

            // some loaded SVG images report a zero width, so decode() tells which ones are broken
            if (image.naturalWidth > 0) {
                markImage(image, true);
            } else {
                image.decode().then(
                    () => markImage(image, true),
                    () => markImage(image, false)
                );
            }
        }
    });
}

function markImage(element, isLoaded) {
    if (!(element instanceof HTMLImageElement) || !element.matches(IMAGE_SELECTOR)) {
        return;
    }

    element.classList.toggle(LOADED_CLASS, isLoaded);
    element.classList.toggle(BROKEN_CLASS, !isLoaded);
}
