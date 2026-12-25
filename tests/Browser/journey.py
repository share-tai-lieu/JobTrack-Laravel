"""A local-only smoke test using a synthetic account and the real web middleware."""
import os
from pathlib import Path
from uuid import uuid4
from playwright.sync_api import sync_playwright

BASE = "http://127.0.0.1:8173"
OUT = Path("storage/framework/testing/browser")
OUT.mkdir(exist_ok=True, parents=True)

with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=os.getenv("CHROMIUM_PATH"), headless=True)
    page = browser.new_page(base_url=BASE, viewport={"width": 1440, "height": 900})
    page.set_default_timeout(9000)
    page.on("pageerror", lambda error: print("JS error", error))
    page.on("response", lambda res: print("HTTP", res.status, res.url) if res.status >= 400 else None)
    page.on("dialog", lambda dialog: dialog.accept())

    def check(name):
        page.wait_for_load_state("load")
        page.evaluate("document.fonts.ready")
        assert "Server Error" not in page.title(), name
        assert not page.locator("[role=alert]").count(), page.locator("[role=alert]").first.text_content() if page.locator("[role=alert]").count() else name
        for width in (360, 768, 1440):
            page.set_viewport_size({"width": width, "height": 900})
            assert page.evaluate("document.documentElement.scrollWidth") <= width, (name, width)
            if width != 768:
                page.screenshot(path=OUT / f"{name}-{width}.png")
        print("OK", name, flush=True)

    def button(text):
        page.get_by_role("button", name=text, exact=True).click()

    def link(text):
        page.get_by_role("link", name=text, exact=True).first.click()

    def fill(name, value):
        page.locator(f'[name="{name}"]').fill(value)

    email = f"browser-{uuid4()}@example.test"
    password = str(uuid4())
    page.goto("/")
    check("home")
    link("Dùng thử miễn phí")
    check("register")
    fill("name", "Nguyễn Minh Anh")
    fill("email", email)
    fill("password", password)
    fill("password_confirmation", password)
    button("Tạo tài khoản")
    check("empty")
    link("Thêm hồ sơ đầu tiên")
    check("create")
    fill("company", "Mây Studio")
    fill("position", "Frontend Developer")
    fill("source", "TopCV")
    fill("url", "https://example.test/jobs/f1")
    page.select_option("#status", "Applied")
    fill("applied_at", "2026-06-01")
    button("Lưu hồ sơ")
    check("show")
    job_url = page.url
    link("Cập nhật hồ sơ")
    page.select_option("#status", "Interview")
    page.check("[name=response]")
    button("Lưu hồ sơ")
    link("+ Đặt lịch")
    fill("title", "Vòng kỹ thuật")
    fill("starts_at", "2028-06-16T09:00")
    button("Lưu lịch")
    check("calendar")
    link("Cập nhật")
    fill("starts_at", "2028-06-16T10:00")
    button("Lưu lịch")
    assert "10:00" in page.inner_text("main")
    link("Kho CV")
    link("Tạo CV")
    fill("name", "CV kỹ sư")
    fill("title", "Minh Anh · Frontend")
    fill("summary", "Xây dựng giao diện dễ sử dụng.")
    fill("skills", "React")
    button("Lưu phiên bản")
    check("resume")
    page.pdf(path=OUT / "resume.pdf", format="A4")
    page.goto(job_url)
    button("Chọn CV")
    button("Xác nhận đã gửi")
    assert "Đã gửi" in page.inner_text("main")
    link("Phân tích")
    check("analytics")
    link("Tổng quan")
    check("dashboard")
    link("Hồ sơ ứng tuyển")
    fill("q", "Mây")
    button("Lọc hồ sơ")
    check("list")
    page.goto(job_url)
    button("Xóa")
    link("Thùng rác")
    button("Khôi phục")
    check("restored")
    assert page.url == job_url
    assert page.request.post(BASE + "/logout", headers={"Sec-Fetch-Site": "cross-site"}).status == 419
    button("Đăng xuất")
    link("Đăng nhập")
    fill("email", email)
    fill("password", password)
    button("Đăng nhập")
    assert page.url.endswith("/dashboard")
    print("OK logout, login, CSRF", flush=True)
    browser.close()
