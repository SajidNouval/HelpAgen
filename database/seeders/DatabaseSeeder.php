<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            ['name' => 'WiFi', 'description' => 'Instalasi dan konfigurasi jaringan WiFi.'],
            ['name' => 'Web Development', 'description' => 'Pembuatan dan pengembangan aplikasi web.'],
            ['name' => 'Jaringan', 'description' => 'Infrastruktur dan pemeliharaan jaringan.'],
            ['name' => 'Database', 'description' => 'Perancangan dan pengelolaan database.'],
        ])->mapWithKeys(fn (array $category) => [
            $category['name'] => Category::firstOrCreate(['name' => $category['name']], ['description' => $category['description']]),
        ]);

        User::create([
            'name' => 'Administrator',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'daily_effective_hours' => 8,
        ]);

        foreach ([
            ['name' => 'Staff Satu', 'email' => 'staff1@gmail.com', 'category_id' => $categories['WiFi']->id],
            ['name' => 'Staff Dua', 'email' => 'staff2@gmail.com', 'category_id' => $categories['Web Development']->id],
            ['name' => 'Staff Tiga', 'email' => 'staff3@gmail.com', 'category_id' => $categories['Jaringan']->id],
        ] as $staff) {
            User::create($staff + [
                'password' => Hash::make('password'),
                'role' => 'staff',
                'daily_effective_hours' => 8,
            ]);
        }

        foreach ([
            ['name' => 'Customer Satu', 'email' => 'customer1@gmail.com'],
            ['name' => 'Customer Dua', 'email' => 'customer2@gmail.com'],
        ] as $customer) {
            User::create($customer + [
                'password' => Hash::make('password'),
                'role' => 'customer',
                'daily_effective_hours' => 8,
            ]);
        }

        foreach ([
            ['holiday_date' => '2026-01-01', 'description' => 'Tahun Baru Masehi'],
            ['holiday_date' => '2026-08-17', 'description' => 'Hari Kemerdekaan Republik Indonesia'],
            ['holiday_date' => '2026-12-25', 'description' => 'Hari Raya Natal'],
        ] as $holiday) {
            Holiday::create($holiday);
        }
    }
}