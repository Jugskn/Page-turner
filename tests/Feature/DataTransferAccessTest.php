<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataTransferAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_cannot_access_user_export_route(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('admin.users.export'))
            ->assertForbidden();
    }

    public function test_customer_cannot_access_books_import(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('admin.books.import'))
            ->assertForbidden();
    }

    public function test_customer_can_export_own_orders(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.export'))
            ->assertOk();
    }

    public function test_customer_cannot_download_another_users_invoice(): void
    {
        $owner = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);
        $other = User::factory()->create(['role' => 'customer', 'email_verified_at' => now()]);

        $order = Order::create([
            'user_id' => $owner->id,
            'status' => 'completed',
            'total_amount' => 29.99,
            'shipping_address' => '123 Test St',
            'placed_at' => now(),
        ]);

        $this->actingAs($other)
            ->get(route('customer.orders.invoice', $order))
            ->assertForbidden();
    }

    public function test_admin_can_access_orders_export(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('admin.orders.export'), ['format' => 'xlsx'])
            ->assertOk();
    }
}
