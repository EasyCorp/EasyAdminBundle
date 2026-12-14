const toggleFieldSelector = '.field-boolean .ea-switch input[type="checkbox"]';

const disableField = (field) => {
    field.checked = !field.checked;
    field.disabled = true;
    field.closest('.ea-switch').classList.add('ea-switch-disabled');
};

// the listener is delegated to also handle the switches of the rows added to the page after it loads;
// it uses the capture phase because the 'change' events dispatched from scripts don't bubble by default
document.addEventListener(
    'change',
    (event) => {
        const field = event.target.closest(toggleFieldSelector);
        if (null === field) {
            return;
        }

        const toggleUrl = `${field.getAttribute('data-toggle-url')}&newValue=${field.checked.toString()}`;

        fetch(toggleUrl, {
            method: 'PATCH',
            // the XMLHttpRequest header is needed to keep compatibility with the previous code, which didn't use the Fetch API
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then((response) => {
                if (!response.ok) {
                    disableField(field);
                }

                return response.text();
            })
            .catch(() => disableField(field));
    },
    true
);
