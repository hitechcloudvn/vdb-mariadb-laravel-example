<?php

namespace App\Console\Commands;

use App\Support\DatabaseReport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DbCheck extends Command
{
    protected $signature = 'vdb:check {--require-tls : Fail when the connection is not encrypted}';

    protected $description = 'Check the vDB MariaDB connection: version, TLS, Vietnamese collation, notes table';

    public function handle(): int
    {
        $report = new DatabaseReport(DB::connection());
        $collation = (string) config('database.connections.mariadb.collation');
        $tls = $report->tlsVersion();
        $ok = true;

        $this->line('Server:            '.$report->serverVersion());
        $this->line('TLS:               '.($tls !== '' ? $tls : 'not encrypted'));
        if ($tls === '' && $this->option('require-tls')) {
            $this->error('The connection is not encrypted.');
            $ok = false;
        }

        if ($report->supportsCollation($collation)) {
            $this->line("Collation:         {$collation} (supported)");
        } else {
            $this->error("Collation {$collation} is not available; MariaDB 10.10+ is required.");
            $ok = false;
        }

        $table = $report->tableCollation('notes');
        if ($table === '') {
            $this->warn('notes table:       missing (run php artisan migrate)');
        } elseif ($table !== $collation) {
            $this->error("notes table:       {$table}, expected {$collation}");
            $ok = false;
        } else {
            $this->line("notes table:       {$table}");
        }

        $tokens = $report->ftMinTokenSize();
        $this->line("FULLTEXT min token: {$tokens}".($tokens > 2 ? ' (set innodb_ft_min_token_size=2 for short Vietnamese words)' : ''));

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
