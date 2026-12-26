# JobTrack

Website tiếng Việt giúp cá nhân theo dõi công việc đã lưu, lịch phỏng vấn và phiên bản CV đã gửi. Dự án Laravel riêng theo [Báo cáo thiết kế 07](docs/07-BAO-CAO-THIET-KE-JOBTRACK.md). Đây là bản phát triển chạy trên máy cá nhân. Báo cáo mô tả cả những chức năng sẽ xây dựng ở các đợt sau.

## Mở website trên Windows

Cần Docker Desktop đang chạy Linux containers, Node.js và npm. Máy đã thử dùng PHP 8.5.14, Laravel 13.49.0, Composer 2.11.4, PostgreSQL 18, Node 24.20.0 và npm 11.19.0. PHP và Composer chạy trong Docker.

Lần đầu mở PowerShell tại thư mục dự án và chạy lệnh sau.

```powershell
.\Start-JobTrack.ps1
```

Script tạo tệp cấu hình nếu chưa có, sinh mật khẩu PostgreSQL cục bộ, cài thư viện, tạo khóa ứng dụng khi còn trống, biên dịch giao diện và chạy các migration còn thiếu. Script không tự tạo tài khoản mẫu. Sau khi hoàn tất, mở [JobTrack trên máy này](http://127.0.0.1:8173/) và chọn **Dùng thử miễn phí**. Nên thử bằng dữ liệu giả.

Những lần sau chỉ cần bật Docker Desktop và chạy `docker compose up -d app`. Tạm dừng bằng `docker compose stop`. Giữ nguyên tệp cấu hình và volume PostgreSQL để sử dụng lại dữ liệu.

## Tự kiểm tra trong vài phút

1. Đăng ký tài khoản. Kiểm tra Tổng quan trống. Chọn **Thêm hồ sơ đầu tiên**, nhập Mây Studio và Frontend Developer, rồi lưu.
2. Chọn **Cập nhật hồ sơ**, đổi sang Đã nộp và điền ngày nộp. Kiểm tra lịch sử. Thử lưu lại đường dẫn tin trùng trên hồ sơ mới.
3. Từ chi tiết hồ sơ, đặt vòng phỏng vấn 09:00 giờ Việt Nam, dời sang 10:00 rồi tải ICS. Lịch và Tổng quan cập nhật cùng dữ liệu. Tệp đã tải về không tự đồng bộ.
4. Tạo V1 trong Kho CV. Quay lại hồ sơ, chọn V1 và xác nhận đã gửi. Tạo thêm V2 trong kho. Mở **Đã gửi** để kiểm tra vẫn là V1. Dùng **In / Lưu PDF** để xuất qua trình duyệt.
5. Ghi nhận phản hồi và chuyển trạng thái sang Phỏng vấn. Mở Phân tích, chọn một chỉ số để xem danh sách gốc. Xóa mềm hồ sơ, kiểm tra lịch bị ẩn rồi khôi phục trong Thùng rác.
6. Đăng xuất, tạo tài khoản thứ hai. Kiểm tra danh sách riêng và thử mở đường dẫn hồ sơ đầu tiên. Máy chủ phải trả 404.

## Dùng JD thực tế

Mở **Tổng quan → Nhập từ link** hoặc **Công cụ → Nhập từ link**. Chọn **Dùng JD này** hoặc dán đường dẫn tin tuyển dụng. Xem lại các trường trong biểu mẫu rồi bấm **Lưu hồ sơ**. Trạng thái ban đầu là **Đã lưu**. Chỉ chuyển sang **Đã nộp** sau khi đã ứng tuyển ở trang gốc.

Ba bản tóm tắt TopCV được kiểm tra ngày 26/12/2026 gồm [Ô tô CKC](https://www.topcv.vn/viec-lam/ke-toan-truong-chi-tuyen-nu-nhan-viec-ngay/2370180.html), [Đại Dương](https://www.topcv.vn/viec-lam/truong-phong-ke-toan/2369329.html) và [Minh Giao](https://www.topcv.vn/viec-lam/ke-toan-truong/2377736.html). Dữ liệu nằm trong `config/job_listings.php`. JobTrack nhận diện tin theo tên miền TopCV và mã tin, kể cả khi link có tham số giới thiệu. Các tin chỉ ghi ngày hết hạn được điền sẵn lúc 23:59 giờ Việt Nam. Hãy kiểm tra lại mức lương, hạn nộp và điều kiện ở tin gốc vì thông tin có thể thay đổi.

Danh sách này được cập nhật thủ công. Link khác chỉ điền các trường nhận diện được. Ứng dụng không tự tải trang ngoài. Trong **Đối chiếu CV & JD**, chọn một hồ sơ và phiên bản CV để đọc song song, rồi nhập từ khóa cách nhau bằng dấu phẩy. Trình duyệt tìm cụm từ trong hai văn bản. Nút **Hỏi AI** hiện mở các câu hỏi có sẵn dựa trên số liệu của tài khoản. Hai chức năng này chưa kết nối mô hình AI.

## Phạm vi bản đầu

| Phần | Đã có | Còn lại trong báo cáo |
|---|---|---|
| Trang chủ, tài khoản | Đăng ký, đăng nhập, đăng xuất, giới hạn yêu cầu, kiểm tra trạng thái, phiên PostgreSQL | Xác minh email, khôi phục mật khẩu, Google, cài đặt tài khoản, xuất và xóa dữ liệu, trang chính sách |
| Hồ sơ | Nhập tay, nhập tin có sẵn từ link, 7 trạng thái, lịch sử, chống lưu lặp, kiểm tra phiên bản và trùng tin, tìm kiếm, lọc, sắp xếp, phân trang, Pipeline theo trang, xuất CSV và thùng rác | Hiệu chỉnh mốc lịch sử, nhập CSV |
| Lịch | Danh sách nhiều vòng, lịch tuần và tháng, cảnh báo trùng, dời, hoàn tất, hủy, xuất ICS theo UTC | Xóa lịch nhầm, hỗ trợ toàn bộ múi giờ và chuyển giờ mùa hè |
| Kho CV | Tạo từ văn bản, phiên bản, bản chính, lưu trữ, liên kết và ghi nhận đã gửi, in qua trình duyệt, đối chiếu từ khóa với JD | Nhân bản thành CV khác, PDF phía máy chủ, góp ý cải thiện CV theo JD |
| Tổng quan và phân tích | Việc đến hạn, chờ phản hồi, lịch gần nhất, số liệu theo ngày nộp và nguồn, truy ngược hồ sơ | Mục tiêu tuần và tháng, Hỏi AI |
| Quản trị và thương mại | Tài khoản ứng viên mặc định Free | Phân quyền vận hành, nhật ký, hỗ trợ, Pro, thanh toán, webhook, đối soát và hạn mức AI |

Trang chủ sử dụng ví dụ minh họa cố định. Màn hình sau đăng nhập truy vấn PostgreSQL theo chủ sở hữu. Danh mục JD dùng chung chỉ trở thành hồ sơ cá nhân khi người dùng lưu. Dự án không tự đăng nhập các trang tuyển dụng hoặc tự nộp đơn.

## Kiểm thử

```powershell
docker compose --profile test up -d --wait dbtest
docker compose exec -T app php artisan test
docker compose exec -T app vendor/bin/pint --test app database routes tests lang
npm run build
```

Bộ kiểm thử Laravel dùng PostgreSQL riêng tại `dbtest/jobtrack_test`. Dữ liệu kiểm thử trong bộ nhớ tạm sẽ mất khi dừng container này. Lớp TestCase kiểm tra tên máy chủ và database trước khi làm mới bảng. Không thực hiện thao tác làm mới hoặc rollback trên database đang sử dụng.

Kịch bản trình duyệt tùy chọn dùng Python và Playwright. Website cục bộ phải đang chạy. Mỗi lần chạy sẽ tạo tài khoản và dữ liệu giả trong DB cục bộ. Ảnh và bản in được lưu ngoài Git tại `storage/framework/testing/browser`.

```powershell
python -m pip install playwright
python -m playwright install chromium
python tests/Browser/journey.py
```

Bộ dữ liệu minh họa cho mục 17 của báo cáo có thể nạp bằng `docker compose exec -T app php artisan db:seed --class=DemoSeeder`. Hai tài khoản minh họa dùng mật khẩu ngẫu nhiên, dùng cho kiểm thử dữ liệu. Không cần đăng nhập các tài khoản này. Test cố định thời gian lúc 10:00 ngày 15/06/2026 theo giờ Việt Nam và nạp hai lần. Kết quả dự kiến cho A là 4 đơn đã nộp, 3 phản hồi, 2 hồ sơ vào phỏng vấn, 1 offer. Website bình thường dùng giờ thực. Bộ mẫu chưa có quản trị viên hay đơn Pro.

## Cấu trúc

- `routes/web.php` khai báo đường dẫn và middleware.
- `app/Http`, `app/Policies` xử lý biểu mẫu và quyền. `app/Services` xử lý nghiệp vụ, giao dịch và truy vấn.
- `database/migrations` định nghĩa schema mới. Không chạy migration của dự án cũ tại đây.
- `resources/views`, `resources/css`, `resources/js` chứa giao diện Blade, Tailwind và Vite. Chạy lại `npm run build` sau khi sửa.
- `routes/console.php` đăng ký dọn biên nhận đã hết hạn. Chạy `docker compose exec app php artisan schedule:work` nếu cần xử lý lịch nền khi phát triển.

Bản phát triển chỉ lắng nghe trên máy cục bộ. Trước khi mở bán cần hoàn thiện phần còn thiếu, kiểm thử quy trình phục hồi, cấu hình máy chủ thực tế, bảo vệ dữ liệu, xác minh nhà cung cấp và thực hiện nghiệm thu ở mục 19.
