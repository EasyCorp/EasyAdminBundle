// runs the setup of a component only once, even if this file runs again (e.g. because of Turbo):
// the listeners added to the document outlive the contents of the page, so a second setup
// would handle every event twice
export function installOnce(name, install) {
    window.eaInstalledComponents ??= new Set();
    if (window.eaInstalledComponents.has(name)) {
        return;
    }
    window.eaInstalledComponents.add(name);

    install();
}

// calls the function for each matching element that is in the page when it finishes loading and for
// each one added later (collection rows, contents loaded with AJAX, Turbo visits, etc.); elements
// moved to another place are reported again, so the function must support repeated calls
export function onElementAdded(selector, callback) {
    const observe = () => {
        document.querySelectorAll(selector).forEach((element) => callback(element));

        // it observes the whole document because Turbo replaces the <body> element on each visit
        new MutationObserver((mutations) => {
            for (const mutation of mutations) {
                for (const node of mutation.addedNodes) {
                    if (node.nodeType !== Node.ELEMENT_NODE) {
                        continue;
                    }
                    if (node.matches(selector)) {
                        callback(node);
                    }
                    node.querySelectorAll(selector).forEach((element) => callback(element));
                }
            }
        }).observe(document.documentElement, { childList: true, subtree: true });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', observe);
    } else {
        observe();
    }
}
