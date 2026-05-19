<?php

namespace Tests\Unit;

use App\Support\BackupTempDirectory;
use Tests\TestCase;

class BackupTempDirectoryTest extends TestCase
{
    public function test_ensure_configured_creates_writable_directory_and_sets_temp_env(): void
    {
        $path = BackupTempDirectory::ensureConfigured();

        $this->assertDirectoryExists($path);
        $this->assertTrue(is_writable($path));
        $this->assertSame($path, getenv('TMP'));
        $this->assertSame($path, getenv('TEMP'));
        $this->assertSame($path, getenv('TMPDIR'));
    }

    public function test_tmpfile_succeeds_after_configuration(): void
    {
        BackupTempDirectory::ensureConfigured();

        $handle = tmpfile();

        $this->assertIsResource($handle);

        if (is_resource($handle)) {
            fclose($handle);
        }
    }
}
