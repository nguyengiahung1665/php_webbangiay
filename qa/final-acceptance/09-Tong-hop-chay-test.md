# Tổng hợp chạy kiểm thử SneakerShop

Chốt số liệu lúc 2026-11-21T03:24:45+00:00. Phiên bản SHA-256 DFC613F4FEFB7C65F30EB03A5D62C0945A60E16DF2566C00F8A62D631C7637E2 trên 181 tệp nguồn. Fingerprint trùng kế hoạch Prompt 1.

**380 testcase trong kế hoạch**. Có thêm 3 testcase bổ sung.

| Phạm vi | Tổng | Đạt | Không đạt | Bị chặn | Chưa chạy |
| --- | --- | --- | --- | --- | --- |
| Kế hoạch | 380 | 368 | 10 | 2 | 0 |
| Tổng gồm ca bổ sung | 383 | 370 | 11 | 2 | 0 |
| Dòng theo viewport | 250 | 249 | 1 | 0 | 0 |

Các lần ở 1440×900, 1024×768, 768×1024, 390×844 và 320×568 có kết quả riêng. Các ca nhiều vai trò có thể xuất hiện ở nhiều hàng coverage.

Đo coverage theo 81 cặp method/URI tường minh trong route list, 50 màn hình chính × 5 viewport và số ca theo vai trò đã giao. HEAD tương ứng với route GET được kiểm cùng hợp đồng rõ trong log route. Ma trận là coverage theo phạm vi nghiệm thu, không phải tỷ lệ code line/branch.

**PHPUnit** 58/58, 633 assertions. Vite build vào thư mục QA tạm, giữ bundle đang phục vụ ở 8000. [JUnit rút gọn](evidence/phpunit-junit.json) · [Vite](evidence/build.log)

## Phạm vi đã chạy

- Playwright tái chạy harness trên QA replay (8111/8113) và chạy các ca mới ở 8096/8097, các lỗi Gemini mock ở 8120. API và ca session dùng cookie/token riêng, thao tác dữ liệu ở MySQL 3307. Cổng 8000 chỉ dùng GET/HEAD công khai.

- Phiên này không sửa mã nguồn ứng dụng. Do PHP dev server trên Windows không dùng storage path từ biến môi trường như CLI, một số file thử ban đầu đến đường dẫn mặc định. Đã đối chiếu 6 file public với MySQL chính (0 tham chiếu), chuyển 6 file và 1 file signed thử sang kho QA, cấu hình router QA gọi useStoragePath và chạy lại signed storage/ca ảnh. [Nhật ký điều chỉnh](evidence/qa-storage-correction.json)

- Tính Đạt khi lời khẳng định được thực thi có bằng chứng mới. Chi tiết viewport chưa đủ có thể giữ Chưa chạy dù đã quan sát được một phần. Lỗi bộ chạy/fixture không tự được biến thành lỗi ứng dụng.

- Build Vite thành công vào thư mục tạm. CSS mới có hash khác bản đang phục vụ; kiểm thử UI dùng CSS đang phục vụ. Lỗi drawer 1024×768 được tái hiện trên cả 8000 và QA. [Đối chiếu bundle](evidence/bundle-check.json)

## Lỗi cần xem

| Mã | Mức | Tiêu đề | Ca |
| --- | --- | --- | --- |
| BUG-001 | High | Menu mobile mở bằng JavaScript nhưng drawer vẫn bị CSS ẩn ở 1024×768 | FA-234 |
| BUG-002 | High | Query filter không đúng kiểu dẫn tới HTTP 500 | FA-196 |
| BUG-003 | Medium | Một mẫu giày đang trỏ tới thumbnail của mẫu khác | FA-195 |
| BUG-004 | High | Slug trùng chưa được phản hồi theo validation | FA-210 |
| BUG-005 | High | Slug trùng chưa được phản hồi theo validation | FA-211 |
| BUG-006 | High | Giá vượt giới hạn lưu trữ trả HTTP 500 thay vì lỗi validation | FA-207 |
| BUG-007 | High | Dữ liệu điện thoại sai vẫn được chấp nhận | FA-382 |
| BUG-008 | High | Hai yêu cầu đồng thời lưu trùng đánh giá cho cùng khách và sản phẩm | FA-203 |
| BUG-009 | High | Hai lần toggle song song của cùng khách có thể trả HTTP 500 | FA-202 |
| BUG-010 | High | Danh sách yêu thích trả HTTP 500 sau khi sản phẩm đã lưu bị xóa mềm | FA-202 |
| BUG-011 | High | Tổ hợp size và màu trùng trả HTTP 500 | FA-208 |
| BUG-012 | High | POST cho đổi completed sang pending dù giao diện khóa thao tác | FA-212 |
| BUG-013 | Medium | Hai yêu cầu tạo cùng tên gây HTTP 500 ở một yêu cầu | FA-207 |

## Ca còn Bị chặn

| ID | Tên | Điều kiện còn thiếu |
| --- | --- | --- |
| FA-083 | Tư vấn theo danh mục thực | {"observed":{"qaCredential":false},"reason":"Profile QA chưa có khóa Gemini. Đã giữ ca gọi thật riêng khỏi fake."} |
| FA-160 | Ts Smoke | {"observed":{"accountInfoEndpointResponded":true,"localConfigExists":true,"configReadError":"EPERM"},"reason":"Windows từ chối đọc runner config (EPERM). Không xác nhận được runner đang trỏ QA để thực thi."} |

## Đối chiếu các ca cần kiểm lại từ đợt trước

Tra trạng thái cũ trong [CSV nghiệm thu trước](../acceptance-20261121/Ket-qua-theo-ma-ca.csv) và dùng bằng chứng mới cho kết luận ở đây. Reverb đã thực thi trên môi trường QA. Các ca dùng Gemini thật và runner TestSprite vẫn bị chặn.

| Mã cũ | Kết quả cũ | Các ca liên quan trong lượt cuối |
| --- | --- | --- |
| TC_HOME_003 | Không đạt | FA-003 Đạt, FA-197 Đạt, FA-229 Đạt |
| TC_UI_001 | Không đạt | FA-007 Đạt, FA-230 Đạt, FA-234 Không đạt |
| TC_REV_002 | Không đạt | FA-070 Đạt, FA-233 Đạt |
| TC_BOT_002 | Bị chặn | FA-083 Bị chặn |
| TC_ACART_003 | Không đạt | FA-149 Đạt |
| TC_AR_001 | Không đạt | FA-155 Đạt |
| TC_CLI_003 | Không đạt | FA-159 Đạt, FA-217 Đạt |
| AUDIT_TS_SMOKE | Bị chặn | FA-160 Bị chặn |
| AUDIT_HOME_IMAGE_CLICK_QA | Không đạt | FA-162 Đạt, FA-194 Đạt, FA-224 Đạt |
| AUDIT_CATALOG_PATH_CACHE | Không đạt | FA-166 Đạt, FA-197 Đạt, FA-229 Đạt, FA-230 Đạt |
| AUDIT_REVIEW_CACHE | Không đạt | FA-179 Đạt |
| AUDIT_ORDER_MODAL_A11Y | Không đạt | FA-182 Đạt, FA-265 Đạt |
| AUDIT_RT_TRANSPORT | Bị chặn | FA-184 Đạt, FA-214 Đạt, FA-215 Đạt |

## Điểm tiếp tục

Không còn testcase ở trạng thái Chưa chạy. Hai ca Bị chặn cần khóa Gemini QA và quyền đọc runner TestSprite để thực thi.

Các testcase có kết luận hoặc lý do chặn trong CSV.
