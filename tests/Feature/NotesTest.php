<?php

namespace Tests\Feature;

use App\Models\Note;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

/**
 * Runs against a real MariaDB (see .github/workflows/ci.yml).
 *
 * DatabaseTruncation instead of RefreshDatabase: InnoDB FULLTEXT indexes only see committed
 * rows, so tests must not run inside a rolled-back transaction.
 */
class NotesTest extends TestCase
{
    use DatabaseTruncation;

    public function test_create_list_toggle_and_delete(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->post('/notes', ['title' => 'Nấu phở bò', 'body' => 'Mua bánh phở tươi'])
            ->assertRedirect('/');
        $note = Note::query()->sole();
        $this->assertSame('Nấu phở bò', $note->title);

        $this->get('/')->assertOk()->assertSee('Nấu phở bò')->assertSee('Mua bánh phở tươi');

        $this->patch("/notes/{$note->id}/toggle")->assertRedirect('/');
        $this->assertTrue($note->fresh()?->done);

        $this->delete("/notes/{$note->id}")->assertRedirect('/');
        $this->assertSame(0, Note::query()->count());
    }

    public function test_validation(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->post('/notes', ['title' => ''])->assertSessionHasErrors('title');
        $this->post('/notes', ['title' => str_repeat('ă', 201)])->assertSessionHasErrors('title');
        $this->assertSame(0, Note::query()->count());
    }

    public function test_vietnamese_text_round_trips_exactly(): void
    {
        $text = 'Đặt vé tàu Hà Nội – Đà Nẵng: ă â đ ê ô ơ ư, 🍜';
        $id = Note::query()->create(['title' => $text])->id;

        $this->assertSame($text, Note::query()->findOrFail($id)->title);
    }

    public function test_full_text_search_ignores_tone_marks_and_case(): void
    {
        $this->seed();

        // Tone marks and case are ignored ("ha nôi" = "Hà Nội"); base letters like ô are kept.
        $this->getJson('/api/notes?q='.urlencode('ha nôi'))
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Đặt vé tàu Hà Nội – Đà Nẵng');

        // Two-letter syllables ("ca") need innodb_ft_min_token_size=2.
        $this->getJson('/api/notes?q='.urlencode('ca phê'))
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Mua cà phê sữa đá');

        $this->getJson('/api/notes?q='.urlencode('NGUYÊN THI HĂNG'))
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Gọi điện cho bà Nguyễn Thị Hằng');
    }

    public function test_vietnamese_collation_keeps_base_letters_distinct(): void
    {
        $this->seed();

        // ơ is its own letter in the Vietnamese collation: "pho" does not match "phở".
        $this->getJson('/api/notes?q=pho')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/notes?q='.urlencode('phở'))->assertOk()
            ->assertJsonPath('data.0.title', 'Nấu phở bò cuối tuần');
    }

    public function test_vietnamese_sort_order(): void
    {
        foreach (['Đào', 'Dũng', 'An', 'Ân', 'Ăn', 'Bình'] as $title) {
            Note::query()->create(['title' => $title]);
        }

        // Vietnamese alphabet: a ă â b c d đ e ê …
        $this->assertSame(
            ['An', 'Ăn', 'Ân', 'Bình', 'Dũng', 'Đào'],
            Note::query()->orderBy('title')->pluck('title')->all(),
        );
    }

    public function test_search_input_is_sanitised(): void
    {
        $this->seed();

        $this->getJson('/api/notes?q='.urlencode('"); DROP TABLE notes; --'))
            ->assertOk();
        $this->getJson('/api/notes?q='.urlencode('+++***'))
            ->assertOk()->assertJsonCount(5, 'data');
        $this->assertSame(5, Note::query()->count());
    }
}
