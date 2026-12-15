# MSDL-PHP — Tải ISO Windows trực tiếp từ Microsoft (PHP + nginx)

Bản PHP của [MSDL](../../README.md): một ứng dụng web **tự chứa** (frontend HTML/JS + backend PHP) để lấy link tải ISO Windows 11 / 10 / 8.1 và bản dùng thử Windows Server / Windows 11 Enterprise **trực tiếp từ máy chủ Microsoft**. Chỉ cần tải thư mục này lên server có **nginx + PHP-FPM** — không cần Go, Node, Composer hay database.

> File ISO được tải thẳng từ CDN của Microsoft về máy người dùng; server của bạn chỉ lấy *link ký sẵn* (hết hạn ~24 giờ).

## Cách hoạt động

```
Trình duyệt ──► nginx ──► public/api.php ──► Microsoft (software-download-connector API)
     ▲                         │  cache file (storage/)
     └──────── link ISO ◄──────┘          …rồi trình duyệt tải ISO từ CDN Microsoft
```

Backend là bản port PHP của `backend/main.go`: dựng phiên Microsoft (cookie + vlscppe/ov-df), gọi `getskuinformationbyproductedition` (danh sách ngôn ngữ) và `GetProductDownloadLinksBySku` (link tải); bản eval đọc trang Evaluation Center rồi giải các `go.microsoft.com/fwlink`.

| Endpoint (`public/api.php`) | Chức năng |
|---|---|
| `?action=catalog` | Danh sách sản phẩm (consumer + eval) |
| `?action=skuinfo&product_id=3262` | Danh sách ngôn ngữ của một sản phẩm |
| `?action=links&product_id=3262&sku_id=19675[&force=1]` | Link tải ISO + hạn dùng |
| `?action=evallinks&product=server-2025` | Link ISO dùng thử theo ngôn ngữ |
| `?action=health` | Kiểm tra PHP/cURL |

Tính năng giữ lại từ bản Go: cache ngôn ngữ 7 ngày; cache link theo hạn thật của URL (`P1`/`se`); **stale-on-failure**; cache âm 60 giây khi bị rate-limit; **lockdown** khi Microsoft Sentinel chặn; khóa file để mỗi key chỉ gọi Microsoft một lần (thay singleflight); giới hạn tần suất theo IP; chỉ cho phép sản phẩm trong `products.json`; chỉ phát link `https` thuộc domain Microsoft.

## Đăng nhập

Toàn bộ ứng dụng và API nằm sau trang đăng nhập (`/login.php`, giao diện đồng bộ với repo testbank). Tài khoản mặc định: `hoang`; mật khẩu được lưu **dạng băm bcrypt** trong `app/config.php` (khóa `auth_users`), không lưu chữ thuần.

- Phiên PHP lưu ở `storage/php-sessions/` (cookie `HttpOnly`, `SameSite=Lax`, tự thêm `Secure` khi chạy HTTPS), hết hạn sau 8 giờ không hoạt động.
- Form đăng nhập/đăng xuất có token CSRF; sai quá 5 lần trong 15 phút (theo IP) thì khóa 15 phút.
- Đổi mật khẩu hoặc thêm người dùng: tạo băm mới rồi đặt vào `app/config.local.php`:
  ```bash
  php -r 'echo password_hash("mat-khau-moi", PASSWORD_BCRYPT), "\n";'
  ```
  ```php
  return ['auth_users' => ['hoang' => '$2y$12$...', 'nguoikhac' => '$2y$12$...']];
  ```
- Chỉ `/api.php?action=health` là công khai. Mã giao diện (`app/views/app.html`) nằm ngoài docroot và chỉ được `index.php` trả về khi đã đăng nhập.
- Nên chạy qua **HTTPS** để mật khẩu không đi dạng rõ trên mạng.

## Yêu cầu

- nginx + PHP-FPM, **PHP ≥ 8.1** với extension `curl`, `json`, `mbstring` (có sẵn ở hầu hết bản cài).
- Server ra ngoài được tới `*.microsoft.com` (HTTPS).

## Cài đặt (3 bước)

1. **Tải thư mục `msdl-php/` lên server**, ví dụ `/var/www/msdl-php/`.
2. **Cấp quyền ghi cho `storage/`** cho user của PHP-FPM:
   ```bash
   sudo chown -R www-data:www-data /var/www/msdl-php/storage
   sudo chmod -R u+rwX,g-rwx,o-rwx /var/www/msdl-php/storage
   ```
3. **Cấu hình nginx**: sao chép `nginx.conf.example`, sửa `server_name`, `root` (**phải trỏ vào `public/`**) và `fastcgi_pass` (socket đúng phiên bản PHP, vd `unix:/run/php/php8.3-fpm.sock`), rồi:
   ```bash
   sudo nginx -t && sudo systemctl reload nginx
   ```

Mở `http://server-của-bạn/` → đăng nhập → chọn phiên bản → chọn ngôn ngữ → **Lấy link tải**. Kiểm tra nhanh: `/api.php?action=health`.

Bật HTTPS bằng certbot hoặc Cloudflare như bình thường.

## Cấu hình tùy chọn (`app/config.local.php`)

Sao chép `app/config.local.sample.php` → `app/config.local.php`:

```php
return [
    'worker_url'    => 'https://msdl-worker.example.workers.dev', // Cloudflare Worker (xem /cloudflare-worker/worker.js)
    'worker_secret' => 'chuoi-bi-mat',
    'trust_proxy_headers' => true,   // CHỈ bật khi chạy sau Cloudflare / reverse proxy tin cậy
    'rate_limit_per_min'  => 12,
    'lockdown_ttl'        => 3600,
];
```

Mọi khóa mặc định nằm trong `app/config.php` (TTL cache, timeout, v.v.). Có thể đặt thêm qua biến môi trường `MSDL_WORKER_URL`, `MSDL_WORKER_SECRET`, `MSDL_LOCKDOWN_TTL`, `MSDL_RATE_LIMIT_PER_MIN`.

### Lưu ý quan trọng về Microsoft Sentinel

Microsoft dùng hệ thống chống bot (Sentinel) và **có thể chặn IP của datacenter** khi gọi API lấy link tải (xem mục "Sentinel WAF resilience" trong `CLAUDE.md`). Hậu quả nếu bị chặn: `skuinfo` và `evallinks` vẫn chạy, nhưng `links` trả lỗi `Sentinel marked this request as rejected` (ứng dụng chuyển sang chế độ *lockdown* và chỉ phát link đã cache). Cách xử lý: thử lại sau, dùng IP khác, hoặc định tuyến qua Cloudflare Worker bằng `worker_url`. Đây là hạn chế phía Microsoft, không thể khắc phục từ mã nguồn.

## Phiên bản cũ (tích hợp từ `old-version/`)

Chip **Phiên bản cũ / Older versions** trên trang chính gộp hai nguồn lấy từ mã cũ:

| Nguồn | Nội dung | Link tải |
|---|---|---|
| `app/data/legacy.json` (79 mục) | Windows 8.1 (N/K/KN), Windows 10 từ 1507 đến 22H2 (kể cả Education, Single Language, China), Windows 11 21H2–23H2 | **Trực tiếp từ Microsoft**, qua cùng API/cache/đăng nhập như bản hiện hành |
| `app/data/archived.json` | Windows 7, Vista, XP | **Chỉ là liên kết ngoài** tới trang bên thứ ba `os.click` (như mã cũ) |

Lưu ý trung thực:
- Microsoft **không còn lưu** ISO Windows 7/Vista/XP trên máy chủ tải xuống nên không thể tạo link trực tiếp. MSDL chỉ mở trang `os.click` (bên thứ ba, không kiểm soát được nội dung) kèm cảnh báo đối chiếu hash SHA; các hệ điều hành này đã hết hỗ trợ bảo mật.
- Danh sách ID cũ được kiểm tra ngày 2026-12-15 bằng API thật: cả 104 ID đều trả về danh sách ngôn ngữ; lấy mẫu link tải thì Windows 10 1507→22H2 và Windows 11 21H2→23H2 đều có link. Đã loại ID `48` (8.1 Single Language, Microsoft không còn link) và 9 mục *IoT Core* (không phải ISO, API báo lỗi). Một số ID có thể không còn link vào lúc bạn dùng — giao diện sẽ báo lỗi.
- Các mục Microsoft Office trong mã cũ không được đưa vào (ngoài phạm vi ISO Windows).
- Sentinel đôi khi từ chối ngẫu nhiên (~20%) — bấm lấy link lại sau ít phút.

## Cập nhật danh mục sản phẩm

`app/data/products.json` là bản sao của `frontend/public/data/products.json`. Khi repo gốc thêm bản Windows mới, chép đè file này (nằm ngoài docroot) (và thêm ID tương ứng nếu cần) — API chỉ chấp nhận ID có trong `products.json` hoặc `legacy.json`.

## Bảo mật

- Chỉ `public/` được phục vụ; `app/` (mã, config) và `storage/` (cache) nằm ngoài docroot. Cấu hình nginx mẫu chỉ cho phép chạy `index/login/logout/api.php`.
- Đầu vào được kiểm tra chặt (`product_id` nằm trong danh mục, `sku_id` theo regex, `product` eval theo whitelist) → không SSRF: mọi URL gọi ra là hằng số/whitelist; link trả về phải là `https` + domain Microsoft.
- Frontend dựng DOM bằng `textContent` (không `innerHTML`) và có CSP chặt trong `index.html`.
- Giới hạn tần suất theo IP chỉ tính cho request thật sự phải gọi Microsoft.

## Chống cache file CSS/JS cũ

`index.php` và `login.php` gắn `?v=<thời điểm sửa file>` vào URL của CSS/JS (hàm `msdl_asset()`), nên mỗi lần bạn cập nhật file, trình duyệt tự tải bản mới. Nhờ vậy nginx có thể cache `/assets/` 30 ngày. Trang HTML luôn gửi `Cache-Control: no-store`.

## Kiểm thử

```bash
php tests/run.php                       # test logic (không cần mạng)
php -S 127.0.0.1:8080 -t public         # chạy thử nhanh không cần nginx
```

## Giới hạn đã biết

- Không có endpoint `/metrics`, telemetry, `/contribute` hay CLI như bản Go (ngoài phạm vi bản PHP).
- Cache dùng file nên phù hợp 1 server; nhiều server cần thư mục `storage/` dùng chung hoặc đổi sang Redis.
- Danh mục sản phẩm là tĩnh; hash SHA256 từng ngôn ngữ chưa được hiển thị.

Giấy phép: như repo gốc ([LICENSE](../../LICENSE)). Dự án không liên kết với Microsoft.
