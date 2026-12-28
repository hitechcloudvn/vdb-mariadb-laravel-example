<?php

namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property string|null $body
 * @property bool $done
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    protected $fillable = ['title', 'body', 'done'];

    protected function casts(): array
    {
        return ['done' => 'boolean'];
    }

    /**
     * Full-text search over title and body (InnoDB FULLTEXT, natural language mode).
     *
     * The column collation decides matching: utf8mb4_uca1400_vietnamese_ai_ci ignores tone
     * marks and case, so "ha noi" finds "Hà Nội". It keeps ă â đ ê ô ơ ư as separate letters.
     *
     * @param  Builder<Note>  $query
     */
    public function scopeSearch(Builder $query, string $terms): void
    {
        $terms = trim(preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $terms) ?? '');
        if ($terms === '') {
            return;
        }
        $query->whereFullText(['title', 'body'], $terms)
            ->orderByRaw('MATCH (title, body) AGAINST (?) DESC', [$terms]);
    }
}
