<?php

namespace Tests\Feature;

use App\Models\DiningSession;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CloseDiningSessionTest extends TestCase
{
    use RefreshDatabase;

    private DiningSession $session;
    private int $locationId;
    private int $orderTypeId;
    private int $orderSourceId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(), 'sanctum');
        $this->locationId = DB::table('locations')->insertGetId(['name' => 'Cafe', 'code' => 'CAFE']);
        $tableId = DB::table('restaurant_tables')->insertGetId([
            'location_id' => $this->locationId,
            'name' => 'Table 1',
        ]);
        $this->orderTypeId = DB::table('order_types')->insertGetId(['name' => 'Dine in', 'code' => 'dine_in']);
        $this->orderSourceId = DB::table('order_sources')->insertGetId(['name' => 'POS', 'code' => 'pos']);
        $this->session = DiningSession::create(['table_id' => $tableId, 'guest_count' => 1, 'status' => 'open']);
    }

    private function addOrder(string $status, string $paymentStatus): void
    {
        Order::create([
            'order_no' => 'ORDER-'.Order::count(),
            'order_sequence' => Order::count() + 1,
            'location_id' => $this->locationId,
            'order_type_id' => $this->orderTypeId,
            'order_source_id' => $this->orderSourceId,
            'dining_session_id' => $this->session->id,
            'status' => $status,
            'payment_status' => $paymentStatus,
        ]);
    }

    public function test_it_closes_a_paid_session_ignoring_cancelled_orders_and_is_idempotent(): void
    {
        $this->addOrder('completed', 'paid');
        $this->addOrder('cancelled', 'unpaid');

        $this->postJson("/api/pos/dining-sessions/{$this->session->id}/close")->assertOk();
        $this->assertSame('closed', $this->session->fresh()->status);
        $closedAt = $this->session->fresh()->closed_at;
        $this->assertNotNull($closedAt);
        $this->postJson("/api/pos/dining-sessions/{$this->session->id}/close")->assertOk();
        $this->assertTrue($closedAt->equalTo($this->session->fresh()->closed_at));
        $this->assertSame(2, Order::count());
    }

    public function test_it_refuses_to_close_a_session_with_an_unpaid_order(): void
    {
        $this->addOrder('completed', 'paid');
        $this->addOrder('confirmed', 'partial');
        $this->addOrder('pending', 'unpaid');

        $this->postJson("/api/pos/dining-sessions/{$this->session->id}/close")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Cannot close the session while it has unpaid orders.');
        $this->assertSame('open', $this->session->fresh()->status);
        $this->assertNull($this->session->fresh()->closed_at);
    }

    public function test_it_closes_an_empty_session_but_not_a_cancelled_session(): void
    {
        $this->postJson("/api/pos/dining-sessions/{$this->session->id}/close")->assertOk();
        $this->session->update(['status' => 'cancelled', 'closed_at' => null]);
        $this->postJson("/api/pos/dining-sessions/{$this->session->id}/close")->assertUnprocessable();
        $this->assertSame('cancelled', $this->session->fresh()->status);
    }

    public function test_closing_a_billing_session_makes_its_table_available_for_a_new_session(): void
    {
        $this->session->update(['status' => 'billing']);
        $this->addOrder('completed', 'paid');

        $this->postJson("/api/pos/dining-sessions/{$this->session->id}/close")->assertOk();
        $this->getJson('/api/pos/tables')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'available')
            ->assertJsonPath('data.0.session', null);

        $response = $this->postJson('/api/pos/dining-sessions', [
            'table_id' => $this->session->table_id,
        ])->assertOk()->assertJsonPath('data.status', 'open');

        $this->assertNotEquals($this->session->id, $response->json('data.id'));
        $this->assertSame('closed', $this->session->fresh()->status);
    }

    public function test_closing_a_missing_session_returns_not_found(): void
    {
        $this->postJson('/api/pos/dining-sessions/999999/close')->assertNotFound();
    }

    public function test_it_rejects_new_orders_for_a_closed_session(): void
    {
        $this->session->update(['status' => 'closed', 'closed_at' => now()]);
        $categoryId = DB::table('menu_categories')->insertGetId(['name' => 'Drinks']);
        $itemId = DB::table('menu_items')->insertGetId([
            'menu_category_id' => $categoryId,
            'name' => 'Coffee',
            'price' => 10,
        ]);

        $this->postJson('/api/orders', [
            'dining_session_id' => $this->session->id,
            'location_id' => $this->locationId,
            'order_source_id' => $this->orderSourceId,
            'subtotal' => 10,
            'total_amount' => 10,
            'items' => [[
                'menu_item_id' => $itemId,
                'quantity' => 1,
                'unit_price' => 10,
                'total_price' => 10,
            ]],
        ])->assertUnprocessable()->assertJsonValidationErrors(['dining_session_id']);
        $this->assertSame(0, Order::count());
    }
}
