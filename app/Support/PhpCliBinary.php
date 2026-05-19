<?php

namespace App\Support;

use RuntimeException;

/**
 * Resolves the PHP CLI executable for subprocesses started from Apache/CGI.
 *
 * Under apache2handler, PHP_BINARY is often empty or points at httpd.exe — not php.exe.
 */
final class PhpCliBinary
{
    public static function path(): string
    {
        $configured = env('PHP_CLI_BINARY');

        if (is_string($configured) && $configured !== '' && is_file($configured)) {
            return $configured;
        }

        if (self::isPhpExecutable(PHP_BINARY)) {
            return PHP_BINARY;
        }

        foreach (self::candidatePaths() as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException(
            'Cannot resolve the PHP CLI binary for backup subprocesses. '
            .'Set PHP_CLI_BINARY in .env (e.g. C:\\xampp\\php\\php.exe).'
        );
    }

    public static function isPhpExecutable(?string $path): bool
    {
        if (! is_string($path) || $path === '' || ! is_file($path)) {
            return false;
        }

        return (bool) preg_match('/php(?:-cgi)?\.exe$/i', $path)
            && ! preg_match('/httpd|apache/i', $path);
    }

    /**
     * @return list<string>
     */
    protected static function candidatePaths(): array
    {
        $candidates = [];

        if (defined('PHP_BINDIR')) {
            $candidates[] = PHP_BINDIR.\DIRECTORY_SEPARATOR.'php.exe';
        }

        $candidates[] = 'C:\\xampp\\php\\php.exe';

        return array_values(array_unique($candidates));
    }
}
