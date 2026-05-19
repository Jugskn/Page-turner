<?php

namespace App\Support;

class MysqlDumpConnection
{
    /**
     * Host for mysqldump — mirrors Laravel DB_HOST (IP preferred over "localhost" on Windows).
     *
     * @param  array<string, mixed>  $connection
     */
    public static function dumpHost(array $connection): string
    {
        $override = $connection['dump']['host'] ?? env('MYSQL_DUMP_HOST');

        if (is_string($override) && $override !== '') {
            return self::normalizeHost($override);
        }

        return self::normalizeHost($connection['host'] ?? '127.0.0.1');
    }

    public static function normalizeHost(string $host): string
    {
        return strtolower($host) === 'localhost' ? '127.0.0.1' : $host;
    }

    /**
     * XAMPP MariaDB on Windows: TCP from Apache-spawned processes fails (10106); socket works.
     */
    public static function windowsSocketPath(): ?string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            return null;
        }

        $configured = env('MYSQL_SOCKET_PATH', env('DB_SOCKET'));

        if (is_string($configured) && $configured !== '') {
            return str_replace('\\', '/', $configured);
        }

        if (is_dir('C:/xampp/mysql')) {
            return 'C:/xampp/mysql/mysql.sock';
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    public static function usesSocket(array $connection): bool
    {
        return self::socketPath($connection) !== null;
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    public static function socketPath(array $connection): ?string
    {
        $socket = $connection['unix_socket'] ?? null;

        return is_string($socket) && $socket !== '' ? $socket : null;
    }

    /**
     * @param  array<string, mixed>  $connection
     * @return list<string>
     */
    public static function connectionArguments(array $connection): array
    {
        if (self::usesSocket($connection)) {
            return ['--socket='.self::socketPath($connection)];
        }

        $args = [
            '--host='.self::dumpHost($connection),
            '--port='.($connection['port'] ?? '3306'),
        ];

        if (PHP_OS_FAMILY === 'Windows') {
            $args[] = '--protocol=TCP';
        }

        return $args;
    }
}
