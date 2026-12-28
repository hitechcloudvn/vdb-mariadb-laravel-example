<?php

namespace Database\Seeders;

use App\Models\Note;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $notes = [
            ['Mua cà phê sữa đá', 'Ghé quán đầu ngõ, mua hai ly mang về văn phòng.'],
            ['Đặt vé tàu Hà Nội – Đà Nẵng', 'Chọn giường nằm khoang bốn, khởi hành tối thứ Sáu.'],
            ['Học bài Lịch sử Việt Nam', 'Ôn chương nhà Trần và ba lần kháng chiến chống Nguyên Mông.'],
            ['Gọi điện cho bà Nguyễn Thị Hằng', 'Hỏi lịch khám mắt và đặt hoa quả biếu.'],
            ['Nấu phở bò cuối tuần', 'Mua xương ống, quế, hồi, thảo quả và bánh phở tươi.'],
        ];
        foreach ($notes as [$title, $body]) {
            Note::query()->create(['title' => $title, 'body' => $body]);
        }
    }
}
