# hungtech — Portfolio, Blog & Tủ sách cá nhân

Website cá nhân tại **[hungtech.id.vn](https://hungtech.id.vn)** gồm Portfolio, Blog Markdown song ngữ (VI/EN), CV trực tuyến, Tủ sách điện tử (`/ebook`), và trang quản trị (`/admin`), được tối ưu để chạy ổn định 24/7 trên homelab cấu hình nhỏ.

---

## Mục đích sử dụng

- **Trang chủ & Dự án (`/`, `/projects`, `/cv`):** Giới thiệu thông tin cá nhân, các dự án nổi bật và CV trực tuyến.
- **Blog kỹ thuật (`/blog`):** Chia sẻ ghi chép, bài viết Markdown song ngữ VI/EN, hỗ trợ tìm kiếm nhanh.
- **Tủ sách cá nhân (`/ebook`):** Lưu trữ tóm tắt, trích dẫn, cảm nghĩ sau khi đọc sách và đính kèm file ebook để tải về.
- **Quản trị (`/admin`):** Quản lý bài viết, dự án, tủ sách, cấu hình Telegram Cloud, trò chuyện với khách truy cập và xem nhật ký thao tác.

---

## Công nghệ sử dụng

| Thành phần | Công nghệ |
| :--- | :--- |
| **Backend** | PHP 8.2 thuần (MVC gọn nhẹ, không framework) |
| **Cơ sở dữ liệu** | SQLite (`WAL mode`) — lưu dữ liệu và chỉ mục tệp trong một file duy nhất |
| **Frontend** | HTML/CSS/JS thuần, font `Inter` & `Newsreader`, ToastUI Editor (Markdown) |
| **Web Server** | Nginx + PHP-FPM (Docker Compose) |
| **Mạng & HTTPS** | Cloudflare Tunnel (`--protocol http2`, không cần mở port modem) |

---

## Các giải pháp kỹ thuật nổi bật

### 1. Lưu trữ file sách & ảnh trên Telegram Cloud
- Dùng Telegram Group (phân chia theo Topic: ảnh bìa, file sách, sao lưu) làm nơi lưu trữ file miễn phí.
- **Chia nhỏ chunk `2 MB`** khi tải lên để phù hợp giới hạn `100s` mỗi request của Cloudflare Free, hỗ trợ nối lại phiên tải dở (`resume_token`).
- **Stream trực tiếp khi tải sách:** Server đọc từng mảnh từ Telegram và truyền thẳng về trình duyệt, không ghi file tạm xuống ổ cứng.
- **Cache ảnh bìa thông minh:** Ảnh bìa (`/media/cover/{id}`, `/ebook/media/cover/{id}`) được cache cục bộ có giới hạn (`120 MB` LRU) kèm header `Cache-Control: immutable` 30 ngày, đồng bộ dùng chung cho sách, bìa/nội dung blog và dự án.

### 2. Bảo vệ bộ nhớ eMMC khi chạy homelab 24/7
- Gắn `tmpfs` (RAM) cho `/tmp` của cả `web-php` và `web-nginx` để mọi thao tác upload/nén tạm diễn ra trên RAM.
- Chuyển `journald` sang lưu trên RAM (`Storage=volatile`, giới hạn `20M`), tắt `rsyslog` và tắt `access_log` của Nginx.
- Tự động sao lưu SQLite (`VACUUM INTO` + nén `gzip`) lên Telegram mỗi ngày một lần lúc `03:15` qua cron (`cli/maintenance.php`) thay vì sao lưu liên tục.

### 3. Giao diện tối giản & Trải nghiệm sử dụng
- Phong cách tối giản màu giấy ấm (`#F5F1E8`) ở chế độ sáng và than ấm (`#191919`) ở chế độ tối, đồng bộ `localStorage` giữa trang chính, `/ebook` và `/admin`.
- Khu vực `/admin` dùng điều hướng **PJAX** (`admin-core.js`) giúp hàng đợi tải sách lên Telegram tiếp tục chạy ngầm khi chuyển qua lại giữa các trang quản lý.

### 4. Bảo mật & SEO
- **Bảo mật:** `password_verify`, `session_regenerate_id`, CSRF token, cookie `HttpOnly` / `SameSite=Lax` / `Secure` (trên HTTPS), giới hạn số lần đăng nhập sai & chống spam chat theo IP trên RAM `/tmp`, Nginx chặn truy cập trực tiếp `/data/` và `/cli/`.
- **SEO:** Render Markdown phía máy chủ (SSR qua `Markdown.php`), canonical URL, Open Graph, JSON-LD, `sitemap.xml` & `robots.txt` động, và gắn `noindex, nofollow` cho `/admin` & `/api`.

---

## Cấu trúc thư mục chính

```text
portfolio-php/
├── app/
│   ├── controllers/   # PortfolioController, BlogController, EbookController, AdminController, ApiController
│   ├── core/          # DataStore (SQLite), TelegramStorage, Markdown (SSR), Auth, BaseController
│   └── views/         # Giao diện trang chính, /ebook, /admin và layout
├── cli/
│   └── maintenance.php# Dọn phiên upload cũ & sao lưu SQLite hằng ngày
├── data/              # database.sqlite và cover-cache (không commit lên Git)
├── lang/              # Bộ ngôn ngữ VI / EN
├── public/            # CSS, JS, favicon, avatar
├── index.php          # Front controller & router
└── .htaccess          # Rewrite URL cho Apache (nếu chạy ngoài Nginx)
```
