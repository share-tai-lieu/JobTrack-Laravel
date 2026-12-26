import xml.etree.ElementTree as E, json, textwrap, os
from pathlib import Path
os.chdir(Path(__file__).parent)
rows=[]
def add(feature,name,actor,pre,main,alt,error,post,graph):
 rows.append((dict(id=f'{len(rows)+1:02}',feature='F'+str(feature).zfill(2),name=name,actor=actor,pre=pre,main=main,alt=alt,error=error,post=post),graph.split('|')))
u='Ứng viên'
g='Khách'
a='Quản trị viên'
add(1,'Đăng ký tài khoản',g,'Chưa đăng nhập và có email nhận thư.',
'1. Nhập tên, email, mật khẩu và xác nhận. 2. Hệ thống chuẩn hóa email, kiểm tra dữ liệu. 3. Tạo tài khoản và gửi liên kết xác minh. 4. Mở Tổng quan trống.',
'4a. Bỏ qua hướng dẫn để tự tạo hồ sơ đầu tiên. Kết thúc đăng ký.',
'2a. Email trùng hoặc mật khẩu không khớp. Báo tại trường, xóa ô mật khẩu và quay lại bước 1.',
'Tài khoản ứng viên hoạt động với gói Free. Phải xác minh email trước khi mua hoặc xuất dữ liệu.',
'Nhập thông tin và xác nhận mật khẩu|Kiểm tra biểu mẫu và chuẩn hóa email|Xem hướng dẫn|Tạo tài khoản Free và gửi thư xác minh|Xem hướng dẫn trên Tổng quan|Bỏ hướng dẫn|Tạo tài khoản, gửi thư và mở thẳng Tổng quan|Thông tin sai|Báo lỗi tại trường và yêu cầu nhập lại')
add(1,'Đăng nhập',g,'Có tài khoản đang hoạt động.',
'1. Gửi email và mật khẩu. 2. Kiểm tra thông tin, trạng thái và giới hạn yêu cầu. 3. Tạo lại mã phiên và mở Tổng quan.',
'1a. Nếu Google đã được bật, xác thực bằng định danh đã liên kết. Kiểm tra trạng thái ở bước 2 rồi tiếp tục bước 3.',
'2a. Sai thông tin hoặc tài khoản bị khóa. Từ chối cấp phiên và kết thúc lần thử.',
'Chỉ phiên hợp lệ được truy cập dữ liệu của chủ tài khoản.',
'Chọn cách đăng nhập|Xác thực và kiểm tra trạng thái tài khoản|Mật khẩu đúng|Tạo lại mã phiên|Mở Tổng quan|Google hợp lệ|Mở phiên cho định danh đã liên kết|Bị từ chối|Báo lỗi và giữ trang đăng nhập')
add(1,'Đăng xuất',u,'Có phiên làm việc trên trình duyệt.',
'1. Chọn Đăng xuất. 2. Máy chủ kiểm tra yêu cầu POST và mã CSRF. 3. Hủy phiên hiện tại, tạo mã CSRF mới rồi về trang công khai.',
'2a. Nếu phiên đã hết hạn, chuyển về đăng nhập và kết thúc.',
'2b. Phiên còn hiệu lực nhưng mã CSRF sai. Chặn yêu cầu, tải lại trang rồi thử lại từ bước 1.',
'Đăng xuất thành công chỉ kết thúc phiên trên trình duyệt hiện tại.',
'Chọn Đăng xuất|Kiểm tra phiên và mã CSRF|Hợp lệ|Hủy phiên và đổi mã CSRF|Mở trang công khai|Phiên đã hết|Chuyển về trang đăng nhập|Mã CSRF sai|Chặn yêu cầu và đề nghị tải lại trang')
add(1,'Đặt lại mật khẩu',g,'Có quyền truy cập hộp thư tương ứng.',
'1. Gửi email tại trang Quên mật khẩu. 2. Hiện thông báo chung và gửi thư nếu tài khoản phù hợp. 3. Mở liên kết, nhập mật khẩu mới. 4. Kiểm tra mã, lưu mật khẩu đã băm, hủy mã và các phiên cũ.',
'2a. Email chưa đăng ký vẫn nhận cùng thông báo trên màn hình. Kết thúc mà không gửi thư.',
'4a. Mã hết hạn hoặc đã dùng. Từ chối đổi mật khẩu và cho yêu cầu lại ở bước 1.',
'Mã thành công chỉ dùng một lần. Người dùng đăng nhập lại.',
'Yêu cầu liên kết đặt lại mật khẩu|Phản hồi chung, gửi thư nếu có tài khoản và kiểm tra mã khi mở|Mã hợp lệ|Lưu mật khẩu mới đã băm|Hủy mã và các phiên cũ|Không có tài khoản|Dừng sau thông báo chung, không gửi thư|Mã hết hiệu lực|Giữ mật khẩu cũ, cho xin liên kết mới')
add(1,'Cập nhật tài khoản',u,'Đã đăng nhập bằng tài khoản hoạt động.',
'1. Mở cài đặt và sửa tên hoặc múi giờ. 2. Kiểm tra dữ liệu. 3. Lưu thông tin và hiển thị lại lịch theo múi giờ mới.',
'1a. Khi đổi mật khẩu, xác nhận danh tính và nhập mật khẩu mới hai lần. Qua bước 2, lưu mật khẩu đã băm rồi kết thúc.',
'2a. Múi giờ không hợp lệ hoặc xác nhận sai. Giữ thông tin cũ và quay lại bước 1.',
'Giờ hiển thị có thể đổi, thời điểm tuyệt đối của lịch hẹn vẫn giữ nguyên.',
'Chọn nội dung cần thay đổi|Kiểm tra dữ liệu và danh tính khi cần|Hồ sơ hợp lệ|Lưu tên hoặc múi giờ|Hiển thị lại lịch theo cài đặt|Đổi mật khẩu hợp lệ|Lưu mật khẩu đã băm sau khi xác nhận|Dữ liệu sai|Giữ cài đặt cũ và báo lỗi tại trường')
add(3,'Thêm hồ sơ ứng tuyển',u,'Có thông tin công ty và vị trí muốn theo dõi.',
'1. Nhập công ty, vị trí và nguồn tin. 2. Chuẩn hóa URL, mã tin và kiểm tra yêu cầu lặp. 3. Kiểm tra tin đang hoạt động của chủ. 4. Lưu hồ sơ Đã lưu, sự kiện tạo và biên nhận cùng lúc.',
'2a. Cùng khóa và nội dung đã xử lý. Kiểm tra lại quyền, mở hồ sơ vừa tạo và kết thúc.',
'3a. Yêu cầu mới trùng URL hoặc cặp nguồn và mã tin. Chỉ ra bản hiện có, cho sửa từ bước 1.',
'Một tin đang hoạt động chỉ xuất hiện một lần cho mỗi chủ. Chưa ghi ngày nộp.',
'Nhập công ty, vị trí và nguồn tin|Chuẩn hóa, kiểm tra biên nhận rồi đối chiếu tin đang hoạt động|Tin mới|Lưu hồ sơ, sự kiện tạo và biên nhận|Mở hồ sơ Đã lưu|Gửi lại cùng yêu cầu|Kiểm tra quyền rồi mở lại kết quả cũ|Trùng tin|Chặn tạo mới và dẫn tới bản đang có')
add(3,'Chỉnh sửa hồ sơ',u,'Đã mở một hồ sơ chưa xóa của mình.',
'1. Sửa vị trí, ghi chú hoặc hạn nộp. 2. Gửi kèm phiên bản đã đọc. 3. Kiểm tra chủ, biên nhận và phiên bản. 4. Lưu nội dung hợp lệ và tăng phiên bản.',
'1a. Nếu hủy sửa, xác nhận bỏ thay đổi và quay về chi tiết. Kết thúc.',
'3a. Bản trên máy chủ đã đổi. Trả 409, trình bày hai bản để đối chiếu rồi quay lại bước 1.',
'Nội dung mới lưu không tự tạo mốc phản hồi của nhà tuyển dụng.',
'Sửa thông tin hồ sơ ứng tuyển|Xác nhận lưu và kiểm tra phiên bản nếu tiếp tục|Khớp phiên bản|Lưu thay đổi và tăng phiên bản|Hiện chi tiết mới|Hủy sửa|Xác nhận bỏ bản nháp và trở lại chi tiết|Bản đã cũ|Hiện hai bản để người dùng đối chiếu')
add(3,'Tìm kiếm và lọc hồ sơ',u,'Đang xem danh sách hồ sơ của mình.',
'1. Nhập công ty hoặc vị trí và chọn bộ lọc. 2. Hệ thống giới hạn theo chủ, loại bản đã xóa và sắp xếp. 3. Hiện 20 dòng mỗi trang và cho mở chi tiết.',
'3a. Không có kết quả. Hiện trạng thái trống, xóa bớt bộ lọc và trở lại bước 1.',
'2a. Khoảng ngày bị đảo. Đánh dấu hai trường và quay về bước 1.',
'Quay lại danh sách vẫn giữ bộ lọc và trang đang xem.',
'Nhập từ khóa, khoảng ngày và trạng thái|Kiểm tra bộ lọc rồi tìm trong hồ sơ của chủ|Có kết quả|Sắp xếp và phân trang|Mở hồ sơ đã chọn|Không tìm thấy|Hiện danh sách trống và cho xóa bộ lọc|Ngày không hợp lệ|Báo lỗi và yêu cầu chỉnh khoảng ngày')
add(3,'Chuyển trạng thái ứng tuyển',u,'Có hồ sơ đang hoạt động và còn đúng phiên bản.',
'1. Chọn Đã nộp và ngày nộp. 2. Kiểm tra ngày và trạng thái xuất phát. 3. Ghi mốc nộp và trạng thái mới trong một giao dịch. 4. Cập nhật lịch sử.',
'1a. Đi thẳng từ Đã lưu tới Phỏng vấn. Xác nhận ngày nộp ở bước 2, ghi cả hai mốc ở bước 3 rồi tiếp tục bước 4.',
'2a. Ngày nộp trong tương lai hoặc chuyển lùi. Không ghi sự kiện, quay lại bước 1.',
'Chỉ có một mốc nộp còn hiệu lực. Không suy diễn các vòng bị bỏ qua.',
'Chọn trạng thái mới và ngày nộp|Đối chiếu trạng thái hiện tại và ngày địa phương|Đã nộp hợp lệ|Ghi mốc nộp và đổi trạng thái|Hiện lịch sử mới|Đi thẳng phỏng vấn|Ghi cả mốc nộp và phỏng vấn, cập nhật lịch sử|Ngày hoặc bước sai|Giữ trạng thái cũ và đề nghị chọn lại')
add(3,'Xóa mềm và khôi phục hồ sơ',u,'Có hồ sơ thuộc tài khoản ở danh sách hoặc thùng rác.',
'1. Chọn Xóa và xác nhận. 2. Kiểm tra chủ và phiên bản. 3. Đánh dấu xóa, ghi sự kiện và ẩn các lịch, nhắc việc, thống kê liên quan.',
'1a. Từ thùng rác, chọn Khôi phục. Qua bước 2, kiểm tra trùng rồi phục hồi trạng thái cũ, giữ nguyên lịch đã hủy và kết thúc.',
'2a. Khi khôi phục gặp tin đang hoạt động trùng. Giữ nguyên thùng rác và cho mở bản trùng. Dừng.',
'Có sự kiện tương ứng mỗi lần xóa hoặc khôi phục thành công.',
'Chọn Xóa hoặc Khôi phục và xác nhận|Kiểm tra quyền, phiên bản và trùng tin khi khôi phục|Xóa hợp lệ|Đánh dấu xóa và ghi sự kiện|Ẩn lịch và nhắc việc|Khôi phục hợp lệ|Phục hồi trạng thái cũ và ghi sự kiện|Trùng khi phục hồi|Giữ trong thùng rác, cho mở bản trùng')
add(3,'Nhập hồ sơ từ CSV',u,'Có tệp UTF-8 với hàng tiêu đề company và position.',
'1. Tải tệp lên để xem trước. 2. Phân loại từng dòng và hiện lỗi. 3. Chọn dòng hợp lệ, xác nhận. 4. Kiểm tra lại rồi lưu theo mã đợt và số dòng, báo số thực nhập.',
'3a. Hủy trước xác nhận. Dừng, không tạo hồ sơ và để tệp tạm hết hạn.',
'2a. Thiếu tiêu đề bắt buộc. Dừng nhập, chỉ rõ cột cần sửa và trở về bước 1.',
'Chỉ dòng hợp lệ đã chọn được ghi. Gửi lại cùng đợt không tạo thêm dòng.',
'Chọn tệp CSV để xem trước|Kiểm tra tiêu đề, phân loại dòng và yêu cầu xác nhận nếu hợp lệ|Xác nhận nhập|Kiểm tra lại và lưu dòng đã chọn|Báo số thực nhập|Hủy nhập|Dừng trước khi ghi hồ sơ|Thiếu cột|Chỉ ra cột bắt buộc để sửa tệp')
add(4,'Đặt lịch phỏng vấn',u,'Hồ sơ còn hoạt động, có thời gian và địa điểm hẹn.',
'1. Nhập vòng, giờ địa phương, múi giờ, thời lượng và hình thức. 2. Kiểm tra khoảng hẹn với lịch đã đặt. 3. Lưu thời điểm tuyệt đối và múi giờ. 4. Hiện lịch trên Tổng quan.',
'2a. Trùng lịch khác. Xác nhận vẫn lưu để tới bước 3 hoặc chọn giờ khác ở bước 1.',
'2b. Giờ địa phương không tồn tại hoặc thời lượng không dương. Báo lỗi và quay về bước 1.',
'Tạo một vòng Scheduled. Việc chuyển hồ sơ sang Phỏng vấn cần xác nhận riêng.',
'Nhập vòng phỏng vấn, giờ và thời lượng|Kiểm tra thời điểm và các khoảng hẹn hiện có|Không trùng|Lưu vòng phỏng vấn|Cập nhật lịch và Tổng quan|Trùng giờ|Cho đổi giờ hoặc xác nhận lưu và cập nhật lịch|Giờ sai|Yêu cầu chọn lại giờ hoặc thời lượng')
add(4,'Dời hoặc hủy lịch phỏng vấn',u,'Có vòng phỏng vấn đã lên lịch.',
'1. Chọn Dời và nhập giờ mới. 2. Kiểm tra chủ, phiên bản và lịch trùng, yêu cầu xác nhận nếu trùng. 3. Lưu giờ mới, giữ UID, tăng SEQUENCE và cập nhật lịch.',
'1a. Chọn Hủy và xác nhận. Kiểm tra quyền, phiên bản rồi đánh dấu Cancelled, ngừng nhắc và kết thúc.',
'2a. Lịch vừa đổi ở thiết bị khác. Từ chối ghi đè, tải lại trước khi quay về bước 1.',
'Giờ mới có hiệu lực trên hệ thống. Tệp ICS đã tải cần được cập nhật thủ công.',
'Chọn dời giờ hoặc hủy vòng phỏng vấn|Kiểm tra chủ, phiên bản và xác nhận thay đổi|Dời hợp lệ|Cập nhật giờ và giữ UID|Tăng SEQUENCE của tệp lịch|Hủy hợp lệ|Ghi trạng thái đã hủy và dừng nhắc|Lịch đã đổi|Từ chối ghi đè và yêu cầu tải lại')
add(5,'Quản lý phiên bản CV',u,'Đã mở Kho CV cá nhân.',
'1. Chọn CV và chỉnh nội dung. 2. Kiểm tra chủ và dữ liệu. 3. Khóa CV, cấp số tiếp theo và lưu bản chụp mới. 4. Mở bản vừa lưu.',
'1a. Nếu tạo mới, đặt tên và nhập nội dung. Qua bước 2, tạo CV và V1 cùng lúc rồi đến bước 4.',
'2a. Thiếu tên hoặc nội dung. Báo tại trường và quay về bước 1.',
'Mỗi bản có số duy nhất trong CV. Nội dung các bản trước được giữ nguyên.',
'Nhập mới hoặc chỉnh nội dung CV|Kiểm tra chủ sở hữu, tên và nội dung|Sửa CV|Khóa CV và cấp số phiên bản|Lưu và mở bản mới|Tạo CV|Lưu CV và V1 trong cùng giao dịch|Thiếu dữ liệu|Báo lỗi để bổ sung nội dung')
add(5,'Chọn và ghi nhận CV đã gửi',u,'Có hồ sơ và phiên bản CV cùng chủ.',
'1. Chọn V1 trên hồ sơ. 2. Kiểm tra quyền ở cả hai đầu và lưu lựa chọn. 3. Khi có ngày nộp, xác nhận đã gửi V1. 4. Ghi thời điểm gửi và hiển thị lịch sử.',
'3a. Nếu chưa gửi, giữ V1 ở mục Đang chọn và kết thúc, chưa ghi thời điểm gửi.',
'2a. CV thuộc tài khoản khác. Trả 404, không tạo liên kết và dừng.',
'Đổi sang V2 về sau vẫn mở được V1 từ lịch sử gửi.',
'Chọn phiên bản CV cho hồ sơ|Kiểm tra quyền và xác nhận việc gửi khi đã có ngày nộp|Xác nhận gửi|Liên kết V1 và ghi thời điểm gửi|Hiện lịch sử đã gửi|Chỉ chọn CV|Lưu lựa chọn, để trống ngày gửi|Khác chủ|Từ chối liên kết và trả 404')
add(6,'Đối chiếu CV với mô tả công việc',u,'Có phiên bản nguồn và JD, dịch vụ phân tích được bật.',
'1. Chọn CV và JD. 2. Xem trước dữ liệu, giảm thông tin cá nhân và đồng ý gửi. 3. Kiểm tra quyền, giữ lượt rồi gọi AI ngoài giao dịch. 4. Lưu bằng chứng, gợi ý, phiên bản mô hình và mẫu lệnh rồi quyết toán lượt.',
'4a. Thiếu bằng chứng về SQL. Gắn nhãn Chưa tìm thấy và hiển thị kết quả ở bước 4, không tự thêm kỹ năng.',
'3a. Dịch vụ lỗi hoặc đầu ra không hợp lệ. Giải phóng lượt, giữ CV gốc và cho thử lại từ bước 2.',
'Kết quả gắn với phiên bản nguồn. Chưa tạo CV mới.',
'Chọn CV, JD và xác nhận dữ liệu gửi đi|Kiểm tra quyền, giữ lượt, gọi AI và đối chiếu bằng chứng|Có bằng chứng|Lưu nhận xét kèm căn cứ|Quyết toán lượt|Thiếu căn cứ|Lưu nhãn Chưa tìm thấy và tính lượt hợp lệ|Dịch vụ lỗi|Giải phóng lượt, giữ nguyên CV')
add(6,'Áp dụng gợi ý chỉnh CV',u,'Có kết quả đối chiếu và phiên bản CV nguồn.',
'1. Xem phần trước và sau thay đổi. 2. Chọn gợi ý hoặc sửa tay, xác nhận lưu. 3. Kiểm tra kết quả đã áp dụng và phiên bản nguồn. 4. Tạo V2 và liên kết với kết quả.',
'2a. Bỏ tất cả gợi ý và không sửa tay. Kết thúc với V1, không tạo bản mới.',
'3a. Đã có phiên bản mới hơn. Dừng ghi, hiển thị nguồn để xem lại từ bước 1.',
'Mỗi kết quả chỉ sinh tối đa một bản đầu ra. Lần đã gửi V1 vẫn giữ V1.',
'Xem khác biệt và chọn thay đổi muốn giữ|Kiểm tra nội dung, lần áp dụng và bản nguồn|Có thay đổi mới|Tạo V2 từ phần được duyệt|Liên kết V2 với kết quả|Không sửa gì|Giữ nguyên V1 và kết thúc|Nguồn đã cũ|Dừng lưu để đối chiếu phiên bản')
add(8,'Hỏi AI về dữ liệu cá nhân',u,'Đã đăng nhập và mở cửa sổ hỏi đáp.',
'1. Hỏi lịch ngày mai. 2. Xác định ngày theo múi giờ và lọc lịch thuộc chủ. 3. Khi được đồng ý, giữ lượt, gửi dữ liệu cần thiết và kiểm tra câu trả lời. 4. Hiện ngày, lịch và liên kết đã kiểm quyền.',
'2a. Không có cuộc hẹn. Hiện ngày tra cứu và thông báo lịch trống rồi kết thúc.',
'3a. AI tắt hoặc hết lượt. Dừng gọi dịch vụ, cho mở bộ lọc lịch tương ứng và kết thúc.',
'Hồ sơ và lịch không thay đổi. Chỉ lưu hội thoại khi có đồng ý.',
'Đặt câu hỏi về lịch ngày mai|Xác định ngày, lọc theo chủ và kiểm tra khả năng trả lời|Có lịch và lượt|Xử lý dữ liệu đã được đồng ý|Hiện câu trả lời kèm liên kết|Lịch trống|Thông báo không có cuộc hẹn trong ngày|AI không khả dụng|Mở bộ lọc lịch thay cho trợ lý')
add(2,'Xem Tổng quan và việc đến hạn',u,'Đã mở Tổng quan cá nhân.',
'1. Lấy ngày địa phương và các hồ sơ đang hoạt động. 2. Gom việc đến hạn, tin sắp hết hạn và hồ sơ chờ đủ bảy ngày theo từng hồ sơ. 3. Ưu tiên quá hạn. 4. Mở danh sách từ thẻ chỉ số.',
'2a. Chưa có hồ sơ. Hiện lời mời tạo hồ sơ đầu tiên và kết thúc.',
'4a. Hồ sơ vừa bị xóa. Không mở chi tiết, làm mới dữ liệu từ bước 1.',
'Mỗi hồ sơ hiện một lần cùng tất cả lý do cần xử lý.',
'Mở trang Tổng quan cá nhân|Xác định ngày và gom các lý do theo hồ sơ|Có việc cần làm|Ưu tiên việc quá hạn|Mở danh sách tương ứng|Chưa có hồ sơ|Gợi ý thêm hồ sơ đầu tiên|Bản vừa bị xóa|Dừng mở chi tiết và tải lại số liệu')
add(7,'Phân tích kết quả ứng tuyển',u,'Đã chọn trang Phân tích.',
'1. Chọn kỳ nộp và nguồn. 2. Lọc hồ sơ của chủ chưa xóa theo ngày nộp. 3. Đếm hồ sơ riêng biệt có phản hồi, phỏng vấn, đề nghị nhận việc đến hiện tại. 4. Chia cho số đã nộp và cho xem danh sách gốc.',
'2a. Kỳ không có hồ sơ đã nộp. Hiện Chưa có dữ liệu, kết thúc trước phép chia.',
'3a. Thiếu lịch sử để chứng minh chỉ số. Ẩn chỉ số đó, nêu lý do rồi tiếp tục bước 4 với phần đủ căn cứ.',
'Mỗi hồ sơ chỉ được tính một lần cho từng kết quả, kể cả có nhiều vòng.',
'Chọn khoảng ngày nộp và nguồn tuyển dụng|Lọc hồ sơ và kiểm tra lịch sử từng chỉ số|Đủ dữ liệu|Đếm theo hồ sơ và tính tỷ lệ|Mở danh sách gốc|Mẫu số bằng 0|Hiện Chưa có dữ liệu, bỏ phép chia|Thiếu lịch sử|Ẩn tỷ lệ thiếu căn cứ và nêu lý do')
add(10,'Tạo đơn nâng cấp Pro',u,'Tài khoản đã xác minh email, gói Pro được mở bán.',
'1. Xem giá, số ngày, hạn mức và điều kiện. 2. Xác nhận mua. 3. Máy chủ kiểm tra khóa yêu cầu và chốt giá theo cấu hình. 4. Tạo đơn pending, hiện số tiền VND, mã chuyển khoản và hạn.',
'3a. Gửi lại đúng yêu cầu đã tạo. Trả đơn cũ để tiếp tục bước 4 mà không tạo thêm đơn.',
'3b. Giá thay đổi trước khi chốt. Hiện giá mới và yêu cầu xem lại từ bước 1.',
'Đơn chờ thanh toán chưa làm thay đổi thời hạn Pro.',
'Xem quyền lợi và xác nhận mua Pro|Kiểm tra yêu cầu lặp và giá trên máy chủ|Đơn mới hợp lệ|Chốt giá và tạo đơn chờ|Hiện mã và hạn thanh toán|Gửi lại yêu cầu|Trả đơn cũ cùng số tiền đã chốt|Giá đã đổi|Hiện giá mới và yêu cầu xác nhận lại')
add(10,'Xử lý thông báo thanh toán','Cổng thanh toán','Đã cấu hình xác minh nhà cung cấp và nhận thông báo.',
'1. Xác minh nguồn. 2. Kiểm tra mã sự kiện, giao dịch, khóa đơn và chủ. 3. Đối chiếu tiền, loại tiền, trạng thái và hạn. 4. Cùng lúc gia hạn, ghi lịch sử cấp, hoàn tất đơn và đánh dấu sự kiện.',
'2a. Sự kiện hoặc giao dịch đã cấp. Trả kết quả đã xử lý và kết thúc, không gia hạn lần nữa.',
'1a. Nguồn sai thì từ chối ngay. 3a. Đơn chờ sai tiền hoặc tiền đến muộn thì chuyển đối soát và dừng cấp.',
'Mỗi đơn và giao dịch hợp lệ chỉ cấp một lần. Lỗi ghi làm hoàn tác cả giao dịch.',
'Xác minh nguồn, từ chối ngay nếu sai|Kiểm tra sự kiện, giao dịch, đơn, chủ, hạn và số tiền|Khớp đơn mới|Ghi quyền Pro và lịch sử cấp|Hoàn tất đơn và sự kiện cùng giao dịch|Đã xử lý|Trả kết quả cũ, không cộng thêm ngày|Sai tiền hoặc trễ|Chuyển đối soát, chưa cấp Pro')
add(11,'Quản lý trạng thái tài khoản',a,'Có quyền vận hành và xác định tài khoản cần xử lý.',
'1. Tra tài khoản và nhập lý do tạm khóa. 2. Khóa kiểm tra quyền và số quản trị viên hoạt động. 3. Cập nhật trạng thái, ghi nhật ký và thu hồi phiên.',
'1a. Chọn mở lại tài khoản tạm khóa. Kiểm tra tại bước 2 rồi ghi trạng thái hoạt động và nhật ký. Kết thúc.',
'2a. Thao tác làm mất quản trị viên hoạt động cuối cùng. Từ chối và dừng.',
'Thao tác hợp lệ lưu người thực hiện, đối tượng, lý do và trạng thái trước, sau.',
'Chọn tài khoản, thao tác và nhập lý do|Kiểm tra quyền và số quản trị viên hoạt động|Được tạm khóa|Lưu trạng thái và nhật ký|Thu hồi các phiên|Được mở lại|Kích hoạt lại và ghi nhật ký|Mất quản trị cuối|Từ chối thay đổi trạng thái')
add(11,'Cấp hoặc thu hồi quyền quản trị',a,'Có quyền thay đổi vai trò và đã chọn tài khoản đích.',
'1. Chọn cấp quyền quản trị và nhập lý do. 2. Kiểm tra quyền, khóa dữ liệu và đọc lại vai trò. 3. Cập nhật vai trò và ghi nhật ký cùng giao dịch.',
'1a. Chọn thu hồi. Nếu vẫn còn quản trị viên hoạt động sau bước 2, chuyển về ứng viên và ghi nhật ký ở bước 3.',
'2a. Tự nâng quyền hoặc làm mất quản trị viên cuối. Từ chối thay đổi và dừng.',
'Nhật ký lưu vai trò cũ và mới. Việc đổi vai trò độc lập với gói dịch vụ.',
'Chọn vai trò mới và nêu lý do|Khóa kiểm tra quyền và số quản trị viên còn lại|Được cấp|Gán vai trò quản trị|Ghi nhật ký cùng giao dịch|Được thu hồi|Chuyển về ứng viên và ghi nhật ký|Trái chính sách|Từ chối đổi vai trò')
add(1,'Yêu cầu xuất hoặc xóa dữ liệu',u,'Đã đăng nhập, có thể xác nhận lại danh tính.',
'1. Chọn xuất dữ liệu và xác nhận danh tính. 2. Kiểm tra email đã xác minh và yêu cầu mở cùng loại. 3. Tạo yêu cầu, chuẩn bị tệp riêng và cho chủ tải trong thời hạn.',
'1a. Chọn xóa, đọc hậu quả và xác nhận lại. Kiểm tra yêu cầu cùng loại, chuyển sang chờ xóa, thu hồi phiên và xử lý theo chính sách. Dừng.',
'2a. Đã có yêu cầu cùng loại đang mở. Hiện mã tra cứu hiện tại và kết thúc, không tạo thêm.',
'Chỉ chủ được tải tệp còn hạn. Chờ xóa chưa đồng nghĩa dữ liệu đã bị xóa hoàn toàn.',
'Chọn loại yêu cầu và xác nhận danh tính|Kiểm tra điều kiện, xác nhận và yêu cầu đang mở|Xuất hợp lệ|Chuẩn bị tệp riêng cho chủ|Cho tải trong thời hạn|Xóa hợp lệ|Đặt trạng thái chờ xóa và thu hồi phiên|Trùng yêu cầu|Hiện mã tra cứu đang có')
assert len(rows)==25
assert all(len(g)==9 for r,g in rows)
Path('flows.json').write_text(json.dumps([r for r,g in rows],ensure_ascii=False,indent=2),encoding='utf8')
def start(name,w,h):
 global doc,root,seq,ids
 seq=2;ids=[]
 doc=E.Element('mxfile',host='Electron')
 page=E.SubElement(doc,'diagram',name=name,id=name.split()[0])
 root=E.SubElement(E.SubElement(page,'mxGraphModel',dx=str(w),dy=str(h),grid='1',gridSize='10',page='1',pageScale='1',pageWidth=str(w),pageHeight=str(h),background='#ffffff',shadow='0'),'root')
 E.SubElement(root,'mxCell',id='0');E.SubElement(root,'mxCell',id='1',parent='0')
def cell(**attrs):
 global seq
 c=E.SubElement(root,'mxCell',id=str(seq),parent='1',**attrs)
 seq+=1
 return c
blue='#215d9b';dark='#16354e';teal='#136c76';rus='#a54b33'
def node(x,y,w,h,text,extra='',fill='#f1f7ff',stroke=blue,fs=21):
 c=cell(vertex='1',value=text,style=f'rounded=1;arcSize=18;whiteSpace=wrap;html=0;fontFamily=Arial;fontSize={fs};fontColor={dark};align=center;verticalAlign=middle;fillColor={fill};strokeColor={stroke};strokeWidth=2;spacing=4;'+extra)
 E.SubElement(c,'mxGeometry',x=str(x),y=str(y),width=str(w),height=str(h),**{'as':'geometry'})
 return c.get('id')
def edge(s,t,pts=(),color=blue,extra='',arrow='block'):
 c=cell(edge='1',source=s,target=t,value='',style=f'edgeStyle=none;html=0;rounded=0;strokeColor={color};strokeWidth=2;endArrow={arrow};endFill=1;endSize=9;'+extra)
 geo=E.SubElement(c,'mxGeometry',relative='1',**{'as':'geometry'})
 if pts:
  ps=E.SubElement(geo,'Array',**{'as':'points'})
  for x,y in pts:E.SubElement(ps,'mxPoint',x=str(x),y=str(y))
def save(file):
 xml=E.ElementTree(doc);xml.write(file+'.drawio',encoding='utf-8',xml_declaration=True)
 tree=E.parse(file+'.drawio');allcells=tree.findall('.//mxCell')
 ids={c.get('id') for c in allcells};assert len(ids)==len(allcells)
 assert all(c.get('source') in ids and c.get('target') in ids for c in allcells if c.get('edge'))
def lines(s,n):return textwrap.fill(s,width=n,break_long_words=False)
def end(x,y):
 ring=node(x-15,y,30,30,'','shape=ellipse;perimeter=ellipsePerimeter;strokeWidth=3;spacing=0;','#ffffff',dark)
 node(x-9,y+6,18,18,'','shape=ellipse;perimeter=ellipsePerimeter;spacing=0;',dark,dark)
 return ring
for r,gx in rows:
 i=r['id'];name=r['name'];inp,validate,good,go1,go2,other,otheract,err,erract=gx
 start('A'+i+' '+name,930,690)
 if i=='22':
  x0=node(453,6,24,24,'','shape=ellipse;perimeter=ellipsePerimeter;',dark,dark)
  x1=node(265,48,400,52,'Xác minh nguồn thông báo','fontStyle=1;')
  x2=node(354,120,222,84,'Hợp lệ?','shape=rhombus;perimeter=rhombusPerimeter;')
  x3=node(654,120,249,84,'Từ chối, không ghi\ndữ liệu','','#fff4ef',rus)
  edge(x0,x1);edge(x1,x2);edge(x2,x3,[],rus);edge(x3,end(778,229),[],rus)
  node(570,132,90,23,'[Không]','spacing=0;','none','none',18)
  n2=node(237,235,456,65,lines(validate,42),'','#ffffff',blue,19)
  edge(x2,n2);node(470,207,67,22,'[Có]','spacing=0;','none','none',18)
  q=node(367,315,196,62,'Kết quả?','shape=rhombus;perimeter=rhombusPerimeter;fontStyle=1;', '#deeffe',blue,18);edge(n2,q)
 else:
  clock=node(453,12,24,24,'','shape=ellipse;perimeter=ellipsePerimeter;',dark,dark)
  n1=node(155,62,620,66,lines(inp,48),'fontStyle=1;')
  n2=node(155,154,620,83,lines(validate,49),'','#ffffff')
  q=node(361,265,208,96,'Kết quả?','shape=rhombus;perimeter=rhombusPerimeter;fontStyle=1;', '#deeffe')
  edge(clock,n1);edge(n1,n2);edge(n2,q)
 for x,col,bg,guard,action in [(155,teal,'#eefaf9',other,otheract),(465,blue,'#edf5ff',good,go1),(775,rus,'#fff4ef',err,erract)]:
  n=node(x-140,434,280,88,lines(action,23),'',bg,col)
  edge(q,n,[(x,346 if i=='22' else 313)] if x!=465 else [],col)
  if x==465:
   out=node(325,548,280,85,lines(go2,23))
   edge(n,out);edge(out,end(x,655))
  else:
   edge(n,end(x,568),[],col)
  label=lines('['+guard+']',25)
  lh=28 if '\n' not in label else 52
  node(x-148,396-lh/2,296,lh,label,f'fontColor={col};fontStyle=1;spacing=0;rounded=0;', '#ffffff','none',19)
 save('A'+i)
def actor(cx,cy,label):
 ac=node(cx-25,cy-45,50,90,'','shape=umlActor;verticalLabelPosition=bottom;verticalAlign=top;outlineConnect=0;','#ffffff',dark)
 node(cx-78,cy+48,156,65,label,'fontStyle=1;verticalAlign=top;spacing=0;','none','none',19)
 return ac
def use(x,y,w,text):
 return node(x,y,w,88,text,'shape=ellipse;perimeter=ellipsePerimeter;fontStyle=1;spacing=0;','#f2f7ff',blue,20)
def assoc(s,t,side=0):
 edge(s,t,[], '#38516a',('exitX=1;exitY=0.5;entryX=0;entryY=0.5;' if side==0 else 'exitX=0;exitY=0.5;entryX=1;entryY=0.5;'),'none')
def boundary(title,width,ht):
 node(183,10,width,ht,title,'rounded=0;verticalAlign=top;spacingTop=10;fontStyle=1;','#ffffff','#53779a',23)
start('UC1 Cá nhân theo dõi ứng tuyển',980,880)
boundary('JobTrack dành cho ứng viên',607,852)
guest=actor(86,120,'Khách')
user=actor(86,518,'Ứng viên')
oauth=actor(885,120,'Google')
ai=actor(885,557,'Dịch vụ AI')
bank=actor(885,760,'Cổng\nthanh toán')
for j,(label,role,ext) in enumerate([
 ('Tạo tài khoản, đăng nhập\nvà khôi phục mật khẩu',guest,oauth),
 ('Cập nhật tài khoản, yêu cầu\nxuất hoặc xóa dữ liệu',user,None),
 ('Theo dõi hồ sơ và\nlịch sử ứng tuyển',user,None),
 ('Quản lý các vòng phỏng vấn',user,None),
 ('Quản lý CV và bản đã gửi',user,None),
 ('Đối chiếu CV với JD\nvà duyệt gợi ý',user,ai),
 ('Xem Tổng quan, phân tích\nvà hỏi về dữ liệu',user,ai),
 ('Mua gói Pro',user,bank)]):
 u1=use(263,68+j*98,445,label)
 assoc(role,u1)
 if ext:assoc(ext,u1,1)
save('UC1')
start('UC2 Quản trị và dịch vụ',1000,840)
boundary('JobTrack trong vận hành và hỗ trợ',631,811)
adm=actor(88,333,'Quản trị viên')
bank=actor(912,578,'Cổng\nthanh toán')
user=actor(912,719,'Ứng viên')
for j,label in enumerate(['Xem số liệu vận hành','Khóa hoặc mở tài khoản','Cấp và thu hồi vai trò','Tra nhật ký phân quyền','Tra đơn và đối soát giao dịch','Xử lý thông báo thanh toán','Xử lý yêu cầu xuất hoặc xóa dữ liệu']):
 item=use(252,68+105*j,491,label)
 if j!=5:assoc(adm,item)
 if j in (4,5):assoc(bank,item,1)
 if j==6:assoc(user,item,1)
save('UC2')
print('Số tệp',len(list(Path('.').glob('*.drawio'))))
