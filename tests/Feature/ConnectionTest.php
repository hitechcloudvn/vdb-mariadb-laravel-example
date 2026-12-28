<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Support\DatabaseReport;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Pdo\Mysql;
use Tests\TestCase;

class ConnectionTest extends TestCase
{
    use DatabaseTruncation;

    public function test_connection_is_encrypted_when_a_ca_is_configured(): void
    {
        $options = (array) config('database.connections.mariadb.options');
        if (empty($options[Mysql::ATTR_SSL_CA])) {
            $this->markTestSkipped('DB_SSL_CA not set');
        }
        $this->assertNotSame('', (new DatabaseReport(DB::connection()))->tlsVersion());
    }

    public function test_notes_table_uses_the_vietnamese_collation(): void
    {
        $report = new DatabaseReport(DB::connection());

        $this->assertTrue($report->supportsCollation('utf8mb4_uca1400_vietnamese_ai_ci'));
        $this->assertSame('utf8mb4_uca1400_vietnamese_ai_ci', $report->tableCollation('notes'));
        $this->assertSame(2, $report->ftMinTokenSize(), 'start MariaDB with --innodb-ft-min-token-size=2');
    }

    public function test_reads_and_writes_use_separate_connections_and_reads_stick_after_a_write(): void
    {
        $connection = DB::connection();
        $connection->forgetRecordModificationState();

        $this->assertNotSame($connection->getPdo(), $connection->getReadPdo());

        Note::query()->create(['title' => 'Ghi rồi đọc lại']);

        // "sticky": after a write in this request, reads use the primary.
        $this->assertSame($connection->getPdo(), $connection->getReadPdo());
    }

    public function test_vdb_check_command(): void
    {
        $options = (array) config('database.connections.mariadb.options');

        $this->artisan('vdb:check', ['--require-tls' => ! empty($options[Mysql::ATTR_SSL_CA])])
            ->expectsOutputToContain('utf8mb4_uca1400_vietnamese_ai_ci (supported)')
            ->assertSuccessful();
    }
}
