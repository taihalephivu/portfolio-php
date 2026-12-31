# hungtech — Personal Portfolio, Blog & Ebook Library

Trang web cá nhân, blog kỹ thuật và tủ sách điện tử trực tuyến tại **[hungtech.id.vn](https://hungtech.id.vn)** — được xây dựng theo hướng **tối giản, tải nhanh và siêu nhẹ**, tự vận hành 24/7 trên một máy chủ homelab nhỏ gọn tại nhà.

---

## Giới thiệu dự án

**hungtech** là không gian cá nhân kết hợp giữa trang giới thiệu năng lực, nơi viết bài chia sẻ kiến thức và thư viện sách cá nhân:

- **Portfolio & CV trực tuyến (`/`, `/projects`, `/cv`):** Trình bày các dự án nổi bật, thông tin cá nhân và hồ sơ kinh nghiệm song ngữ **Tiếng Việt / English**.
- **Blog kỹ thuật (`/blog`):** Nền tảng viết bài Markdown song ngữ, giao diện đọc chữ tập trung theo tông giấy ấm và hỗ trợ tìm kiếm nhanh toàn trang.
- **Tủ sách cá nhân (`/ebook`):** Thư viện lưu lại tóm tắt, trích dẫn tâm đắc, cảm nghĩ sau khi đọc sách và cho phép tải trực tiếp file ebook (`.epub`, `.pdf`, `.azw3`,...).
- **Trang quản trị (`/admin`):** Quản lý bài viết, dự án, tủ sách, trò chuyện trực tiếp với khách truy cập và theo dõi nhật ký hoạt động — tối ưu mượt mà trên cả máy tính lẫn điện thoại.

---

## Công nghệ & Kiến trúc

- **Backend:** PHP 8.2 thuần (không framework nặng) + **SQLite (WAL mode)** gọn nhẹ trong một file duy nhất.
- **Frontend:** HTML / CSS / JavaScript thuần, font `Inter` & `Newsreader`, chế độ **Sáng (giấy ấm) / Tối (than ấm)** đồng bộ xuyên suốt toàn bộ hệ thống.
- **Lưu trữ mở rộng (Telegram Cloud):** Tận dụng Telegram làm kho lưu trữ file sách và ảnh bìa không giới hạn dung lượng, kết hợp cơ chế chia mảnh vượt giới hạn timeout của Cloudflare và stream trực tiếp về người dùng.
- **Hạ tầng:** Đóng gói gọn qua **Docker Compose** (Nginx + PHP-FPM) và đưa ra internet an toàn qua **Cloudflare Tunnel** (không cần mở port modem, có sẵn HTTPS).

---

## Thông số vận hành thực tế trên Homelab

Hệ thống được tối ưu triệt để để chạy bền bỉ 24/7 trên phần cứng khiêm tốn và bộ nhớ flash **eMMC**:

| Chỉ số | Thực tế đo được |
| :--- | :--- |
| **Phần cứng máy chủ** | 4 nhân CPU · **1.8 GB RAM** · **14 GB eMMC** |
| **RAM toàn hệ thống** | ~**445 MB / 1.8 GB** (còn trống > 1.3 GB, **Swap 0 MB**) |
| **RAM cụm Web Stack** | ~**45 MB** (`Nginx` ~5 MB · `PHP-FPM` ~21 MB · `Cloudflare Tunnel` ~19 MB) |
| **Tải CPU & Nhiệt độ** | Load trung bình **0.11 – 0.23** · Nhiệt độ ổn định ~**57°C** |
| **Dung lượng lưu trữ** | Toàn hệ điều hành + web chỉ chiếm **3.3 GB / 14 GB (24%)** · DB SQLite **~80 KB** |
| **Bảo vệ ổ đĩa eMMC** | Log hệ thống giới hạn **20 MB trên RAM**, thư mục tạm chạy trên RAM (`tmpfs`), tự động sao lưu dữ liệu hằng ngày lúc `03:15` |

---

## Điểm nhấn thiết kế

- **Nhẹ và phản hồi tức thì:** Không dùng database server riêng (MySQL/Postgres) hay bundler JS cồng kềnh; trang được render sẵn từ máy chủ giúp điểm SEO và tốc độ mở trang cao.
- **Thân thiện mắt đọc:** Hỗ trợ chuyển đổi Sáng/Tối đồng bộ giữa trang chính, tủ sách và trang quản trị; giữ nguyên tiến độ tải sách chạy ngầm khi thao tác trong admin.
- **An toàn dữ liệu:** Toàn bộ dữ liệu bài viết, dự án, tủ sách và chỉ mục file được nén và sao lưu định kỳ mỗi ngày lên kênh lưu trữ riêng.

---

## Triển khai & Di chuyển máy chủ

Xem hướng dẫn cấu hình chi tiết (Docker Compose, Nginx, PHP-FPM, cron bảo trì và checklist xác minh) tại **[DEPLOY.md](DEPLOY.md)**.
