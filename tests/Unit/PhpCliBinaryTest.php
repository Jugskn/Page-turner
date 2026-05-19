<?php

namespace Tests\Unit;

use App\Support\PhpCliBinary;
use PHPUnit\Framework\TestCase;

class PhpCliBinaryTest extends TestCase
{
    public function test_rejects_httpd_as_php_executable(): void
    {
        $this->assertFalse(PhpCliBinary::isPhpExecutable('C:\\xampp\\apache\\bin\\httpd.exe'));
    }

    public function test_accepts_php_exe(): void
    {
        if (! is_file('C:\\xampp\\php\\php.exe')) {
            $this->markTestSkipped('XAMPP PHP not installed at default path.');
        }

        $this->assertTrue(PhpCliBinary::isPhpExecutable('C:\\xampp\\php\\php.exe'));
    }

    public function test_path_resolves_on_windows_xampp(): void
    {
        if (! is_file('C:\\xampp\\php\\php.exe')) {
            $this->markTestSkipped('XAMPP PHP not installed at default path.');
        }

        putenv('PHP_CLI_BINARY=C:\\xampp\\php\\php.exe');

        $this->assertSame('C:\\xampp\\php\\php.exe', PhpCliBinary::path());
    }
}
