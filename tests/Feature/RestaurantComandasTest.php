<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Order;
use App\Models\OrderItem;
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

    public function test_waiter_can_create_order(): void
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

        $this->assertDatabaseHas('orders', [
            'dining_table_id' => $this->table->id,
            'user_id' => $this->waiter1->id,
            'total' => 70.00,
            'status' => 'pending',
            'notes' => 'Comensal alérgico al maní',
        ]);

        $this->assertDatabaseHas('order_items', [
            'dish_id' => $this->dish->id,
            'quantity' => 2,
            'notes' => 'Ají aparte',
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
            'status' => 'pending',
            'total' => 35.00,
        ]);

        // Order belonging to Waiter 2
        $order2 = Order::create([
            'order_number' => 'CMD-002',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter2->id,
            'status' => 'pending',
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
            'status' => 'cooking',
            'total' => 35.00,
        ]);

        $this->actingAs($this->cook);

        $response = $this->get(route('kitchen.index'));
        $response->assertStatus(200);
        $response->assertSee('Pantalla de Cocina (KDS)');

        // Dispatch order
        $dispatchResponse = $this->post(route('kitchen.orders.dispatch', $order));
        $dispatchResponse->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'ready',
        ]);
    }

    public function test_traffic_light_color_logic_by_elapsed_time(): void
    {
        // 1. Order created 5 minutes ago -> WHITE (1 to 10 min)
        $orderWhite = Order::create([
            'order_number' => 'CMD-WHITE',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => 'pending',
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
            'status' => 'pending',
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
            'status' => 'pending',
            'total' => 35.00,
            'created_at' => Carbon::now()->subMinutes(18),
            'updated_at' => Carbon::now()->subMinutes(18),
        ]);
        $this->assertEquals('red', $orderRed->timer_status);
    }

    public function test_kitchen_api_returns_json_for_realtime_polling(): void
    {
        $order = Order::create([
            'order_number' => 'CMD-API-1',
            'dining_table_id' => $this->table->id,
            'table_name' => 'Mesa 1',
            'user_id' => $this->waiter1->id,
            'status' => 'pending',
            'total' => 35.00,
            'created_at' => Carbon::now()->subMinutes(6),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'dish_id' => $this->dish->id,
            'dish_name' => $this->dish->name,
            'price' => 35.00,
            'quantity' => 1,
            'notes' => 'Poco picante',
        ]);

        $this->actingAs($this->cook);

        $response = $this->getJson(route('kitchen.api.orders'));
        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonFragment([
                'order_number' => 'CMD-API-1',
                'timer_status' => 'white',
            ]);
    }
}
