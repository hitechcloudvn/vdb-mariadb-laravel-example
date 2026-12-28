<?php

namespace Tests\Unit;

use Tests\TestCase;

class DatabaseConfigTest extends TestCase
{
    public function test_mariadb_connection_is_configured_for_vdb(): void
    {
        /** @var array<string, mixed> $config */
        $config = config('database.connections.mariadb');

        $this->assertSame('mariadb', $config['driver']);
        $this->assertSame('utf8mb4', $config['charset']);
        $this->assertSame('utf8mb4_uca1400_vietnamese_ai_ci', $config['collation']);
        $this->assertTrue($config['sticky']);
        $this->assertIsArray($config['read']['host']);
        $this->assertNotEmpty($config['read']['host']);
        $this->assertSame([env('DB_HOST', '127.0.0.1')], $config['write']['host']);
    }

    public function test_tls_verification_is_on_whenever_a_ca_is_given(): void
    {
        /** @var array<int, mixed> $options */
        $options = config('database.connections.mariadb.options');

        if (empty($options[\Pdo\Mysql::ATTR_SSL_CA])) {
            $this->assertArrayNotHasKey(\Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT, $options);

            return;
        }
        $this->assertFileExists($options[\Pdo\Mysql::ATTR_SSL_CA]);
        $this->assertTrue($options[\Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT]);
    }
}
