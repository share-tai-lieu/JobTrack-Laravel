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
    failures = []
    page.on("pageerror", lambda error: failures.append(str(error)))
    page.on("response", lambda res: failures.append((res.status, res.url)) if res.status >= 400 else None)
    page.on("dialog", lambda dialog: dialog.accept())

    def check(name):
        page.wait_for_load_state("load")
        page.evaluate("document.fonts.ready")
        assert not page.locator("i[data-lucide]").count(), name
        assert page.locator(".brand img").first.evaluate("img => img.naturalWidth > 0"), name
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
    fill("next_action", "Chuẩn bị vòng kỹ thuật")
    fill("next_action_at", "2028-06-15T09:00")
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
    link("Tuần")
    check("week")
    link("Tháng")
    check("month")
    link("Danh sách")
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
    link("Kho CV")
    check("library")
    link("Dạng lưới")
    check("grid")
    page.goto(job_url)
    button("Chọn CV")
    button("Xác nhận đã gửi")
    assert "Đã gửi" in page.inner_text("main")
    link("Phân tích")
    check("analytics")
    link("Tổng quan")
    check("dashboard")
    link("Ứng tuyển")
    fill("q", "Mây")
    button("Lọc hồ sơ")
    check("list")
    page.locator(".ap-filters summary").click()
    page.select_option("#source", "TopCV")
    button("Áp dụng")
    page.locator("[data-all]").check()
    with page.expect_download() as csv:
        button("Xuất CSV")
    assert "Mây Studio" in csv.value.path().read_text(encoding="utf-8-sig")
    button("Bỏ chọn")
    link("Mở")
    page.locator(".ap-dialog[open] button[data-close-job] svg.lucide").wait_for()
    check("drawer")
    assert not page.locator(".ap-dialog[open] i[data-lucide]").count()
    button("Đóng hồ sơ")
    link("Pipeline")
    check("pipeline")
    page.goto(job_url)
    button("Xóa")
    link("Thùng rác")
    button("Khôi phục")
    check("restored")
    assert page.url == job_url
    link("Tổng quan")
    link("Nhập từ link")
    check("jobs")
    fill("listing_url", "https://www.topcv.vn/viec-lam/ke-toan-truong-chi-tuyen-nu-nhan-viec-ngay/2370180.html?ta_source=SuggestSimilarJobApply_LinkDetail")
    button("Nhập từ link")
    assert page.locator("#job_code").input_value() == "2370180"
    assert "Ô tô CKC" in page.locator("#company").input_value()
    assert page.locator("#status").input_value() == "Saved"
    check("draft")
    assert page.locator("form[data-draft]").evaluate("f => f.checkValidity()")
    fill("next_action", "Chuẩn bị chứng chỉ kế toán trưởng")
    fill("next_action_at", "2026-12-29T10:00")
    button("Lưu hồ sơ")
    check("imported")
    assert "/applications/create" not in page.url, page.locator("main").inner_text()[:420]
    link("Đối chiếu CV & JD")
    page.select_option("#version", index=1)
    button("Đối chiếu")
    fill("keywords", "kế toán, React")
    assert "Có trong JD, chưa thấy trong CV: kế toán" in page.inner_text("main")
    check("compare")
    link("Tổng quan")
    link("Nhập từ link")
    link("Dùng JD này")
    assert page.locator("#job_code").input_value() == "2369329"
    fill("next_action", "Rà soát CV và kinh nghiệm quản lý")
    fill("next_action_at", "2026-12-28T10:00")
    button("Lưu hồ sơ")
    assert "Đại Dương" in page.inner_text("main")
    link("Tổng quan")
    check("dashboard-with-jobs")
    assert page.locator(".dash-row").count() == 3
    page.set_viewport_size({"width": 360, "height": 800})
    button("Mở rộng menu")
    link("Tổng quan")
    page.set_viewport_size({"width": 1440, "height": 900})
    button("Thu gọn menu")
    button("Mở rộng menu")
    button("Công cụ")
    button("Đóng")
    button("Hỏi AI")
    button("Đóng")
    assert page.request.post(BASE + "/logout", headers={"Sec-Fetch-Site": "cross-site"}).status == 419
    button("Cài đặt")
    button("Đăng xuất")
    link("Đăng nhập")
    fill("email", email)
    fill("password", password)
    button("Đăng nhập")
    assert page.url.endswith("/dashboard")
    assert not failures, failures
    print("OK logout, login, CSRF", flush=True)
    browser.close()
