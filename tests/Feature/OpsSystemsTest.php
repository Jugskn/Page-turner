<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OwenIt\Auditing\Models\Audit;
use Tests\TestCase;

class OpsSystemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_audit_logs(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

        $this->actingAs($admin)
            ->get(route('admin.audits.index'))
            ->assertOk();
    }

    public function test_customer_cannot_view_audit_logs(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $this->actingAs($customer)
            ->get(route('admin.audits.index'))
            ->assertForbidden();
    }

    public function test_customer_can_export_gdpr_json(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $this->actingAs($customer)
            ->get(route('customer.data.export'))
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_security_audit_can_be_recorded(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $audit = app(\App\Services\AuditLogger::class)->record('login', $user, [], ['email' => $user->email], 'security');

        $this->assertDatabaseHas('audits', [
            'id' => $audit->id,
            'event' => 'login',
            'tags' => 'security',
        ]);
    }
}
