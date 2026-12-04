'use strict';

document.querySelectorAll('[data-employee-permissions]').forEach(form => {
    const select = form.querySelector('[data-profile-choice]');
    function showProfileDefaults() {
        const defaults = new Set(JSON.parse(select.selectedOptions[0]?.dataset.permissions || '[]'));
        form.querySelectorAll('[data-profile-default]').forEach(input => {
            input.checked = defaults.has(input.dataset.profileDefault);
        });
    }
    select.addEventListener('change', showProfileDefaults);
    showProfileDefaults();

    form.addEventListener('change', event => {
        const input = event.target;
        if (!input.checked || !['allow[]', 'deny[]'].includes(input.name)) return;
        const opposite = input.name === 'allow[]' ? 'deny[]' : 'allow[]';
        for (const other of form.elements[opposite] || []) {
            if (other.value === input.value) other.checked = false;
        }
    });
});
