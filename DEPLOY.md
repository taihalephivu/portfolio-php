# Hướng dẫn Triển khai & Di chuyển Hệ thống (Deployment Runbook)

Tài liệu này mô tả đầy đủ kiến trúc, phiên bản phần mềm, cấu hình chuẩn và từng bước triển khai **hungtech** (`portfolio-php`) để người vận hành hoặc **AI Agent** có thể dựng lại toàn bộ website trên bất kỳ máy chủ Linux / VPS / Homelab nào và truy cập được ngay.

> **Lưu ý bảo mật:** Không lưu hoặc commit mật khẩu, Telegram Bot Token hay Cloudflare Tunnel Token vào kho mã nguồn. Các giá trị nhạy cảm nằm trong `data/database.sqlite` (được `.gitignore`) hoặc biến môi trường `.env` trên máy chủ.

---

## 1. Tổng quan Kiến trúc & Phiên bản đã kiểm chứng

| Thành phần | Phiên bản / Cấu hình chuẩn | Ghi chú |
| :--- | :--- | :--- |
| **Ngôn ngữ Backend** | **PHP 8.2** (`8.2-fpm-alpine`, NTS + CLI) | PHP thuần, **không** Composer, **không** framework |
| **Web Server** | **Nginx** (`nginx:alpine`, `1.24+` / đã kiểm chứng `1.31.11`) | Reverse proxy FastCGI tới `php:9000` |
| **Cơ sở dữ liệu** | **SQLite 3** (`WAL` mode, 1 file `data/database.sqlite`) | **Không** cần MySQL / PostgreSQL / Redis; tự tạo bảng khi chạy lần đầu |
| **Lưu trữ file lớn** | **Telegram Bot API** (Group có Forum Topics) | Lưu sách, ảnh bìa, ảnh bài viết và bản backup SQLite |
| **Hàng đợi gửi nền** | `TelegramQueue` + `cli/telegram-worker.php` | Chạy tối đa 2 tiến trình PHP CLI nền, đệm trên RAM `/tmp` |
| **Múi giờ** | `Asia/Ho_Chi_Minh` (UTC+7) | Đặt sẵn trong `index.php`, `cli/maintenance.php`, `cli/telegram-worker.php` |
| **Đưa ra Internet** | Cloudflare Tunnel (`cloudflared`) hoặc IP tĩnh + HTTPS | Tên miền hiện tại: `hungtech.id.vn` |

### Yêu cầu tối thiểu của máy chủ mới
- **Hệ điều hành:** Linux (Ubuntu / Debian / Armbian / Alpine) có **Docker + Docker Compose v2** (hoặc cài trực tiếp Nginx + PHP 8.2 FPM).
- **Tài nguyên:** Tối thiểu **1 vCPU · 512 MB RAM · 1 GB ổ đĩa** (khuyến nghị **1–2 GB RAM** để dành `96 MB` cho `tmpfs /tmp`).
- **PHP Extensions bắt buộc:** `pdo_sqlite`, `sqlite3`, `curl`, `mbstring`, `fileinfo`, `json`, `openssl`, `posix`, `zlib` (khuyến nghị bật `opcache`).
- **Hàm PHP bắt buộc phải bật:** `exec`, `flock` (cần cho cơ chế 2 worker gửi Telegram chạy nền).
- **Khả năng tương thích hosting:**
  - **VPS Linux / Homelab / Container PaaS có Persistent Volume:** tương thích 100%.
  - **Shared Hosting giá rẻ (cPanel khóa `exec()`):** không chạy được worker gửi nền; không khuyến nghị.
  - **Serverless (Vercel, Cloudflare Pages):** không hỗ trợ PHP + SQLite persistent.

---

## 2. Cấu trúc Mã nguồn & Dữ liệu cần mang theo khi Di chuyển

```text
/var/www/portfolio/
├── index.php                  # Front controller & router
├── app/
│   ├── controllers/           # PortfolioController, BlogController, EbookController, AdminController, ApiController
│   ├── core/                  # DataStore (SQLite), Auth, TelegramStorage, TelegramQueue, BaseController
│   └── views/                 # Giao diện công khai, /ebook và /admin
├── cli/
│   ├── maintenance.php        # Cron hằng ngày: dọn phiên rác (>18h) & backup SQLite lên Telegram
│   └── telegram-worker.php    # Worker CLI nền (slot 0, 1) gửi từng mảnh 2 MiB lên Telegram
├── lang/                      # Bản dịch vi.php / en.php
├── public/                    # CSS, JS, avatar.jpg, cv/cv-hung.pdf
└── data/                      # [PERSISTENT - KHÔNG COMMIT GIT]
    ├── database.sqlite        # Toàn bộ dữ liệu web + cấu hình Telegram + chỉ mục file_id
    └── cover-cache/           # Cache ảnh bìa LRU tối đa 120 MB (tự tải lại từ Telegram nếu trống)
```

### Cần sao lưu những gì trước khi chuyển máy chủ?
1. **Bắt buộc:** `data/database.sqlite` (hoặc lấy bản `.sqlite.gz` mới nhất từ topic `#Backup` trên Telegram).
2. **Tùy chọn:** `public/avatar.jpg` và `public/cv/cv-hung.pdf` nếu chưa commit vào Git.
3. **Không cần di chuyển sách & ảnh:** toàn bộ file sách/ảnh đã nằm trên **Telegram Cloud** gắn với Bot Token & Group ID lưu trong `database.sqlite`. Chỉ cần giữ nguyên Bot Token đó trên server mới là tải lại được 100% file cũ.

---

## 3. Triển khai nhanh bằng Docker Compose (Khuyến nghị)

Các bước dưới đây giả định triển khai mã nguồn tại `/var/www/portfolio` và file cấu hình Docker tại `/srv/web` (có thể đổi đường dẫn nhưng cần khớp trong `volumes`).

### Bước 1: Tải mã nguồn
```bash
sudo mkdir -p /var/www /srv/web/nginx /srv/web/php
sudo git clone https://github.com/taihalephivu/portfolio-php.git /var/www/portfolio
```

### Bước 2: Khôi phục dữ liệu & Phân quyền
Chọn **1 trong 3 cách**:
- **Cách 1 — Chép trực tiếp từ máy chủ cũ:** copy `database.sqlite` vào `/var/www/portfolio/data/database.sqlite`.
- **Cách 2 — Khôi phục từ bản backup Telegram (`#Backup`):**
  ```bash
  mkdir -p /var/www/portfolio/data
  gunzip -c hungtech-sqlite-YYYYMMDD-HHMMSS.sqlite.gz > /var/www/portfolio/data/database.sqlite
  ```
- **Cách 3 — Khởi tạo mới hoàn toàn:** bỏ qua bước chép file; ứng dụng sẽ tự tạo `data/database.sqlite` ở lần truy cập đầu tiên.

Sau đó **bắt buộc phân quyền ghi cho `uid 33:gid 33` (`www-data`)**:
```bash
sudo mkdir -p /var/www/portfolio/data/cover-cache
sudo chown -R 33:33 /var/www/portfolio/data
sudo chmod -R 775 /var/www/portfolio/data
```

### Bước 3: Tạo file cấu hình PHP (`/srv/web/php/uploads.ini` và `/srv/web/php/zzz-fpm-tuning.conf`)

`/srv/web/php/uploads.ini`:
```ini
upload_max_filesize = 25M
post_max_size = 25M
memory_limit = 128M
max_execution_time = 120
expose_php = Off
```

`/srv/web/php/zzz-fpm-tuning.conf`:
```ini
[www]
pm = dynamic
pm.max_children = 12
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 4
pm.max_requests = 500
access.log = /dev/null
```

### Bước 4: Tạo file cấu hình Nginx (`/srv/web/nginx/default.conf`)

```nginx
server {
    listen 80 default_server;
    listen [::]:80 default_server;

    server_name hungtech.id.vn;
    root /var/www/portfolio;
    index index.php index.html index.htm;

    server_tokens off;
    access_log off;
    error_log /var/log/nginx/error.log warn;

    client_max_body_size 25m;
    client_body_temp_path /tmp/nginx_client_temp;

    gzip on;
    gzip_vary on;
    gzip_proxied any;
    gzip_comp_level 5;
    gzip_min_length 256;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml text/javascript image/svg+xml font/woff2;

    location ^~ /public/ {
        expires 30d;
        add_header Cache-Control "public, max-age=2592000, immutable";
        try_files $uri =404;
    }

    location ^~ /data/ {
        rewrite ^ /index.php last;
    }

    location ^~ /cli/ {
        deny all;
    }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_read_timeout 180s;
        fastcgi_send_timeout 180s;
        fastcgi_pass php:9000;
    }

    location ~ /\.(ht|git) {
        deny all;
    }
}
```

### Bước 5: Tạo `/srv/web/docker-compose.yml`

```yaml
services:
  php:
    image: public.ecr.aws/docker/library/php:8.2-fpm-alpine
    container_name: web-php
    user: "33:33"
    restart: unless-stopped
    dns:
      - 1.1.1.1
      - 8.8.8.8
    tmpfs:
      - /tmp:size=96m,mode=1777
    volumes:
      - /var/www/portfolio:/var/www/portfolio
      - ./php/uploads.ini:/usr/local/etc/php/conf.d/zz-uploads.ini:ro
      - ./php/zzz-fpm-tuning.conf:/usr/local/etc/php-fpm.d/zzz-fpm-tuning.conf:ro
    networks:
      - web-net

  nginx:
    image: nginx:alpine
    container_name: web-nginx
    restart: unless-stopped
    ports:
      - "80:80"
    tmpfs:
      - /tmp:size=32m,mode=1777
    volumes:
      - /var/www/portfolio:/var/www/portfolio:ro
      - ./nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
    depends_on:
      - php
    networks:
      - web-net

networks:
  web-net:
    name: web-net
```

> Nếu máy chủ dùng ổ flash (eMMC / thẻ nhớ), thêm `logging: { driver: journald }` cho từng service và cấu hình `systemd-journald` với `Storage=volatile`, `RuntimeMaxUse=20M`.

### Bước 6: Khởi chạy dịch vụ
```bash
cd /srv/web
docker compose up -d
```

---

## 4. Đưa Website ra Internet & Bật HTTPS

Chọn **1 trong 2 cách**:

### Cách A — Cloudflare Tunnel (không cần mở port, dùng cho Homelab hoặc VPS sau NAT)
1. Vào Cloudflare Zero Trust → **Networks → Tunnels** → lấy token tunnel cũ hoặc tạo tunnel mới.
2. Thêm service sau vào `/srv/web/docker-compose.yml` (đặt `TUNNEL_TOKEN=...` trong `/srv/web/.env`, `chmod 600 /srv/web/.env`):
   ```yaml
   cloudflared:
     image: cloudflare/cloudflared:latest
     container_name: cloudflare-tunnel
     restart: unless-stopped
     command: tunnel --no-autoupdate run
     environment:
       - TUNNEL_TOKEN=${TUNNEL_TOKEN}
     networks:
       - web-net
   ```
3. Trong Cloudflare Tunnel **Public Hostname**, trỏ `hungtech.id.vn` tới Service `http://web-nginx:80`.

### Cách B — VPS có IP tĩnh (HTTPS trực tiếp)
- Trỏ bản ghi DNS `A` của `hungtech.id.vn` về IP VPS.
- Dùng **Caddy** hoặc **Certbot + Nginx** làm lớp TLS trên port `443` và chuyển tiếp về `http://127.0.0.1:80` (nhớ truyền header `X-Forwarded-Proto: https` để cookie phiên đăng nhập tự bật cờ `Secure`).

---

## 5. Cài đặt Cron Bảo trì & Sao lưu Hằng ngày

Tạo file `/etc/cron.d/ebook-maintenance`:
```cron
15 3 * * * root docker exec web-php php /var/www/portfolio/cli/maintenance.php >/dev/null 2>&1
```

Script `cli/maintenance.php` thực hiện mỗi ngày lúc `03:15` (UTC+7):
1. Dọn các phiên tải sách dở dang quá 18 giờ (`TelegramStorage::cleanupOrphanUploads(64800)`).
2. Chụp nguyên tử SQLite bằng `VACUUM INTO`, nén gzip và gửi lên topic `#Backup` trên Telegram (nếu đã bật `auto_backup`).

---

## 6. Cơ chế Upload Sách nền & Thông số cần giữ nguyên

Khi triển khai hoặc tinh chỉnh hệ thống, cần đảm bảo các thông số sau đồng bộ với mã nguồn:
- **Kích thước mảnh:** `2 MiB` (`TelegramStorage::CHUNK_SIZE = 2097152`) — giữ thời gian gửi từng request thấp hơn timeout 100s của Cloudflare.
- **Hàng đợi RAM (`TelegramQueue`):** lưu mảnh tạm tại `/tmp/tg-books-*`; tạm dừng nhận thêm khi đạt **48 MiB**, nhận tiếp khi giảm xuống **24 MiB** → `tmpfs /tmp` của `web-php` phải tối thiểu **96 MiB**.
- **Worker chạy nền:** tối đa **2 tiến trình** (`cli/telegram-worker.php 0` và `1`); tự giảm xuống 1 luồng khi Telegram trả `429 FloodWait`.

---

## 7. Checklist Xác minh ngay sau khi Triển khai

Chạy lần lượt các lệnh sau trên máy chủ mới để xác nhận hệ thống hoạt động hoàn hảo:

```bash
# 1. Container đang chạy ổn định
docker ps --format "table {{.Names}}\t{{.Status}}"

# 2. SQLite hợp lệ và PHP có quyền ghi vào data/ & /tmp
docker exec web-php php -r '
  $pdo = new PDO("sqlite:/var/www/portfolio/data/database.sqlite");
  echo "SQLite: " . $pdo->query("PRAGMA quick_check")->fetchColumn() . "\n";
  echo "Data writable: " . (int)is_writable("/var/www/portfolio/data") . "\n";
  echo "Tmp writable: " . (int)is_writable("/tmp") . "\n";
  echo "CLI PHP executable: " . (int)is_executable(PHP_BINDIR . "/php") . "\n";
'

# 3. Kiểm tra HTTP các tuyến chính (từ local port 80 hoặc domain thật)
for p in / /projects /blog /ebook /cv /admin/login; do
  printf "%-15s -> " "$p"
  curl -s -o /dev/null -w "%{http_code}\n" "http://127.0.0.1$p"
done

# 4. Đảm bảo /cli/ và /.git bị chặn (phải trả 403)
curl -s -o /dev/null -w "/cli/ -> %{http_code}\n" "http://127.0.0.1/cli/maintenance.php"
curl -s -o /dev/null -w "/.git -> %{http_code}\n" "http://127.0.0.1/.git/HEAD"

# 5. Chạy thử bảo trì & kiểm tra dung lượng /tmp
docker exec web-php php /var/www/portfolio/cli/maintenance.php
docker exec web-php df -h /tmp
```

Sau khi truy cập được bằng tên miền HTTPS:
- Đăng nhập `/admin` → vào **Telegram Cloud** → bấm kiểm tra kết nối.
- Mở `/ebook` → thử tải xuống 1 cuốn sách cũ để xác nhận stream từ Telegram hoạt động bình thường.

---

## 8. Xử lý Sự cố thường gặp

| Triệu chứng | Nguyên nhân & Cách xử lý |
| :--- | :--- |
| Lỗi `attempt to write a readonly database` | Sai chủ sở hữu thư mục `data/`. Chạy `sudo chown -R 33:33 /var/www/portfolio/data && sudo chmod -R 775 /var/www/portfolio/data`. |
| Lỗi `HTTP 413` khi tải ảnh hoặc sách | Kiểm tra `client_max_body_size 25m` trong Nginx và `upload_max_filesize = 25M`, `post_max_size = 25M` trong PHP. |
| Không khởi động được worker gửi sách | Kiểm tra `exec()` không nằm trong `disable_functions`, `PHP_BINDIR . '/php'` thực thi được và `/tmp` còn dung lượng trống. |
| Không kết nối được `api.telegram.org` | Đảm bảo container `web-php` có `dns: [1.1.1.1, 8.8.8.8]` và tường lửa VPS cho phép outbound HTTPS `443` (IPv4). |
| Ảnh bìa không hiện sau khi chuyển server | Bình thường ở lần mở đầu tiên nếu không copy `data/cover-cache/`; hệ thống tự tải lại từ Telegram và lưu cache. Kiểm tra quyền ghi `data/cover-cache/`. |
| Cập nhật mã nguồn mới từ Git | `cd /var/www/portfolio && git pull --ff-only origin main` (không cần khởi động lại container). |
