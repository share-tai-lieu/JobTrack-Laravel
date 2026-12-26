function setupSelection(list) {
    const all = list.querySelector('[data-all]');
    if (!all) return;
    const boxes = [...list.querySelectorAll('[data-select-job]')];
    const controls = list.querySelector('.ap-selection');
    const selected = () => boxes.filter(box => box.checked);
    const update = () => {
        const count = selected().length;
        all.checked = count === boxes.length;
        all.indeterminate = count > 0 && count < boxes.length;
        controls.hidden = count === 0;
        controls.querySelector('span').textContent = 'Đã chọn ' + count + ' hồ sơ';
    };
    const selectAll = checked => {
        boxes.forEach(box => { box.checked = checked; });
        update();
    };
    all.addEventListener('change', () => selectAll(all.checked));
    boxes.forEach(box => box.addEventListener('change', update));
    controls.querySelector('[data-deselect]').addEventListener('click', () => selectAll(false));
    controls.querySelector('[data-download]').addEventListener('click', () => {
        const rows = [
            ['Vị trí', 'Công ty', 'Nguồn', 'Địa điểm', 'Trạng thái', 'Bước tiếp theo', 'Thời hạn', 'Ngày nộp', 'Liên kết'],
            ...selected().map(box => JSON.parse(box.value)),
        ];
        const escape = value => {
            const text = String(value ?? '');
            const safe = /^\s*[=+\-@]/.test(text) ? "'" + text : text;
            return '"' + safe.replaceAll('"', '""') + '"';
        };
        const csv = rows.map(row => row.map(escape).join(',')).join('\r\n');
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8' }));
        link.download = 'jobtrack-ho-so.csv';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    });
    window.addEventListener('pageshow', update);
    update();
}

function setupDetail(detail) {
    const tabs = detail.querySelectorAll('.ap-views a');
    for (const tab of tabs) {
        tab.addEventListener('click', event => {
            event.preventDefault();
            tabs.forEach(link => link.removeAttribute('aria-current'));
            tab.setAttribute('aria-current', 'true');
            const panel = detail.querySelector(tab.hash);
            panel.tabIndex = -1;
            panel.focus({ preventScroll: true });
            panel.scrollIntoView({ block: 'start' });
        });
    }
}

function setupDrawer(list) {
    const dialog = list.querySelector('.ap-dialog');
    if (!dialog?.showModal) return;
    let pending;
    list.addEventListener('click', async event => {
        const link = event.target.closest('a[data-open-job]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
        event.preventDefault();
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        link.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(link.href, { signal: controller.signal, cache: 'no-store' });
            const html = await response.text();
            const detail = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-job-detail]');
            if (controller.signal.aborted) return;
            if (!detail || !response.ok) {
                window.location.assign(link.href);
                return;
            }
            dialog.replaceChildren(detail);
            document.dispatchEvent(new Event('jt:icons'));
            setupDetail(detail);
            dialog.showModal();
            dialog.scrollTop = 0;
        } catch (error) {
            if (error.name !== 'AbortError') window.location.assign(link.href);
        } finally {
            link.removeAttribute('aria-busy');
        }
    });
    dialog.addEventListener('click', event => {
        if (event.target.closest('[data-close-job]') || (event.target === dialog && event.clientX < dialog.getBoundingClientRect().left)) {
            event.preventDefault();
            dialog.close();
        }
    });
    dialog.addEventListener('submit', event => {
        const form = event.target;
        if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) {
            event.preventDefault();
            return;
        }
        if (event.submitter) {
            event.submitter.disabled = true;
            event.submitter.setAttribute('aria-busy', 'true');
        }
    });
    dialog.addEventListener('close', () => dialog.replaceChildren());
}

const list = document.querySelector('.app-listing');
if (list) {
    list.querySelectorAll('[data-submit-change]').forEach(select => {
        select.addEventListener('change', () => select.form.requestSubmit());
    });
    const more = list.querySelector('.ap-more');
    if (more) {
        document.addEventListener('click', event => {
            if (!more.contains(event.target)) more.open = false;
        });
        more.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                more.open = false;
                more.querySelector('summary').focus();
            }
        });
    }
    setupSelection(list);
    setupDrawer(list);
}
const detail = document.querySelector('[data-job-detail]');
if (detail) setupDetail(detail);
const description = document.querySelector('#job_description');
if (description && location.hash === '#job_description') {
    const details = description.closest('details');
    if (details) details.open = true;
    description.focus();
}
