<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\DoctorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DoctorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['app.key' => 'base64:'.base64_encode(str_repeat('k', 32))]);
    }

    /** @return array<string, string> key => status */
    private function statuses(): array
    {
        return array_column(app(DoctorService::class)->run(), 'status', 'key');
    }

    public function test_ini_sizes_are_parsed_to_bytes(): void
    {
        $this->assertSame(2097152, DoctorService::bytes('2M'));
        $this->assertSame(1073741824, DoctorService::bytes('1G'));
        $this->assertSame(524288, DoctorService::bytes('512K'));
        $this->assertSame(8388608, DoctorService::bytes('8388608'));
        $this->assertSame(PHP_INT_MAX, DoctorService::bytes('-1'));
    }

    public function test_core_checks_pass_in_a_working_environment_and_storage_probe_is_cleaned_up(): void
    {
        $s = $this->statuses();

        $this->assertSame('ok', $s['db']);
        $this->assertSame('ok', $s['migrated']);
        $this->assertSame('ok', $s['storage']);
        $this->assertSame('ok', $s['app_key']);
        $this->assertSame([], Storage::disk('local')->files('doctor'));
    }

    public function test_debug_and_array_cache_are_warnings_locally_but_failures_in_production(): void
    {
        config(['app.debug' => true, 'cache.default' => 'array', 'app.env' => 'local']);
        $s = $this->statuses();
        $this->assertSame('warn', $s['debug']);
        $this->assertSame('warn', $s['cache']);

        config(['app.env' => 'production']);
        $s = $this->statuses();
        $this->assertSame('fail', $s['debug']);
        $this->assertSame('fail', $s['cache']);

        config(['app.debug' => false, 'cache.default' => 'database']);
        $s = $this->statuses();
        $this->assertSame('ok', $s['debug']);
        $this->assertSame('ok', $s['cache']);
    }

    public function test_default_seed_credentials_are_flagged(): void
    {
        $this->assertSame('ok', $this->statuses()['credentials']);

        $user = User::factory()->create(['email' => DoctorService::DEFAULT_EMAIL, 'password' => 'password']);
        config(['app.env' => 'local']);
        $this->assertSame('warn', $this->statuses()['credentials']);
        config(['app.env' => 'production']);
        $this->assertSame('fail', $this->statuses()['credentials']);

        $user->update(['password' => 'sandi-baru-yang-kuat-123']);
        $this->assertSame('warn', $this->statuses()['credentials']); // email bawaan masih dipakai, sandi sudah diganti
    }

    public function test_command_prints_a_report_and_exit_code_follows_failures(): void
    {
        config(['app.env' => 'local', 'app.debug' => false]);
        Artisan::call('sobihub:doctor');
        $this->assertStringContainsString('Hasil:', Artisan::output());

        config(['app.env' => 'production', 'app.debug' => true]);
        $this->assertSame(1, Artisan::call('sobihub:doctor'));
        $this->assertStringContainsString('APP_DEBUG', Artisan::output());
    }
}
