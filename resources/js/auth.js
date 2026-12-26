const password = document.querySelector('#password');
const eye = document.querySelector('.eye');
eye.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    eye.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    eye.setAttribute('aria-pressed', String(show));
});
document.querySelector('#google').addEventListener('click', event => {
    const url = event.currentTarget.dataset.url;
    if (url) location.assign(url);
    else document.querySelector('#google-notice').textContent = 'Google chưa được cấu hình. Hãy dùng email và mật khẩu.';
});
const details = document.querySelector('#registration-details');
if (details && !document.querySelector('.error:not(:empty)')) {
    const reveal = () => { details.hidden = false; };
    details.hidden = !password.value;
    password.addEventListener('input', reveal, {once:true});
    details.addEventListener('invalid', reveal, true);
}
document.querySelector('form').addEventListener('submit', () => {
    document.querySelector('.cta').disabled = true;
});
window.addEventListener('pageshow', () => { document.querySelector('.cta').disabled = false; });
