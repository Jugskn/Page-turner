<?php

namespace App\Support;

/**
 * Apache mod_php on Windows cannot open TCP sockets to MySQL (Winsock 10106).
 * Use the XAMPP MariaDB socket for web requests only; CLI keeps DB_HOST TCP.
 */
final class DatabaseEnvironment
{
    public static function bootstrap(): void
    {
        if (! self::shouldUseWindowsSocket()) {
            return;
        }

        $connectionName = config('database.default');

        if (! in_array($connectionName, ['mysql', 'mariadb'], true)) {
            return;
        }

        $socket = MysqlDumpConnection::windowsSocketPath();

        if ($socket === null) {
            return;
        }

        config([
            "database.connections.{$connectionName}.unix_socket" => $socket,
        ]);
    }

    public static function shouldUseWindowsSocket(): bool
    {
        if (PHP_OS_FAMILY !== 'Windows' || in_array(PHP_SAPI, ['cli', 'phpdbg'], true)) {
            return false;
        }

        if (filter_var(env('DB_USE_WINDOWS_SOCKET', true), FILTER_VALIDATE_BOOLEAN) === false) {
            return false;
        }

        return MysqlDumpConnection::windowsSocketPath() !== null;
    }
}
