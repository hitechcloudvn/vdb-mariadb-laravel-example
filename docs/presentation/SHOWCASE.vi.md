<p align="center"><img src="images/banner-vi.png" alt="Ứng dụng ghi chú Laravel trên vDB MariaDB"></p>

# Showcase: Ứng dụng ghi chú Laravel trên vDB MariaDB

[English](SHOWCASE.md) · **Tiếng Việt** · [Về README](../../README.vi.md)

Laravel 12 với TLS có kiểm tra, tách đọc/ghi, collation tiếng Việt và tìm toàn văn.

Tải về: [PowerPoint](vdb-mariadb-laravel-example-vi.pptx) · [PDF](vdb-mariadb-laravel-example-vi.pdf)

## Cấu hình mặc định dễ gây lỗi khi chạy thật

| Trước đây | Với dự án này |
| --- | --- |
| PDO kết nối mà không kiểm tra chứng chỉ | ATTR_SSL_VERIFY_SERVER_CERT cùng CA: kiểm cả chuỗi chứng chỉ và tên máy |
| Vừa lưu xong không thấy bản ghi vì replica bị trễ | sticky cho request vừa ghi đọc lại từ primary |
| Tìm không gõ dấu thanh thì không ra tiêu đề có dấu | Collation tiếng Việt và FULLTEXT bỏ qua dấu thanh |

## Ứng dụng minh hoạ điều gì

<img src="images/features-vi.png" alt="TLS có kiểm tra; Tách đọc/ghi; Collation tiếng Việt; Tìm kiếm toàn văn; Lệnh kiểm tra máy chủ; Test trên ba phiên bản">

## Hình ảnh thực tế

**Ghi chú từ seeder tiếng Việt, chạy trên máy**

<img src="../../docs/presentation/images/shot-home.png" alt="Ghi chú từ seeder tiếng Việt, chạy trên máy">

**Tìm "ha nôi" vẫn ra "Hà Nội"**

<img src="../../docs/presentation/images/shot-search.png" alt="Tìm &quot;ha nôi&quot; vẫn ra &quot;Hà Nội&quot;">

## Một request đi qua những đâu

<img src="images/flow-vi.png" alt="Request từ trình duyệt → Kiểm dữ liệu → Ghi → Đọc lại → Tìm kiếm">

## Các tệp nên đọc

| Thành phần | Nhiệm vụ |
| --- | --- |
| config/database.php | Kết nối mariadb: TLS, đọc/ghi, sticky, collation |
| app/Models/Note.php | Scope search() tìm toàn văn và xếp hạng |
| app/Console/Commands/DbCheck.php | Lệnh php artisan vdb:check |
| app/Http/Controllers | Các trang và GET /api/notes?q= |
| database/ | Migration có FULLTEXT, factory, seeder tiếng Việt |
| tests/ | Unit test và feature test trên máy chủ thật |

## Chạy trên máy

1. Cài gói, chép .env và tạo khoá ứng dụng
2. Bật MariaDB bằng script và đặt các biến DB_*
3. Migrate, chạy vdb:check rồi php artisan serve --no-reload

```bash
composer install
cp .env.example .env && php artisan key:generate
scripts/gen-certs.sh certs
export DB_PASSWORD=<local> DB_ROOT_PASSWORD=<local-root>
scripts/start-mariadb.sh 11.4

export DB_HOST=127.0.0.1 DB_READ_HOST=127.0.0.1
export DB_USERNAME=app DB_SSL_CA=$PWD/certs/ca.pem
php artisan migrate --seed
php artisan vdb:check --require-tls
php artisan serve --no-reload
```

## Cần kiểm tra gì trên máy chủ

- **Biến export và artisan serve.** Giá trị trong .env được ưu tiên nếu thiếu --no-reload. Hoặc ghi thẳng cấu hình vào .env
- **ơ khác o.** Gõ pho không ra phở. Muốn tìm hoàn toàn không dấu, dùng utf8mb4_uca1400_ai_ci
- **Âm tiết ngắn.** Từ hai chữ cái cần innodb_ft_min_token_size=2. Trên vDB hãy nhờ hỗ trợ đặt giúp

## Xem trước bài giới thiệu

[<img src="images/deck-vi.png" alt="Xem trước bài giới thiệu">](vdb-mariadb-laravel-example-vi.pdf)
