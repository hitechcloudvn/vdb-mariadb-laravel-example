<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sổ ghi chú — vDB MariaDB + Laravel</title>
    <style>
        body { font: 16px/1.5 system-ui, sans-serif; max-width: 46rem; margin: 2rem auto; padding: 0 1rem; color: #1f2937; }
        form.inline { display: inline; }
        input, textarea, button { font: inherit; }
        input[type=text], textarea { width: 100%; box-sizing: border-box; padding: .4rem; margin-bottom: .5rem; }
        ul { list-style: none; padding: 0; }
        li { border-bottom: 1px solid #e5e7eb; padding: .6rem 0; }
        .done h3 { text-decoration: line-through; color: #6b7280; }
        h3 { margin: 0 0 .2rem; font-size: 1.05rem; }
        .status { background: #ecfdf5; padding: .5rem; }
        .muted { color: #6b7280; font-size: .9rem; }
    </style>
</head>
<body>
<h1>Sổ ghi chú</h1>
<p class="muted">Laravel + vDB MariaDB · FULLTEXT · utf8mb4_uca1400_vietnamese_ai_ci</p>

@if (session('status'))
    <p class="status" role="status">{{ session('status') }}</p>
@endif

<form method="get" action="{{ route('notes.index') }}" role="search">
    <label for="q">Tìm kiếm (không cần gõ dấu thanh; vẫn gõ ă â đ ê ô ơ ư)</label>
    <input id="q" type="text" name="q" value="{{ $q }}" placeholder="vd: ha nôi, phở bo">
    <button type="submit">Tìm</button>
</form>

<h2>Thêm ghi chú</h2>
<form method="post" action="{{ route('notes.store') }}">
    @csrf
    <label for="title">Tiêu đề</label>
    <input id="title" type="text" name="title" value="{{ old('title') }}" required maxlength="200">
    @error('title') <p role="alert">{{ $message }}</p> @enderror
    <label for="body">Nội dung</label>
    <textarea id="body" name="body" rows="3">{{ old('body') }}</textarea>
    <button type="submit">Lưu</button>
</form>

<h2>{{ $q === '' ? 'Tất cả ghi chú' : 'Kết quả cho “'.$q.'”' }}</h2>
<ul>
    @forelse ($notes as $note)
        <li class="{{ $note->done ? 'done' : '' }}">
            <h3>{{ $note->title }}</h3>
            @if ($note->body)<div>{{ $note->body }}</div>@endif
            <form class="inline" method="post" action="{{ route('notes.toggle', $note) }}">
                @csrf @method('PATCH')
                <button type="submit">{{ $note->done ? 'Bỏ đánh dấu' : 'Xong' }}</button>
            </form>
            <form class="inline" method="post" action="{{ route('notes.destroy', $note) }}">
                @csrf @method('DELETE')
                <button type="submit">Xoá</button>
            </form>
        </li>
    @empty
        <li class="muted">Không có ghi chú nào.</li>
    @endforelse
</ul>
</body>
</html>
