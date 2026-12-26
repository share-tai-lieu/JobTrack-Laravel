const workspace = document.querySelector('.workspace');

if (workspace) {
    const toggle = workspace.querySelector('.jt-toggle');
    const small = matchMedia('(max-width: 900px)');
    function setExpanded(expanded) {
        workspace.classList.toggle('is-compact', !expanded);
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', expanded ? 'Thu gọn menu' : 'Mở rộng menu');
    }
    function resetNavigation() {
        setExpanded(!small.matches && localStorage.getItem('jobtrack.compact') !== 'true');
    }
    resetNavigation();
    small.addEventListener('change', resetNavigation);
    toggle.addEventListener('click', () => {
        const expanded = toggle.getAttribute('aria-expanded') !== 'true';
        setExpanded(expanded);
        if (!small.matches) localStorage.setItem('jobtrack.compact', String(!expanded));
    });
    workspace.querySelectorAll('[data-panel]').forEach(button => {
        const panel = document.getElementById(button.dataset.panel);
        button.addEventListener('click', () => panel.showModal());
        panel.querySelector('[data-close-panel]').addEventListener('click', () => panel.close());
    });
}
