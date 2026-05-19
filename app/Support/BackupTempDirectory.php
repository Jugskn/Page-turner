<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use RuntimeException;

class BackupTempDirectory
{
    public static function path(): string
    {
        $path = config('backup.backup.temporary_directory');

        return is_string($path) && $path !== ''
            ? $path
            : storage_path('app/backup-temp');
    }

    /**
     * Ensure backup temp exists and point PHP/Symfony temp env vars at it.
     * Required because spatie/db-dumper uses tmpfile(), which ignores Laravel backup config.
     */
    public static function ensureConfigured(): string
    {
        $path = static::path();

        File::ensureDirectoryExists($path);

        if (! is_writable($path)) {
            throw new RuntimeException("Backup temp directory is not writable: {$path}");
        }

        static::applyToEnvironment($path);

        return $path;
    }

    /**
     * Environment variables for subprocesses (admin backup button, queue workers).
     *
     * @return array<string, string>
     */
    public static function environmentVariables(): array
    {
        $path = static::path();

        return [
            'TMP' => $path,
            'TEMP' => $path,
            'TMPDIR' => $path,
        ];
    }

    /**
     * Env for CLI subprocesses from Apache (inherits OS env via Symfony, overlays temp + PATH).
     *
     * @return array<string, string>
     */
    public static function subprocessEnvironment(): array
    {
        $env = static::environmentVariables();

        $dumpPath = env('MYSQL_DUMP_PATH');

        if (is_string($dumpPath) && $dumpPath !== '') {
            $path = getenv('PATH') ?: '';
            $separator = PATH_SEPARATOR;

            if (! str_contains(strtolower($path), strtolower($dumpPath))) {
                $env['PATH'] = $dumpPath.$separator.$path;
            }
        }

        $phpRc = dirname(PhpCliBinary::path());

        if (is_dir($phpRc)) {
            $env['PHPRC'] = $phpRc;
        }

        return $env;
    }

    protected static function applyToEnvironment(string $path): void
    {
        foreach (static::environmentVariables() as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}
