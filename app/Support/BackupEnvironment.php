<?php

namespace App\Support;

/**
 * Single bootstrap for Spatie backup / mysqldump on every PHP SAPI (CLI, Apache, queue).
 */
final class BackupEnvironment
{
    public static function bootstrap(): void
    {
        BackupTempDirectory::ensureConfigured();
        static::configureBackupDatabaseList();
        static::configureMysqlDumpForSpatie();
    }

    protected static function configureBackupDatabaseList(): void
    {
        $default = config('database.default', 'mysql');

        config([
            'backup.backup.source.databases' => array_values(array_filter([$default])),
        ]);
    }

    protected static function configureMysqlDumpForSpatie(): void
    {
        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            return;
        }

        $connectionName = config('database.default');
        $connection = config("database.connections.{$connectionName}");
        $dump = $connection['dump'] ?? [];

        if (! empty(env('MYSQL_DUMP_PATH'))) {
            $dump['dump_binary_path'] = env('MYSQL_DUMP_PATH');
        }

        $dump['use_single_transaction'] = $dump['use_single_transaction'] ?? true;
        $dump['timeout'] = $dump['timeout'] ?? (int) env('MYSQL_DUMP_TIMEOUT', 300);

        $socket = MysqlDumpConnection::windowsSocketPath();

        if ($socket !== null) {
            // Named pipe / socket — avoids TCP socket creation (Apache child processes: error 10106).
            unset($dump['host'], $dump['add_extra_option']);

            config([
                "database.connections.{$connectionName}.unix_socket" => $socket,
                "database.connections.{$connectionName}.dump" => $dump,
            ]);

            return;
        }

        $dump['host'] = MysqlDumpConnection::dumpHost($connection);

        config(["database.connections.{$connectionName}.dump" => $dump]);
    }

    public static function prepareConnectionForDump(): void
    {
        static::configureMysqlDumpForSpatie();
    }
}
