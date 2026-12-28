> [English](README.md) | **Tiếng Việt**

# vdb-mariadb-laravel-example

[![CI](https://github.com/hitechcloudvn/vdb-mariadb-laravel-example/actions/workflows/ci.yml/badge.svg)](https://github.com/hitechcloudvn/vdb-mariadb-laravel-example/actions/workflows/ci.yml)

Ứng dụng ghi chú / việc cần làm nhỏ bằng Laravel 12, giao diện tiếng Việt, chạy trên
[vDB MariaDB](https://hitechcloud.vn/vdb-mariadb/), minh hoạ các cấu hình cơ sở dữ liệu quan trọng khi
chạy thật:

* **TLS có kiểm tra**: `DB_SSL_CA` + `Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT` (chuỗi chứng chỉ và tên máy chủ).
* **Tách đọc/ghi**: ghi vào `DB_HOST`, đọc từ `DB_READ_HOST` (một hoặc nhiều read replica), bật
  `sticky` để request vừa ghi sẽ đọc lại từ primary.
* **Collation tiếng Việt**: bảng dùng `utf8mb4_uca1400_vietnamese_ai_ci` (MariaDB 10.10+).
* **Tìm kiếm toàn văn**: InnoDB `FULLTEXT (title, body)` qua `whereFullText`, xếp hạng bằng `MATCH … AGAINST`.
* **Migration**, factory, seeder tiếng Việt và lệnh kiểm tra `php artisan vdb:check`.

> Dự án độc lập của HiTechCloud. Không phải sản phẩm chính thức của, và không được MariaDB Foundation
> hay MariaDB plc bảo trợ. MariaDB là nhãn hiệu của MariaDB plc / MariaDB Foundation.

Feature test chạy trong CI trên **MariaDB 10.11, 11.4 và 11.8 chỉ nhận TLS** (các bản LTS vDB MariaDB
cung cấp).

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
php artisan serve                                # http://localhost:8000
vendor/bin/phpunit
```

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

## Giấy phép

[Apache-2.0](LICENSE) © 2026 HiTechCloud. Laravel dùng giấy phép MIT của Taylor Otwell; được Composer
cài đặt, không chép vào kho này.
