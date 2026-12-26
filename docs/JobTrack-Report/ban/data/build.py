import json,xml.etree.ElementTree as ET
from pathlib import Path
D=[]
alias={'id':'id u PK Mã bản ghi','u':'user_id u FK→users Chủ sở hữu','c':'created_at t - Thời điểm tạo','m':'updated_at t - Cập nhật gần nhất','d':'deleted_at? t - Thời điểm xóa mềm','rk':'request_key u - Khóa chống gửi lặp','v':'version i >0 Số phiên bản để kiểm tra khi ghi','p':'provider s - Tên nhà cung cấp','ai':'application_id u FK²→applications Hồ sơ cùng chủ','model':'model s - Định danh và phiên bản mô hình','prompt':'prompt_version s - Phiên bản chỉ dẫn AI'}
typ=dict(u='uuid',i='integer',t='timestamptz',s='varchar(255)',b='boolean',x='text',j='jsonb',a='bigint')
def table(name,model,purpose,rules,cols):
 rows=[]
 for line in cols.strip().splitlines():
  n,k,c,m=alias.get(line,line).split(' ',3)
  constraint='NULL' if n.endswith('?') else 'NN'
  if c!='-':constraint+=', '+c.replace('_',' ').replace('²',' kép')
  rows.append([n.strip('?'),typ.get(k,k),constraint,m])
 D.append(dict(name=name,purpose=purpose,fields=rows,rules=rules,model=model))
table('users','User','Lưu tài khoản, quyền truy cập và múi giờ cá nhân.','Duy nhất theo email viết thường đã bỏ khoảng trắng hai đầu. Chỉ cho phép thiếu mật khẩu khi đã liên kết OAuth. Migration hiện tại bắt buộc mật khẩu và bổ sung remember_token để hỗ trợ phiên đăng nhập. Khóa tài khoản phải thu hồi phiên.',"""
id
name s - Tên hiển thị
email s UNIQUE Email chuẩn hóa
email_verified_at? t - Lần xác minh thành công
password? s - Mật khẩu đã băm
remember_token? varchar(100) - Mã ghi nhớ đăng nhập của Laravel
role s CHECK candidate hoặc admin
status s CHECK active, suspended, pending_deletion hoặc deleted
timezone s - Múi giờ IANA, mặc định Asia/Ho_Chi_Minh
c
m
d""")
table('password_reset_tokens','Password Broker của Laravel','Giữ mã đặt lại mật khẩu dùng một lần.','Liên hệ với users qua email chuẩn hóa, không đặt khóa ngoại. Hủy mã sau khi dùng hoặc đổi email. Đề xuất bắt buộc created_at để xét hạn, migration hiện cho phép NULL.',"""
email s PK Email nhận liên kết
token s - Mã đặt lại đã băm
created_at t - Mốc tính thời hạn""")
table('oauth_identities','OAuthIdentity','Liên kết danh tính bên ngoài với tài khoản.','Đề xuất UNIQUE(provider, subject). Không tự gộp theo email hoặc gỡ cách đăng nhập cuối cùng.',"""
id
u
p
subject s - Định danh ổn định từ nhà cung cấp
last_login_at t - Lần xác thực gần nhất""")
table('applications','Application','Đại diện một lần ứng tuyển vào một vị trí.','UNIQUE(user_id, id). Với tin chưa xóa thuộc Saved, Applied, Screening hoặc Interview, chặn URL trùng hoặc cặp nguồn và mã trùng trong cùng tài khoản. Hai chỉ mục tra cứu lần lượt theo (user_id, status, updated_at, id) và (user_id, applied_at). Nếu có số lương phải có tiền tệ, kỳ trả và cận dưới không vượt cận trên.',"""
id
u
company varchar(250) CHECK Tên công ty, không toàn khoảng trắng
position varchar(250) CHECK Vị trí, không toàn khoảng trắng
status s CHECK Saved, Applied, Screening, Interview, Offer, Rejected hoặc Withdrawn
url? x - Đường dẫn gốc
normalized_url? x ≤2048_byte URL dùng đối chiếu trùng
source? s - Nguồn tuyển dụng
source_normalized? s - Nguồn đã chuẩn hóa
job_code? s - Mã tin ở nguồn
job_code_normalized? s - Mã tin chuẩn hóa
location? s - Nơi làm việc
work_mode? s - Hình thức làm việc
job_description? x - Mô tả công việc
salary_text? s - Nguyên văn mức lương
salary_min? numeric(16,2) ≥0 Cận dưới theo migration
salary_max? numeric(16,2) ≥0 Cận trên theo migration
currency? varchar(3) - Mã tiền tệ của lương
period? s - Kỳ trả lương
applied_at? date CHECK Ngày nộp theo địa phương
deadline_at? t - Hạn ứng tuyển
next_action? s - Việc tiếp theo
next_action_at? t - Hạn thực hiện
notes? x - Ghi chú cá nhân
v
history_complete b =true_mặc_định Có đủ lịch sử để phân tích
c
m
d""")
table('application_events','ApplicationEvent','Ghi các mốc lịch sử và hiệu chỉnh của hồ sơ.','Duy nhất theo (application_id, seq), (user_id, event_key) và (application_id, id). FK (application_id, corrects_id) tham chiếu (application_id, id) trong chính bảng. Mốc correction cần bản gốc và lý do. Mốc submitted cần ngày nộp. Tra cứu theo (user_id, application_id, occurred_at).',"""
id
u
ai
seq i >0 Thứ tự trong hồ sơ
event_key u - Mã chống ghi lặp sự kiện
kind s CHECK created, submitted, status_changed, response_received, trashed, restored hoặc correction
from_status? s CHECK Trạng thái trước
to_status? s CHECK Trạng thái sau
effective_date? date - Ngày có hiệu lực
corrects_id? u FK_kép,_UNIQUE Mốc được sửa đúng một lần
reason? x CHECK Lý do hiệu chỉnh
occurred_at t - Lúc nghiệp vụ xảy ra
c""")
table('interviews','Interview','Mỗi bản ghi là một cuộc hẹn thuộc một vòng phỏng vấn.','Truy chủ qua applications. Chỉ mục (application_id, starts_at). Kiểm tra trùng trên mọi lịch Scheduled của chủ theo khoảng gồm đầu, loại cuối. Hủy lịch vẫn giữ lịch sử.',"""
id
application_id u FK→applications Hồ sơ dự phỏng vấn
title s - Tên vòng
starts_at t - Lúc bắt đầu
timezone s - Múi giờ IANA nơi hẹn
duration_minutes i >0 Thời lượng theo phút
format s CHECK Online, Phone, On-site hoặc Other
location? varchar(2048) - Địa điểm hoặc liên kết
preparation? x - Nội dung chuẩn bị
notes? x - Ghi chú sau buổi
status s CHECK Scheduled, Completed hoặc Cancelled
v
c
m""")
table('resumes','Resume','Định danh CV và nhóm các phiên bản của CV đó.','UNIQUE(user_id, id). Chỉ một CV chính chưa lưu trữ cho mỗi tài khoản. Đổi bản chính trong một giao dịch.',"""
id
u
name s - Tên CV trong kho
is_master b - Đánh dấu CV chính
archived_at? t - Mốc lưu trữ CV
c
m""")
table('resume_versions','ResumeVersion','Chụp lại nội dung của CV tại từng lần lưu.','UNIQUE(resume_id, number) và UNIQUE(user_id, id). Khóa CV khi cấp số. Dữ liệu snapshot có schema_version, liên hệ, tiêu đề, tóm tắt, kinh nghiệm, học vấn và kỹ năng. Không ghi đè bản cũ.',"""
id
u
resume_id u FK²→resumes CV gốc cùng chủ
number i >0 Số phiên bản
snapshot j - Nội dung bất biến
origin s CHECK manual, duplicate, import hoặc ai
c""")
table('application_resume_links','ApplicationResumeLink','Phân biệt CV được chọn và phiên bản đã gửi cho từng hồ sơ.','UNIQUE(application_id) khi is_current. Tra lịch sử theo (application_id, submitted_at). Gửi bổ sung tạo liên kết mới. Không xóa dây chuyền khi lưu trữ CV.',"""
id
u
ai
resume_version_id u FK²→resume_versions Phiên bản được chọn
linked_at t - Thời điểm gắn CV
submitted_at? t - Lúc xác nhận đã gửi
is_current b - Lựa chọn hiện hành""")
table('resume_optimizations','ResumeOptimization','Lưu kết quả đối chiếu một phiên bản CV với JD và lựa chọn của người dùng.','Đề xuất UNIQUE(user_id, request_key). Chỉ applied mới có đầu ra và bắt buộc có. Kiểm tra đầu ra cùng CV nhưng khác nguồn. Dán JD độc lập cho phép thiếu hồ sơ. Không thay liên kết CV đã gửi.',"""
id
u
application_id? u FK²→applications Hồ sơ cung cấp JD
source_version_id u FK²→resume_versions Phiên bản đầu vào
output_version_id? u FK_kép,_UNIQUE Bản mới trong resume_versions
job_text x - Văn bản JD đã xác nhận
result? j - Bằng chứng và điểm thiếu
proposals? j - Đề xuất chỉnh sửa
accepted? j - Thay đổi được chấp nhận
model
prompt
status s CHECK pending, processing, completed, failed hoặc applied
rk
consented_at? t - Lúc đồng ý gửi dữ liệu
c
m""")
table('analytics_goals','AnalyticsGoal','Đặt chỉ tiêu cá nhân theo tuần và tháng.','Đề xuất dùng user_id làm khóa duy nhất. NULL tắt riêng từng chỉ tiêu. Kỳ tính theo múi giờ tài khoản. Không lưu tỷ lệ dẫn xuất.',"""
user_id u PK,_FK→users Chủ mục tiêu
weekly_applications? i >0 Lượt nộp trong tuần
monthly_interviews? i >0 Hồ sơ vào phỏng vấn trong tháng
target_offers? i >0 Hồ sơ nhận đề nghị trong tháng
m""")
table('chat_messages','ChatMessage','Lưu lượt trao đổi khi người dùng cho phép.','Đề xuất UNIQUE(user_id, session_id, request_key, sender). Tra theo (user_id, session_id, created_at, id). Kiểm tra lại quyền khi mở tài nguyên. Xóa chat không thay đổi sổ lượt.',"""
id
u
session_id u - Mã hội thoại riêng
sender s CHECK user hoặc assistant
message x - Nội dung tin
references_json j - Tham chiếu tài nguyên được phép
rk
c""")
table('ai_usage_events','AiUsageEvent','Ghi từng yêu cầu giữ chỗ, tính hoặc trả lượt AI.','Đề xuất UNIQUE(user_id, feature, request_key). Khóa tài khoản khi kiểm hạn mức bằng (user_id, feature, period_start, status). Không tính lại lượt đã trả hoặc lưu văn bản CV tại đây.',"""
id
u
feature s - Đối chiếu hoặc hỏi dữ liệu
rk
model
prompt
period_start t - Đầu kỳ hạn mức
units i ≥0 Số lượt
status s CHECK reserved, settled hoặc released
reserved_until? t - Hạn giữ chỗ
c
m""")
table('payment_orders','PaymentOrder','Ghi nhận đơn mua Pro với giá và thời hạn chốt tại máy chủ.','Duy nhất theo (user_id, request_key), (provider, provider_order_id) và (user_id, id). Hạn sau ngày tạo. Chỉ đơn completed có và bắt buộc có completed_at. Tra theo (user_id, created_at, id).',"""
id
u
plan s - Gói đã chọn
pricing_version s - Phiên bản bảng giá
amount a >0 Tổng tiền nguyên theo VND
currency varchar(3) =VND Tiền tệ thanh toán
duration_days i >0 Số ngày cộng thêm
p
provider_order_id? s - Mã đơn ngoài hệ thống
transfer_code s UNIQUE Nội dung chuyển khoản
rk
status s CHECK pending, cancelled, expired, review hoặc completed
c
expires_at t CHECK Hạn thanh toán
completed_at? t CHECK Thời điểm cấp quyền""")
table('payment_webhook_events','PaymentWebhookEvent','Ghi nhận thông báo đã xác thực, kể cả khi chưa khớp đơn.','UNIQUE(provider, event_key). Chỉ mục (order_id, received_at). So khớp số tiền, tiền tệ, thời hạn và mã giao dịch trước khi cấp quyền. Không lưu nguyên văn thông báo.',"""
id
p
event_key s - Mã sự kiện của nhà cung cấp
transaction_ref? s - Mã giao dịch tiền
order_ref s - Tham chiếu nhận được
order_id? u FK→payment_orders Đơn khớp trong hệ thống
amount a - Số tiền nhận được
currency varchar(3) - Tiền tệ nhận được
received_at t - Mốc nhận thông báo
processed_at? t - Mốc xử lý
result s - Kết quả xử lý
reviewed_by? u FK→users Người đối soát
reviewed_at? t - Mốc đối soát
resolution? x - Lý do và kết luận""")
table('memberships','Membership','Lưu quyền lợi hiện hành của tài khoản.','Không có dòng hoặc đã hết hạn thì áp dụng Free. Pro bắt buộc có hạn. Vai trò quản trị độc lập với gói.',"""
user_id u PK,_FK→users Tài khoản hưởng quyền
tier s CHECK free hoặc pro
pro_expires_at? t CHECK Hạn dùng Pro
m""")
table('membership_events','MembershipEvent','Giải thích thay đổi thời hạn gói theo đơn hàng.','Khóa kép (user_id, order_id) tham chiếu payment_orders(user_id, id). Với grant, bắt buộc mã giao dịch và hạn mới, duy nhất riêng theo order_id và (provider, transaction_ref). Migration cho phép thiếu mã khi điều chỉnh.',"""
id
user_id u FK_kép Chủ đơn, dẫn đến users
order_id u FK²→payment_orders Đơn làm căn cứ
kind s CHECK grant hoặc adjustment
p
transaction_ref? s CHECK Mã giao dịch đã xác nhận
previous_expiry? t - Hạn trước thay đổi
new_expiry? t CHECK Hạn sau thay đổi
c""")
table('role_audits','RoleAudit','Lưu dấu vết thay đổi vai trò và trạng thái tài khoản.','Tra theo (target_id, created_at). Chỉ bỏ liên kết định danh theo chính sách đã duyệt. Giá trị không đổi được ghi bằng nhau ở hai phía.',"""
id
actor_id? u FK→users Người thực hiện
target_id? u FK→users Người chịu thay đổi
action s - Nghiệp vụ quản trị
old_role s - Vai trò cũ
new_role s - Vai trò mới
old_status s - Trạng thái cũ
new_status s - Trạng thái mới
reason x - Lý do thay đổi
c""")
table('data_requests','DataRequest','Theo dõi yêu cầu xuất hoặc xóa dữ liệu cá nhân.','Đề xuất UNIQUE(user_id, kind) khi pending hoặc processing. Chỉ chủ đã xác minh được tải tệp chưa hết hạn. Xóa tài khoản theo chính sách lưu trữ.',"""
id
u
kind s CHECK export hoặc delete
status s CHECK pending, processing, completed, rejected hoặc cancelled
requested_at t - Lúc yêu cầu
resolved_at? t - Lúc kết thúc
handled_by? u FK→users Người xử lý
reason? x - Lý do xử lý
export_ref? s - Tham chiếu riêng đến tệp
expires_at? t - Hạn tải xuống""")
table('request_receipts','Query Builder','Bảng kỹ thuật chống ghi lặp khi người dùng gửi lại thao tác.','PK ghép (user_id, scope, request_key). Cùng nội dung trả lại kết quả sau khi kiểm tra quyền, khác nội dung trả 409. Ghi cùng giao dịch, kiểm tra trước version. Chỉ mục expires_at để dọn biên nhận cũ.',"""
user_id u PK,_FK→users Chủ yêu cầu
scope s PK Phạm vi thao tác
request_key u PK Mã yêu cầu
fingerprint varchar(64) - Dấu nội dung chuẩn hóa
result_id u - Mã tài nguyên đã xử lý
result_code i - Mã phản hồi
expires_at t - Hạn lưu biên nhận""")
assert len(D)==20
Path('db.json').write_text(json.dumps(D,indent=2,ensure_ascii=False),encoding='utf8')
print(len(D),sum(len(d['fields'])for d in D))
CAP={}
def start(key,title,w=800,h=850):
 global root,xml,idx,points,code
 code=key;CAP[key]=title;idx=1;points={}
 xml=ET.Element('mxfile',host='Electron')
 m=ET.SubElement(ET.SubElement(xml,'diagram',id=key,name=key+' '+title),'mxGraphModel',pageWidth=str(w),pageHeight=str(h),grid='1',page='1',background='#ffffff',math='0')
 root=ET.SubElement(m,'root');ET.SubElement(root,'mxCell',id='0');ET.SubElement(root,'mxCell',id='1',parent='0')
def cell(name,style,**kwargs):
 global idx
 idx+=1
 return ET.SubElement(root,'mxCell',id=str(idx),value=name,style=style,**kwargs)
def box(x,y,w,h,txt,style='',par='1'):
 el=cell(txt,'whiteSpace=wrap;html=0;fontFamily=Arial;fontColor=#15334E;strokeWidth=1.5;'+style,vertex='1',parent=par)
 ET.SubElement(el,'mxGeometry',x=str(x),y=str(y),width=str(w),height=str(h),**{'as':'geometry'})
 return el.get('id')
def note(y,t,w=800):
 box(5,y,w-10,44,t,'fontSize=16;align=left;strokeColor=none;fillColor=none;')
def obj(k,x,y,lines='',ops='',width=310,h=None,small=False):
 name=D[k-1]['name' if not ops else 'model']
 title=36 if not small else 42
 h=h or (title+len(lines.split('|'))*25+14+(len(ops.split('|'))*25+14 if ops else 0))
 a=box(x,y,width,h,'','fillColor=#FFFFFF;strokeColor=#2C5C8C;')
 box(0,0,width,title,name,'fillColor=#DBECFD;strokeColor=#2C5C8C;fontStyle=1;fontSize='+str(17 if len(name)>20 else 18)+';',a)
 if lines:
  size=len(lines.split('|'))*25+14
  box(0,title,width,size,lines.replace('|','\n'),'fillColor=none;strokeColor=none;align=left;spacingLeft=10;fontSize=17;',a)
  if ops:box(0,title+size,width,h-title-size,ops.replace('|','\n'),'fillColor=#F5FAFF;strokeColor=#2C5C8C;align=left;spacingLeft=10;fontSize=17;',a)
 points[k]=(a,x,y,width,h)
def link(a,b,src='R',dst='L',sa='1',sb='*',via=[],txt='',dashed=False,uml=False):
 side={'L':(0,.5),'R':(1,.5),'B':(.5,1),'T':(.5,0)}
 sx,sy=side.get(src,src);ex,ey=side.get(dst,dst)
 arrow={'1':'ERmandOne','?':'ERzeroToOne','*':'ERzeroToMany'}
 style=f'exitX={sx};exitY={sy};entryX={ex};entryY={ey};exitPerimeter=0;entryPerimeter=0;rounded=0;noEdgeStyle=1;strokeColor=#284C6C;strokeWidth=1.6;fontSize=16;labelBackgroundColor=#ffffff;fontColor=#1D476D;fontFamily=Arial;startSize=10;endSize=10;'
 style+=('startArrow=none;endArrow=none;' if uml else 'startArrow='+arrow[sa]+';endArrow='+arrow[sb]+';')
 if dashed:style+='dashed=1;'
 el=cell(txt,style,source=points[a][0],target=points[b][0],parent='1',edge='1')
 g=ET.SubElement(el,'mxGeometry',relative='1',**{'as':'geometry'})
 if via:
  ar=ET.SubElement(g,'Array',**{'as':'points'})
  for x,y in via:ET.SubElement(ar,'mxPoint',x=str(x),y=str(y))
 if uml:
  for k,u,v,z in [(a,sx,sy,sa),(b,ex,ey,sb)]:
   _,x,y,w,h=points[k]
   box(x+u*w+(3 if u==1 else -45 if u==0 else 5),y+v*h+(-26 if v!=1 else 2),42,23,{'1':'1','*':'0..*','?':'0..1'}[z],'strokeColor=none;fillColor=none;fontSize=16;fontStyle=1;')
def down(a,b,*args,**kwargs):link(a,b,'B','T',*args,**kwargs)
def done():
 ids={c.get('id') for c in root}
 assert len(ids)==len(root) and all(c.get(t) in ids for c in root for t in ('source','target','parent') if t in c.attrib)
 ET.ElementTree(xml).write(code+'.drawio',encoding='utf-8',xml_declaration=True)
 ET.parse(code+'.drawio')
start('ER1','Cây quan hệ chính của 19 bảng nghiệp vụ và bảng biên nhận',985,990)
for k,r in [(2,0),(3,1),(11,2),(4,4),(7,6),(12,7),(13,8),(14,10),(16,12),(18,13),(19,14),(20,15)]:
 obj(k,223,20+r*56,width=220,small=True)
obj(1,8,432,width=110,small=True)
for k,r in [(6,3),(5,4),(9,5),(8,6),(15,9),(17,11)]:obj(k,540,20+r*56,width=248,small=True)
obj(10,747,422,width=230,small=True)
for k in [2,3,11,4,7,12,13,14,16,18,19,20]:
 y=points[k][2]+21
 link(1,k,sa='?' if k==18 else '1',sb='?' if k in [2,11,16] else '*',via=[(168,453),(168,y)],dashed=k==2)
for a,b in [(4,6),(4,5),(4,9),(7,8),(14,15),(14,17)]:
 link(a,b,sa='?' if b==15 else '1',via=[(491,points[a][2]+21),(491,points[b][2]+21)])
link(8,10,'R','T',via=[(862,377)])
note(918,'Mỗi bảng con chỉ hiện một quan hệ chính. Các khóa chéo và vai trò phụ được tách ở sơ đồ chi tiết.\nĐường nét đứt thể hiện quan hệ logic qua địa chỉ email.',985)
done()
start('ER2','Hồ sơ, lịch phỏng vấn, chỉ tiêu và lịch sử hiệu chỉnh',800,850)
obj(1,12,10,'PK   id|UQ   email|       timezone|       status')
obj(11,478,10,'PK, FK   user_id|weekly_applications|monthly_interviews|target_offers')
obj(4,12,260,'PK   id|FK   user_id|       status|       applied_at|       version|       deleted_at')
obj(6,478,260,'PK   id|FK   application_id|       starts_at|       timezone|       duration_minutes|       status')
obj(5,12,565,'PK   id|FK   user_id, application_id|FK   corrects_id (tùy chọn)|       seq, event_key|       kind, effective_date|       reason')
link(1,11,sb='?');down(1,4);link(4,6);down(4,5)
link(5,5,(1,.25),(1,.75),'?','?',[(610,615),(610,715)],'hiệu chỉnh')
note(785,'Khóa ngoài ghép (application_id, corrects_id) bảo đảm mốc được sửa thuộc cùng hồ sơ.\nMỗi mốc gốc chỉ được hiệu chỉnh trực tiếp một lần.')
done()
start('ER3','CV, phiên bản, liên kết ứng tuyển và kết quả đối chiếu',865,880)
obj(7,12,12,'PK   id|FK   user_id|       name|       is_master')
obj(4,478,12,'PK   id|FK   user_id|       company|       position')
obj(8,12,275,'PK   id|FK   user_id, resume_id|       number, origin|       snapshot|       created_at')
obj(9,478,275,'PK   id|FK   user_id, application_id|FK   resume_version_id|       linked_at, submitted_at|       is_current')
obj(10,12,595,'PK   id|FK   user_id|FK   application_id (tùy chọn)|FK   source_version_id|FK   output_version_id (UQ)|       status, request_key')
down(7,8);down(4,9);link(8,9)
link(8,10,(.23,1),(.23,0),txt='Nguồn')
link(8,10,(.76,1),(.76,0),'?','?',txt='Đầu ra')
link(4,10,'R','R','?','*',[(838,87),(838,695)])
note(806,'Phiên bản nguồn là bắt buộc. Kết quả có thể chưa gắn hồ sơ và chưa tạo phiên bản mới.\nMột phiên bản đầu ra chỉ thuộc tối đa một lần áp dụng.')
done()
start('ER4','Danh tính, nhật ký phân quyền và yêu cầu cá nhân',800,800)
obj(2,12,15,'PK   email|       token|       created_at')
obj(3,478,15,'PK   id|FK   user_id|       provider, subject')
obj(1,12,265,'PK   id|UQ   email|       role|       status|       deleted_at')
obj(18,478,265,'PK   id|FK   actor_id (tùy chọn)|FK   target_id (tùy chọn)|       action, reason|       created_at')
obj(19,12,570,'PK   id|FK   user_id|FK   handled_by (tùy chọn)|       kind, status|       export_ref, expires_at')
link(1,2,'T','B',sb='?',dashed=True,txt='email')
link(1,3,(.85,0),'B',via=[(275.5,220),(633,220)])
for y,n in [(.27,'Người đổi'),(.73,'Đối tượng')]:link(1,18,(1,y),(0,y),'?','*',txt=n)
link(1,19,(.25,1),(.25,0),txt='Chủ')
link(1,19,(.75,1),(.75,0),'?','*',txt='Xử lý')
box(445,570,340,165,'Một người có thể gửi yêu cầu\nvà một quản trị viên xử lý.\n\nNhật ký giữ riêng tài khoản\nthực hiện và tài khoản bị đổi.','fontSize=17;strokeColor=none;fillColor=none;align=left;')
done()
start('ER5','Hội thoại, hạn mức AI và biên nhận thao tác',800,570)
obj(1,12,14,'PK   id|UQ   email|       status|       timezone|       role')
obj(12,478,14,'PK   id|FK   user_id|       session_id|       request_key, sender|       message, references_json')
obj(13,12,310,'PK   id|FK   user_id|       feature, request_key|       period_start, units|       status, reserved_until')
obj(20,478,310,'PK, FK   user_id|PK         scope|PK         request_key|              fingerprint|              result_id, result_code')
link(1,12);down(1,13)
link(1,20,(.85,1),'T',via=[(275.5,247),(633,247)])
note(502,'Khóa tra cứu lịch sử gắn với chủ và phiên chat. Biên nhận hết hạn không làm mất khóa\nchống ghi lượt AI trùng trong ai_usage_events.')
done()
start('ER6','Đơn hàng, đối soát và lịch sử cấp quyền Pro',840,850)
obj(1,12,12,'PK   id|UQ   email|       status|       role')
obj(16,478,12,'PK, FK   user_id|tier|pro_expires_at|updated_at')
obj(14,12,280,'PK   id|FK   user_id|UQ   transfer_code|       provider, amount|       currency, status|       expires_at')
obj(17,478,280,'PK   id|FK   user_id, order_id|       kind, provider|       transaction_ref|       previous_expiry|       new_expiry')
obj(15,12,595,'PK   id|FK   order_id (tùy chọn)|FK   reviewed_by (tùy chọn)|       provider, event_key|       transaction_ref, order_ref|       amount, currency, result')
link(1,16,sb='?');down(1,14,txt='Chủ đơn');link(14,17,txt='Cùng chủ')
down(14,15,'?','*',txt='Khớp đơn')
link(1,15,(.84,1),'R','?','*',[(272,223),(819,223),(819,695)])
box(433,538,350,140,'reviewed_by trỏ đến người đối soát.\n\nThông báo chưa khớp đơn\nđược lưu để kiểm tra, chưa làm\nthay đổi thời hạn Pro.','fontSize=17;strokeColor=none;fillColor=none;align=left;')
done()
start('CL1','Lớp quản lý hồ sơ, sự kiện và lịch phỏng vấn',800,625)
obj(1,12,12,'− id: UUID|− timezone: String|− status: AccountStatus','+ applications(): HasMany|+ goal(): HasOne')
obj(4,478,12,'− id: UUID|− status: Stage|− version: Integer','+ events(): HasMany|+ interviews(): HasMany')
obj(5,12,344,'− seq: Integer|− kind: EventType|− occurredAt: Instant','+ application(): BelongsTo|+ correctedEvent(): BelongsTo')
obj(6,478,344,'− startsAt: Instant|− durationMinutes: Integer|− status: InterviewStatus','+ application(): BelongsTo|+ endsAt(): Instant')
link(1,4,uml=True,txt='sở hữu')
down(4,6,uml=True)
link(4,5,(.15,1),'T',via=[(524.5,274),(167,274)],uml=True,txt='ghi lịch sử')
note(558,'Phương thức biểu diễn thiết kế lớp. Mỗi vòng phỏng vấn và mỗi sự kiện đều thuộc\nmột hồ sơ duy nhất.')
done()
start('CL2','Lớp lưu phiên bản CV và áp dụng gợi ý',865,840)
obj(7,12,12,'− name: String|− isMaster: Boolean','+ versions(): HasMany|+ archive(): void')
obj(4,478,12,'− position: String|− appliedAt: Date [0..1]','+ cvLinks(): HasMany|+ optimizations(): HasMany')
obj(8,12,300,'− number: Integer|− snapshot: JSON','+ resume(): BelongsTo|+ links(): HasMany')
obj(9,478,300,'− isCurrent: Boolean|− submittedAt: Instant [0..1]','+ version(): BelongsTo|+ application(): BelongsTo')
obj(10,12,613,'− status: AnalysisStatus|− jobText: String','+ sourceVersion(): BelongsTo|+ outputVersion(): BelongsTo')
down(7,8,uml=True);down(4,9,uml=True);link(8,9,uml=True,txt='liên kết')
link(8,10,(.23,1),(.23,0),txt='nguồn',uml=True)
link(8,10,(.73,1),(.73,0),'?','?',txt='đầu ra',uml=True)
link(4,10,'R','R','?','*',[(843,94),(843,695)],uml=True)
done()
start('CL3','Lớp đơn hàng và quyền lợi thành viên',800,820)
obj(1,12,12,'− id: UUID|− role: Role','+ orders(): HasMany|+ membership(): HasOne')
obj(16,478,12,'− tier: Tier|− proExpiresAt: Instant [0..1]','+ user(): BelongsTo|+ isPro(at: Instant): Boolean')
obj(14,12,305,'− amount: Integer|− status: OrderStatus','+ user(): BelongsTo|+ events(): HasMany')
obj(17,478,305,'− kind: MembershipAction|− newExpiry: Instant [0..1]','+ order(): BelongsTo|+ user(): BelongsTo')
obj(15,12,580,'− eventKey: String|− orderRef: String','+ order(): BelongsTo|+ reviewer(): BelongsTo')
link(1,16,sb='?',uml=True,txt='hưởng')
down(1,14,uml=True)
link(14,17,uml=True,txt='ghi nhận')
down(14,15,'?','*',uml=True)
box(470,570,320,168,'Mỗi lần cấp quyền gắn với một đơn.\n\nMột đơn có thể nhận nhiều\nthông báo nhưng chỉ được cấp\nquyền thành công một lần.','fontSize=17;strokeColor=none;fillColor=none;align=left;')
done()
Path('captions.json').write_text(json.dumps(CAP,indent=2,ensure_ascii=False),encoding='utf8')
print(CAP)
