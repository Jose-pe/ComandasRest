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
            'restaurant_name' => 'Pueblo Viejo',
            'timer_yellow_minutes' => 10,
            'timer_red_minutes' => 15,
        ]);

        // 1. Create Users for each role
        $admin1 = User::firstOrCreate([
            'email' => 'raul_sosa@puebloviejo.com',
        ], [
            'name' => 'Raul Sosa',
            'password' => Hash::make('ERaSoAd33'),
            'role' => 'admin',
        ]);


        $admin2 = User::firstOrCreate([
                    'email' => 'soporte@puebloviejo.com',
                ],[ 
                    'name' => 'Soporte Tecnico',
                    'password' => Hash::make('soportek23'),
                    'role' => 'admin',
                ]);


       

       

       

        // 2. Create Categories
       

        // 3. Create Dishes
       

      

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

     
    }
}
