<?php

namespace App\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use RuntimeException;

/**
 * Facts about the live connection: server version, TLS, collation support and the notes table.
 */
final class DatabaseReport
{
    public function __construct(private readonly Connection $db) {}

    public function serverVersion(): string
    {
        return (string) $this->scalar('SELECT VERSION()');
    }

    /** TLS protocol of the write connection, or '' when the connection is not encrypted. */
    public function tlsVersion(): string
    {
        $row = $this->db->selectOne("SHOW SESSION STATUS LIKE 'Ssl_version'", useReadPdo: false);

        return (string) ($row->Value ?? '');
    }

    public function supportsCollation(string $collation): bool
    {
        // information_schema.COLLATIONS lists UCA-14 collations by their short name
        // (uca1400_vietnamese_ai_ci), so ask the server to use the full name instead.
        if (preg_match('/^[a-z0-9_]+$/', $collation) !== 1) {
            return false;
        }
        try {
            $this->db->selectOne("SELECT _utf8mb4'a' COLLATE {$collation} AS probe", useReadPdo: false);

            return true;
        } catch (QueryException) {
            return false;
        }
    }

    public function tableCollation(string $table): string
    {
        return (string) $this->scalar(
            'SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$this->db->getTablePrefix().$table],
        );
    }

    public function ftMinTokenSize(): int
    {
        return (int) $this->scalar('SELECT @@innodb_ft_min_token_size');
    }

    /**
     * @param  list<mixed>  $bindings
     */
    private function scalar(string $sql, array $bindings = []): mixed
    {
        $row = $this->db->selectOne($sql, $bindings, useReadPdo: false);
        if ($row === null) {
            throw new RuntimeException("no result for: {$sql}");
        }

        return array_values((array) $row)[0] ?? null;
    }
}
