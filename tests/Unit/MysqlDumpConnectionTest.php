<?php

namespace Tests\Unit;

use App\Support\MysqlDumpConnection;
use PHPUnit\Framework\TestCase;

class MysqlDumpConnectionTest extends TestCase
{
    public function test_localhost_is_normalized_to_loopback_ip(): void
    {
        $this->assertSame('127.0.0.1', MysqlDumpConnection::normalizeHost('localhost'));
    }

    public function test_dump_host_uses_db_host_not_localhost(): void
    {
        $host = MysqlDumpConnection::dumpHost([
            'host' => '127.0.0.1',
            'port' => '3306',
        ]);

        $this->assertSame('127.0.0.1', $host);
    }

    public function test_windows_tcp_protocol_is_added_without_socket(): void
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            $this->markTestSkipped('Windows-only test.');
        }

        $args = MysqlDumpConnection::connectionArguments([
            'host' => '127.0.0.1',
            'port' => '3306',
        ]);

        $this->assertContains('--host=127.0.0.1', $args);
        $this->assertContains('--protocol=TCP', $args);
    }

    public function test_socket_connection_skips_tcp_host(): void
    {
        $args = MysqlDumpConnection::connectionArguments([
            'host' => '127.0.0.1',
            'port' => '3306',
            'unix_socket' => 'C:/xampp/mysql/mysql.sock',
        ]);

        $this->assertSame(['--socket=C:/xampp/mysql/mysql.sock'], $args);
    }
}
