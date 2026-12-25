import {
    createIcons, ArrowRight, ArrowDown, ArrowUp, ArrowUpRight, Check, Plus, BriefcaseBusiness,
    CalendarDays, BadgeCheck, Layers, Zap, Box, BellRing, BookmarkPlus, Files, CalendarCheck,
    LayoutDashboard, ChartNoAxesCombined, LogOut, CircleCheck, ChevronRight, ListChecks,
    Inbox, Trash2, Search, Pencil, History, Download, Printer,
} from 'lucide';

createIcons({ icons: {
    ArrowRight, ArrowDown, ArrowUp, ArrowUpRight, Check, Plus, BriefcaseBusiness, CalendarDays,
    BadgeCheck, Layers, Zap, Box, BellRing, BookmarkPlus, Files, CalendarCheck,
    LayoutDashboard, ChartNoAxesCombined, LogOut, CircleCheck, ChevronRight, ListChecks,
    Inbox, Trash2, Search, Pencil, History, Download, Printer,
} });

const date = document.querySelector('#applied_at');
const status = document.querySelector('#status');
if (date && status) {
    const toggleDate = () => {
        date.disabled = ['Saved', 'Withdrawn'].includes(status.value);
        date.required = !date.disabled;
    };
    toggleDate();
    status.addEventListener('change', toggleDate);
}

let dirty = false;
const options = document.querySelector('.filter-options');
if (options) {
    const screen = matchMedia('(max-width: 600px)');
    const toggleFilters = () => {
        options.open = !screen.matches || !options.hasAttribute('data-compact');
    };
    screen.addEventListener('change', toggleFilters);
    toggleFilters();
}
document.querySelectorAll('details').forEach(el => {
    el.querySelectorAll('input,textarea,select').forEach(field =>
        field.addEventListener('invalid', () => { el.open = true; }));
});
document.querySelectorAll('form').forEach(form => {
    if (form.hasAttribute('data-draft')) form.addEventListener('input', () => { dirty = true; });
    form.addEventListener('submit', e => {
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            e.preventDefault();
            return;
        }
        dirty = false;
        if (e.submitter && !e.submitter.name) {
            e.submitter.disabled = true;
            e.submitter.setAttribute('aria-busy', 'true');
        }
    });
});
window.addEventListener('beforeunload', e => {
    if (!dirty) return;
    e.preventDefault();
    e.returnValue = '';
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[aria-busy]').forEach(button => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
    });
});
document.querySelector('[data-print]')?.addEventListener('click', () => window.print());
