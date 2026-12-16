import { installOnce, onElementAdded } from './helpers';

const collapsedAttribute = 'data-ea-breadcrumb-collapsed';
const updateFunctions = new WeakMap();

export function initBreadcrumb() {
    installOnce('breadcrumb', () => {
        onElementAdded('.ea-breadcrumb', (breadcrumb) => {
            if (updateFunctions.has(breadcrumb)) {
                updateFunctions.get(breadcrumb)();
            } else if (breadcrumb.isConnected) {
                collapseLevelsThatDoNotFit(breadcrumb);
            }
        });

        // the media queries of the page can show or hide levels without resizing the observed elements
        window.addEventListener('resize', () => {
            document.querySelectorAll('.ea-breadcrumb').forEach((breadcrumb) => updateFunctions.get(breadcrumb)?.());
        });
    });
}

function collapseLevelsThatDoNotFit(breadcrumb) {
    const list = breadcrumb.querySelector('.ea-breadcrumb-list');
    const expanderTemplate = breadcrumb.querySelector('template.ea-breadcrumb-expander-template');
    // an ellipsis added by the developer stands for levels that are not in the page, so it can't be expanded
    if (!list || !expanderTemplate || list.querySelector('.ea-breadcrumb-ellipsis')) {
        return;
    }

    removePreviousSetup(list);

    const expander = expanderTemplate.content.firstElementChild.cloneNode(true);
    const expanderButton = expander.querySelector('button');
    let collapsedLevels = [];
    let pendingUpdate = null;
    let isExpandedByUser = false;
    let observedParent = null;

    const showAllLevels = () => {
        collapsedLevels.forEach((level) => setCollapsed(level, false));
        collapsedLevels = [];
        setCollapsed(expander, true);
    };

    const collapseLevels = () => {
        showAllLevels();

        const levels = [...list.children].filter((level) => level !== expander && isVisible(level));
        if (levels.length < 3 || fitsInOneLine(levels)) {
            return;
        }

        const [firstLevel, ...middleLevels] = levels;
        const currentLevel = middleLevels.pop();
        // moving an element removes its focus, so do it only when needed
        if (firstLevel.nextElementSibling !== expander) {
            firstLevel.after(expander);
        }
        setCollapsed(expander, false);

        for (const level of middleLevels) {
            setCollapsed(level, true);
            collapsedLevels.push(level);
            if (fitsInOneLine([firstLevel, currentLevel])) {
                return;
            }
        }

        // not even the shortest trail fits, so wrap all the levels instead of hiding some of them
        showAllLevels();
    };

    // a collapsed breadcrumb can be narrower than the available space, so it doesn't always change its
    // size when its container grows; the container changes when the breadcrumb is moved
    const observeParent = () => {
        if (breadcrumb.parentElement === observedParent) {
            return;
        }
        if (observedParent) {
            resizeObserver.unobserve(observedParent);
        }
        observedParent = breadcrumb.parentElement;
        resizeObserver.observe(observedParent);
    };

    const update = () => {
        if (!breadcrumb.isConnected) {
            resizeObserver.disconnect();
            cancelAnimationFrame(pendingUpdate);
            updateFunctions.delete(breadcrumb);
            return;
        }

        if (isExpandedByUser) {
            return;
        }

        observeParent();

        const focusedElement = document.activeElement;
        const previouslyCollapsedLevels = collapsedLevels;
        collapseLevels();

        // hidden elements lose the focus, so move it to the content that replaces them
        if (focusedElement === expanderButton && !isVisible(expander)) {
            focusFirstVisibleLevel(previouslyCollapsedLevels);
        } else if (collapsedLevels.some((level) => level.contains(focusedElement))) {
            expanderButton.focus({ preventScroll: true });
        }
    };

    const scheduleUpdate = () => {
        cancelAnimationFrame(pendingUpdate);
        pendingUpdate = requestAnimationFrame(update);
    };

    const expand = () => {
        const revealedLevels = collapsedLevels;
        isExpandedByUser = true;
        resizeObserver.disconnect();
        showAllLevels();
        focusFirstVisibleLevel(revealedLevels);
        expander.remove();
    };

    const focusFirstVisibleLevel = (preferredLevels) => {
        const level = [...preferredLevels, ...list.children].find((level) => level !== expander && isVisible(level));
        let focusTarget = level?.querySelector('a');
        if (level && !focusTarget) {
            focusTarget = level;
            focusTarget.tabIndex = -1;
        }
        focusTarget?.focus({ preventScroll: true });
    };

    // changing the levels can resize the observed elements, so updating them
    // inside the callback would trigger 'ResizeObserver loop' errors
    const resizeObserver = new ResizeObserver(scheduleUpdate);

    updateFunctions.set(breadcrumb, scheduleUpdate);
    expanderButton.addEventListener('click', expand);
    resizeObserver.observe(breadcrumb);
    update();
    document.fonts.ready.then(() => {
        // the breadcrumb may have been removed and set up again while the fonts were loading
        if (updateFunctions.get(breadcrumb) === scheduleUpdate) {
            update();
        }
    });
}

// the list can contain changes made by a previous setup when the breadcrumb is
// inserted again in the page or when it's a copy of the page cached by Turbo
function removePreviousSetup(list) {
    list.querySelector('.ea-breadcrumb-expander')?.closest('li').remove();
    list.querySelectorAll(`[${collapsedAttribute}]`).forEach((level) => setCollapsed(level, false));
}

function isVisible(element) {
    return element.getClientRects().length > 0;
}

function fitsInOneLine(levels) {
    return levels.at(-1).getBoundingClientRect().top < levels[0].getBoundingClientRect().bottom;
}

// this uses an inline style because levels can have Bootstrap classes such as 'd-md-flex',
// whose '!important' styles can't be overridden from the cascade layers of EasyAdmin;
// the attribute tells these levels apart from the ones hidden by the developer and stores their
// original inline display, which is also needed in the copies of the page cached by Turbo
function setCollapsed(element, isCollapsed) {
    if (isCollapsed === element.hasAttribute(collapsedAttribute)) {
        return;
    }

    if (isCollapsed) {
        const { style } = element;
        element.setAttribute(
            collapsedAttribute,
            `${style.getPropertyValue('display')}!${style.getPropertyPriority('display')}`
        );
        style.setProperty('display', 'none', 'important');
    } else {
        const [originalDisplay, originalPriority] = element.getAttribute(collapsedAttribute).split('!');
        element.style.setProperty('display', originalDisplay, originalPriority);
        element.removeAttribute(collapsedAttribute);
    }
}
