<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\BackupRunner;
use App\Support\BackupEnvironment;
use App\Support\BackupTempDirectory;
use App\Support\MysqlDumpConnection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class BackupSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') !== 'mysql') {
            $this->markTestSkipped('Backup system integration test requires MySQL (current: '.config('database.default').').');
        }
    }

    public function test_backup_environment_configures_temp_and_dump_host(): void
    {
        BackupEnvironment::bootstrap();

        $this->assertDirectoryExists(BackupTempDirectory::path());
        $this->assertTrue(is_writable(BackupTempDirectory::path()));
        $this->assertSame(BackupTempDirectory::path(), getenv('TMP'));

        $host = config('database.connections.mysql.dump.host');
        $this->assertSame('127.0.0.1', $host);

        if (PHP_OS_FAMILY === 'Windows') {
            $this->assertSame('--protocol=TCP', config('database.connections.mysql.dump.add_extra_option'));
        }
    }

    public function test_tmpfile_works_after_backup_environment_bootstrap(): void
    {
        BackupEnvironment::bootstrap();

        $handle = tmpfile();
        $this->assertIsResource($handle);
        if (is_resource($handle)) {
            fclose($handle);
        }
    }

    public function test_artisan_backup_run_succeeds(): void
    {
        BackupEnvironment::bootstrap();

        $this->assertSame(0, Artisan::call('backup:run'));
        $this->assertStringContainsString('Backup completed', Artisan::output());

        $this->assertSame(0, Artisan::call('backup:monitor'));
    }

    public function test_backup_runner_cli_path_succeeds(): void
    {
        if (PHP_SAPI !== 'cli') {
            $this->markTestSkipped('CLI-only test.');
        }

        $message = app(BackupRunner::class)->run();

        $this->assertNotEmpty($message);
    }

    public function test_admin_can_trigger_backup_without_server_error(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

        $response = $this->actingAs($admin)->post(route('admin.backup.run'));

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
    }

}
