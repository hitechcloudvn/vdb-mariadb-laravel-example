<p align="center"><img src="docs/presentation/images/banner-vi.png" alt="Ứng dụng ghi chú Laravel trên vDB MariaDB: Laravel 12 với TLS có kiểm tra, tách đọc/ghi, collation tiếng Việt và tìm toàn văn"></p>

# Ứng dụng ghi chú Laravel trên vDB MariaDB

[English](README.md) · **Tiếng Việt**

Ứng dụng ghi chú và việc cần làm nhỏ, giao diện tiếng Việt, dành cho lập trình viên Laravel chuyển sang HiTechCloud vDB MariaDB. Phần đáng xem là cấu hình database: `config/database.php` có TLS kiểm tra chứng chỉ, tách máy đọc và máy ghi, collation tiếng Việt. Lệnh `vdb:check` cho biết máy chủ đã cấu hình đúng chưa. Cần PHP 8.4, Composer và Docker.

> Dự án độc lập của HiTechCloud. Không phải sản phẩm chính thức của, và không được MariaDB Foundation hay MariaDB plc bảo trợ. MariaDB là nhãn hiệu của MariaDB plc / MariaDB Foundation.

**Showcase**: [tính năng, luồng xử lý, thành phần](docs/presentation/SHOWCASE.vi.md) · **Bài giới thiệu**: [PowerPoint](docs/presentation/vdb-mariadb-laravel-example-vi.pptx), [PDF](docs/presentation/vdb-mariadb-laravel-example-vi.pdf)

<p align="center"><img src="docs/presentation/images/features-vi.png" alt="Ứng dụng minh hoạ điều gì: TLS có kiểm tra; Tách đọc/ghi; Collation tiếng Việt; Tìm kiếm toàn văn; Lệnh kiểm tra máy chủ; Test trên ba phiên bản"></p>

<p align="center">
<img src="docs/presentation/images/shot-home.png" width="49%" alt="Ghi chú từ seeder tiếng Việt, chạy trên máy">
<img src="docs/presentation/images/shot-search.png" width="49%" alt="Tìm &quot;ha nôi&quot; vẫn ra &quot;Hà Nội&quot;">
</p>

## Cách hoạt động

<p align="center"><img src="docs/presentation/images/flow-vi.png" alt="Request từ trình duyệt → Kiểm dữ liệu → Ghi → Đọc lại → Tìm kiếm"></p>

## Chi tiết phần database

* **TLS có kiểm tra**: `DB_SSL_CA` + `Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT` (chuỗi chứng chỉ và tên máy chủ).
* **Tách đọc/ghi**: ghi vào `DB_HOST`, đọc từ `DB_READ_HOST` (một hoặc nhiều read replica), bật
  `sticky` để request vừa ghi sẽ đọc lại từ primary.
* **Collation tiếng Việt**: bảng dùng `utf8mb4_uca1400_vietnamese_ai_ci` (MariaDB 10.10+).
* **Tìm kiếm toàn văn**: InnoDB `FULLTEXT (title, body)` qua `whereFullText`, xếp hạng bằng `MATCH … AGAINST`.
* **Migration**, factory, seeder tiếng Việt và lệnh kiểm tra `php artisan vdb:check`.

## Chạy nhanh (MariaDB cục bộ trong Docker)

Cần PHP 8.4 có `pdo_mysql`, Composer, Docker và OpenSSL.

```bash
composer install
cp .env.example .env && php artisan key:generate
scripts/gen-certs.sh certs                       # CA dùng một lần, hiệu lực 2 ngày
export DB_PASSWORD=<local-password> DB_ROOT_PASSWORD=<local-root-password>
scripts/start-mariadb.sh 11.4                    # hoặc 10.11 / 11.8
export DB_HOST=127.0.0.1 DB_READ_HOST=127.0.0.1 DB_USERNAME=app DB_SSL_CA=$PWD/certs/ca.pem
php artisan migrate --seed
php artisan vdb:check --require-tls
php artisan serve --no-reload                    # http://localhost:8000
vendor/bin/phpunit
```

`--no-reload` để `artisan serve` dùng các biến đã export. Thiếu tuỳ chọn này thì giá trị trong `.env` được dùng; bạn cũng có thể ghi cấu hình thẳng vào đó.

## Kết nối tới vDB MariaDB

Lấy host, cổng, người dùng và chứng chỉ CA trong [cổng khách hàng](https://my.hitechcloud.vn) rồi điền
vào `.env`:

```dotenv
DB_CONNECTION=mariadb
DB_HOST=<your-vdb-host>
DB_PORT=3306
DB_DATABASE=notes
DB_USERNAME=<user>
DB_PASSWORD=<password>
DB_SSL_CA=/path/to/vdb-ca.pem
DB_READ_HOST=<your-vdb-replica-host>    # tuỳ chọn; nhiều replica thì ngăn cách bằng dấu phẩy
```

`php artisan vdb:check --require-tls` in phiên bản máy chủ, giao thức TLS, collation có sẵn không,
collation của bảng `notes` và `innodb_ft_min_token_size`.

## Văn bản tiếng Việt: collation làm gì

`utf8mb4_uca1400_vietnamese_ai_ci` sắp xếp theo bảng chữ cái tiếng Việt (`a ă â b c d đ e ê …`) và, vì
là `_ai_ci`, bỏ qua **dấu thanh** và hoa thường. Nó vẫn coi `ă â đ ê ô ơ ư` là **chữ cái riêng**:

| Từ khoá | Tìm ra `Đặt vé tàu Hà Nội` / `Nấu phở bò`? | Lý do |
|---|---|---|
| `ha nôi` | có | bỏ qua dấu thanh (`Hà` = `ha`, `Nội` = `nôi`) |
| `NGUYÊN THI HĂNG` | ra `Nguyễn Thị Hằng` | bỏ qua dấu thanh và hoa thường |
| `pho` | **không** | `ơ` ≠ `o` |
| `phở` | có | |

Nếu người dùng cần gõ hoàn toàn không dấu, dùng `utf8mb4_uca1400_ai_ci` cho cột đó (bỏ mọi dấu, nhưng
xếp `Đ` chung với `D`). Các test trong [`tests/Feature/NotesTest.php`](tests/Feature/NotesTest.php)
khẳng định đúng các quy tắc này.

## Tìm kiếm toàn văn và âm tiết tiếng Việt ngắn

InnoDB bỏ qua từ ngắn hơn `innodb_ft_min_token_size` (mặc định **3**), trong khi nhiều âm tiết tiếng
Việt chỉ có hai chữ (`cà`, `bò`, `Hà`). Máy chủ cục bộ/CI chạy với `--innodb-ft-min-token-size=2`.
Trên vDB MariaDB đây là tham số máy chủ: liên hệ bộ phận hỗ trợ để đặt, sau đó dựng lại chỉ mục (`OPTIMIZE TABLE notes` với `innodb_optimize_fulltext_only=ON`, hoặc xoá và
tạo lại chỉ mục FULLTEXT).

Chỉ mục FULLTEXT chỉ thấy các dòng **đã commit**, vì vậy test dùng `DatabaseTruncation` thay cho
`RefreshDatabase`.

## Cấu trúc

| Đường dẫn | Nội dung |
|---|---|
| `config/database.php` | kết nối `mariadb`: tuỳ chọn TLS, `read`/`write`, `sticky`, collation |
| `database/migrations/` | bảng `notes` với chỉ mục FULLTEXT |
| `app/Models/Note.php` | scope `search()` (`whereFullText` + sắp theo độ liên quan) |
| `app/Http/Controllers/NoteController.php` | trang HTML và `GET /api/notes?q=` |
| `app/Console/Commands/DbCheck.php` | `php artisan vdb:check` |
| `tests/` | unit test + feature test trên MariaDB thật |

## Liên quan

* [vdb-mariadb-snippets](https://github.com/hitechcloudvn/vdb-mariadb-snippets): mã kết nối bằng tám ngôn ngữ
* [vdb-mariadb-workshop](https://github.com/hitechcloudvn/vdb-mariadb-workshop): bài thực hành
* Công cụ AI chính thức của MariaDB (MCP và plugin cho agent): [mariadb/ai-plugins](https://github.com/mariadb/ai-plugins)

## CI

[![CI](https://github.com/hitechcloudvn/vdb-mariadb-laravel-example/actions/workflows/ci.yml/badge.svg)](https://github.com/hitechcloudvn/vdb-mariadb-laravel-example/actions/workflows/ci.yml)

Feature test chạy trong CI trên **MariaDB 10.11, 11.4 và 11.8 chỉ nhận TLS** (các bản LTS vDB MariaDB
cung cấp).

## Giấy phép

[Apache-2.0](LICENSE) © 2026 HiTechCloud. Laravel dùng giấy phép MIT của Taylor Otwell; được Composer
cài đặt, không chép vào kho này.

## Tài liệu dự án

[Giấy phép](LICENSE) · [Chính sách bảo mật](SECURITY.md) · [Đóng góp](CONTRIBUTING.md) · [Quy tắc ứng xử](CODE_OF_CONDUCT.md) · [Hỗ trợ](SUPPORT.md) · [Nhật ký thay đổi](CHANGELOG.md)
