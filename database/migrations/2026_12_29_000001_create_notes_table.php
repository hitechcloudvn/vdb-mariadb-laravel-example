<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->text('body')->nullable();
            $table->boolean('done')->default(false)->index();
            $table->timestamps();

            $table->charset = 'utf8mb4';
            $table->collation = config('database.connections.mariadb.collation');
            // InnoDB FULLTEXT; Vietnamese syllables are short, so run the server with
            // innodb_ft_min_token_size=2 (on vDB MariaDB, ask support to set it).
            $table->fullText(['title', 'body'], 'notes_title_body_fulltext');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
