const keywordPanel = document.querySelector('[data-keywords]');
if (keywordPanel) {
    const normalize = text => text.normalize('NFC').toLocaleLowerCase('vi').replace(/\s+/g, ' ').trim();
    const description = normalize(document.querySelector('[data-jd-text]').innerText);
    const resume = normalize(document.querySelector('[data-cv-text]').innerText);
    const field = keywordPanel.querySelector('input');
    const output = keywordPanel.querySelector('[aria-live]');
    const update = () => {
        const groups = { 'Có trong cả JD và CV': [], 'Có trong JD, chưa thấy trong CV': [], 'Không thấy trong JD': [] };
        for (const term of new Set(field.value.split(/[,;\n]/).map(normalize).filter(Boolean))) {
            const escaped = term.replace(/[.*+?^$()|[\]\\]/g, '\\$&');
            const matches = new RegExp('(?<![\\p{L}\\p{N}])' + escaped + '(?![\\p{L}\\p{N}])', 'u');
            if (!matches.test(description)) groups['Không thấy trong JD'].push(term);
            else if (matches.test(resume)) groups['Có trong cả JD và CV'].push(term);
            else groups['Có trong JD, chưa thấy trong CV'].push(term);
        }
        output.replaceChildren();
        for (const [label, terms] of Object.entries(groups)) {
            if (!terms.length) continue;
            const line = document.createElement('p');
            line.textContent = label + ': ' + terms.join(', ');
            output.append(line);
        }
    };
    field.addEventListener('input', update);
    update();
}
