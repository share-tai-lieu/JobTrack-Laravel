import {
    createIcons,
    Archive, ArchiveRestore, ArrowDown, ArrowLeft, ArrowRight, ArrowUp, ArrowUpRight,
    BadgeCheck, Banknote, BellRing, BookmarkPlus, Box, BriefcaseBusiness, CalendarCheck,
    CalendarDays, ChartNoAxesCombined, Check, ChevronLeft, ChevronRight, CircleCheck, ClipboardList,
    Clock, Clock3, Columns2, Columns3, Download, Ellipsis, Eye,
    FileText, Files, Funnel, Globe, History, Inbox,
    Layers, LayoutDashboard, LayoutGrid, List, ListChecks, LogOut, MapPin,
    MessageCircle, PanelLeft, Pencil, Phone, Plus, Printer, RefreshCw,
    Search, SlidersHorizontal, Star, Target, Trash2, TrendingUp, Video,
    FileCheck, Save, Upload, ChevronDown, X, Zap,
} from 'lucide';
import './shell.js';
import './applications.js';
import './sections.js';
import './compare.js';

const icons = {
    Archive, ArchiveRestore, ArrowDown, ArrowLeft, ArrowRight, ArrowUp, ArrowUpRight,
    BadgeCheck, Banknote, BellRing, BookmarkPlus, Box, BriefcaseBusiness, CalendarCheck,
    CalendarDays, ChartNoAxesCombined, Check, ChevronLeft, ChevronRight, CircleCheck, ClipboardList,
    Clock, Clock3, Columns2, Columns3, Download, Ellipsis, Eye,
    FileText, Files, Funnel, Globe, History, Inbox,
    Layers, LayoutDashboard, LayoutGrid, List, ListChecks, LogOut, MapPin,
    MessageCircle, PanelLeft, Pencil, Phone, Plus, Printer, RefreshCw,
    Search, SlidersHorizontal, Star, Target, Trash2, TrendingUp, Video,
    FileCheck, Save, Upload, ChevronDown, X, Zap,
};
const renderIcons = () => createIcons({ icons });
renderIcons();
document.addEventListener('jt:icons', renderIcons);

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
