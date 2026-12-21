<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Dish;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RestaurantSetting;
use App\Models\TableReservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 0. Ensure Settings exist
        RestaurantSetting::firstOrCreate([], [
            'restaurant_name' => 'ComandasRest',
            'timer_yellow_minutes' => 10,
            'timer_red_minutes' => 15,
        ]);

        // 1. Create Users for each role
        $admin = User::firstOrCreate([
            'email' => 'admin@restaurante.com',
        ], [
            'name' => 'Administrador General',
            'password' => Hash::make('admin123'),
            'role' => 'admin',
        ]);

        $waiter1 = User::firstOrCreate([
            'email' => 'mozo1@restaurante.com',
        ], [
            'name' => 'Carlos Mendoza (Mozo)',
            'password' => Hash::make('mozo123'),
            'role' => 'waiter',
        ]);

        $waiter2 = User::firstOrCreate([
            'email' => 'mozo2@restaurante.com',
        ], [
            'name' => 'Sofía Navarro (Moza)',
            'password' => Hash::make('mozo123'),
            'role' => 'waiter',
        ]);

        $cook = User::firstOrCreate([
            'email' => 'cocina@restaurante.com',
        ], [
            'name' => 'Chef Mateo Rivas (Cocina)',
            'password' => Hash::make('cocina123'),
            'role' => 'cook',
        ]);

        $bartender = User::firstOrCreate([
            'email' => 'bar@restaurante.com',
        ], [
            'name' => 'Lucas Morales (Bar)',
            'password' => Hash::make('bar123'),
            'role' => 'bartender',
        ]);

        $cashier = User::firstOrCreate([
            'email' => 'caja@restaurante.com',
        ], [
            'name' => 'Valeria Torres (Cajera)',
            'password' => Hash::make('caja123'),
            'role' => 'cashier',
        ]);

        // 2. Create Categories
        $categoriesData = [
            ['name' => 'Entradas y Aperitivos', 'icon' => '🥗', 'destination' => 'kitchen', 'sort_order' => 1],
            ['name' => 'Platos Fuertes & Carnes', 'icon' => '🥩', 'destination' => 'kitchen', 'sort_order' => 2],
            ['name' => 'Pastas & Especialidades', 'icon' => '🍝', 'destination' => 'kitchen', 'sort_order' => 3],
            ['name' => 'Pescados & Mariscos', 'icon' => '🐟', 'destination' => 'kitchen', 'sort_order' => 4],
            ['name' => 'Bebidas y Cócteles', 'icon' => '🍹', 'destination' => 'bar', 'sort_order' => 5],
            ['name' => 'Postres Artesanales', 'icon' => '🍰', 'destination' => 'kitchen', 'sort_order' => 6],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $categories[$c['name']] = Category::create($c);
        }

        // 3. Create Dishes
        $dishesData = [
            // Entradas
            [
                'category_id' => $categories['Entradas y Aperitivos']->id,
                'name' => 'Ceviche Clásico de Pescado',
                'description' => 'Trozos de pescado fresco marinados en zumo de lima, cebolla roja, cilantro, choclo y camote glaseado.',
                'price' => 38.00,
                'estimated_minutes' => 10,
                'is_available' => true,
            ],
            [
                'category_id' => $categories['Entradas y Aperitivos']->id,
                'name' => 'Tequeños con Guacamole Casero',
                'description' => '8 crujientes tequeños rellenos de queso andino derretido acompañados de guacamole tradicional.',
                'price' => 24.00,
                'estimated_minutes' => 8,
                'is_available' => true,
            ],
            [
                'category_id' => $categories['Entradas y Aperitivos']->id,
                'name' => 'Bruschettas Mediterráneas',
                'description' => 'Pan rústico tostado al carbón con tomates confitados, albahaca fresca y aceite de oliva virgen.',
                'price' => 26.50,
                'estimated_minutes' => 7,
                'is_available' => true,
            ],

            // Platos Fuertes
            [
                'category_id' => $categories['Platos Fuertes & Carnes']->id,
                'name' => 'Lomo Saltado Criollo',
                'description' => 'Fino lomo fino flambeado al wok con cebolla, tomate, ají amarillo, servido con papas crocantes y arroz.',
                'price' => 48.00,
                'estimated_minutes' => 14,
                'is_available' => true,
            ],
            [
                'category_id' => $categories['Platos Fuertes & Carnes']->id,
                'name' => 'Bife de Chorizo a la Parrilla (350g)',
                'description' => 'Corte selecto madurado a la parrilla con mantequilla de hierbas, vegetales asados y papas rústicas.',
                'price' => 68.00,
                'estimated_minutes' => 18,
                'is_available' => true,
            ],
            [
                'category_id' => $categories['Platos Fuertes & Carnes']->id,
                'name' => 'Costillas BBQ Glaseadas',
                'description' => 'Costillas tiernas cocidas a baja temperatura con salsa barbacoa casera y ensalada coleslaw.',
                'price' => 52.00,
                'estimated_minutes' => 16,
                'is_available' => true,
            ],

            // Pastas
            [
                'category_id' => $categories['Pastas & Especialidades']->id,
                'name' => 'Fettuccine a la Huancaína con Lomo',
                'description' => 'Pasta al dente bañada en cremosa salsa huancaína con dados de lomo fino salteados.',
                'price' => 46.00,
                'estimated_minutes' => 12,
                'is_available' => true,
            ],
            [
                'category_id' => $categories['Pastas & Especialidades']->id,
                'name' => 'Ravioles de Ricotta y Espinaca',
                'description' => 'Ravioles artesanales con salsa de pomodoro italiano, queso parmesano gratinado y albahaca.',
                'price' => 39.00,
                'estimated_minutes' => 11,
                'is_available' => true,
            ],

            // Pescados
            [
                'category_id' => $categories['Pescados & Mariscos']->id,
                'name' => 'Salmón Grillado con Salsa de Eneldo',
                'description' => 'Filete de salmón noruego a la plancha con puré rústico y espárragos salteados.',
                'price' => 58.00,
                'estimated_minutes' => 15,
                'is_available' => true,
            ],
            [
                'category_id' => $categories['Pescados & Mariscos']->id,
                'name' => 'Arroz con Mariscos a la Chalaca',
                'description' => 'Arroz meloso con langostinos, calamares y conchas en aderezo de ají panca y vino blanco.',
                'price' => 45.00,
                'estimated_minutes' => 14,
                'is_available' => true,
            ],

            // Bebidas
            [
                'category_id' => $categories['Bebidas y Cócteles']->id,
                'name' => 'Pisco Sour Tradicional',
                'description' => 'Pisco quebranta, jugo fresco de lima, jarabe de goma, clara de huevo y gotas de amargo de angostura.',
                'price' => 25.00,
                'estimated_minutes' => 4,
                'is_available' => true,
            ],
            [
                'category_id' => $categories['Bebidas y Cócteles']->id,
                'name' => 'Limonada de Hierbabuena Frozen',
                'description' => 'Refrescante limonada frappé con hojas frescas de hierbabuena.',
                'price' => 14.00,
                'estimated_minutes' => 3,
                'is_available' => true,
            ],
            [
                'category_id' => $categories['Bebidas y Cócteles']->id,
                'name' => 'Copa de Vino Tinto Reserva',
                'description' => 'Malbec argentino cosecha seleccionada.',
                'price' => 28.00,
                'estimated_minutes' => 2,
                'is_available' => true,
            ],

            // Postres
            [
                'category_id' => $categories['Postres Artesanales']->id,
                'name' => 'Volcán de Chocolate con Helado',
                'description' => 'Coulant tibio de chocolate amargo al 70% con centro líquido y helado de vainilla artesanal.',
                'price' => 22.00,
                'estimated_minutes' => 8,
                'is_available' => true,
            ],
            [
                'category_id' => $categories['Postres Artesanales']->id,
                'name' => 'Cheesecake de Frutos Rojos',
                'description' => 'Base crujiente de galleta con crema de queso horneada y coulis de frambuesas silvestres.',
                'price' => 20.00,
                'estimated_minutes' => 3,
                'is_available' => true,
            ],
        ];

        $dishes = [];
        foreach ($dishesData as $d) {
            $dish = Dish::create($d);
            $dishes[$dish->name] = $dish;
        }

        // 4. Create Tables
        $tables = [
            DiningTable::create(['table_number' => 'Mesa 1', 'capacity' => 2, 'status' => 'occupied']),
            DiningTable::create(['table_number' => 'Mesa 2', 'capacity' => 4, 'status' => 'occupied']),
            DiningTable::create(['table_number' => 'Mesa 3', 'capacity' => 4, 'status' => 'occupied']),
            DiningTable::create(['table_number' => 'Mesa 4', 'capacity' => 6, 'status' => 'available']),
            DiningTable::create(['table_number' => 'Mesa 5', 'capacity' => 4, 'status' => 'reserved']),
            DiningTable::create(['table_number' => 'Mesa 6', 'capacity' => 8, 'status' => 'available']),
            DiningTable::create(['table_number' => 'Terraza 1', 'capacity' => 4, 'status' => 'available']),
            DiningTable::create(['table_number' => 'Terraza 2', 'capacity' => 4, 'status' => 'available']),
            DiningTable::create(['table_number' => 'Barra 1', 'capacity' => 1, 'status' => 'available']),
            DiningTable::create(['table_number' => 'Barra 2', 'capacity' => 1, 'status' => 'available']),
        ];

        // Sample Active Reservation on Mesa 5 (within 20-minute window)
        TableReservation::create([
            'dining_table_id' => $tables[4]->id,
            'customer_name' => 'Alberto Rodríguez',
            'customer_phone' => '987 654 321',
            'reservation_date' => Carbon::today()->toDateString(),
            'reservation_time' => Carbon::now()->addMinutes(15)->format('H:i'),
            'guests_count' => 4,
            'status' => TableReservation::STATUS_RESERVED,
            'notes' => 'Cena de aniversario',
        ]);

        // 5. Create Sample Orders
        // -------------------------------------------------------------------------------------------------
        // DEMO FEATURE: MESA 1 HAS TWO SEPARATE ORDERS! ($62.00 + $39.00 = $101.00 total)
        // In kitchen they show SEPARATELY.
        // For waiter Carlos, they unify to sum the total of the table!

        // Order 1 for Mesa 1: Created 4 mins ago -> WHITE (1-10 min) (En curso / En cocina & Bar)
        $order1 = Order::create([
            'order_number' => 'CMD-101',
            'dining_table_id' => $tables[0]->id,
            'table_name' => 'Mesa 1',
            'user_id' => $waiter1->id,
            'status' => Order::STATUS_COOKING,
            'notes' => 'Primera ronda: Entradas y Bebidas',
            'total' => 101.00,
            'created_at' => Carbon::now()->subMinutes(4)->subSeconds(15),
            'updated_at' => Carbon::now()->subMinutes(4)->subSeconds(15),
        ]);
        OrderItem::create([
            'order_id' => $order1->id,
            'dish_id' => $dishes['Tequeños con Guacamole Casero']->id,
            'dish_name' => $dishes['Tequeños con Guacamole Casero']->name,
            'destination' => 'kitchen',
            'price' => 24.00,
            'quantity' => 1,
            'notes' => 'Servir bien calientes',
        ]);
        OrderItem::create([
            'order_id' => $order1->id,
            'dish_id' => $dishes['Ceviche Clásico de Pescado']->id,
            'dish_name' => $dishes['Ceviche Clásico de Pescado']->name,
            'destination' => 'kitchen',
            'price' => 38.00,
            'quantity' => 1,
            'notes' => 'Ají aparte por favor',
        ]);
        OrderItem::create([
            'order_id' => $order1->id,
            'dish_id' => $dishes['Pisco Sour Tradicional']->id,
            'dish_name' => $dishes['Pisco Sour Tradicional']->name,
            'destination' => 'bar',
            'price' => 25.00,
            'quantity' => 1,
            'notes' => 'Poco hielo',
        ]);
        OrderItem::create([
            'order_id' => $order1->id,
            'dish_id' => $dishes['Limonada de Hierbabuena Frozen']->id,
            'dish_name' => $dishes['Limonada de Hierbabuena Frozen']->name,
            'destination' => 'bar',
            'price' => 14.00,
            'quantity' => 1,
            'notes' => 'Con stevia',
        ]);

        // Order 1B for Mesa 1 (Second order added to same table): Created 2 mins ago -> WHITE
        $order1B = Order::create([
            'order_number' => 'CMD-104',
            'dining_table_id' => $tables[0]->id,
            'table_name' => 'Mesa 1',
            'user_id' => $waiter1->id,
            'status' => Order::STATUS_COOKING,
            'notes' => 'Segunda ronda: Pasta adicional',
            'total' => 39.00,
            'created_at' => Carbon::now()->subMinutes(2),
            'updated_at' => Carbon::now()->subMinutes(2),
        ]);
        OrderItem::create([
            'order_id' => $order1B->id,
            'dish_id' => $dishes['Ravioles de Ricotta y Espinaca']->id,
            'dish_name' => $dishes['Ravioles de Ricotta y Espinaca']->name,
            'price' => 39.00,
            'quantity' => 1,
            'notes' => 'Extra queso parmesano',
        ]);

        // Order 2 for Mesa 2: Created 12 mins ago -> YELLOW (10-15 min) (En curso / En cocina)
        $order2 = Order::create([
            'order_number' => 'CMD-102',
            'dining_table_id' => $tables[1]->id,
            'table_name' => 'Mesa 2',
            'user_id' => $waiter2->id,
            'status' => Order::STATUS_COOKING,
            'notes' => 'Mesa ejecutiva con prisa.',
            'total' => 116.00,
            'created_at' => Carbon::now()->subMinutes(12)->subSeconds(40),
            'updated_at' => Carbon::now()->subMinutes(12)->subSeconds(40),
        ]);
        OrderItem::create([
            'order_id' => $order2->id,
            'dish_id' => $dishes['Bife de Chorizo a la Parrilla (350g)']->id,
            'dish_name' => $dishes['Bife de Chorizo a la Parrilla (350g)']->name,
            'price' => 68.00,
            'quantity' => 1,
            'notes' => 'Término medio estricto',
        ]);
        OrderItem::create([
            'order_id' => $order2->id,
            'dish_id' => $dishes['Lomo Saltado Criollo']->id,
            'dish_name' => $dishes['Lomo Saltado Criollo']->name,
            'price' => 48.00,
            'quantity' => 1,
            'notes' => 'Poco arroz, más papas',
        ]);

        // Order 3 for Mesa 3: Created 18 mins ago -> RED (>15 min) (En curso / En cocina)
        $order3 = Order::create([
            'order_number' => 'CMD-103',
            'dining_table_id' => $tables[2]->id,
            'table_name' => 'Mesa 3',
            'user_id' => $waiter1->id,
            'status' => Order::STATUS_COOKING,
            'notes' => 'URGENTE: Ya consultaron por su pedido.',
            'total' => 104.00,
            'created_at' => Carbon::now()->subMinutes(18)->subSeconds(20),
            'updated_at' => Carbon::now()->subMinutes(18)->subSeconds(20),
        ]);
        OrderItem::create([
            'order_id' => $order3->id,
            'dish_id' => $dishes['Fettuccine a la Huancaína con Lomo']->id,
            'dish_name' => $dishes['Fettuccine a la Huancaína con Lomo']->name,
            'price' => 46.00,
            'quantity' => 1,
            'notes' => 'Extra queso',
        ]);
        OrderItem::create([
            'order_id' => $order3->id,
            'dish_id' => $dishes['Salmón Grillado con Salsa de Eneldo']->id,
            'dish_name' => $dishes['Salmón Grillado con Salsa de Eneldo']->name,
            'price' => 58.00,
            'quantity' => 1,
            'notes' => 'Sin sal añadida',
        ]);

        // Order 4: Ready to serve order (Listas para servir)
        $order4 = Order::create([
            'order_number' => 'CMD-100',
            'dining_table_id' => $tables[2]->id, // Also on Mesa 3!
            'table_name' => 'Mesa 3',
            'user_id' => $waiter1->id,
            'status' => Order::STATUS_READY, // "Listas para servir"
            'notes' => 'Bebidas ya listas',
            'total' => 25.00,
            'created_at' => Carbon::now()->subMinutes(10),
            'updated_at' => Carbon::now()->subMinutes(2),
            'dispatched_at' => Carbon::now()->subMinutes(2),
        ]);
        OrderItem::create([
            'order_id' => $order4->id,
            'dish_id' => $dishes['Pisco Sour Tradicional']->id,
            'dish_name' => $dishes['Pisco Sour Tradicional']->name,
            'price' => 25.00,
            'quantity' => 1,
        ]);

        // Order 5: Already Paid Order (Cobradas)
        $order5 = Order::create([
            'order_number' => 'CMD-099',
            'dining_table_id' => $tables[3]->id, // Mesa 4 (which is already free / available)
            'table_name' => 'Mesa 4',
            'user_id' => $waiter1->id,
            'status' => Order::STATUS_PAID, // "Cobradas"
            'notes' => 'Cobrado con tarjeta',
            'total' => 42.00,
            'created_at' => Carbon::now()->subHours(2),
            'updated_at' => Carbon::now()->subHours(1),
            'dispatched_at' => Carbon::now()->subHours(1)->subMinutes(30),
            'paid_at' => Carbon::now()->subHours(1),
        ]);
        OrderItem::create([
            'order_id' => $order5->id,
            'dish_id' => $dishes['Volcán de Chocolate con Helado']->id,
            'dish_name' => $dishes['Volcán de Chocolate con Helado']->name,
            'price' => 22.00,
            'quantity' => 1,
        ]);
        OrderItem::create([
            'order_id' => $order5->id,
            'dish_id' => $dishes['Cheesecake de Frutos Rojos']->id,
            'dish_name' => $dishes['Cheesecake de Frutos Rojos']->name,
            'price' => 20.00,
            'quantity' => 1,
        ]);

        // 6. Seed Sample System Activity / Audit Logs for Administrator Consultation
        ActivityLog::record(
            'iniciar_sesion',
            'Autenticación',
            "El usuario {$admin->name} ({$admin->email}) inició sesión en el sistema.",
            'User',
            $admin->email,
            $admin
        );
        ActivityLog::record(
            'crear_reserva',
            'Mesas y Reservas',
            'Registró reserva en Mesa 5 para Alberto Rodríguez (4 comensales).',
            'TableReservation',
            'Mesa 5',
            $admin
        );
        ActivityLog::record(
            'crear_comanda',
            'Comandas',
            'Registró la comanda CMD-101 en Mesa 1 por S/. 101.00.',
            'Order',
            'CMD-101',
            $waiter1
        );
        ActivityLog::record(
            'crear_comanda',
            'Comandas',
            'Registró la comanda CMD-102 en Mesa 2 por S/. 116.00.',
            'Order',
            'CMD-102',
            $waiter2
        );
        ActivityLog::record(
            'despachar_cocina',
            'Cocina (KDS)',
            'Despachó los platos de cocina de la comanda CMD-100 (Mesa 3).',
            'Order',
            'CMD-100',
            $cook
        );
        ActivityLog::record(
            'cobrar_cuenta_mesa',
            'Comandas',
            'Cobró la comanda CMD-099 de Mesa 4 por S/. 42.00 y liberó la mesa.',
            'DiningTable',
            'Mesa 4',
            $waiter1
        );
    }
}
