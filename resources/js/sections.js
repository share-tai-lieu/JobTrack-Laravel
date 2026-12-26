document.querySelectorAll('.sect-auto select').forEach(select => {
    select.addEventListener('change', () => select.form.requestSubmit());
});

function closeMenus(event) {
    document.querySelectorAll('.sect-popup[open]').forEach(menu => {
        if (event.key === 'Escape' || !menu.contains(event.target)) {
            menu.open = false;
            if (event.key === 'Escape') menu.querySelector('summary').focus();
        }
    });
}

document.addEventListener('click', closeMenus);
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeMenus(event);
});
