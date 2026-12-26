from xml.etree.ElementTree import Element,SubElement as E,ElementTree,parse
from pathlib import Path
from PIL import ImageFont
font=ImageFont.truetype("C:/Windows/Fonts/arial.ttf",19)
def wrap(s,w):
 lines=['']
 for a in s.split():
  if font.getlength(lines[-1]+' '+a)>w: lines.append(a)
  else: lines[-1]=(lines[-1]+' '+a).strip()
 return '\n'.join(lines)
names=[]
def seq(name,party,start,*cases):
 names.append(name);num=f'S{len(names):02d}'
 cols=party.split('|'); assert len(cols)==4
 X=[112,352,592,832]; W=944
 xml=Element('mxfile',host='Electron'); d=E(xml,'diagram',name=num+' '+name,id='jt-'+num);g=E(d,'mxGraphModel',pageWidth=str(W),background='#FFFFFF',grid='1',gridSize='10',page='1');r=E(g,'root')
 E(r,'mxCell',id='0');E(r,'mxCell',id='1',parent='0')
 def node(x,y,w,h,s='',style=''):
  i=str(len(r));e=E(r,'mxCell',id=i,parent='1',vertex='1',value=s,style='whiteSpace=wrap;html=0;align=center;verticalAlign=middle;fontFamily=Arial;fontColor=#153450;fontSize=19;'+style)
  E(e,'mxGeometry',x=str(x),y=str(y),width=str(w),height=str(h),**{'as':'geometry'});return i
 def edge(a,b,sty):
  e=E(r,'mxCell',id=str(len(r)),parent='1',edge='1',source=a,target=b,style='rounded=0;edgeStyle=none;exitX=0.5;exitY=0.5;entryX=0.5;entryY=0.5;exitPerimeter=0;entryPerimeter=0;'+sty)
  E(e,'mxGeometry',relative='1',**{'as':'geometry'})
 def line(x1,y1,x2,y2,style):
  def pt(x,y):return node(x-0.5,y-0.5,1,1,'','strokeColor=none;fillColor=none;opacity=0;')
  edge(pt(x1,y1),pt(x2,y2),style)
 txt='fillColor=#FFFFFF;strokeColor=none;'
 y=68;msg=[]; guards=[]
 def msgs(block):
  nonlocal y
  for z in block.split('|'):
   a,b=int(z[0]),int(z[1]); val=z[3:]
   width=abs(X[b]-X[a])-10;val=wrap(val,width-8);h=24*(val.count('\n')+1)+4
   msg.append((a,b,val,width,h,y));y+=h+16
 msgs(start);fy=y
 for cs in cases:
  label,p=cs.split(':');guards.append((y,label));y+=39;msgs(p)
 y+=4;g.set('pageHeight',str(y+20))
 node(2,fy,W-4,y-fy,'','strokeWidth=1.7;strokeColor=#486C90;fillColor=none;')
 for i,x in enumerate(X):
  line(x,56,x,y+14,'strokeColor=#869DB5;strokeWidth=1.4;dashed=1;dashPattern=6 4;endArrow=none;')
  node(x-105,2,210,53,wrap(cols[i],192),'fillColor='+('#E8F2FF' if i in (1,2) else '#F2F6FA')+';strokeColor=#4473A4;strokeWidth=1.7;fontStyle=1;')
 for i,(gy,label) in enumerate(guards):
  if i:line(2,gy,W-2,gy,'strokeColor=#41698E;dashed=1;dashPattern=6 4;endArrow=none;strokeWidth=1.5;')
  else:node(2,fy,67,33,'alt','fillColor=#D5E9FD;strokeColor=#486C90;strokeWidth=1.4;fontStyle=1;')
  node(143,gy+3,658,30,'['+label+']',txt+'align=left;fontStyle=1;fontColor=#184E86;')
 for a,b,val,w,h,my in msg:
  node(min(X[a],X[b])+5,my,w,h,val,txt)
  line(X[a],my+h+1,X[b],my+h+1,'strokeWidth=1.8;endSize=9;'+('endArrow=block;endFill=1;strokeColor=#195893;' if a<b else 'dashed=1;dashPattern=6 3;endArrow=open;endFill=0;strokeColor=#34536B;'))
 path=Path(num+'.drawio');ElementTree(xml).write(path,encoding='utf-8',xml_declaration=True);doc=parse(path)
 assert all(k.get('source') and k.get('target') for k in doc.findall(".//mxCell[@edge]"))
 print(num,y)
acct='Ứng viên|Tài khoản|Xác thực|PostgreSQL'
app='Ứng viên|Hồ sơ|Dịch vụ ứng tuyển|PostgreSQL'
cal='Ứng viên|Lịch phỏng vấn|Dịch vụ lịch|PostgreSQL'
cv='Ứng viên|Kho CV|Dịch vụ CV|PostgreSQL'
adm='Quản trị viên|Quản trị|Chính sách quyền|PostgreSQL'
seq('Đăng ký','Khách|Đăng ký|Xác thực|PostgreSQL','01 Tên, email, mật khẩu|12 Kiểm tra biểu mẫu|23 Tra email chuẩn hóa|32 Kết quả tra cứu',
'Dữ liệu sai hoặc email đã dùng:20 Báo lỗi tại trường, xóa mật khẩu trên biểu mẫu',
'Hợp lệ:23 Tạo ứng viên Free, mật khẩu đã băm|32 Mã tài khoản mới|21 Khởi tạo phiên và yêu cầu xác minh|10 Mở tổng quan trống')
seq('Đăng nhập','Khách|Đăng nhập|Xác thực|PostgreSQL','01 Gửi email, mật khẩu|12 Kiểm tra giới hạn|23 Tra tài khoản|32 Mã băm, trạng thái',
'Sai thông tin hoặc tài khoản bị chặn:20 Từ chối đăng nhập, không tạo phiên người dùng',
'Hợp lệ:23 Lưu phiên mới sau khi đổi mã phiên|32 Phiên có hiệu lực|21 Chuyển tới tổng quan|10 Hiện dữ liệu riêng')
seq('Đăng xuất',acct,'01 Chọn đăng xuất|12 Gửi POST và mã CSRF',
'Thiếu mã CSRF hoặc mã đã hết hiệu lực:20 Từ chối yêu cầu và đề nghị tải lại trang',
'Phiên và mã hợp lệ:23 Hủy phiên hiện tại|32 Xác nhận hủy|21 Tạo lại mã CSRF|10 Về trang công khai')
seq('Đặt lại mật khẩu','Người dùng|Khôi phục|Xác thực|PostgreSQL','01 Yêu cầu qua email|12 Khởi tạo khôi phục|23 Lưu mã băm nếu có tài khoản|21 Phản hồi chung, gửi thư nếu đủ điều kiện|10 Hướng dẫn kiểm tra thư|02 Gửi liên kết và mật khẩu mới|23 Kiểm tra hạn và mã|32 Kết quả xác minh',
'Mã sai, hết hạn hoặc đã dùng:20 Từ chối thay đổi, cho phép yêu cầu lại',
'Mã hợp lệ, mật khẩu đạt yêu cầu:23 Đổi mật khẩu, hủy mã và các phiên cũ|32 Đã hoàn tất|20 Mời đăng nhập lại')
seq('Cập nhật tài khoản',acct,'01 Chỉnh cài đặt|12 Kiểm tra dữ liệu|23 Đọc tài khoản hiện tại|32 Trạng thái và thông tin xác minh',
'Thiếu xác nhận cho thay đổi nhạy cảm:20 Dừng và yêu cầu xác nhận lại danh tính',
'Đủ điều kiện:23 Lưu thay đổi của chính chủ|32 Trả cài đặt mới|21 Cập nhật hiển thị|10 Hiện giờ theo múi giờ mới')
seq('Thêm hồ sơ',app,'01 Nhập công ty, vị trí và nguồn|12 Kiểm tra và chuẩn hóa|23 Tra biên nhận và tin đang mở của chủ|32 Mã đã lưu hoặc dấu hiệu trùng',
'Cùng khóa và cùng nội dung:20 Trả lại hồ sơ đã tạo sau khi kiểm quyền',
'Khóa cũ nhưng khác nội dung:20 Báo xung đột 409',
'Yêu cầu mới nhưng tin đang hoạt động bị trùng:20 Dẫn tới hồ sơ hiện có của người dùng',
'Dữ liệu hợp lệ và chưa trùng:23 Ghi hồ sơ, mốc tạo và biên nhận cùng lúc|32 Mã hồ sơ, phiên bản|20 Mở hồ sơ Đã lưu')
seq('Sửa hồ sơ',app,'01 Sửa vị trí hoặc ghi chú|12 Gửi phiên bản đã xem|23 Kiểm chủ, biên nhận và phiên bản|32 Kết quả kiểm tra',
'Không thuộc chủ:20 Trả 404, không cung cấp chi tiết',
'Đã xử lý cùng yêu cầu:20 Trả lại kết quả đã lưu',
'Phiên bản đã thay đổi hoặc khóa bị dùng sai:20 Trả 409 và giữ bản đang nhập để đối chiếu',
'Yêu cầu mới hợp lệ:23 Ghi theo chủ và phiên bản, tăng phiên bản|32 Kết quả và biên nhận|20 Hiển thị hồ sơ mới nhất')
seq('Tìm kiếm và lọc',app,'01 Nhập từ khóa và bộ lọc|12 Kiểm tra điều kiện|23 Lọc theo chủ, loại bản đã xóa, sắp xếp|32 Tổng số và một trang kết quả',
'Không có hồ sơ phù hợp:20 Giữ truy vấn và gợi ý bỏ bộ lọc',
'Có kết quả:21 Trả tối đa 20 hồ sơ|10 Hiện danh sách và phân trang|01 Mở rồi quay lại|10 Giữ bộ lọc và trang')
seq('Chuyển trạng thái',app,'01 Chọn vòng đích và ngày nộp|12 Gửi kèm phiên bản|23 Kiểm chủ, biên nhận, trạng thái và lịch|32 Lịch sử còn hiệu lực',
'Nhảy lùi, thiếu ngày nộp bắt buộc hoặc ngày tương lai:20 Dừng và chỉ rõ dữ liệu cần sửa',
'Cần xác nhận hủy lịch khi kết thúc:20 Liệt kê các lịch tương lai, chờ xác nhận',
'Chuyển hợp lệ và đã đủ xác nhận:23 Ghi mốc cần thiết, trạng thái và xử lý lịch cùng lúc|32 Lịch sử và phiên bản mới|20 Hiển thị đúng các vòng đã đi qua')
seq('Xóa mềm và khôi phục',app,'01 Chọn xóa hoặc khôi phục|12 Gửi mã và phiên bản|23 Kiểm chủ, biên nhận, phiên bản và trùng tin|32 Trạng thái hồ sơ',
'Khôi phục gặp tin đang hoạt động:20 Giữ bản đã xóa và dẫn đến bản đang mở',
'Xóa hợp lệ:23 Đặt ngày xóa, ghi mốc và tăng phiên bản|32 Xác nhận xóa mềm|20 Ẩn hồ sơ và lịch liên quan',
'Khôi phục hợp lệ:23 Bỏ ngày xóa và ghi mốc khôi phục|32 Trạng thái cũ|20 Hiện lại hồ sơ, giữ nguyên lịch đã hủy')
seq('Nhập CSV','Ứng viên|Nhập CSV|Dịch vụ nhập|PostgreSQL','01 Chọn CSV UTF-8|12 Đọc tiêu đề và dòng|23 Tra tin trùng của chủ|32 Kết quả so khớp|20 Xem trước từng dòng, chưa ghi hồ sơ',
'Hủy hoặc không có dòng hợp lệ:20 Dừng nhập và chỉ rõ dòng lỗi nếu có',
'Xác nhận các dòng đã chọn:02 Gửi mã đợt và danh sách dòng|23 Kiểm lại quyền, dữ liệu và khóa từng dòng|32 Danh sách đủ điều kiện|23 Chỉ ghi các dòng mới hợp lệ và biên nhận|32 Tổng thực nhập và lỗi|20 Báo kết quả từng dòng')
seq('Đặt lịch phỏng vấn',cal,'01 Nhập giờ, múi giờ và thời lượng|12 Quy đổi giờ hẹn|23 Kiểm chủ, trạng thái và lịch giao nhau|32 Kết quả kiểm tra',
'Hồ sơ đã kết thúc hoặc giờ không tồn tại:20 Dừng và yêu cầu chọn lại',
'Giao giờ và chưa xác nhận:20 Đề nghị đổi giờ hoặc xác nhận lưu',
'Hợp lệ, đã xác nhận nếu cần:23 Tạo lịch và chỉ đổi vòng nếu được chọn|32 Mã lịch và thời điểm|20 Hiện giờ hẹn trên lịch và tổng quan')
seq('Dời hoặc hủy lịch',cal,'01 Chọn lịch và thao tác|12 Gửi phiên bản lịch|23 Kiểm hồ sơ cha, chủ, giờ và phiên bản|32 Kết quả kiểm tra',
'Có xung đột chưa giải quyết:20 Hiện giờ trùng hoặc phiên bản mới để kiểm tra',
'Dời hợp lệ:23 Lưu giờ mới và tăng phiên bản|32 Giữ mã cuộc hẹn|20 Xuất ICS cùng UID, tăng SEQUENCE',
'Hủy đã xác nhận:23 Ghi trạng thái đã hủy|32 Xác nhận thay đổi|20 Dừng nhắc và giữ lịch sử')
seq('Quản lý phiên bản CV',cv,'01 Nhập nội dung CV|12 Xác thực dữ liệu|23 Kiểm quyền, khóa CV khi cập nhật|32 Số phiên bản hiện tại',
'Không đúng chủ hoặc dữ liệu không hợp lệ:20 Từ chối lưu, giữ nguyên các bản cũ',
'Tạo CV mới:23 Tạo CV và V1 cùng giao dịch|32 Mã CV và V1|20 Mở phiên bản đầu tiên',
'Lưu thay đổi:23 Ghi bản tiếp theo, giữ nguyên bản cũ|32 Mã phiên bản mới|20 Hiển thị lịch sử phiên bản')
seq('Gắn CV và xác nhận gửi',cv,'01 Chọn hồ sơ và phiên bản CV|12 Yêu cầu gắn hoặc ghi nhận gửi|23 Kiểm chủ hai đầu, ngày nộp và biên nhận|32 Kết quả kiểm tra',
'Sai chủ hoặc xác nhận gửi khi chưa nộp:20 Dừng, không ghi nhận gửi',
'Chỉ chọn CV hợp lệ:23 Đổi liên kết hiện tại, chưa ghi ngày gửi|32 Phiên bản đang chọn|20 Phân biệt bản chọn với các lần đã gửi',
'Xác nhận lần gửi mới hợp lệ:23 Ghi lần gửi, bảo toàn các lần cũ|32 Phiên bản và giờ gửi|20 Mở lại đúng phiên bản đã gửi')
seq('Đối chiếu CV và JD','Ứng viên|Đối chiếu|PostgreSQL|Dịch vụ AI','01 Chọn CV, JD và kiểm tra dữ liệu sẽ gửi|12 Kiểm quyền, khóa yêu cầu và hạn mức|21 Kết quả kiểm tra',
'Chưa đồng ý, thiếu dữ liệu hoặc hết lượt:10 Không gửi dữ liệu, giữ quyền đọc CV',
'Đã có kết quả của cùng yêu cầu:10 Trả kết quả cũ sau khi kiểm quyền',
'Yêu cầu mới hợp lệ:12 Giữ chỗ một lượt, kết thúc giao dịch|13 Gửi phần nội dung đã đồng ý|31 Đề xuất và bằng chứng|12 Lưu kết quả, phiên bản mô hình và quyết toán|10 Hiện bằng chứng và mục chưa tìm thấy',
'Đủ điều kiện nhưng dịch vụ lỗi:12 Giữ chỗ một lượt, kết thúc giao dịch|13 Gửi phần đã duyệt|31 Lỗi hoặc quá hạn|12 Giải phóng lượt|10 Mời thử lại, không sửa CV')
seq('Áp dụng gợi ý','Ứng viên|Đối chiếu|Dịch vụ CV|PostgreSQL','01 Chọn đề xuất và sửa tay|12 Gửi bản đã duyệt|23 Kiểm chủ, bản nguồn và đầu ra đã có|32 Phiên bản hiện tại',
'Đã áp dụng cùng kết quả:20 Mở lại bản đầu ra, không tạo thêm',
'Nguồn đã có bản mới hơn:20 Yêu cầu đối chiếu lại trước khi tiếp tục',
'Không thay đổi:20 Giữ nguyên phiên bản gốc',
'Có thay đổi hợp lệ được xác nhận:23 Khóa CV, tạo bản mới và liên kết đầu ra|32 Mã phiên bản mới|20 Mở bản mới, bảo toàn bản đã gửi')
seq('Hỏi AI chỉ đọc','Ứng viên|Trợ lý|PostgreSQL|Dịch vụ AI','01 Hỏi lịch ngày mai|12 Tính khoảng ngày, lấy dữ liệu theo chủ|21 Số liệu và mã tham chiếu',
'Câu hỏi mơ hồ hoặc không có dữ liệu:10 Hỏi lại hoặc hiển thị kết quả rỗng',
'AI tắt, chưa đồng ý hoặc hết lượt:10 Đề nghị mở bộ lọc lịch tương ứng',
'Đủ quyền, có dữ liệu và người dùng đồng ý:12 Kiểm khóa và giữ lượt cho yêu cầu mới|13 Gửi ngữ cảnh được phép|31 Câu trả lời và tham chiếu|12 Kiểm lại tham chiếu, quyết toán, chỉ lưu chat khi đồng ý|10 Trả ngày, giờ và đường dẫn, không sửa lịch',
'Dịch vụ không phản hồi sau khi giữ lượt:12 Giữ lượt cho yêu cầu mới|13 Gửi ngữ cảnh đã duyệt|31 Quá thời gian|12 Giải phóng lượt|10 Mở bộ lọc thay thế')
seq('Tổng quan','Ứng viên|Tổng quan|Dịch vụ tổng hợp|PostgreSQL','01 Mở tổng quan|12 Xác định ngày địa phương|23 Lọc hồ sơ và lịch còn hiệu lực theo chủ|32 Hạn, phản hồi và lịch sắp tới',
'Tài khoản mới chưa có hồ sơ:20 Hiện hướng dẫn tạo hồ sơ đầu tiên',
'Có hồ sơ:21 Gộp lý do theo hồ sơ, ưu tiên quá hạn|10 Hiện số việc và lịch|01 Chọn chỉ số cần xem|12 Chuyển bộ lọc tương ứng|23 Lấy đúng các hồ sơ nguồn|32 Danh sách theo chủ|20 Hiển thị các hồ sơ đã được tính')
seq('Phân tích hiệu suất','Ứng viên|Phân tích|Dịch vụ thống kê|PostgreSQL','01 Chọn kỳ nộp và nguồn|12 Xác định hai ngày biên|23 Lọc theo chủ, ngày nộp và nguồn|32 Hồ sơ và mốc còn hiệu lực',
'Không có lần nộp trong kỳ:20 Báo chưa có dữ liệu, không chia cho 0',
'Lịch sử thiếu bằng chứng:20 Ẩn chỉ số bị ảnh hưởng và giải thích',
'Có dữ liệu đầy đủ:21 Tính tỷ lệ theo hồ sơ riêng biệt|10 Hiện kết quả đến hiện tại|01 Chọn nhóm phỏng vấn|12 Truy vấn nhóm đã tính|23 Lọc theo mốc vào vòng phỏng vấn|32 Hồ sơ riêng biệt|20 Hiển thị danh sách khớp tử số')
seq('Đặt mua Pro','Ứng viên|Gói dịch vụ|Dịch vụ đơn hàng|PostgreSQL','01 Chọn thời hạn Pro|12 Lấy giá đã duyệt từ máy chủ|21 Tổng VND và quyền lợi|10 Hiển thị giá và điều kiện|02 Xác nhận mua kèm khóa yêu cầu|23 Kiểm email và đơn cùng khóa|32 Kết quả kiểm tra',
'Chưa xác minh hoặc chưa mở bán:20 Không tạo đơn thu tiền thật',
'Yêu cầu đã được ghi nhận:20 Trả lại đơn cùng khóa và nội dung',
'Yêu cầu mới hợp lệ:23 Chốt giá, thời hạn, mã chuyển và hạn đơn|32 Đơn chờ thanh toán|20 Hiện mã tra cứu, chưa cấp Pro')
seq('Thông báo thanh toán','Cổng thanh toán|Webhook|Dịch vụ cấp Pro|PostgreSQL','01 Gửi thông báo giao dịch|12 Kiểm tra xác thực nguồn',
'Nguồn không hợp lệ:20 Từ chối trước khi thay đổi nghiệp vụ',
'Nguồn hợp lệ và trùng sự kiện hoặc giao dịch:23 Tra khóa sự kiện và mã giao dịch|32 Kết quả đã ghi nhận|20 Trả kết quả trước, không gia hạn lại',
'Nguồn hợp lệ nhưng lệch tiền, trễ hạn hoặc thiếu căn cứ:23 Ghi sự kiện mới, tìm và khóa đơn nếu có|32 Thông tin cần đối soát|23 Ghi kết quả đối soát, không cấp quyền|20 Phản hồi đã tiếp nhận',
'Nguồn hợp lệ và giao dịch mới khớp đơn:23 Ghi sự kiện, khóa đơn rồi khóa chủ|32 Giá, tiền tệ, hạn đơn và hạn Pro|23 Kiểm lại và ghi đơn, quyền, lịch sử cùng giao dịch|32 Giao dịch hoàn tất|20 Xác nhận đã xử lý')
seq('Quản lý tài khoản',adm,'01 Tìm tài khoản và chọn khóa hoặc mở|12 Gửi mục tiêu và lý do|23 Khóa dữ liệu kiểm quyền và trạng thái|32 Quyền và số quản trị đang hoạt động',
'Thiếu quyền, thiếu lý do hoặc mất quản trị cuối:20 Từ chối và giữ nguyên trạng thái',
'Thay đổi hợp lệ:23 Cập nhật trạng thái và ghi nhật ký cùng lúc|32 Xác nhận thay đổi|21 Thu hồi phiên nếu khóa|10 Hiển thị trạng thái mới')
seq('Cấp và thu hồi vai trò',adm,'01 Chọn tài khoản và vai trò đích|12 Gửi yêu cầu kèm lý do|23 Khóa kiểm tra quyền và quản trị còn lại|32 Vai trò và trạng thái hiện tại',
'Tự nâng quyền, sai quyền hoặc mất quản trị cuối:20 Từ chối, giữ nguyên vai trò',
'Được phép thay đổi:23 Ghi vai trò và nhật ký trước, sau cùng lúc|32 Mã nhật ký và vai trò mới|21 Đọc lại quyền có hiệu lực|10 Hiện kết quả, không đổi gói dịch vụ')
seq('Xuất và xóa dữ liệu','Ứng viên|Tài khoản|Yêu cầu dữ liệu|PostgreSQL','01 Chọn xuất hoặc xóa, đọc hệ quả|12 Xác nhận lại danh tính|23 Kiểm chủ, xác minh và yêu cầu đang mở|32 Loại và trạng thái yêu cầu',
'Không đủ điều kiện hoặc đã có yêu cầu cùng loại:20 Không tạo thêm, chỉ hiện trạng thái được phép',
'Xuất hợp lệ:23 Ghi yêu cầu xuất|32 Mã yêu cầu|21 Chuẩn bị tệp riêng sau khi kiểm quyền lại|10 Cho tải trong thời hạn sau khi xử lý',
'Đã xác nhận xóa hợp lệ:23 Ghi yêu cầu và chuyển tài khoản sang chờ xóa|32 Mã yêu cầu và trạng thái|21 Thu hồi phiên, xử lý theo chính sách lưu giữ|10 Thông báo đã tiếp nhận, chưa phải xóa xong')
assert len(names)==25
