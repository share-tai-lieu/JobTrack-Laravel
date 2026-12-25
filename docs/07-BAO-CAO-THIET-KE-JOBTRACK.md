# JobTrack · Thiết kế sản phẩm cuối

> **Bản 1.1 · 26/12/2026** — Đặc tả cho website Laravel mới. Người tìm việc mở JobTrack để biết đã nộp ở đâu, đã gửi bản CV nào và hôm nay cần làm gì.

### Quyết định dùng để triển khai

| Phạm vi | Quyết định |
|---|---|
| Sản phẩm | Một website tiếng Việt cho cá nhân. Hành trình chính đi từ lưu vị trí, chuẩn bị CV, nộp, phỏng vấn đến ghi kết quả và đánh giá nguồn tuyển dụng. |
| Kiến trúc | Repository Laravel riêng, MVC, Blade, Eloquent, PostgreSQL. Dùng Tailwind CSS và Vite. JavaScript chỉ hỗ trợ tương tác. Máy chủ kiểm tra quyền và quyết định số liệu, giá, lượt dùng. |
| Dự án tham khảo | Mốc 609e84a của Job_Application_Tracker dùng React 19, Express 5 và 19 migration SQL. Kế thừa nghiệp vụ và diện mạo Preview. Không chạy migration Node trên cơ sở dữ liệu Laravel. |
| Nguồn yêu cầu | Bốn ảnh tiêu chí PLO, 01-SPEC.md và 03-NGHIEM-THU.md. Báo cáo 07 bản này quyết định thiết kế Laravel khi khác với hướng dẫn dành cho dự án cũ ở 02, 05, 06. |
| Phạm vi dữ liệu | 19 bảng nghiệp vụ và xác thực, tách khỏi hạ tầng Laravel. Khởi tạo mới bằng dữ liệu mẫu. Chuyển dữ liệu cũ là công việc riêng nếu chủ sản phẩm yêu cầu. |
| Mức hoàn thành | Thiết kế để xây dựng và kiểm thử. Chưa có bằng chứng Laravel chạy, cổng thanh toán thật, AI thật hoặc đủ điều kiện mở bán. |

### Tra cứu theo tiêu chí

| Tiêu chí | Mục và sản phẩm cần đối chiếu |
|---|---|
| 1 · PLO1 | §01–02 · Người dùng, chức năng, phạm vi và ca sử dụng |
| 2 · PLO2 | §03–14 · Quy tắc, quyền, ERD, từ điển dữ liệu, migration và MVC |
| 3 · PLO3 | §14–15 · Route, CRUD, xác thực, form, Blade và phân trang |
| 4–5 · PLO3 | §16–17 · Kiểm thử, minh chứng, cấu hình, seed và cách chạy |
| 6 · PLO6 | §18 · Phân công, nhật ký, kiểm tra chéo và tiến độ |
| 7 · Bảo vệ | §19 · Demo, giải thích quyết định và điều kiện bàn giao |

**Cách dùng.** Chọn một ca UC ở §02, đọc quy tắc, tra bảng và route, rồi chạy đúng ca T ở §16. Chỉ ghi “Đạt” khi có kết quả trên phiên bản được bàn giao. Số mục giữ nguyên giữa Markdown, HTML và PDF.

---

## 01 · Người dùng và phạm vi

> **PLO1.** Một hồ sơ đại diện cho một lần ứng tuyển vào một vị trí. Cùng công ty có thể có nhiều vị trí hoặc nhiều lần nộp. Trong tài liệu, “hồ sơ” là hồ sơ ứng tuyển, “đơn hàng” là giao dịch mua Pro.

### Tác nhân và ranh giới

| Tác nhân | Được thực hiện | Giới hạn |
|---|---|---|
| Khách | Xem giới thiệu, giá đã công bố, trợ giúp, đăng ký và khôi phục tài khoản. | Không xem dữ liệu cá nhân. |
| Ứng viên | Quản lý dữ liệu của mình, hỏi AI, theo dõi đơn hàng và quyền lợi. | Không tự đổi vai trò, giá, trạng thái đã trả hoặc số lượt. |
| Quản trị viên | Xem số liệu vận hành tổng hợp, quản lý trạng thái và vai trò, tra mã đơn, nhật ký và yêu cầu dữ liệu. | Không mặc nhiên được đọc CV, JD, chat hay cấp Pro từ ảnh chuyển khoản. |
| Dịch vụ ngoài | Đăng nhập Google, AI xử lý phần đã chọn, cổng thanh toán xác nhận giao dịch. | Chỉ bật phần đã cấu hình và kiểm chứng. Không truy cập trực tiếp CSDL. |

### Sơ đồ phân rã chức năng

```mermaid
flowchart TB
  J[JobTrack] --> A[Truy cập]
  J --> B[Ứng tuyển]
  J --> C[CV và AI]
  J --> D[Dịch vụ]
  A --> A1["F09 Giới thiệu<br/>F01 Tài khoản"]
  B --> B1["F02 Tổng quan<br/>F03 Hồ sơ<br/>F04 Lịch<br/>F07 Phân tích"]
  C --> C1["F05 Kho CV<br/>F06 Đối chiếu JD<br/>F08 Hỏi AI"]
  D --> D1["F10 Free và Pro<br/>F11 Quản trị và hỗ trợ"]
```

### Phạm vi phiên bản đầu

- Thị trường thử nghiệm là Việt Nam. Hiển thị ngày **dd/mm/yyyy**, giờ 24 giờ, múi giờ mặc định **Asia/Ho_Chi_Minh**, giá dịch vụ bằng VND. CV là hồ sơ năng lực, JD là mô tả công việc.
- Nhập tay hoặc CSV, lưu đường dẫn và nguồn. Không tự lấy lịch sử từ TopCV, LinkedIn, không tự nộp đơn, đọc hộp thư hay yêu cầu extension.
- Một luồng duy nhất cho đối chiếu và cải thiện CV. Không đưa lại STAR Coach, danh bạ HR, luyện tập, kế hoạch kỹ năng, so sánh offer, trích xuất email, ghi chú công ty độc lập, soạn follow-up hay thư ứng tuyển.

---

## 02 · Ca sử dụng và kết quả quan sát được

> **PLO1 / PLO2.** Các đường nối cho biết tác nhân tham gia ca nào. Quyền xem từng bản ghi được kiểm tra lại tại máy chủ. Người dùng tải lại trang vẫn phải thấy đúng dữ liệu đã lưu.

```mermaid
flowchart LR
  G[Khách] --- U0([UC00 · Bắt đầu])
  A[Ứng viên] --- U0
  A --- U1([UC01 · Theo dõi hồ sơ])
  A --- U2([UC02 · Quản lý lịch])
  A --- U3([UC03 · Chọn và cải thiện CV])
  A --- U4([UC04 · Phân tích và hỏi])
  A --- U5([UC05 · Mua Pro])
  U3 --- AI[Dịch vụ AI]
  U4 --- AI
  U5 --- P[Cổng thanh toán]
  M[Quản trị viên] --- U6([UC06 · Vận hành và hỗ trợ])
```

| Ca và điều kiện | Kết quả cần lưu hoặc hiển thị | Khi có ngoại lệ |
|---|---|---|
| UC00 · Khách | Từ trang chủ, đăng ký, vào tài khoản trống và tạo hồ sơ đầu tiên, không cần thẻ. | Giữ dữ liệu form an toàn, hiện lỗi tại trường, cho bỏ hướng dẫn. |
| UC01 · Đã đăng nhập | Lưu Mây – Frontend, ghi ngày nộp và lịch sử trong cùng giao dịch. | Hai lần gửi cùng yêu cầu chỉ có một hồ sơ. Trùng tin thì dẫn tới hồ sơ của chính mình. |
| UC02 · Có hồ sơ | Đặt vòng 1 lúc 09:00, dời sang 10:00. Lịch, tổng quan, ICS và kết quả hỏi mới cùng đổi. | Trùng giờ cần xác nhận. Hủy vẫn giữ dấu vết, ngừng nhắc. |
| UC03 · Có CV V1 | Xác nhận đã gửi V1. Duyệt gợi ý theo JD để lưu V2. Lần gửi cũ vẫn mở V1. | JD cần SQL nhưng CV chỉ có React thì không tự thêm SQL. |
| UC04 · Có dữ liệu riêng | Mở nhóm chờ, lọc nguồn, bấm vào hồ sơ. Câu trả lời AI nêu khoảng ngày và đường dẫn. | Hết lượt vẫn mở được bộ lọc. Dữ liệu rỗng không suy đoán. |
| UC05 · Được mở bán | Chốt giá, đặt đơn, nhận xác nhận hợp lệ, cấp quyền một lần và xem hạn. | Lệch tiền hoặc quá hạn chuyển đối soát, không yêu cầu trả lại ngay. |
| UC06 · Có quyền | Tra đơn bằng mã, kiểm tra quyền lợi và hướng dẫn hỗ trợ. Thay đổi tài khoản có lý do và nhật ký. | Không cho tự nâng quyền hay vô hiệu hóa quản trị viên hoạt động cuối cùng. |

---

## 03 · Hồ sơ và lịch sử ứng tuyển

> **F03 · UC01.** Mỗi lần người dùng bấm Lưu cần phân biệt ba trường hợp. Gửi lại cùng thao tác sẽ trả kết quả cũ. Tạo mới một tin trùng sẽ báo trùng. Cập nhật trên dữ liệu đã thay đổi sẽ yêu cầu đối chiếu.

### Quy tắc trạng thái

| Trạng thái lưu trữ | Điều kiện chuyển và hệ quả |
|---|---|
| Saved · Đã lưu | Mặc định khi tạo. Chưa có ngày nộp. Có thể rút trước khi nộp, khi đó không tính là đã nộp. |
| Applied · Đã nộp | Chuyển từ Saved, xác nhận ngày nộp không sau ngày địa phương hiện tại. Ghi đúng một mốc submitted còn hiệu lực cho lần nộp. |
| Screening / Interview | Có thể bỏ qua vòng. Khi đi thẳng từ Saved, yêu cầu ngày nộp và ghi submitted cùng mốc vào vòng đích. Không bịa vòng trung gian. |
| Offer / Rejected / Withdrawn | Kết thúc nhắc việc. Offer và Rejected cần ngày nộp. Withdrawn giữ ngày nộp nếu có. Không chuyển tiếp bình thường. Nộp lại tạo hồ sơ khác. |

Ghi nhận phản hồi bằng thao tác riêng hoặc ô xác nhận khi đổi trạng thái, kể cả thư từ chối. Không suy từ việc sửa ghi chú. Chỉ tiến tới vòng sau hoặc kết thúc. Một hồ sơ có thể có nhiều phản hồi, nhưng chỉ tính một lần khi lập báo cáo. Nếu nhập sai, dùng **Sửa mốc** với lý do và tham chiếu tới sự kiện thuộc cùng hồ sơ. Khôi phục giữ nguyên trạng thái trước khi xóa.

### Sổ sự kiện và trạng thái hiện tại

- Một thay đổi hợp lệ ghi sự kiện nghiệp vụ và cập nhật applications trong một giao dịch. Mỗi sự kiện có số thứ tự tăng trong hồ sơ. Cùng thao tác có thể ghi nhiều loại sự kiện. Mốc submitted giữ ngày nộp riêng, không tự đổi ngày khi đổi múi giờ.
- Hiệu chỉnh bằng cách vô hiệu hóa mốc đang có hiệu lực và thêm mốc thay thế nếu cần. Không xóa dòng gốc. Kiểm tra lại thứ tự hợp lệ, ngày nộp và trạng thái hiện tại trước khi lưu, nếu sai thì hoàn tác cả giao dịch. Thống kê chỉ đọc mốc còn hiệu lực.
- Sửa, đổi trạng thái, xóa và khôi phục dùng phiên bản người dùng vừa xem. Nếu phiên bản thay đổi, hiện dữ liệu mới cạnh bản đang nhập. Không ghi đè âm thầm.

### Chống trùng và thùng rác

Chuẩn hóa URL bằng cách bỏ khoảng trắng ngoài và đoạn fragment bắt đầu bằng dấu #, viết thường giao thức và tên miền, loại cổng mặc định, giữ đường dẫn và tham số có thể nhận diện tin. Chuẩn hóa nguồn và mã bằng cách bỏ khoảng trắng ngoài, viết thường, chuỗi rỗng thành NULL. Không tải URL đã dán.

Một tin đang hoạt động khi chưa xóa và ở Saved, Applied, Screening hoặc Interview. Trùng URL hoặc trùng cả nguồn lẫn mã trong cùng tài khoản thì chặn tạo. Các lần đã kết thúc được giữ làm lịch sử. Xóa mềm ẩn cả lịch, nhắc, chat tra cứu và thống kê của hồ sơ. Khôi phục gặp trùng giữ nguyên thùng rác và cho mở bản đang hoạt động.

---

## 04 · Lịch, việc cần làm và phân tích

> **F02, F04, F07 · UC02, UC04.** Dùng chung một dịch vụ truy vấn cho Tổng quan, Phân tích, danh sách mở từ con số và Hỏi AI. Mỗi chỉ số có tập hồ sơ gốc để kiểm tra.

### Lịch phỏng vấn

Lưu thời điểm tuyệt đối, múi giờ IANA của cuộc hẹn và thời lượng theo phút. Nhập giờ tại nơi hẹn, hiển thị theo múi giờ tài khoản, ghi rõ cả hai khi khác nhau. Khi đổi múi giờ tài khoản, không dời sự kiện. Thời điểm địa phương không tồn tại phải chọn lại, giờ lặp do đổi giờ mùa hè cần chọn độ lệch UTC cụ thể.

- So sánh khoảng từ lúc bắt đầu đến **trước** lúc kết thúc với mọi lịch Scheduled của người dùng, trừ chính lịch đang sửa. Hai lịch nối đuôi không trùng. Khi trùng, cho chọn giờ khác hoặc xác nhận lưu.
- Đặt lịch và vào vòng Interview là hai hành động khác nhau. Có thể xác nhận cả hai trong một lần lưu. Qua giờ không tự hoàn thành. Hủy giữ lịch sử, xóa lịch nhập nhầm cần xác nhận. Chặn tạo lịch mới trên hồ sơ đã kết thúc.
- Khi kết thúc hồ sơ, nếu còn lịch tương lai thì liệt kê và xác nhận hủy những lịch đó. Dừng nhắc. Khi khôi phục hồ sơ, không tự mở lại lịch đã hủy. ICS xuất theo UTC, giữ UID khi dời và tăng SEQUENCE. Tệp đã tải không tự đồng bộ.

### Hai cách lọc thời gian cần tách riêng

| Phần | Tập dữ liệu và phép tính |
|---|---|
| Phân tích theo ngày nộp | Cùng chủ, chưa xóa, applied_at thuộc hai ngày biên, có thể lọc nguồn. Tính kết quả đến lúc xem, kể cả kết quả sau kỳ nộp. Nhãn ghi rõ “Kết quả đến hiện tại”. |
| Phản hồi, phỏng vấn, offer | Tử số lần lượt là số hồ sơ riêng biệt có response_received, đã vào Interview, đã vào Offer. Chia từng tử cho tổng hồ sơ trong tập trên. Không cộng số vòng. Không suy ra phỏng vấn từ Offer. |
| Mục tiêu theo kỳ | Tuần từ thứ Hai, tháng từ ngày 1 theo múi giờ người dùng. Đếm ngày nộp trong tuần, số hồ sơ lần đầu vào Interview và lần đầu nhận Offer trong tháng, độc lập với bộ lọc ngày nộp. |
| Thiếu dữ liệu | Mẫu số 0 hiện “Chưa có dữ liệu”. Nguồn trống là “Chưa xác định”. Nếu lịch sử nhập cũ không đủ chứng minh một chỉ số, ẩn tỷ lệ đó và giải thích. |

### Hàng đợi hôm nay

Lấy hồ sơ hoạt động có bước tiếp theo đến hạn, tin chưa nộp quá hạn hoặc còn 0–3 ngày, và hồ sơ Applied chưa phản hồi từ đủ 7 ngày lịch kể từ ngày nộp. Gộp theo hồ sơ, hiện mọi lý do, việc quá hạn trước rồi thời hạn gần nhất. Bấm con số mở đúng bộ lọc, bao gồm cả các mốc lịch sử đã qua.

---

## 05 · CV, đối chiếu JD và Hỏi AI

> **F05, F06, F08 · UC03–04.** Kho CV lưu từng bản độc lập. Mỗi lần nộp trả lời được “Tôi đã gửi bản nào?” ngay cả khi người dùng tiếp tục chỉnh sửa CV sau đó.

### Từ bản đang chọn tới bản đã gửi

| Hành động | Điều kiện và kết quả |
|---|---|
| Tạo, nhân bản và chỉnh sửa | Tạo CV và V1 trong một giao dịch. Nhân bản tạo CV mới từ phiên bản đã chọn. Sửa nội dung tạo phiên bản kế tiếp trong cùng CV. Khóa bản ghi CV khi cấp số. Không thay nội dung của phiên bản cũ. |
| Chọn CV cho một hồ sơ | Chỉ chọn phiên bản thuộc tài khoản. Đánh dấu liên kết hiện hành, chưa điền ngày gửi. Việc đổi CV chính trong kho không thay đổi lựa chọn trên hồ sơ. |
| Ghi nhận đã gửi | Khi có ngày nộp, người dùng xác nhận bản đã gửi, hoặc để “Chưa ghi nhận CV”. Nếu gửi bổ sung, tạo lần gửi mới. Sau khi ghi nhận, không sửa phiên bản hoặc thời điểm gửi của dòng cũ. |
| Xem lại, lưu trữ, xuất | Tách “Đang chọn” và “Đã gửi” theo thời gian gửi. Lưu trữ CV không xóa liên kết. Xuất PDF đúng snapshot, kiểm tra dấu tiếng Việt và ngắt trang. Chỉ mở nhập tệp hoặc DOCX khi từng định dạng đã được thử. |

### Phân tích không tự thay đổi CV

1. Chọn phiên bản nguồn, lấy JD từ hồ sơ hoặc dán văn bản. Chặn đầu vào trống. Hiện nội dung sẽ chuyển cho dịch vụ, cho giảm dữ liệu liên hệ, yêu cầu xác nhận trước khi gửi ra ngoài.
2. Mỗi yêu cầu JD có bằng chứng trong CV hoặc nhãn “Chưa tìm thấy”. Cho xem đoạn trước và sau, giữ lại hoặc bỏ từng đề xuất, có thể sửa tay. Không thêm thành tích, ngày, công ty, bằng cấp hoặc kỹ năng thiếu bằng chứng.
3. Chỉ tạo bản mới khi xác nhận thay đổi. Bỏ hết gợi ý và không sửa gì thì giữ nguyên V1. Nếu nguồn đã có phiên bản mới hơn, cho người dùng xem lại bản gốc trước khi tiếp tục. Hai lần áp dụng cùng kết quả chỉ trả một phiên bản. Không tự gắn V2 vào lần đã gửi V1.

### Trợ lý và hạn mức

Chat chỉ đọc dữ liệu nghiệp vụ. Máy chủ tính số, cấp danh sách tham chiếu được phép và kiểm tra lại quyền khi mở. Nội dung CV và JD là dữ liệu. Hỏi mơ hồ thì hỏi lại, AI tắt thì hiện bộ lọc. Không dùng hội thoại cũ để khẳng định trạng thái hiện tại.

Giữ chỗ một lượt trước khi gọi dịch vụ, giới hạn theo người và kỳ. Gọi AI bên ngoài giao dịch CSDL. Chỉ quyết toán sau khi đầu ra hợp lệ được lưu thành công. Khi lỗi, giải phóng giữ chỗ. Yêu cầu lặp dùng lại kết quả hợp lệ. Khi hết lượt, vẫn đọc và xuất được CV. Không dùng dữ liệu khách cho huấn luyện. Chỉ đưa dữ liệu sang dịch vụ ngoài sau khi có xác nhận. Ghi phiên bản model, prompt, thời gian xử lý và số lượt, không ghi toàn văn vào log.

---

## 06 · Đơn hàng, quyền lợi và đối soát

> **F10, F11 · UC05–06.** Người dùng chỉ thấy “Đã thanh toán” sau khi máy chủ ghi nhận giao dịch hợp lệ. Mở trang quay lại từ cổng thanh toán chỉ đọc trạng thái đơn hàng.

### Quyền lợi và giá

Free có quản lý hồ sơ, lịch, kho CV, thống kê và quyền xuất hoặc yêu cầu xóa dữ liệu. Pro bổ sung hạn mức AI. Hiển thị tổng tiền VND, số ngày, quyền lợi, hạn mức, điều kiện gia hạn và kênh hỗ trợ trước khi mua. Không tự động trừ tiền định kỳ. Đổi bảng giá không làm đổi đơn đã chốt.

Máy chủ lấy giá từ cấu hình có phiên bản. Khi chưa duyệt giá, số lượt, định nghĩa một lượt, kỳ đặt lại, hoàn tiền hoặc nhà cung cấp, chỉ có mô phỏng nội bộ. Không dùng giá ví dụ để bán thật.

| Trạng thái đơn hàng | Hành động được phép |
|---|---|
| pending | Tạo một đơn cho một yêu cầu mua, hiển thị hạn. Khách có thể hủy trước khi hoàn tất. |
| cancelled / expired | Không mở Pro. Nếu tiền tới sau đó, chuyển sang review và hiển thị “Đang đối soát”. |
| review | Chênh số tiền, sai tiền tệ, đến trễ hoặc tình trạng chưa rõ. Có mã tra cứu, không yêu cầu trả lần hai. Chỉ xử lý sau khi đối chiếu chứng từ của nhà cung cấp. |
| completed | Đã ghi nhận cấp quyền. Thông báo lặp không sửa ngày hết hạn. Giao dịch khác đến cho đơn này được đánh dấu đối soát riêng, không đảo trạng thái đã hoàn tất. |

### Một lần thanh toán chỉ gia hạn một lần

1. Xác minh thông báo bằng cơ chế của nhà cung cấp. Dùng mã sự kiện ổn định, mã giao dịch và tham chiếu đơn. Không dùng tên khách từ thông báo để xác định người được cấp quyền. Thông báo không xác minh được không gây thay đổi nghiệp vụ.
2. Trong giao dịch, ghi nhận sự kiện duy nhất, khóa đơn hàng và khóa người dùng theo thứ tự cố định, kể cả khi chưa có dòng memberships. Đọc lại trạng thái, số tiền, tiền tệ và hạn. Hai đơn khác nhau cùng chủ phải cộng đủ cả hai khoảng thời gian.
3. Chỉ cấp từ pending hợp lệ hoặc review đã đối soát thành công. Hạn mới bằng thời điểm muộn hơn giữa hiện tại và hạn Pro còn hiệu lực, cộng số ngày đã chốt theo UTC. Cập nhật đơn, quyền, lịch sử cấp và kết quả sự kiện cùng lúc. Nếu lỗi thì hoàn tác cả giao dịch để nhà cung cấp có thể gửi lại.
4. Một sự kiện lặp trả kết quả đã xử lý. Hai sự kiện khác mã cùng giao dịch không được cấp trùng. Khi hết hạn, xét quyền Free ngay cả khi tác vụ nền chưa chạy. Lưu chứng từ theo chính sách đã duyệt.

**Đối soát.** Tra mã đơn và kết quả nhà cung cấp, ghi người xử lý, lý do, tham chiếu và thời điểm. Chỉ ghi nhận thanh toán hợp lệ qua cùng nghiệp vụ cấp quyền ở trên. Yêu cầu hoàn tiền cần quy trình riêng được duyệt trước mở bán.

---

## 07 · Quyền truy cập và vòng đời dữ liệu

> **F01, F11 · UC00, UC06.** Phân biệt quyền của tài khoản, quyền sở hữu từng bản ghi và quyền lợi gói. Ứng viên mua Pro vẫn là ứng viên. Quyền quản trị không mở nội dung hồ sơ cá nhân.

### Tài khoản và phiên

- Đăng ký bằng tên, email và mật khẩu xác nhận. Chuẩn hóa email bằng cách bỏ khoảng trắng ngoài và đưa về chữ thường trước khi lưu duy nhất. Mặc định candidate, active và Free. Xác minh email trước khi xuất dữ liệu hoặc mua. Chỉ hiện Google khi đã cấu hình.
- Google dùng cặp nhà cung cấp và định danh ổn định. Không tự gộp một tài khoản đã có chỉ vì email trùng. Liên kết cần đăng nhập lại bằng tài khoản hiện có. Không cho gỡ phương thức cuối cùng khi chưa có cách đăng nhập thay thế.
- Đổi mật khẩu cần xác nhận danh tính. Yêu cầu đặt lại luôn trả thông báo chung. Liên kết có hạn và dùng một lần. Sau đặt lại, đăng xuất các phiên cũ. Đăng xuất thông thường chỉ kết thúc phiên hiện tại.
- Trạng thái suspended hoặc pending_deletion chặn thao tác mới, thu hồi phiên và kiểm tra lại tác vụ nền trước khi ghi. Admin không tự cấp quyền cho mình. Khóa kiểm tra khi đổi vai trò hoặc trạng thái để không thể mất quản trị viên hoạt động cuối cùng.

### Chính sách theo tài nguyên

| Tài nguyên | Quy tắc tại máy chủ |
|---|---|
| Hồ sơ, sự kiện và lịch | Truy vấn theo chủ, sau đó xác nhận quan hệ con với cha. Lịch không được lấy qua hồ sơ khác. Chỉ route thùng rác và khôi phục mới lấy hồ sơ đã xóa mềm. |
| CV, phân tích và tải xuống | Xác nhận cùng chủ tại cả hai đầu liên kết. Khi cần tệp, lưu riêng, tải có kiểm tra quyền và hạn. Không đưa đường dẫn nội bộ vào phản hồi. |
| Hội thoại | Mã hội thoại riêng, không dùng ID phiên đăng nhập. Lưu khi đồng ý. Lọc theo chủ và phiên chat. Khi không lưu, chỉ giữ dữ liệu cần thiết trong phiên. Xóa lịch sử không xóa số lượt đã sử dụng. |
| Quản trị | Xem trạng thái dịch vụ, số liệu tổng hợp, tài khoản và mã đơn tối thiểu. Xử lý quyền, đối soát và yêu cầu dữ liệu qua Policy riêng. Hỗ trợ bằng mã yêu cầu, không hỏi CV hoặc mật khẩu. |

### Xuất và xóa dữ liệu

Xác nhận lại danh tính trước khi tạo yêu cầu. Chỉ một yêu cầu mở mỗi loại. Xuất tệp riêng có hạn cho chủ, loại trừ bí mật và dữ liệu người khác. Khi xóa tài khoản, mô tả hậu quả và thời gian xử lý trước xác nhận. Tách xóa tài khoản khỏi thùng rác hồ sơ.

Trước khi nhận dữ liệu thật phải duyệt thời hạn lưu cho CV, JD, chat, tệp xuất, bản sao lưu, nhật ký và đơn hàng. Khi xử lý xóa, loại bỏ hoặc ẩn danh dữ liệu theo chính sách, không để liên kết mồ côi. Không hứa đã xóa hết chỉ vì đã đặt deleted_at.

---

## 08 · ERD hồ sơ, lịch và CV

> **PLO2.** Đọc từ bảng cha sang bảng con. Hai vạch là đúng một, vòng tròn và vạch là không hoặc một, vòng tròn và chạc ba là không hoặc nhiều. Tên trên đường nối là cột tham chiếu hoặc vai trò của quan hệ.

### Một lần ứng tuyển, nhiều mốc và nhiều vòng

```mermaid
erDiagram
    users ||--o{ applications : user_id
    applications ||--o{ application_events : application_id
    applications ||--o{ interviews : application_id
    applications ||--o{ application_resume_links : application_id
    resume_versions ||--o{ application_resume_links : resume_version_id
    users ||--o| analytics_goals : user_id
```

Một hồ sơ không bắt buộc có lịch hoặc CV. Mỗi lịch chỉ thuộc một hồ sơ. Sự kiện hiệu chỉnh có thể trỏ về một sự kiện cũ cùng hồ sơ qua corrects_id. Đối chiếu theo khóa chủ được quy định tại §10–12.

### Phiên bản đã gửi tách khỏi kết quả phân tích

```mermaid
erDiagram
    direction LR
    users ||--o{ resumes : user_id
    resumes ||--o{ resume_versions : resume_id
    applications o|--o{ resume_optimizations : application_id
    resume_versions ||--o{ resume_optimizations : source_version_id
    resume_versions o|--o| resume_optimizations : output_version_id
```

| Câu hỏi | Đường truy vấn |
|---|---|
| Tôi đã gửi CV nào? | Từ hồ sơ đến các liên kết đã có submitted_at, theo thời điểm gửi. Đọc đúng snapshot bằng resume_version_id. |
| Bản nào đang được chọn? | Liên kết có is_current. Có thể đã gửi hoặc mới chọn. Tối đa một bản hiện hành mỗi hồ sơ. |
| Có cần hồ sơ khi dán JD? | Không. Phân tích cần một phiên bản nguồn, có thể chưa có hồ sơ hoặc bản đầu ra. Mỗi bản đầu ra chỉ thuộc tối đa một lần áp dụng. |

**Ví dụ.** CV chính “Frontend” có V1 và V2. Mây đã nhận V1. Người dùng chọn V2 cho Mây nhưng chưa gửi bổ sung. Chi tiết phải hiện “Đã gửi V1” và “Đang chọn V2”. Nếu không có bằng chứng gửi, hiển thị “Chưa ghi nhận”.

---

## 09 · ERD tài khoản và dịch vụ

> **PLO2.** Các sơ đồ chia theo câu hỏi nghiệp vụ. Bảng users ở mỗi hình là cùng một bảng. Các quan hệ user_id bổ sung để kiểm tra chủ được ghi trong từ điển, không vẽ lặp tất cả các đường.

### Đăng nhập, AI và vận hành

```mermaid
erDiagram
    users ||--o{ oauth_identities : user_id
    users ||..o| password_reset_tokens : email
    users ||--o{ chat_messages : user_id
    users ||--o{ ai_usage_events : user_id
    users ||--o{ data_requests : user_id
    users o|--o{ role_audits : actor_id
    users o|--o{ role_audits : target_id
```

Đường email là liên hệ logic của cơ chế đặt lại mật khẩu, không buộc cài FK email. Nhật ký phân biệt người thao tác và tài khoản bị thay đổi. Cả hai có thể khuyết sau xử lý dữ liệu theo chính sách.

### Một đơn hàng, nhiều thông báo, tối đa một lần cấp

```mermaid
erDiagram
    users ||--o{ payment_orders : user_id
    users ||--o| memberships : user_id
    payment_orders o|--o{ payment_webhook_events : order_id
    payment_orders ||--o{ membership_events : order_id
    users ||--o{ membership_events : user_id
```

| Trường hợp | Cách mô hình biểu diễn |
|---|---|
| Thành viên chưa mua | Không có dòng memberships vẫn là Free. Không lấy vai trò admin làm dấu hiệu đã mua. |
| Thông báo xác thực được nhưng chưa khớp đơn | order_id để trống, lưu mã tham chiếu để đối soát. Không có dòng cấp quyền. |
| Hai thông báo hợp lệ cho một đơn | Có thể có hai dòng thông báo, tối đa một sự kiện grant. Hạn hiệu lực nằm ở memberships. |
| Hỗ trợ khách hàng | Tra bằng mã đơn. Người đối soát là tài khoản quản trị, khác với chủ đơn nhận quyền. |

Lưu mốc thay đổi quyền lợi ở membership_events để giải thích biến động ngày hết hạn. Không tính giá lịch sử từ bảng giá đang hiển thị.

---

## 10 · Dữ liệu tài khoản và ứng tuyển

> **Quy ước cho §10–12.** Mặc định PK là id UUID, trừ khi chỉ rõ khóa khác. FK dùng cùng kiểu với khóa đích. Dấu ? cho phép NULL, trường còn lại bắt buộc. Ngày là date, thời điểm là timestamptz, tiền VND là số nguyên lớn. Không dùng chuỗi rỗng thay NULL.

### Sáu bảng đầu

| Bảng và model | Cột và điều kiện |
|---|---|
| 01 · users / User | name, email chuẩn hóa duy nhất, email_verified_at?, password? đã băm, role, status, timezone, created_at, updated_at, deleted_at?. Role gồm candidate, admin. Status gồm active, suspended, pending_deletion, deleted. Kiểm tra ở dịch vụ, chỉ thiếu mật khẩu khi có OAuth hợp lệ. |
| 02 · password_reset_tokens | email PK, token đã băm, created_at. Dùng cơ chế đặt lại của Laravel. Hủy token cũ khi đổi email hoặc đặt lại thành công. |
| 03 · oauth_identities / OAuthIdentity | user_id, provider, subject, last_login_at. UNIQUE(provider, subject). Trạng thái đăng nhập tạm ở session có hạn. |
| 04 · applications / Application | user_id, company, position, url?, normalized_url?, source?, source_normalized?, job_code?, job_code_normalized?, location?, work_mode?, job_description?, salary_text?, salary_min?, salary_max?, currency?, period?, applied_at?, deadline_at?, next_action?, next_action_at?, notes?, status, version, history_complete (mặc định true), created_at, updated_at, deleted_at?. |
| 05 · application_events / ApplicationEvent | user_id, application_id, seq, event_key, kind, from_status?, to_status?, effective_date?, corrects_id?, reason?, occurred_at, created_at. UNIQUE(application_id, seq) và UNIQUE(user_id, event_key). Các loại created, submitted, status_changed, response_received, trashed, restored, correction. |
| 06 · interviews / Interview | application_id → applications, title, starts_at, timezone, duration_minutes, format, location?, preparation?, notes?, status, version, created_at, updated_at. Chủ suy từ hồ sơ. Format gồm Online, Phone, On-site, Other. Trạng thái Scheduled, Completed, Cancelled. |

### Khóa, ràng buộc và truy vấn

CHECK giới hạn trạng thái và loại sự kiện. Mọi user_id tham chiếu users.id. Với cha và con đều mang user_id, tạo UNIQUE(user_id,id) trên cha và FK kép (user_id, khóa cha) ở con. Ví dụ sự kiện không thể trỏ tới hồ sơ khác chủ. corrects_id dùng FK (application_id,corrects_id) tới (application_id,id) duy nhất, chỉ được hiệu chỉnh mỗi mốc một lần. submitted cần effective_date. correction cần mốc gốc và lý do.

CHECK version và thời lượng dương, lương không âm, min ≤ max, có đơn vị và kỳ khi có số tiền. Hai unique index có điều kiện theo §03 cho (user_id,normalized_url) và (user_id,source_normalized,job_code_normalized) khi đủ giá trị. Index danh sách (user_id,status,updated_at,id), phân tích (user_id,applied_at), lịch (application_id,starts_at) và sự kiện (user_id,application_id,occurred_at).

---

## 11 · Dữ liệu CV, phân tích và AI

> **PLO2.** Phiên bản CV là ảnh chụp nội dung tại một thời điểm. Khi người dùng lưu bản mới, hệ thống không cập nhật đè lên bản đã gửi hoặc dùng làm nguồn phân tích.

| Bảng và model | Cột và điều kiện |
|---|---|
| 07 · resumes / Resume | user_id, name, is_master, archived_at?, created_at, updated_at. Unique index theo user_id khi is_master và chưa lưu trữ. Thay bản chính trong một giao dịch. |
| 08 · resume_versions / ResumeVersion | user_id, resume_id, number > 0, snapshot JSONB, origin, created_at. UNIQUE(resume_id,number). Snapshot có schema_version, thông tin liên hệ đã chọn, tiêu đề, tóm tắt, kinh nghiệm, học vấn và nhóm kỹ năng. Nguồn manual, duplicate, import hoặc ai. |
| 09 · application_resume_links / ApplicationResumeLink | user_id, application_id, resume_version_id, linked_at, submitted_at?, is_current. Unique index theo application_id khi is_current. Index (application_id,submitted_at). Không xóa dây chuyền CV đã gửi. |
| 10 · resume_optimizations / ResumeOptimization | user_id, application_id?, source_version_id, output_version_id?, job_text, result? JSONB, proposals? JSONB, accepted? JSONB, model, prompt_version, status, request_key, consented_at?, created_at, updated_at. UNIQUE(user_id,request_key). output_version_id duy nhất khi có giá trị. |
| 11 · analytics_goals / AnalyticsGoal | user_id PK, weekly_applications?, monthly_interviews?, target_offers?, updated_at. Mục tiêu là số nguyên dương, NULL để tắt. target_offers tính theo tháng. |
| 12 · chat_messages / ChatMessage | user_id, session_id, sender, message, references_json, request_key, created_at. Sender gồm user, assistant. UNIQUE(user_id,session_id,request_key,sender). Index (user_id,session_id,created_at,id). |
| 13 · ai_usage_events / AiUsageEvent | user_id, feature, request_key, model, prompt_version, period_start, units, status, reserved_until?, created_at, updated_at. UNIQUE(user_id,feature,request_key). Index (user_id,feature,period_start,status). Không lưu lại toàn văn đầu vào ở sổ lượt. |

### Kiểm tra đồng thời

- FK kép theo §10 cho phiên bản với CV, liên kết với cả hồ sơ và phiên bản, phân tích với hồ sơ và cả hai phiên bản. Khi áp dụng, khóa lần phân tích, kiểm tra đầu ra cùng CV và khác nguồn. Trạng thái applied bắt buộc có output_version_id, các trạng thái khác để NULL. Các trạng thái còn lại là pending, processing, completed, failed.
- Chốt kỳ sử dụng từ cấu hình theo tài khoản. Khóa tài khoản trước khi cộng lượt reserved còn hạn và settled trong kỳ. Từ chối nếu vượt hạn mức. Số lượt không âm. Chuyển reserved sang settled một lần hoặc released khi lỗi, hết hạn. Kết quả muộn không được tự quyết toán lượt đã giải phóng.
- Đối chiếu và Hỏi AI dùng cùng sổ lượt, tách feature. Thử lại yêu cầu đang chạy trả trạng thái chờ. Lỗi đã giải phóng có thể thử lại qua thao tác mới. Không tính thêm lượt cho tải lại kết quả.

---

## 12 · Dữ liệu thương mại và quản trị

> **PLO2.** Phân biệt đơn hàng, thông báo thanh toán, quyền đang có và lịch sử cấp quyền. Một bản ghi duy nhất không đủ để giải thích cả bốn câu hỏi khi cần đối soát.

| Bảng và model | Cột và điều kiện |
|---|---|
| 14 · payment_orders / PaymentOrder | user_id, plan, pricing_version, amount > 0, currency = VND, duration_days > 0, provider, provider_order_id?, transfer_code duy nhất, request_key, status theo §06, created_at, expires_at, completed_at?. UNIQUE(user_id,request_key), UNIQUE(provider,provider_order_id). Hạn sau ngày tạo. completed_at bắt buộc khi và chỉ khi completed. |
| 15 · payment_webhook_events / PaymentWebhookEvent | provider, event_key, transaction_ref?, order_ref, order_id? → payment_orders, amount, currency, received_at, processed_at?, result, reviewed_by? → users, reviewed_at?, resolution?. UNIQUE(provider,event_key). Index (order_id,received_at). Không lưu toàn bộ thông báo. |
| 16 · memberships / Membership | user_id PK, tier, pro_expires_at?, updated_at. Tier gồm free/pro. Pro cần hạn cụ thể. Quyền hiệu lực xét cả tier và hạn tại lúc hỏi. |
| 17 · membership_events / MembershipEvent | user_id, order_id, kind, provider, transaction_ref, previous_expiry?, new_expiry?, created_at. FK kép với đơn. Hai unique index riêng khi kind = grant, một theo order_id, một theo (provider,transaction_ref). Loại grant hoặc adjustment. Cấp quyền cần mã giao dịch ổn định và hạn mới. |
| 18 · role_audits / RoleAudit | actor_id?, target_id? → users, action, old_role, new_role, old_status, new_status, reason, created_at. Ghi cả thay đổi vai trò và khóa/mở tài khoản. Cột không đổi giữ cùng giá trị. Chỉ cho khuyết tham chiếu khi xử lý vòng đời dữ liệu theo chính sách. |
| 19 · data_requests / DataRequest | user_id, kind, status, requested_at, resolved_at?, handled_by? → users, reason?, export_ref?, expires_at?. Loại export/delete. Trạng thái pending, processing, completed, rejected, cancelled. Unique theo (user_id,kind) khi pending hoặc processing. export_ref chỉ là tham chiếu riêng có hạn. |

### Giao dịch và trách nhiệm

- Phân biệt **event_key** của một thông báo với **transaction_ref** của giao dịch tiền. Một giao dịch có thể phát nhiều thông báo. Nếu dịch vụ thiếu mã ổn định hoặc không xác định được đơn, không cấp tự động.
- Đối soát lưu danh tính người xử lý, thời điểm và lý do. Thông báo thứ hai không được thay đổi số tiền đã chốt hoặc ghi đè lần cấp đầu. Index (user_id,created_at,id) phục vụ lịch sử đơn hàng, (target_id,created_at) cho nhật ký quyền.
- Không xóa dây chuyền lịch sử giao dịch khi đóng tài khoản. Tách thông tin định danh có thể xóa khỏi dữ liệu phải giữ theo chính sách đã duyệt. Báo cáo quản trị chỉ dùng số tổng hợp và thông tin tối thiểu cho từng nhiệm vụ.

---

## 13 · Migration và tính nhất quán

> **PLO2.** Mặc định tạo CSDL trống riêng cho Laravel. Mốc 019 thuộc dự án Node. Laravel dùng tên migration theo thời gian, không tiếp tục đánh số 020 và không chạy hai trình migration trên cùng CSDL.

### Thứ tự xây dựng

1. Kiểm tra migration mặc định để không tạo hai lần users hoặc password_reset_tokens. Tạo §10, §11 rồi §12, cha trước con. Thêm FK tự tham chiếu sau khi có khóa đích. Dùng **uuid, foreignUuid, timestampsTz, softDeletesTz** phù hợp từng bảng. Không dùng khóa số mặc định cho FK của users UUID, kể cả bảng sessions khi chọn lưu phiên trong PostgreSQL.
2. Mỗi Model UUID dùng khóa đơn. Bổ sung FK kép và unique index có điều kiện tại PostgreSQL. Khai báo rõ PK user_id, khóa order_id và các bảng không đủ cặp created_at, updated_at. Gán trường qua danh sách cho phép, ép kiểu JSON và ngày. Dùng SoftDeletes cho hồ sơ và tài khoản.
3. Kiểm thử trên PostgreSQL trống, seed hai lần, kiểm khóa, quan hệ, số dòng và rollback theo thứ tự ngược trong DB thử dùng một lần. Khi phát hành, tách thay đổi cấu trúc, điền dữ liệu và xác nhận ràng buộc thành các đợt tương thích. Không dùng down để phục hồi dữ liệu khách.

### Gửi lặp, xung đột và nhập CSV

Ngoài 19 bảng, hạ tầng gồm migrations và các bảng phiên, hàng đợi, cache tùy cấu hình. Dùng bảng kỹ thuật **request_receipts** cho thao tác tạo hoặc cập nhật cần thử lại an toàn. PK (user_id,scope,request_key), lưu dấu nội dung chuẩn hóa, mã tài nguyên, mã kết quả và hạn. Không sao chép CV vào biên nhận.

Cùng khóa và nội dung trả lại tham chiếu đã tạo sau khi kiểm quyền. Khác nội dung trả 409. Ghi biên nhận cùng giao dịch nghiệp vụ. Kiểm tra gửi lặp trước kiểm version. Cập nhật theo id, chủ và version, tăng version khi thành công. Khóa nghiệp vụ thanh toán và AI vẫn có hiệu lực khi biên nhận hết hạn.

CSV UTF-8 có hàng tiêu đề, cần company và position. Xem trước từng dòng hợp lệ, trùng, sai, không ghi trước xác nhận. Khi lưu, kiểm lại dữ liệu và quyền, dùng mã đợt + số dòng làm khóa lặp. Chỉ nhập dòng hợp lệ đã chọn. Báo số thực lưu và lỗi theo dòng. Tệp tạm có hạn, tách theo chủ.

### Bảng cũ không đưa sang mô hình đích

Không tạo contacts, `outreach_*`, `application_follow_up_*`, career_roadmaps, interview_simulation_sessions, bảng đánh giá công ty, datasets, job_subscriptions hay bảng dashboard. Thay RBAC động bằng hai vai trò và Policy. Giữ một sổ lượt AI thay usage_ledgers. Hỗ trợ qua email. Không tự nâng mentor hay moderator cũ thành admin.

### Chuyển từ hệ cũ chỉ khi được giao riêng

Kiểm tra cả bốn bảng tạo trong service cũ gồm user_resumes, resume_optimizations, user_analytics_goals và chat_messages. Giữ UUID hợp lệ, kiểm tra chủ, đổi interviews.at thành starts_at, cách ly dòng không xác định. Chỉ tạo snapshot có bằng chứng, đánh dấu history_complete = false nếu lịch sử thiếu. Đối soát dữ liệu, quyền, tổng tiền, thử phục hồi, dừng ghi lúc chuyển và lập phương án quay lại trước khi mở. Không xóa bảng nguồn.

---

## 14 · Route, controller và Eloquent

> **PLO2 / PLO3.** Route đi qua middleware, ràng buộc tài nguyên, Policy và Form Request. Controller gọi dịch vụ nghiệp vụ. Eloquent truy vấn theo chủ. Blade hiển thị kết quả. Ghi thành công chuyển về trang xem để tải lại không gửi form lần nữa.

### Bản đồ đường dẫn đề xuất

| Nhóm | Phương thức và đường dẫn | Controller → view Blade |
|---|---|---|
| F09 | GET /, /pricing, /help, /privacy, /terms | Home, Page → home, pages/* |
| F01 | GET và POST /register, /login, /forgot-password. GET /reset-password/{token}, POST /reset-password, /logout. GET /verify-email, GET /verify-email/{id}/{hash} có chữ ký và hạn. | Registration, Session, Password, Verification → auth/* |
| F01 | GET /auth/google và /auth/google/callback. GET, PATCH /account. PUT /account/password. GET, POST /data-requests. GET /data-requests/{request}/download. | OAuth, Account, DataRequest → account/* |
| F02–03 | GET /dashboard, /applications/trash. Resource /applications. POST /applications/{application}/restore, /applications/{application}/events. POST /applications/import/preview, /applications/import/confirm. | Dashboard, Application, Event, Import → dashboard, applications/* |
| F04 | Resource /applications/{application}/interviews. GET /calendar và /calendar/{interview}/ics. | Interview, Calendar → interviews/*, calendar |
| F05 | Resource /resumes. POST /resumes/{resume}/versions. GET /versions/{version}/pdf. POST /applications/{application}/cv-links, POST /cv-links/{link}/submit. | Resume, ResumeVersion, CvLink → resumes/* |
| F06–07 | GET, POST /optimizations. GET /optimizations/{id}. POST /optimizations/{id}/apply. GET /analytics, PUT /goals. | Optimization, Analytics, Goal → optimizations/*, analytics |
| F08 | POST /chat. GET, DELETE /chat/history theo phiên của chủ. | Chat → components/chat |
| F10 | GET, POST /orders. GET /orders/{order}. POST /webhooks/payment riêng cho nhà cung cấp. | Order, PaymentWebhook → billing/* hoặc phản hồi máy chủ |
| F11 | GET /admin, /admin/users, /admin/orders, /admin/audits, /admin/data-requests. PATCH /admin/users/{user}/role, /admin/users/{user}/status. POST /admin/orders/{order}/review. PATCH /admin/data-requests/{id}. | Admin Dashboard, User, Role, OrderReview, Audit, DataRequest → admin/* |

Tên lớp viết gọn, thêm hậu tố Controller. Đường dẫn tính từ gốc. Resource có danh sách, tạo, xem, sửa, xóa. DELETE hồ sơ xóa mềm, CV lưu trữ, lịch chỉ xóa khi nhập sai. Đường dẫn tĩnh đứng trước tham số động. Dùng scopeBindings cho lịch, Policy cho chủ và các route đơn lẻ. Chỉ lấy hồ sơ đã xóa khi xem thùng rác hoặc khôi phục.

User hasMany Application, Resume, PaymentOrder và hasOne Membership, AnalyticsGoal. Application hasMany Interview, ApplicationEvent, ApplicationResumeLink. Resume hasMany ResumeVersion. Liên kết belongsTo Application và ResumeVersion. Khai báo riêng hai vai trò nguồn và đầu ra trong ResumeOptimization.

---

## 15 · Màn hình và thao tác

> **PLO3.** Lấy Preview JobTrack đã duyệt làm mẫu thị giác. Mẫu gốc là design-preview/jobtrack-release/jobtrack-live-parity.html. Dựng lại bằng Blade. Không sao chép dữ liệu mẫu, cách lưu cục bộ hoặc JavaScript đóng gói của Preview làm nghiệp vụ sản phẩm.

### Cấu trúc giao diện

| Khu vực | Người dùng thấy gì và làm gì? |
|---|---|
| Công khai | Lợi ích, ba bước sử dụng, ảnh dữ liệu giả, bảng giá đã duyệt, hỏi đáp, hỗ trợ và chính sách. Nút chính “Dùng thử miễn phí”. Chưa mở bán thì ẩn nút mua. |
| Không gian cá nhân | Tổng quan, Hồ sơ ứng tuyển, Lịch phỏng vấn, Kho CV, Đối chiếu CV & JD, Phân tích. Hỏi AI ở vị trí dễ thấy, không che nút lưu. Tài khoản, gói, trợ giúp và đăng xuất nằm trong menu cá nhân. |
| Tổng quan | Việc quá hạn, hồ sơ cần cập nhật, lịch gần nhất và số lượng theo trạng thái. Khi chưa có dữ liệu, ưu tiên “Thêm hồ sơ đầu tiên”. |
| Hồ sơ | Tìm kiếm, nguồn, trạng thái, khoảng ngày, thêm mới và nhập CSV. Chi tiết có thông tin, CV đã gửi, lịch, lịch sử. Nút lưu cho biết đang xử lý. Xóa mềm có xác nhận và đường tới thùng rác. |
| Lịch và CV | Lịch danh sách, tuần, tháng dùng chung dữ liệu. Kho CV cho phép chọn bản chính, xem trước, nhân bản, lưu trữ, xuất. Đối chiếu đặt bản gốc cạnh đề xuất, trên điện thoại xếp dọc theo từng đoạn. |
| Phân tích | Thẻ số liệu có mẫu số và kỳ lọc, phễu theo từng mốc thực, bảng nguồn căn thẳng số, mục tiêu, danh sách cần hành động kèm lý do. Ghi rõ nếu có bỏ qua vòng, không ép các cột giảm dần. |
| Quản trị | Tách layout riêng. Dashboard tổng hợp, bộ lọc tài khoản, tình trạng giao dịch, yêu cầu dữ liệu và nhật ký. Cho xem trước tác động và yêu cầu lý do khi thay quyền hoặc khóa tài khoản. |

### Quy tắc dùng chung

- Blade dùng layouts/app, layouts/guest, layouts/admin và components cho ô nhập, lỗi, trạng thái, xác nhận và phân trang. Tìm theo công ty hoặc vị trí. Mặc định updated_at giảm dần rồi id giảm dần, 20 dòng/trang. Cho sắp theo cập nhật, ngày nộp hoặc hạn. Giữ bộ lọc khi đi và về, quay lại trang trước nếu vừa xóa dòng cuối trang.
- Trang danh sách có trạng thái tải, trống, lọc không khớp và lỗi kèm thử lại. Giữ dữ liệu form an toàn khi có lỗi. Cảnh báo khi rời bản chưa lưu. Nhãn nút có nghĩa, đi được bằng bàn phím. Hộp thoại đóng trả focus về nút mở.
- Kiểm tra 360, 768 và 1440 px. Một viền focus cho tìm kiếm, một đường chia mỗi hàng lịch. Tên dài xuống dòng. Không cuộn ngang toàn trang. Thao tác chính trên điện thoại không phụ thuộc rê chuột.

**Kết quả cần đo.** Ít nhất 4/5 người thử mới tự lưu và tìm lại hồ sơ trong ba phút từ lần đăng nhập đầu. Ghi thời gian và lý do bỏ dở thực tế.

---

## 16 · Kiểm thử, validation và minh chứng

> **PLO3.** Mã T01–T14 thống nhất với 03-NGHIEM-THU.md. Đây là tiêu chí cần đạt, chưa có kết quả chạy Laravel. Từng ca ghi phiên bản, môi trường, ngày, người thử, mong đợi, thực tế và bằng chứng đã che dữ liệu.

### Quy tắc đầu vào và phiên

StoreApplicationRequest và UpdateApplicationRequest loại khoảng trắng ngoài, công ty và vị trí từ 1–250 ký tự, URL http/https tối đa 2.048 byte sau chuẩn hóa. Kiểm tra ngày hợp lệ, định dạng và lương theo §10. Form trả lỗi sát trường, không điền lại mật khẩu. JSON sai đầu vào trả 422, xung đột trả 409, không tìm thấy hoặc sai chủ trả 404, thiếu quyền chức năng trả 403.

Dùng middleware web, auth, giới hạn yêu cầu và Policy. Form thay đổi dữ liệu có @csrf và @method khi cần. Tạo lại phiên sau đăng nhập. Khi đăng xuất dùng POST, hủy phiên và tạo lại mã CSRF. Blade hiển thị dữ liệu đã escape. Chỉ tách webhook máy chủ khỏi luồng form, giữ xác thực nguồn. Kiểm thử CSRF bằng trình duyệt với middleware thực sự hoạt động.

| Mã | Ca thử | Dấu hiệu đạt |
|---|---|---|
| T01 | Đăng ký, xác minh, Google nếu bật, hết phiên, đặt lại, xuất, xóa | Liên kết dùng một lần. Đúng chủ, có xác nhận và trạng thái. |
| T02 | Trống, sai URL, mã trùng, lưu lặp, hai cửa sổ, CSV, khôi phục | Báo đúng lỗi. Một dòng hợp lệ, một thiếu vị trí, một trùng chỉ nhập một. Khôi phục trùng giữ nguyên thùng rác. |
| T03 | Dời 09:00 → 10:00 ở Việt Nam, qua ngày, trùng, hủy, ICS | 10:00 là 03:00 UTC. Hủy không còn nhắc, không lặp lịch. |
| T04 | V1/V2, chọn và gửi, xuất, tên dài có dấu | Bản gửi cũ nguyên vẹn. PDF mở được. Không hiện nhập tệp chưa hỗ trợ. |
| T05 | React/SQL, bỏ gợi ý, lưu hai lần, hết lượt | Không bịa SQL, không trừ lượt lỗi hoặc tạo hai bản. |
| T06 | A1–B1, lọc nguồn, sửa mốc, tròn 7 ngày, kỳ rỗng | Đúng §17. Sửa mốc loại số cũ. Không chia cho 0. |
| T07 | Hỏi lịch ngày mai, dữ liệu trống, AI tắt | Đúng ngày và chủ, có căn cứ, không tự sửa đơn. |
| T08 | Từ trang chủ đến lưu và tìm lại trên điện thoại | Không cần thanh toán, đo theo §15. |
| T09 | Sai, trễ, hủy, trùng đồng thời, hai đơn hợp lệ, lỗi giữa giao dịch | Đúng chủ, mỗi đơn cấp một lần. Hai đơn cộng đủ hạn. Lỗi không cấp dở dang. |
| T10 | Hết Pro, đã trả chưa có quyền, hỗ trợ | Giữ dữ liệu, tra được mã, không yêu cầu trả lại. |
| T11 | Hai chủ, quyền admin, form, CSRF, phân vai | Không lẫn dữ liệu, thao tác trái quyền bị từ chối, thay đổi hợp lệ có nhật ký. |
| T12 | Ba kích thước, bàn phím, 21 dòng, sắp và lọc | Không tràn, không che nút, phân trang đúng, không lặp dòng. |
| T13 | AI lỗi, email gián đoạn, mất mạng khi lưu | Có mã tra cứu và thử lại an toàn, phần lõi vẫn dùng được. |
| T14 | Cài sạch, nạp lại seed, mở URL sâu và phục hồi thử | Có bằng chứng độc lập cho từng bước, dữ liệu mẫu khớp. |

---

## 17 · Cài đặt và dữ liệu mẫu

> **PLO3.** Chỉ áp dụng cho repository Laravel mới có đủ mã và lockfile. Không thực hiện các lệnh này ở dự án Node. Chưa chạy cài đặt hoặc migration trong lần sửa báo cáo.

### Môi trường triển khai đề xuất

Đề xuất Laravel 13 và PHP 8.3–8.6 theo [bảng hỗ trợ](https://laravel.com/docs/13.x/releases). Nếu môn học bắt buộc Laravel 12, khóa phiên bản tương ứng trước khi tạo dự án. Chuẩn bị Composer 2, PostgreSQL, pdo_pgsql và Node tương thích Vite. Ghi phiên bản thực chạy trong README của repo mới.

1. Từ bản sao sạch, chạy **composer install**. Trong PowerShell chỉ dùng **Copy-Item .env.example .env** nếu tệp đích chưa có. Chạy **php artisan key:generate** cho môi trường mới. Không thay khóa ứng dụng đang hoạt động.
2. Cấu hình DB_CONNECTION=pgsql, máy chủ, cổng, tên DB, tài khoản và mật khẩu trong môi trường riêng. Xác nhận DB demo trống và DB test độc lập trước mọi thao tác ghi. Dùng thư nội bộ, AI và thanh toán mô phỏng. Không gửi giá trị bí mật vào chat.
3. Chạy **npm ci**, **npm run build**, rồi **php artisan migrate** trên DB demo được phép. Kiểm tra **php artisan migrate:status** sau khi tạo bảng. Chạy **php artisan db:seed --class=DemoSeeder**. Không dùng migrate:fresh với dữ liệu cần giữ.
4. Chạy **php artisan test** trên PostgreSQL thử riêng rồi **php artisan serve** cho demo, mở địa chỉ lệnh trả về. Bật worker nếu dùng hàng đợi. Ghi rõ ca chạy bằng tay hoặc tự động. Không dùng máy chủ phát triển để mở bán.

### DemoSeeder có thể chạy lại

Đồng hồ demo và test cố định lúc **10:00 ngày 15/06/2026, Asia/Ho_Chi_Minh**. Lọc ngày nộp 01–15/06/2026. Dùng ID và mã sự kiện cố định. Không kích hoạt đồng hồ giả hoặc tài khoản mẫu ở môi trường khách thật.

| Mã | Nguồn · ngày nộp | Dữ liệu bắt buộc |
|---|---|---|
| A1 | TopCV · 01/06 | Applied, chưa phản hồi. |
| A2 | TopCV · 02/06 | Đã phản hồi, vào Interview, hai vòng hoàn tất, nhận Offer. |
| A3 | LinkedIn · 10/06 | Đã phản hồi và vào Interview. Vòng 1 lúc 09:00 ngày 16/06. |
| A4 | Trống · 12/06 | Có phản hồi từ chối trước phỏng vấn. |
| A5 / A6 | TopCV · chưa nộp / 03/06 | A5 Saved hạn 17/06. A6 đã xóa mềm. |
| B1 | LinkedIn · 01/06 | Offer của B, không xuất hiện với A. |

**Đối chiếu A.** 4 hồ sơ đã nộp. Nguồn lần lượt TopCV 2, LinkedIn 1, chưa xác định 1. Phản hồi 3/4 = 75%, phỏng vấn 2/4 = 50%, Offer 1/4 = 25%. A1 và A5 cần chú ý. Không trộn dữ liệu B. Seed thêm CV V1 có React của A, một quản trị viên thử và một đơn hàng pending của A.

---

## 18 · Phân công và minh chứng

> PLO6 • Phân công mẫu, chưa xác nhận tên thành viên và ngày nộp. Chỉ ghi nhận đóng góp có bằng chứng.

### Kế hoạch bốn tuần

|Vai trò dự kiến|Đầu việc và sản phẩm bàn giao|Người kiểm tra|
|---|---|---|
|A • Phân tích và dữ liệu|Tuần 1 chốt UC00–06, ERD. Tuần 2 migration, factory và seed. Tuần 3 đối chiếu dữ liệu. Tuần 4 thử cài sạch.|B rà FK và chuyển đổi|
|B • Backend|Tuần 1 hợp đồng route. Tuần 2 CRUD, Policy và lịch. Tuần 3 CV, AI, thanh toán giả. Tuần 4 kiểm thử giao dịch.|D kiểm T01–T11|
|C • Blade và trải nghiệm|Tuần 1 khung giao diện. Tuần 2 form, danh sách và lịch. Tuần 3 so sánh CV, phân tích. Tuần 4 kiểm tra điện thoại.|A đối chiếu use case|
|D • Kiểm thử và phát hành|Tuần 1 lập bộ ca. Tuần 2 tự động hóa. Tuần 3 kiểm thử tích hợp. Tuần 4 gói mã, hướng dẫn, minh chứng và demo.|C cài lại theo tài liệu|

Nếu một người thực hiện nhiều vai trò, ghi đúng tên và phạm vi thực tế. Không tính AI là thành viên. Chốt người phụ trách và hạn ngày cụ thể ngay khi biết lịch nộp. Phân chia theo khối lượng và rủi ro.

### Dấu vết hiện có của dự án gốc

|Commit|Nội dung theo tiêu đề Git|Giới hạn minh chứng|
|---|---|---|
|609e84a|Điều chỉnh network alias cho kiểm tra nginx ở CI|Không chứng minh cài được Laravel|
|f49dd90|RBAC, giao diện, kiểm thử và CI/CD|Cần đối chiếu diff và kết quả chạy|
|7b5d148|Bản phát hành giao diện web|Chưa xác nhận đóng góp từng người|

### Nhật ký và xử lý bất đồng

Mỗi việc ghi mã, ngày bắt đầu, hạn, tên người làm, tiêu chí, liên kết commit hoặc tài liệu, người rà soát, kết quả test và ngày đóng. Mỗi tuần so sánh kế hoạch với thực tế. Việc chậm phải ghi nguyên nhân, người hỗ trợ và hạn mới.

**Ví dụ phối hợp.** Khi khôi phục đơn trùng URL, giao diện có thể muốn tạo bản thứ hai trong khi CSDL chặn. A ghi quy tắc, B trả lỗi xung đột, C hiện liên kết bản hiện hữu, D chạy lại T02. Đính kèm kết quả trước khi đóng.

### Gói mã nguồn và minh chứng

- Bàn giao README, .env.example chỉ có giá trị mẫu, composer.json, composer.lock, package.json, package-lock.json, artisan, bootstrap, config, public, routes, app, resources, database, tests và các tệp cần thiết để cài sạch. Không kèm .env, CV thật, khóa riêng hoặc database khách hàng.
- Với mỗi UC ghi người làm, liên kết thay đổi, ca T, lệnh, mã thoát hoặc ảnh, lỗi còn lại và người xác nhận. Trạng thái gồm Chưa chạy, Bị chặn, Lỗi, Đạt. Giữ kết quả chạy lại sau sửa. Không ghi nhận kết quả mô phỏng như giao dịch thật.
- Dùng thử nội bộ với dữ liệu giả trước. Khi có người dùng thật cần chính sách dữ liệu được duyệt, kênh hỗ trợ, sao lưu đã thử phục hồi và người có quyền dừng dịch vụ. Không coi mã của dự án cũ là phần đóng góp đã hoàn thành cho bản Laravel.

---

## 19 · Kịch bản bảo vệ và bàn giao

> **Nhóm 7.** Demo 8 phút trên bộ mẫu §17. Hiện nhãn mô phỏng ở AI và thanh toán. Đăng nhập đúng chủ trước mỗi thao tác. Dùng dữ liệu mẫu riêng cho kiểm thử làm thay đổi lịch sử.

| Thời gian | Thao tác | Điểm cần giải thích |
|---|---|---|
| 0–1 phút | Đăng nhập A, mở Tổng quan, bấm A1 và A5. | Bài toán, người dùng, lý do cần hành động. |
| 1–2 phút | Mở Phân tích 01–15/06 **trước khi thêm hồ sơ**. Chọn nguồn và mở danh sách. | Mẫu số 4, hai vòng A2 chỉ tính một hồ sơ. |
| 2–3 phút | Thêm Mây – Frontend, thử trống, chọn V1 và xác nhận đã nộp hôm nay. | Form Request, quyền theo chủ và giao dịch ghi lịch sử. Bỏ lọc nguồn. Mẫu số kỳ 01–15/06 là 5. |
| 3–4 phút | Dán JD React/SQL, duyệt sửa mô tả React, lưu V2 và mở lại Mây. | V1 là bản đã gửi. Không tự thêm SQL. |
| 4–5 phút | Dời lịch A3 ngày 16/06 sang 10:00, xuất ICS, hỏi lịch ngày mai. | Cùng sự kiện, 03:00 UTC và 10:00 ở Việt Nam. |
| 5–6 phút | Với A, mô phỏng xác nhận lặp cho cùng đơn. Sau đó đăng xuất và mở B. | A chỉ nhận một lần. B không thấy đơn, lịch hay CV của A. |
| 6–7 phút | Mở quản trị bằng tài khoản thử riêng. Tra mã đơn. | Tách quyền hạn, quyền lợi và dữ liệu riêng. |
| 7–8 phút | Mở route, controller, model, Blade và test UC01. | Giải thích đường đi từ nút Lưu tới bản ghi và phản hồi lỗi. |

### Câu hỏi khi bảo vệ

**Vì sao không có bảng công ty?** Mỗi lần nộp cần giữ tên và nguồn lúc nộp. Chỉ cần danh mục khi có chức năng quản lý công ty dùng chung.

**Tại sao cần giao dịch và khóa duy nhất?** Giao dịch giữ hồ sơ và lịch sử đồng nhất. Khóa duy nhất giữ một lần cấp Pro khi hai thông báo đến cùng lúc.

**Đã làm xong Laravel chưa?** Chỉ trả lời dựa trên bản chạy, mã, ảnh và kết quả thử thật. Hiện báo cáo là thiết kế, chưa phải biên bản nghiệm thu.

### Điều kiện ra quyết định

| Mốc | Bằng chứng cần có | Hiện trạng |
|---|---|---|
| Thiết kế | Phạm vi, UC, ERD, 19 bảng, MVC, quyền và kiểm thử | Đã lập phương án |
| Nộp đồ án | Laravel cài sạch, seed, T01–T14, nhật ký có tên và demo chạy được | Chưa xác minh |
| Mở bán | Chốt giá, hạn mức, chi phí, chính sách, nhà cung cấp thật, đối soát, hoàn tiền, phục hồi và người trực | Chưa đủ bằng chứng |

Tham chiếu Laravel 13 · [Vòng đời phiên bản](https://laravel.com/docs/13.x/releases) · [Routing](https://laravel.com/docs/13.x/routing) · [Migration](https://laravel.com/docs/13.x/migrations) · [Xác thực](https://laravel.com/docs/13.x/authentication) · [CSRF](https://laravel.com/docs/13.x/csrf)
