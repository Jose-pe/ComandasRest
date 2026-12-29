<?php

namespace Tests\Feature;

use App\Models\CashCollection;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PosTerminal;
use App\Models\RestaurantSetting;
use App\Models\TableReservation;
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
    protected User $bartender;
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

        $this->bartender = User::create([
            'name' => 'Bartender Bar',
            'email' => 'bar@test.com',
            'password' => bcrypt('password'),
            'role' => 'bartender',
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
        // Each dish unit is listed separately as 1x: 1x Ceviche + 1x Limonada + 1x Limonada = 3 items
        $this->assertCount(3, $order->items);

        // All items belong to the same comanda (order_id)
        $this->assertEquals(1, $order->kitchenItems()->count());
        $this->assertEquals(2, $order->barItems()->count());

        // Check Kitchen KDS API: only shows Ceviche Clásico, NOT Limonada Frozen
        $this->actingAs($this->cook);
        $kitchenApi = $this->getJson(route('kitchen.api.orders'));
        $kitchenApi->assertStatus(200)
            ->assertJsonFragment(['order_number' => $order->order_number])
            ->assertJsonFragment(['dish_name' => 'Ceviche Clásico'])
            ->assertJsonMissing(['dish_name' => 'Limonada Frozen']);

        // Check Bar KDS API (as Bartender): only shows Limonada Frozen, NOT Ceviche Clásico, under the SAME order_number
        $this->actingAs($this->bartender);
        $barApi = $this->getJson(route('bar.api.orders'));
        $barApi->assertStatus(200)
            ->assertJsonFragment(['order_number' => $order->order_number])
            ->assertJsonFragment(['dish_name' => 'Limonada Frozen'])
            ->assertJsonMissing(['dish_name' => 'Ceviche Clásico']);

        // Dispatch in Kitchen first (as Cook): order still has pending bar item so overall status remains 'cooking'
        $this->actingAs($this->cook);
        $this->post(route('kitchen.orders.dispatch', $order));
        $this->assertEquals(Order::STATUS_COOKING, $order->fresh()->status);

        // Dispatch in Bar (as Bartender): now all items (kitchen + bar) are ready, so overall order becomes 'ready' ("Lista para servir")
        $this->actingAs($this->bartender);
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

        // Verify each dish unit was stored as a separate 1x OrderItem (2 separate 1x Ceviche + 1x Tequeños = 3 rows)
        $this->assertCount(3, $order->items);
        $cevicheItems = $order->items()->where('dish_id', $this->dish->id)->get();
        $this->assertCount(2, $cevicheItems);
        $this->assertEquals(1, $cevicheItems[0]->quantity);
        $this->assertEquals(1, $cevicheItems[1]->quantity);

        $tequenosItem = $order->items()->where('dish_id', $secondDish->id)->first();

        // Trying to delete without a justification ('reason') must fail validation
        $invalidResponse = $this->delete(route('waiter.orders.items.delete', [$order, $tequenosItem]), [
            'reason' => '',
        ]);
        $invalidResponse->assertSessionHasErrors('reason');
        $this->assertDatabaseHas('order_items', ['id' => $tequenosItem->id]);

        // 1. Waiter 1 requests deletion of individual Tequeños item ($20) WITH mandatory justification
        $response = $this->delete(route('waiter.orders.items.delete', [$order, $tequenosItem]), [
            'reason' => 'Cliente cambió de opinión sobre la entrada',
        ]);
        $response->assertRedirect();

        // Before Admin authorization: item STILL exists in order_items, order total is still $90.00, and log is 'pending'
        $this->assertDatabaseHas('order_items', ['id' => $tequenosItem->id]);
        $this->assertEquals(90.00, (float) $order->fresh()->total);
        $this->assertDatabaseHas('cancellation_logs', [
            'type' => 'item',
            'order_id' => $order->id,
            'order_item_id' => $tequenosItem->id,
            'order_number' => $order->order_number,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'amount' => 20.00,
            'reason' => 'Cliente cambió de opinión sobre la entrada',
            'status' => 'pending',
        ]);

        // Waiter sees "siendo analizada por el Administrador" on their panel
        $waiterOrdersPage = $this->get(route('waiter.my-orders'));
        $waiterOrdersPage->assertStatus(200);
        $waiterOrdersPage->assertSee('analizada por el Administrador');

        // 2. Admin approves the deletion request in real time
        $this->actingAs($this->admin);
        $adminReport = $this->get(route('admin.cancellations.index'));
        $adminReport->assertStatus(200);
        $adminReport->assertSee('Tequeños');
        $adminReport->assertSee('Cliente cambió de opinión sobre la entrada');

        $pendingLog = \App\Models\CancellationLog::where('order_item_id', $tequenosItem->id)->first();
        $approveResponse = $this->post(route('admin.cancellations.approve', $pendingLog));
        $approveResponse->assertRedirect();

        // Now that Admin approved: item is removed, totals are recalculated to $70.00, and status is 'approved'
        $this->assertDatabaseMissing('order_items', ['id' => $tequenosItem->id]);
        $this->assertEquals(70.00, (float) $order->fresh()->total);
        $this->assertEquals(70.00, $this->table->fresh()->active_orders_total);
        $this->assertEquals('approved', $pendingLog->fresh()->status);

        // 3. Waiter is immediately informed in real time of the approval
        $this->actingAs($this->waiter1);
        $waiterLive = $this->getJson(route('waiter.api.live'));
        $waiterLive->assertStatus(200)
            ->assertJsonFragment([
                'id' => $pendingLog->id,
                'status' => 'approved',
                'status_label' => 'Aprobada (Eliminado)',
            ]);

        // 4. Now Waiter 1 deletes ONLY 1x Ceviche ($35.00) out of the 2 Ceviches ordered!
        $firstCeviche = $cevicheItems[0];
        $secondCeviche = $cevicheItems[1];
        $this->delete(route('waiter.orders.items.delete', [$order, $firstCeviche]), [
            'reason' => 'Comensal canceló solo 1 de los 2 ceviches',
        ]);

        $cevicheLog = \App\Models\CancellationLog::where('order_item_id', $firstCeviche->id)->first();
        $this->assertEquals(1, $cevicheLog->quantity);
        $this->assertEquals(35.00, (float) $cevicheLog->amount);

        $this->actingAs($this->admin);
        $this->post(route('admin.cancellations.approve', $cevicheLog));

        // First 1x Ceviche is deleted, second 1x Ceviche STILL exists, and order total is now $35.00
        $this->assertDatabaseMissing('order_items', ['id' => $firstCeviche->id]);
        $this->assertDatabaseHas('order_items', ['id' => $secondCeviche->id]);
        $this->assertEquals(35.00, (float) $order->fresh()->total);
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

        // 1. Waiter 1 requests cancellation of entire Order 2 ($35.00) WITH mandatory justification
        $delResponse = $this->delete(route('waiter.orders.delete', $order2), [
            'reason' => 'Error al digitar comanda duplicada',
        ]);
        $delResponse->assertRedirect();

        // While pending Admin authorization, Order 2 still exists and table total is still $105.00
        $this->assertDatabaseHas('orders', ['id' => $order2->id]);
        $this->assertEquals(105.00, $this->table->fresh()->active_orders_total);

        $logOrder2 = \App\Models\CancellationLog::where('order_id', $order2->id)->first();
        $this->assertEquals('pending', $logOrder2->status);

        // 2. Test Admin REJECTING a cancellation request first
        $this->actingAs($this->admin);
        $this->post(route('admin.cancellations.reject', $logOrder2), [
            'admin_notes' => 'La orden ya fue preparada en cocina',
        ]);
        $this->assertEquals('rejected', $logOrder2->fresh()->status);
        $this->assertDatabaseHas('orders', ['id' => $order2->id]);
        $this->assertEquals(105.00, $this->table->fresh()->active_orders_total);

        // Waiter is informed in real time that the request was Rejected
        $this->actingAs($this->waiter1);
        $this->getJson(route('waiter.api.live'))
            ->assertJsonFragment([
                'id' => $logOrder2->id,
                'status' => 'rejected',
                'status_label' => 'Rechazada (Continúa activo)',
            ]);

        // Waiter sends a new request and Admin APPROVES it
        $this->delete(route('waiter.orders.delete', $order2), [
            'reason' => 'Cliente confirma cancelación autorizada',
        ]);
        $newLogOrder2 = \App\Models\CancellationLog::where('order_id', $order2->id)
            ->where('status', 'pending')
            ->first();

        $this->actingAs($this->admin);
        $this->post(route('admin.cancellations.approve', $newLogOrder2));

        // Now Order 2 is deleted, table total recalculated to $70.00, table still occupied because Order 1 remains
        $this->assertDatabaseMissing('orders', ['id' => $order2->id]);
        $this->assertEquals(70.00, $this->table->fresh()->active_orders_total);
        $this->assertEquals('occupied', $this->table->fresh()->status);

        // Now request & approve deletion of Order 1 as well -> Table has 0 active orders and becomes 'available'
        $this->actingAs($this->waiter1);
        $this->delete(route('waiter.orders.delete', $order1), [
            'reason' => 'Clientes se retiraron antes de preparar',
        ]);
        $logOrder1 = \App\Models\CancellationLog::where('order_id', $order1->id)->where('status', 'pending')->first();

        $this->actingAs($this->admin);
        $this->post(route('admin.cancellations.approve', $logOrder1));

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
        $this->actingAs($this->bartender);
        $barLive = $this->getJson(route('bar.api.orders'));
        $barLive->assertStatus(200)
            ->assertJsonFragment(['reason' => 'Justificación en tiempo real de prueba']);

        // 4. Admin Live Data API includes stats, orders and cancellations with justification
        $this->actingAs($this->admin);
        $adminLive = $this->getJson(route('admin.api.live'));
        $adminLive->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonFragment(['reason' => 'Justificación en tiempo real de prueba']);

        // 5. After 31 minutes, the cancellation notice disappears automatically from Kitchen and Bar KDS,
        //    while remaining permanently recorded in Admin's historical cancellations consultation!
        \App\Models\CancellationLog::query()->update([
            'created_at' => Carbon::now()->subMinutes(35),
            'updated_at' => Carbon::now()->subMinutes(35),
        ]);

        $this->actingAs($this->cook);
        $kitchenAfter30m = $this->getJson(route('kitchen.api.orders'));
        $this->assertEmpty($kitchenAfter30m->json('cancellations'));

        $this->actingAs($this->bartender);
        $barAfter30m = $this->getJson(route('bar.api.orders'));
        $this->assertEmpty($barAfter30m->json('cancellations'));

        // Still permanently registered in Admin (/admin/anulaciones) for historical consultations
        $this->actingAs($this->admin);
        $adminHistory = $this->get(route('admin.cancellations.index'));
        $adminHistory->assertStatus(200)->assertSee('Justificación en tiempo real de prueba');

        // Verify Admin can export the deletions/cancellations historical report to Excel (.csv)
        $exportCancelResponse = $this->get(route('admin.cancellations.export'));
        $exportCancelResponse->assertStatus(200);
        ob_start();
        $exportCancelResponse->sendContent();
        $cancelCsv = ob_get_clean();
        $this->assertStringContainsString('Justificación en tiempo real de prueba', $cancelCsv);
        $this->assertStringContainsString('Monto (S/.)', $cancelCsv);
    }

    public function test_admin_can_reserve_table_and_change_reservation_status_to_seated_no_show_or_cancelled(): void
    {
        $this->actingAs($this->admin);

        // 1. Admin creates a future reservation on Mesa 1 for TOMORROW (> 20 minutes away)
        // Table MUST remain 'available' (not blocked yet!) until 20 minutes before reservation date & time
        $tomorrow = Carbon::tomorrow()->toDateString();
        $futureResponse = $this->post(route('admin.reservations.store'), [
            'dining_table_id' => $this->table->id,
            'customer_name' => 'Reserva Futura Mañana',
            'customer_phone' => '900111222',
            'reservation_date' => $tomorrow,
            'reservation_time' => '20:00',
            'guests_count' => 4,
            'notes' => 'Reserva para mañana',
        ]);
        $futureResponse->assertRedirect();

        // Since it's tomorrow (> 20 min away), table is NOT blocked yet, no "Reservada" message on table card, and no 20m alert yet
        $this->assertEquals('available', $this->table->fresh()->status);
        $this->assertFalse($this->table->fresh()->isBlockedByReservation());
        $this->assertTrue($this->table->fresh()->canBeManagedBy($this->waiter1));

        $adminLiveBefore = $this->getJson(route('admin.api.live'));
        $this->assertEmpty($adminLiveBefore->json('imminent_reservations'));

        $this->actingAs($this->waiter1);
        $waiterDashBefore = $this->get(route('waiter.dashboard'));
        // Waiter can see the Reservations List on their dashboard, while the table card itself is not locked yet
        $waiterDashBefore->assertSee('Lista de Reservas de Mesas');
        $waiterDashBefore->assertSee('Reserva Futura Mañana');
        $waiterDashBefore->assertDontSee('🔒 Reservada (20m antes)');

        $this->actingAs($this->admin);

        // Verify that trying to create a reservation for a past date/time relative to Peru real-time clock is rejected
        $pastResponse = $this->post(route('admin.reservations.store'), [
            'dining_table_id' => $this->table->id,
            'customer_name' => 'Reserva Pasada Inválida',
            'customer_phone' => '900000000',
            'reservation_date' => Carbon::yesterday()->toDateString(),
            'reservation_time' => '12:00',
            'guests_count' => 2,
        ]);
        $pastResponse->assertSessionHasErrors('reservation_time');
        $this->assertDatabaseMissing('table_reservations', ['customer_name' => 'Reserva Pasada Inválida']);

        $futureRes = TableReservation::first();
        $this->patch(route('admin.reservations.status', $futureRes), [
            'status' => TableReservation::STATUS_CANCELLED,
        ]);

        // 2. Admin creates a reservation for TODAY within the 20-minute window (e.g., 10 minutes from now)
        $today = Carbon::today()->toDateString();
        $timeIn10Min = Carbon::now()->addMinutes(10)->format('H:i');

        $resResponse = $this->post(route('admin.reservations.store'), [
            'dining_table_id' => $this->table->id,
            'customer_name' => 'Jorge Mendoza',
            'customer_phone' => '999888777',
            'reservation_date' => $today,
            'reservation_time' => $timeIn10Min,
            'guests_count' => 4,
            'notes' => 'Mesa junto a la ventana',
        ]);
        $resResponse->assertRedirect();

        // Table must now be in state 'reserved' and blocked for waiters (since on that date and <= 20 min before reservation)
        $this->assertEquals('reserved', $this->table->fresh()->status);
        $this->assertTrue($this->table->fresh()->isBlockedByReservation());
        $this->assertFalse($this->table->fresh()->canBeManagedBy($this->waiter1));

        // Admin is immediately notified in real time via imminent_reservations in admin.api.live
        $adminLiveDuring20m = $this->getJson(route('admin.api.live'));
        $adminLiveDuring20m->assertStatus(200)
            ->assertJsonFragment([
                'customer_name' => 'Jorge Mendoza',
                'reservation_date' => $today,
                'reservation_time' => $timeIn10Min,
            ]);

        $this->assertDatabaseHas('table_reservations', [
            'dining_table_id' => $this->table->id,
            'customer_name' => 'Jorge Mendoza',
            'customer_phone' => '999888777',
            'reservation_date' => $today,
            'reservation_time' => $timeIn10Min,
            'guests_count' => 4,
            'status' => TableReservation::STATUS_RESERVED,
        ]);

        $reservation = TableReservation::latest('id')->first();

        // 3. Mark reservation as 'no_show' (No llegaron) -> frees the table
        $this->patch(route('admin.reservations.status', $reservation), [
            'status' => TableReservation::STATUS_NO_SHOW,
        ]);
        $this->assertEquals(TableReservation::STATUS_NO_SHOW, $reservation->fresh()->status);
        $this->assertEquals('available', $this->table->fresh()->status);

        // 4. Create another reservation within 20 minutes and mark as 'seated' (Recibido / Sentados)
        $this->post(route('admin.reservations.store'), [
            'dining_table_id' => $this->table->id,
            'customer_name' => 'Familia Silva',
            'customer_phone' => '944555666',
            'reservation_date' => $today,
            'reservation_time' => $timeIn10Min,
            'guests_count' => 4,
        ]);
        $this->assertEquals('reserved', $this->table->fresh()->status);

        $reservation3 = TableReservation::latest('id')->first();
        $this->patch(route('admin.reservations.status', $reservation3), [
            'status' => TableReservation::STATUS_SEATED,
        ]);
        $this->assertEquals(TableReservation::STATUS_SEATED, $reservation3->fresh()->status);
        $this->assertNotNull($reservation3->fresh()->resolved_at);
        // Once seated by Admin, table is unblocked so waiter can open their order, and Ficha de la Reserva stays visible
        $this->assertTrue($this->table->fresh()->canBeManagedBy($this->waiter1));
        $this->assertNotNull($this->table->fresh()->current_seated_reservation);
        $this->assertEquals('Familia Silva', $this->table->fresh()->current_seated_reservation->customer_name);

        // Waiter sees Ficha de Reserva and Tomar Pedido button on their dashboard
        $this->actingAs($this->waiter1);
        $waiterSeatedDash = $this->get(route('waiter.dashboard'));
        $waiterSeatedDash->assertStatus(200)
            ->assertSee('Ficha de Reserva')
            ->assertSee('Familia Silva')
            ->assertSee('Tomar Pedido');

        // Waiter takes an order for the seated table -> Ficha de Reserva remains visible while dining
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1],
            ],
        ]);
        $this->assertNotNull($this->table->fresh()->current_seated_reservation);

        // Once the table bill is charged (cobrada), the Ficha de Reserva closes and table becomes free
        $this->post(route('waiter.tables.pay', $this->table));
        $this->assertNull($this->table->fresh()->current_seated_reservation);
        $this->assertEquals('available', $this->table->fresh()->status);
    }

    public function test_system_records_user_activity_logs_and_makes_audit_table_only_visible_to_admin(): void
    {
        // 1. Waiter 1 creates an order -> action is recorded in activity_logs
        $this->actingAs($this->waiter1);
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1],
            ],
        ]);

        $order = Order::first();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->waiter1->id,
            'user_name' => 'Waiter 1',
            'user_role' => 'waiter',
            'action' => 'crear_comanda',
            'module' => 'Comandas',
            'target_ref' => $order->order_number,
        ]);

        // 2. Cook dispatches the order -> action is recorded in activity_logs
        $this->actingAs($this->cook);
        $this->post(route('kitchen.orders.dispatch', $order));

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->cook->id,
            'user_name' => 'Cook Chef',
            'user_role' => 'cook',
            'action' => 'despachar_cocina',
            'module' => 'Cocina (KDS)',
            'target_ref' => $order->order_number,
        ]);

        // 3. Non-admin users (Waiter, Cook) CANNOT access /admin/actividad
        $this->actingAs($this->waiter1);
        $this->get(route('admin.activity.index'))->assertRedirect(route('waiter.dashboard'));

        $this->actingAs($this->cook);
        $this->get(route('admin.activity.index'))->assertRedirect(route('kitchen.index'));

        // 4. Administrator CAN view /admin/actividad and export it to Excel
        $this->actingAs($this->admin);
        $adminActivityPage = $this->get(route('admin.activity.index'));
        $adminActivityPage->assertStatus(200)
            ->assertSee('Registro de Actividad y Auditoría de Usuarios')
            ->assertSee('Waiter 1')
            ->assertSee('Cook Chef')
            ->assertSee($order->order_number);

        $exportActivity = $this->get(route('admin.activity.export'));
        $exportActivity->assertStatus(200);
    }

    public function test_kitchen_cannot_view_bar_and_bar_cannot_view_kitchen_and_charge_buttons_only_show_when_ready(): void
    {
        // 1. Kitchen user (cook) cannot access Bar (/bar)
        $this->actingAs($this->cook);
        $this->get(route('bar.index'))->assertRedirect(route('kitchen.index'));

        // 2. Bar user (bartender) cannot access Kitchen (/cocina)
        $this->actingAs($this->bartender);
        $this->get(route('kitchen.index'))->assertRedirect(route('bar.index'));

        // 3. Waiter creates an order -> while status is 'cooking', table cannot be charged yet
        $this->actingAs($this->waiter1);
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1],
            ],
        ]);

        $order = Order::first();
        $this->assertFalse($this->table->fresh()->can_be_charged);

        $myOrdersWhileCooking = $this->get(route('waiter.my-orders'));
        $myOrdersWhileCooking->assertStatus(200)
            ->assertDontSee('Ver y Cobrar Cuenta de la Mesa');

        // 4. Cook dispatches the order -> now status is 'ready' ("Lista para servir") and charge button appears!
        $this->actingAs($this->cook);
        $this->post(route('kitchen.orders.dispatch', $order));
        $this->assertTrue($this->table->fresh()->can_be_charged);

        $this->actingAs($this->waiter1);
        $myOrdersWhenReady = $this->get(route('waiter.my-orders'));
        $myOrdersWhenReady->assertStatus(200)
            ->assertSee('Ver y Cobrar Cuenta de la Mesa');

        // 5. In the Waiter CUENTA view (/mozo/mesa/{table}/cuenta), there are NO buttons to delete dishes or cancel orders
        $billView = $this->get(route('waiter.tables.bill', $this->table));
        $billView->assertStatus(200)
            ->assertSee('Cobrar Cuenta y Liberar Mesa')
            ->assertDontSee('Anular Comanda')
            ->assertDontSee('Eliminar 1x Plato de la Cuenta');
    }

    public function test_admin_can_register_all_staff_roles_and_routes_are_strictly_restricted_by_role(): void
    {
        // 1. Admin registers a waiter, cook, bartender, and cashier via /admin/personal
        $this->actingAs($this->admin);
        $this->get(route('admin.staff.index'))->assertStatus(200)->assertSee('Registro y Gestión de Personal');

        $staffPayloads = [
            ['name' => 'Mozo Nuevo', 'email' => 'mozo.nuevo@test.com', 'password' => 'secret123', 'role' => 'waiter'],
            ['name' => 'Cocinero Nuevo', 'email' => 'cocinero.nuevo@test.com', 'password' => 'secret123', 'role' => 'cook'],
            ['name' => 'Bartender Nuevo', 'email' => 'bartender.nuevo@test.com', 'password' => 'secret123', 'role' => 'bartender'],
            ['name' => 'Cajero Nuevo', 'email' => 'cajero.nuevo@test.com', 'password' => 'secret123', 'role' => 'cashier'],
        ];

        foreach ($staffPayloads as $payload) {
            $this->post(route('admin.staff.store'), $payload)
                ->assertRedirect(route('admin.staff.index', ['role' => $payload['role']]));

            $this->assertDatabaseHas('users', [
                'email' => $payload['email'],
                'role' => $payload['role'],
            ]);
        }

        $cashier = User::where('email', 'cajero.nuevo@test.com')->firstOrFail();

        // 2. Admin can update a staff member's name and role
        $this->put(route('admin.staff.update', $cashier), [
            'name' => 'Cajero Principal',
            'email' => 'cajero.nuevo@test.com',
            'role' => 'cashier',
        ])->assertRedirect(route('admin.staff.index', ['role' => 'cashier']));

        $this->assertDatabaseHas('users', ['id' => $cashier->id, 'name' => 'Cajero Principal', 'role' => 'cashier']);

        // 3. Strict role-based route isolation:
        // Cashier can ONLY access /caja, blocked from /admin, /mozo, /cocina, /bar
        $this->actingAs($cashier);
        $this->get(route('cashier.index'))->assertStatus(200)->assertSee('Módulo de Caja');
        $this->get(route('cashier.api.live'))->assertStatus(200)->assertJson(['success' => true]);
        $this->get(route('admin.dashboard'))->assertRedirect(route('cashier.index'));
        $this->get(route('admin.staff.index'))->assertRedirect(route('cashier.index'));
        $this->get(route('waiter.dashboard'))->assertRedirect(route('cashier.index'));
        $this->get(route('kitchen.index'))->assertRedirect(route('cashier.index'));
        $this->get(route('bar.index'))->assertRedirect(route('cashier.index'));

        // Waiter, Cook, Bartender are ALL blocked from /caja
        $this->actingAs($this->waiter1);
        $this->get(route('cashier.index'))->assertRedirect(route('waiter.dashboard'));

        $this->actingAs($this->cook);
        $this->get(route('cashier.index'))->assertRedirect(route('kitchen.index'));

        $this->actingAs($this->bartender);
        $this->get(route('cashier.index'))->assertRedirect(route('bar.index'));
    }

    public function test_waiter_consolidated_payment_creates_cash_collection_and_cashier_accepts_into_caja_with_daily_report(): void
    {
        $cashier = User::create([
            'name' => 'Valeria Cajera',
            'email' => 'valeria.caja@test.com',
            'password' => bcrypt('caja123'),
            'role' => User::ROLE_CASHIER,
        ]);

        // 1. Waiter creates TWO separate orders on the same table (consolidated attention)
        $this->actingAs($this->waiter1);
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 1], // S/. 35.00
            ],
        ]);
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [
                ['dish_id' => $this->dish->id, 'quantity' => 2], // S/. 70.00
            ],
        ]);

        $orders = Order::orderBy('id')->get();
        $this->assertCount(2, $orders);

        // Kitchen dispatches both orders
        $this->actingAs($this->cook);
        foreach ($orders as $ord) {
            $this->post(route('kitchen.orders.dispatch', $ord));
        }

        // 2. Waiter charges the unified table bill (S/. 105.00)
        $this->actingAs($this->waiter1);
        $this->post(route('waiter.tables.pay', $this->table))
            ->assertRedirect(route('waiter.dashboard'));

        // A pending CashCollection is created linking waiter + both consolidated orders
        $collection = CashCollection::with('orders')->first();
        $this->assertNotNull($collection);
        $this->assertEquals(CashCollection::STATUS_PENDING, $collection->status);
        $this->assertEquals($this->waiter1->id, $collection->waiter_id);
        $this->assertNull($collection->cashier_id);
        $this->assertEquals(105.00, (float) $collection->amount);
        $this->assertEquals(2, $collection->orders_count);
        $this->assertCount(2, $collection->orders);
        $this->assertStringContainsString($orders[0]->order_number, $collection->order_numbers);
        $this->assertStringContainsString($orders[1]->order_number, $collection->order_numbers);

        // 3. Cashier views /caja and sees the pending waiter collection
        $this->actingAs($cashier);
        $this->get(route('cashier.index'))
            ->assertStatus(200)
            ->assertSee($collection->collection_code)
            ->assertSee($this->waiter1->name)
            ->assertSee('105.00')
            ->assertSee($orders[0]->order_number)
            ->assertSee($orders[1]->order_number);

        // 4. Cashier clicks "Aceptar Cobro e Ingresar a Caja"
        $this->post(route('cashier.collections.accept', $collection), [
            'payment_method' => 'yape_plin',
            'cashier_notes' => 'Verificado en Yape',
        ])->assertRedirect();

        $collection->refresh();
        $this->assertEquals(CashCollection::STATUS_RECEIVED, $collection->status);
        $this->assertEquals($cashier->id, $collection->cashier_id);
        $this->assertEquals('Valeria Cajera', $collection->cashier_name);
        $this->assertEquals('yape_plin', $collection->payment_method);
        $this->assertNotNull($collection->received_at);
        $this->assertEquals(2, $collection->orders()->count());

        // Activity log recorded the cashier acceptance
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $cashier->id,
            'action' => 'aceptar_ingreso_caja',
            'module' => 'Caja',
            'target_ref' => $collection->collection_code,
        ]);

        // 5. Daily Report & Excel Export include waiter, cashier, consolidated orders, and total
        $this->get(route('cashier.index'))
            ->assertStatus(200)
            ->assertSee('Ingresado a Caja')
            ->assertSee('Valeria Cajera')
            ->assertSee('Yape / Plin');

        $excelResponse = $this->get(route('cashier.report.export', ['date' => Carbon::today()->toDateString()]));
        $excelResponse->assertStatus(200);
        $csvContent = $excelResponse->streamedContent();
        $this->assertStringContainsString($collection->collection_code, $csvContent);
        $this->assertStringContainsString($this->waiter1->name, $csvContent);
        $this->assertStringContainsString('Valeria Cajera', $csvContent);
        $this->assertStringContainsString($orders[0]->order_number, $csvContent);
        $this->assertStringContainsString($orders[1]->order_number, $csvContent);
        $this->assertStringContainsString('105.00', $csvContent);
    }

    public function test_tips_distribution_30_70_and_pos_7000_limit_alerts(): void
    {
        $cashier = User::create([
            'name' => 'Cajera Tips',
            'email' => 'cajera.tips@test.com',
            'password' => bcrypt('caja123'),
            'role' => User::ROLE_CASHIER,
        ]);

        PosTerminal::ensureDefaults();
        $pos1 = PosTerminal::where('code', 'POS-01')->firstOrFail();
        $pos1->update(['assigned_waiter_id' => $this->waiter1->id]);

        // Seed a card collection of S/. 6,920.00 with S/. 100.00 tip on POS 1
        CashCollection::create([
            'collection_code' => 'COB-POS-001',
            'dining_table_id' => $this->table->id,
            'table_name' => $this->table->table_number,
            'waiter_id' => $this->waiter1->id,
            'waiter_name' => $this->waiter1->name,
            'cashier_id' => $cashier->id,
            'cashier_name' => $cashier->name,
            'amount' => 6820.00,
            'tip_amount' => 100.00, // total POS = 6920.00 (>= 6900 warning)
            'orders_count' => 1,
            'order_numbers' => 'CMD-POS-1',
            'status' => CashCollection::STATUS_RECEIVED,
            'payment_method' => 'tarjeta',
            'pos_terminal_id' => $pos1->id,
            'collected_at' => Carbon::now(),
            'received_at' => Carbon::now(),
        ]);

        // Waiter sees POS warning alert on dashboard
        $this->actingAs($this->waiter1);
        $this->get(route('waiter.dashboard'))
            ->assertStatus(200)
            ->assertSee('ALERTA POS: CERCA AL LÍMITE')
            ->assertSee('POS 1');

        // Cashier sees POS warning alert AND 10% restaurant / S/. 30 waiter common pool tips distribution
        // 100.00 tip -> 10.00 (10% restaurant), 90.00 net -> 30.00 pool for non-waiters (cook + bartender + cashier = 3 -> 10.00 each), 60.00 final for waiter
        $this->actingAs($cashier);
        $this->get(route('cashier.index'))
            ->assertStatus(200)
            ->assertSee('ALERTA POS: CERCA AL LÍMITE')
            ->assertSee('10.00')
            ->assertSee('30.00');

        // Dedicated Tips Revenue & Distribution view (/caja/propinas)
        $this->get(route('cashier.tips'))
            ->assertStatus(200)
            ->assertSee('Ingresos por Propinas (Tips) y Pozo Común')
            ->assertSee('10.00')
            ->assertSee('30.00')
            ->assertSee('60.00');

        // 80mm thermal ticket print view (auto-height, 80mm width)
        $collection = CashCollection::where('collection_code', 'COB-POS-001')->firstOrFail();
        $this->get(route('cashier.collections.print', $collection))
            ->assertStatus(200)
            ->assertSee('size: 80mm auto;')
            ->assertSee('COB-POS-001')
            ->assertSee('6,920.00');

        // Excel report includes tips summary (10% restaurant + S/. 30.00 pool)
        $csv = $this->get(route('cashier.report.export', ['date' => Carbon::today()->toDateString()]))->streamedContent();
        $this->assertStringContainsString('10% RESTAURANTE', $csv);
        $this->assertStringContainsString('POZO COMÚN (S/. 30.00 x 1 MOZO/S)', $csv);
        $this->assertStringContainsString('POS 1', $csv);

        // Waiter cannot charge another S/. 100 by card on POS 1 because 6920 + 100 = 7020 > 7000
        $this->actingAs($this->waiter1);
        $this->post(route('waiter.orders.store'), [
            'table_id' => $this->table->id,
            'items' => [['dish_id' => $this->dish->id, 'quantity' => 3]], // S/. 105.00
        ]);
        $this->post(route('waiter.tables.pay', $this->table), [
            'payment_method' => 'tarjeta',
            'pos_terminal_id' => $pos1->id,
            'tip_amount' => 10,
        ])->assertSessionHas('error');
    }
}
