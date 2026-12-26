const editor = document.querySelector('#compare');
if (editor) {
    const el = id => document.getElementById(id);
    const [versions, jobs, saved] = JSON.parse(el('opt-data').textContent);
    const cv = el('cv'), jd = el('jd'), field = el('keywords');
    const message = text => el('opt-message').textContent = text;
    const normalize = text => text.normalize('NFC').toLocaleLowerCase('vi').replace(/\s+/g, ' ').trim();
    function match() {
        const output = el('matches').querySelector('[aria-live]');
        output.replaceChildren();
        const description = normalize(jd.value), resume = normalize(cv.value);
        const groups = { 'Có trong cả JD và CV': [], 'Có trong JD, chưa thấy trong CV': [], 'Không thấy trong JD': [] };
        for (const term of new Set(field.value.split(/[,;\n]/).map(normalize).filter(Boolean))) {
            const escaped = term.replace(/[.*+?^$()|[\]\\]/g, '\\$&');
            const matches = new RegExp('(?<![\\p{L}\\p{N}])' + escaped + '(?![\\p{L}\\p{N}])', 'u');
            if (!matches.test(description)) groups['Không thấy trong JD'].push(term);
            else if (matches.test(resume)) groups['Có trong cả JD và CV'].push(term);
            else groups['Có trong JD, chưa thấy trong CV'].push(term);
        }
        for (const [label, terms] of Object.entries(groups)) {
            if (!terms.length) continue;
            const line = document.createElement('p');
            line.textContent = label + ': ' + terms.join(', ');
            output.append(line);
        }
    }
    function chooseCV() {
        const version = versions[el('version').value];
        const data = version?.snapshot || {};
        cv.value = version ? ['# ' + version.resume.name, data.title, data.contact, data.summary, data.experience,
            data.skills && 'Kỹ năng: ' + data.skills, data.education].filter(Boolean).join('\n\n') : '';
        field.value = (data.skills || '').slice(0,1000);
    }
    function chooseJob() {
        const job = jobs[el('job').value];
        jd.value = job?.job_description || '';
        el('target').value = job ? job.position + ' · ' + job.company : '';
    }
    if (!saved && !cv.value) chooseCV();
    if (!saved && !el('target').value && !jd.value) chooseJob();
    else if (!saved && !el('target').value && el('job').value) el('target').value = el('job').selectedOptions[0].text;
    function changed() {
        el('save').disabled = !cv.value.trim();
        if (!el('matches').hidden) match();
    }
    editor.addEventListener('input',changed);
    el('version').onchange = () => { chooseCV(); changed(); };
    el('job').onchange = () => { chooseJob(); changed(); };
    el('paste').onclick = () => { jd.focus(); jd.select(); message('Nhấn Ctrl + V để dán mô tả công việc.'); };
    jd.addEventListener('input', () => message(''));
    el('sample').onclick = () => {
        if ((cv.value || jd.value) && !confirm('Thay nội dung đang xem bằng dữ liệu mẫu?')) return;
        el('version').value = el('job').value = '';
        cv.value = '# CV Frontend · Tiếng Việt\n\nSenior Frontend Engineer\n\nKỹ sư phần mềm với kinh nghiệm xây dựng sản phẩm web, thiết kế API và cải thiện hiệu năng. Hồ sơ tổng hợp dành cho bản preview.\n\nSenior Frontend Engineer — Công ty công nghệ mẫu — 2023–2026\n- Xây dựng giao diện sản phẩm với React và TypeScript.\n- Thiết kế API, tối ưu truy vấn PostgreSQL và bổ sung kiểm thử tự động.\nReact, TypeScript, Node.js, PostgreSQL\n\nKỹ năng: React, TypeScript, Node.js, Docker';
        jd.value = 'Phát triển giao diện web bằng React và TypeScript. Phối hợp với nhóm backend để tích hợp API. Yêu cầu kinh nghiệm viết kiểm thử và truy vấn SQL.';
        el('target').value = 'Frontend Engineer · Công ty công nghệ mẫu';
        field.value = 'React, TypeScript, SQL, Docker';
        cv.dispatchEvent(new Event('input',{bubbles:true}));
    };
    el('upload').onclick = () => el('cv-file').click();
    el('cv-file').onchange = async e => {
        const file = e.target.files[0];
        if (!file) return;
        e.target.value = '';
        if (!/\.(md|txt)$/i.test(file.name) || file.size > 204800) return message('Chọn tệp TXT hoặc Markdown tối đa 200 KB.');
        try {
            const text = new TextDecoder('utf-8',{fatal:true}).decode(await file.arrayBuffer());
            if (!text.trim() || text.includes('\0') || text.length > 50000) throw Error();
            el('version').value = field.value = '';
            cv.value = text;
            changed();
            message('');
        } catch { message('Cần tệp văn bản UTF-8 có từ 1 đến 50.000 ký tự.'); }
    };
    el('match').onclick = () => {
        const panel = el('matches');
        panel.hidden = !panel.hidden;
        el('match').setAttribute('aria-expanded',String(!panel.hidden));
        if (!panel.hidden) { match(); field.focus(); panel.scrollIntoView({block:'nearest'}); }
    };
    el('use-terms')?.addEventListener('click', () => {
        field.value = [...document.querySelectorAll('#suggestions input:checked')].map(item => item.value).join(', ');
        if (el('matches').hidden) el('match').click();
        field.dispatchEvent(new Event('input', {bubbles:true}));
        field.focus();
    });
    const modal = el('export');
    el('preview').onclick = () => {
        if (!cv.reportValidity()) return;
        modal.querySelector('article').textContent = el('print-cv').textContent = cv.value;
        modal.showModal();
    };
    el('dismiss').onclick = () => modal.close();
    el('download').onclick = () => {
        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([cv.value],{type:'text/plain;charset=utf-8'}));
        link.download = 'JobTrack-CV.txt';
        link.click();
        setTimeout(() => URL.revokeObjectURL(link.href), 1000);
    };
}
