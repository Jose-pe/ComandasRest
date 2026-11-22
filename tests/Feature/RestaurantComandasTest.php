<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantComandasTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $waiter1;
    protected User $waiter2;
    protected User $cook;
    protected Category $category;
    protected Dish $dish;
    protected DiningTable $table;

    protected function setUp(): void
    {
        parent::setUp();

        RestaurantSetting::getSettings();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->waiter1 = User::create([
            'name' => 'Waiter 1',
            'email' => 'waiter1@test.com',
            'password' => bcrypt('password'),
            'role' => 'waiter',
        ]);

        $this->waiter2 = User::create([
            'name' => 'Waiter 2',
            'email' => 'waiter2@test.com',
            'password' => bcrypt('password'),
            'role' => 'waiter',
        ]);

        $this->cook = User::create([
            'name' => 'Cook Chef',
            'email' => 'cook@test.com',
            'password' => bcrypt('password'),
            'role' => 'cook',
        ]);

        $this->category = Category::create([
            'name' => 'Entradas',
            'icon' => '🥗',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->dish = Dish::create([
            'category_id' => $this->category->id,
            'name' => 'Ceviche Clásico',
            'description' => 'Pescado fresco marinado en lima',
            'price' => 35.00,
            'estimated_minutes' => 10,
            'is_available' => true,
        ]);

        $this->table = DiningTable::create([
            'table_number' => 'Mesa 1',
            'capacity' => 4,
            'status' => 'available',
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect('/login');

        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('Comandas');
    }

    public function test_admin_can_add_dish_to_menu(): void
    {
        $this->actingAs($this->admin);

        $response = $this->post(route('admin.dishes.store'), [
            'category_id' => $this->category->id,
            'name' => 'Lomo Saltado',
            'description' => 'Lomo fino con papas y arroz',
            'price' => 45.00,
            'estimated_minutes' => 15,
            'is_available' => '1',
        ]);

        $response->assertRedirect(route('admin.dishes.index'));
        $this->assertDatabaseHas('dishes', [
            'name' => 'Lomo Saltado',
            'price' => 45.00,
        ]);
    }

    public function test_waiter_cannot_access_admin_or_add_dishes(): void
    {
        $this->actingAs($this->waiter1);

        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('waiter.dashboard'));

        $storeResponse = $this->post(route('admin.dishes.store'), [
            'category_id' => $this->category->id,
            'name' => 'Unauthorized Dish',
            'price' => 20.00,
            'estimated_minutes' => 10,
        ]);
        $storeResponse->assertRedirect(route('waiter.dashboard'));
        $this->assertDatabaseMissing('dishes', ['name' => 'Unauthorized Dish']);
    }

    public function test_waiter_can_create_order_with_cooking_status(): void
    {
        $this->actingAs($this->waiter1);

        $response = $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'notes' => 'Comensal alérgico al maní',
            'items' => [
                [
                    'dish_id' => $this->dish->id,
                    'quantity' => 2,
                    'notes' => 'Ají aparte',
                ],
            ],
        ]);

        $response->assertRedirect(route('waiter.my-orders'));

        // State must be 'cooking' ("En curso / En Cocina")
        $this->assertDatabaseHas('orders', [
            'dining_table_id' => $this->table->id,
            'user_id' => $this->waiter1->id,
            'total' => 70.00,
            'status' => Order::STATUS_COOKING,
            'notes' => 'Comensal alérgico al maní',
        ]);

        $this->assertDatabaseHas('dining_tables', [
            'id' => $this->table->id,
            'status' => 'occupied',
        ]);
    }

    public function test_waiters_can_only_see_their_own_orders(): void
    {
        // Order belonging to Waiter 1
        $order1 = Order::create([
            'order_number' => 'CMD-001',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_COOKING,
            'total' => 35.00,
        ]);

        // Order belonging to Waiter 2
        $order2 = Order::create([
            'order_number' => 'CMD-002',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter2->id,
            'status' => Order::STATUS_COOKING,
            'total' => 70.00,
        ]);

        // When Waiter 1 checks "Mis Comandas"
        $this->actingAs($this->waiter1);
        $response1 = $this->get(route('waiter.my-orders'));
        $response1->assertStatus(200);
        $response1->assertSee('CMD-001');
        $response1->assertDontSee('CMD-002'); // Must NOT see Waiter 2's order!

        // When Waiter 2 checks "Mis Comandas"
        $this->actingAs($this->waiter2);
        $response2 = $this->get(route('waiter.my-orders'));
        $response2->assertStatus(200);
        $response2->assertSee('CMD-002');
        $response2->assertDontSee('CMD-001'); // Must NOT see Waiter 1's order!
    }

    public function test_cook_can_view_kds_and_dispatch_order(): void
    {
        $order = Order::create([
            'order_number' => 'CMD-101',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_COOKING,
            'total' => 35.00,
        ]);

        $this->actingAs($this->cook);

        $response = $this->get(route('kitchen.index'));
        $response->assertStatus(200);
        $response->assertSee('Pantalla de Cocina (KDS)');

        // Dispatch order: transitions to 'ready' ("Listas para servir")
        $dispatchResponse = $this->post(route('kitchen.orders.dispatch', $order));
        $dispatchResponse->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => Order::STATUS_READY,
        ]);
    }

    public function test_traffic_light_color_logic_by_elapsed_time(): void
    {
        // 1. Order created 5 minutes ago -> WHITE (< 10 min)
        $orderWhite = Order::create([
            'order_number' => 'CMD-WHITE',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_COOKING,
            'total' => 35.00,
            'created_at' => Carbon::now()->subMinutes(5),
            'updated_at' => Carbon::now()->subMinutes(5),
        ]);
        $this->assertEquals('white', $orderWhite->timer_status);

        // 2. Order created 12 minutes ago -> YELLOW (10 to 15 min)
        $orderYellow = Order::create([
            'order_number' => 'CMD-YELLOW',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_COOKING,
            'total' => 35.00,
            'created_at' => Carbon::now()->subMinutes(12),
            'updated_at' => Carbon::now()->subMinutes(12),
        ]);
        $this->assertEquals('yellow', $orderYellow->timer_status);

        // 3. Order created 18 minutes ago -> RED (> 15 min)
        $orderRed = Order::create([
            'order_number' => 'CMD-RED',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_COOKING,
            'total' => 35.00,
            'created_at' => Carbon::now()->subMinutes(18),
            'updated_at' => Carbon::now()->subMinutes(18),
        ]);
        $this->assertEquals('red', $orderRed->timer_status);
    }

    public function test_waiter_can_add_multiple_orders_to_same_table_and_sums_prices(): void
    {
        $this->actingAs($this->waiter1);

        // First order: 1x dish ($35)
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1],
            ],
        ]);

        // Second order to the same table: 2x dish ($70)
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 2],
            ],
        ]);

        $this->table->refresh();

        // Must have 2 active orders
        $this->assertEquals(2, $this->table->active_orders_count);

        // Total of the table must sum both orders ($35 + $70 = $105)
        $this->assertEquals(105.00, $this->table->active_orders_total);
        $this->assertEquals('occupied', $this->table->status);
    }

    public function test_kitchen_displays_multiple_orders_of_same_table_separately(): void
    {
        $order1 = Order::create([
            'order_number' => 'CMD-SEP-1',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_COOKING,
            'total' => 35.00,
        ]);

        $order2 = Order::create([
            'order_number' => 'CMD-SEP-2',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_COOKING,
            'total' => 70.00,
        ]);

        $this->actingAs($this->cook);

        // In kitchen API, both orders are returned separately
        $response = $this->getJson(route('kitchen.api.orders'));
        $response->assertStatus(200);

        $ordersInKitchen = collect($response->json('orders'));
        $this->assertCount(2, $ordersInKitchen);
        $this->assertTrue($ordersInKitchen->contains('order_number', 'CMD-SEP-1'));
        $this->assertTrue($ordersInKitchen->contains('order_number', 'CMD-SEP-2'));
    }

    public function test_waiter_can_view_unified_table_bill_and_charging_frees_the_table(): void
    {
        $this->table->update(['status' => 'occupied']);

        $order1 = Order::create([
            'order_number' => 'CMD-BILL-1',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_COOKING,
            'total' => 35.00,
        ]);
        OrderItem::create([
            'order_id' => $order1->id,
            'dish_id' => $this->dish->id,
            'dish_name' => $this->dish->name,
            'price' => 35.00,
            'quantity' => 1,
        ]);

        $order2 = Order::create([
            'order_number' => 'CMD-BILL-2',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_READY,
            'total' => 70.00,
        ]);
        OrderItem::create([
            'order_id' => $order2->id,
            'dish_id' => $this->dish->id,
            'dish_name' => $this->dish->name,
            'price' => 35.00,
            'quantity' => 2,
        ]);

        $this->actingAs($this->waiter1);

        // View unified bill
        $billResponse = $this->get(route('waiter.tables.bill', $this->table));
        $billResponse->assertStatus(200);
        $billResponse->assertSee('CMD-BILL-1');
        $billResponse->assertSee('CMD-BILL-2');
        $billResponse->assertSee('105.00'); // Sum of both ($35 + $70)

        // Charge the entire unified table bill
        $payResponse = $this->post(route('waiter.tables.pay', $this->table));
        $payResponse->assertRedirect(route('waiter.dashboard'));

        // Both orders must now be in state 'paid' ("Cobradas")
        $this->assertEquals(Order::STATUS_PAID, $order1->fresh()->status);
        $this->assertEquals(Order::STATUS_PAID, $order2->fresh()->status);
        $this->assertNotNull($order1->fresh()->paid_at);

        // REQUIREMENT: Table is freed ONLY after bill is paid
        $this->assertEquals('available', $this->table->fresh()->status);
    }

    public function test_table_remains_occupied_until_paid(): void
    {
        $this->table->update(['status' => 'occupied']);

        $order = Order::create([
            'order_number' => 'CMD-OCC-1',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_COOKING,
            'total' => 35.00,
        ]);

        // When cooked/ready to serve, table must STILL be occupied
        $order->update(['status' => Order::STATUS_READY]);
        $this->assertEquals('occupied', $this->table->fresh()->status);

        // Only after payment, table becomes available
        $this->actingAs($this->waiter1);
        $this->post(route('waiter.tables.pay', $this->table));
        $this->assertEquals('available', $this->table->fresh()->status);
    }

    public function test_admin_can_export_orders_to_excel_with_3_states(): void
    {
        $this->actingAs($this->admin);

        $order = Order::create([
            'order_number' => 'CMD-EXP-01',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => Order::STATUS_PAID,
            'total' => 35.00,
            'notes' => 'Mesa de cumpleaños',
            'paid_at' => Carbon::now(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'dish_id' => $this->dish->id,
            'dish_name' => $this->dish->name,
            'price' => 35.00,
            'quantity' => 1,
            'notes' => 'Sin cebolla',
        ]);

        $response = $this->get(route('admin.orders.export'));
        $response->assertStatus(200);

        ob_start();
        $response->sendContent();
        $csvContent = ob_get_clean();

        $this->assertStringContainsString('CMD-EXP-01', $csvContent);
        $this->assertStringContainsString('Cobrada', $csvContent);
        $this->assertStringContainsString('Mesa de cumpleaños', $csvContent);
    }

    public function test_drinks_and_cocktails_go_to_bar_screen_while_belonging_to_same_order(): void
    {
        $barCategory = Category::create([
            'name' => 'Bebidas, Cócteles y Limonadas',
            'icon' => '🍹',
            'destination' => Category::DEST_BAR,
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $drink = Dish::create([
            'category_id' => $barCategory->id,
            'name' => 'Limonada Frozen',
            'price' => 15.00,
            'estimated_minutes' => 3,
            'is_available' => true,
        ]);

        $this->actingAs($this->waiter1);

        // Waiter creates a single order with 1 food dish ($35) and 2 drinks (2 * $15 = $30) -> Total $65
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1, 'notes' => 'Poco ají'],
                ['dish_id' => $drink->id, 'quantity' => 2, 'notes' => 'Sin azúcar'],
            ],
        ]);

        $order = Order::first();
        $this->assertEquals(65.00, (float) $order->total);
        $this->assertCount(2, $order->items);

        // Both items belong to the same comanda (order_id)
        $this->assertEquals(1, $order->kitchenItems()->count());
        $this->assertEquals(1, $order->barItems()->count());

        // Check Kitchen KDS API: only shows Ceviche Clásico, NOT Limonada Frozen
        $this->actingAs($this->cook);
        $kitchenApi = $this->getJson(route('kitchen.api.orders'));
        $kitchenApi->assertStatus(200)
            ->assertJsonFragment(['order_number' => $order->order_number])
            ->assertJsonFragment(['dish_name' => 'Ceviche Clásico'])
            ->assertJsonMissing(['dish_name' => 'Limonada Frozen']);

        // Check Bar KDS API: only shows Limonada Frozen, NOT Ceviche Clásico, under the SAME order_number
        $barApi = $this->getJson(route('bar.api.orders'));
        $barApi->assertStatus(200)
            ->assertJsonFragment(['order_number' => $order->order_number])
            ->assertJsonFragment(['dish_name' => 'Limonada Frozen'])
            ->assertJsonMissing(['dish_name' => 'Ceviche Clásico']);

        // Dispatch in Kitchen first: order still has pending bar item so overall status remains 'cooking'
        $this->post(route('kitchen.orders.dispatch', $order));
        $this->assertEquals(Order::STATUS_COOKING, $order->fresh()->status);

        // Dispatch in Bar: now all items (kitchen + bar) are ready, so overall order becomes 'ready' ("Lista para servir")
        $this->post(route('bar.orders.dispatch', $order));
        $this->assertEquals(Order::STATUS_READY, $order->fresh()->status);
    }

    public function test_waiter_can_only_add_charge_and_modify_their_own_orders_and_tables(): void
    {
        // Waiter 1 opens Mesa 1
        $this->actingAs($this->waiter1);
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1],
            ],
        ]);

        $orderOfWaiter1 = Order::where('user_id', $this->waiter1->id)->first();
        $itemOfWaiter1 = $orderOfWaiter1->items()->first();

        // Now switch to Waiter 2
        $this->actingAs($this->waiter2);

        // 1. Waiter 2 cannot add a new order to Mesa 1 (owned by Waiter 1)
        $addResponse = $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1],
            ],
        ]);
        $addResponse->assertRedirect(route('waiter.dashboard'));
        $addResponse->assertSessionHas('error');
        $this->assertEquals(1, Order::count());

        // 2. Waiter 2 cannot charge Mesa 1
        $payResponse = $this->post(route('waiter.tables.pay', $this->table));
        $payResponse->assertRedirect(route('waiter.dashboard'));
        $payResponse->assertSessionHas('error');
        $this->assertEquals(Order::STATUS_COOKING, $orderOfWaiter1->fresh()->status);

        // 3. Waiter 2 cannot delete an item or order belonging to Waiter 1
        $delItemResponse = $this->delete(route('waiter.orders.items.delete', [$orderOfWaiter1, $itemOfWaiter1]));
        $delItemResponse->assertStatus(403);

        $delOrderResponse = $this->delete(route('waiter.orders.delete', $orderOfWaiter1));
        $delOrderResponse->assertStatus(403);
    }

    public function test_waiter_can_delete_individual_dish_from_order_reports_to_admin_and_recalculates_total(): void
    {
        $secondDish = Dish::create([
            'category_id' => $this->category->id,
            'name' => 'Tequeños',
            'price' => 20.00,
            'estimated_minutes' => 8,
            'is_available' => true,
        ]);

        $this->actingAs($this->waiter1);

        // Create order with 2x Ceviche ($70) + 1x Tequeños ($20) = $90.00
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 2],
                ['dish_id' => $secondDish->id, 'quantity' => 1],
            ],
        ]);

        $order = Order::first();
        $this->assertEquals(90.00, (float) $order->total);
        $this->assertEquals(90.00, $this->table->fresh()->active_orders_total);

        $tequenosItem = $order->items()->where('dish_id', $secondDish->id)->first();

        // Trying to delete without a justification ('reason') must fail validation
        $invalidResponse = $this->delete(route('waiter.orders.items.delete', [$order, $tequenosItem]), [
            'reason' => '',
        ]);
        $invalidResponse->assertSessionHasErrors('reason');
        $this->assertDatabaseHas('order_items', ['id' => $tequenosItem->id]);

        // Waiter 1 deletes the individual Tequeños item ($20) WITH mandatory justification
        $response = $this->delete(route('waiter.orders.items.delete', [$order, $tequenosItem]), [
            'reason' => 'Cliente cambió de opinión sobre la entrada',
        ]);
        $response->assertRedirect();

        // Verify item is removed and totals are recalculated to $70.00
        $this->assertDatabaseMissing('order_items', ['id' => $tequenosItem->id]);
        $this->assertEquals(70.00, (float) $order->fresh()->total);
        $this->assertEquals(70.00, $this->table->fresh()->active_orders_total);

        // Verify it was reported to the Administrator in cancellation_logs with the justification
        $this->assertDatabaseHas('cancellation_logs', [
            'type' => 'item',
            'order_number' => $order->order_number,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'amount' => 20.00,
            'reason' => 'Cliente cambió de opinión sobre la entrada',
        ]);

        // Verify Admin can see the report and justification in /admin/anulaciones
        $this->actingAs($this->admin);
        $adminReport = $this->get(route('admin.cancellations.index'));
        $adminReport->assertStatus(200);
        $adminReport->assertSee('Tequeños');
        $adminReport->assertSee('Cliente cambió de opinión sobre la entrada');
        $adminReport->assertSee($order->order_number);
    }

    public function test_waiter_can_delete_entire_order_reports_to_admin_and_recalculates_table_total(): void
    {
        $this->actingAs($this->waiter1);

        // Order 1 on Mesa 1: $70.00
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 2],
            ],
        ]);

        // Order 2 on Mesa 1: $35.00 -> Total Mesa 1 = $105.00
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1],
            ],
        ]);

        $orders = Order::orderBy('id')->get();
        $order1 = $orders[0];
        $order2 = $orders[1];

        $this->assertEquals(105.00, $this->table->fresh()->active_orders_total);

        // Trying to cancel entire order without justification must fail validation
        $invalidDel = $this->delete(route('waiter.orders.delete', $order2), ['reason' => '']);
        $invalidDel->assertSessionHasErrors('reason');
        $this->assertDatabaseHas('orders', ['id' => $order2->id]);

        // Waiter 1 deletes entire Order 2 ($35.00) WITH mandatory justification
        $delResponse = $this->delete(route('waiter.orders.delete', $order2), [
            'reason' => 'Error al digitar comanda duplicada',
        ]);
        $delResponse->assertRedirect();

        // Order 2 is gone, table total recalculated to $70.00, table still occupied because Order 1 remains
        $this->assertDatabaseMissing('orders', ['id' => $order2->id]);
        $this->assertEquals(70.00, $this->table->fresh()->active_orders_total);
        $this->assertEquals('occupied', $this->table->fresh()->status);

        // Reported to Admin in cancellation_logs with justification
        $this->assertDatabaseHas('cancellation_logs', [
            'type' => 'order',
            'order_number' => $order2->order_number,
            'user_id' => $this->waiter1->id,
            'amount' => 35.00,
            'reason' => 'Error al digitar comanda duplicada',
        ]);

        // Now delete Order 1 as well -> Table has 0 active orders and becomes 'available' with $0.00 total
        $this->delete(route('waiter.orders.delete', $order1), [
            'reason' => 'Clientes se retiraron antes de preparar',
        ]);
        $this->assertEquals(0.00, $this->table->fresh()->active_orders_total);
        $this->assertEquals('available', $this->table->fresh()->status);
    }

    public function test_realtime_apis_for_admin_kitchen_bar_and_waiters_include_orders_and_cancellations_with_justification(): void
    {
        $this->actingAs($this->waiter1);

        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1],
            ],
        ]);

        $order = Order::first();

        // Cancel the order with a justification
        $this->delete(route('waiter.orders.delete', $order), [
            'reason' => 'Justificación en tiempo real de prueba',
        ]);

        // 1. Waiter Live Status API
        $waiterLive = $this->getJson(route('waiter.api.live'));
        $waiterLive->assertStatus(200)->assertJson(['success' => true]);

        // 2. Kitchen Live API includes the cancellation and justification
        $this->actingAs($this->cook);
        $kitchenLive = $this->getJson(route('kitchen.api.orders'));
        $kitchenLive->assertStatus(200)
            ->assertJsonFragment(['reason' => 'Justificación en tiempo real de prueba']);

        // 3. Bar Live API includes the cancellation and justification
        $barLive = $this->getJson(route('bar.api.orders'));
        $barLive->assertStatus(200)
            ->assertJsonFragment(['reason' => 'Justificación en tiempo real de prueba']);

        // 4. Admin Live Data API includes stats, orders and cancellations with justification
        $this->actingAs($this->admin);
        $adminLive = $this->getJson(route('admin.api.live'));
        $adminLive->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonFragment(['reason' => 'Justificación en tiempo real de prueba']);
    }
}
