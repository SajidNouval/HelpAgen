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
        $wifi = Category::create(['name' => 'WiFi', 'description' => 'Instalasi dan konfigurasi jaringan WiFi.']);
        $webDevelopment = Category::create(['name' => 'Web Development', 'description' => 'Pembuatan dan pengembangan aplikasi web.']);
        $network = Category::create(['name' => 'Jaringan', 'description' => 'Infrastruktur dan pemeliharaan jaringan.']);

        User::create([
            'name' => 'Admin Helpagen',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'daily_effective_hours' => 8,
        ]);

        foreach ([
            ['name' => 'Budi Santoso', 'email' => 'bud@gmail.com', 'category_ids' => [$wifi->id]],
            ['name' => 'Siti Rahma', 'email' => 'siti@gmail.com', 'category_ids' => [$webDevelopment->id]],
            ['name' => 'Andi Wijaya', 'email' => 'andi@gmail.com', 'category_ids' => [$network->id]],
        ] as $staffData) {
            $staff = User::create([
                'name' => $staffData['name'],
                'email' => $staffData['email'],
                'password' => Hash::make('password'),
                'role' => 'staff',
                'daily_effective_hours' => 8,
            ]);
            $staff->categories()->sync($staffData['category_ids']);
        }

        foreach ([
            ['name' => 'PT Maju Jaya', 'email' => 'majujaya@gmail.com'],
            ['name' => 'PT Mundur Jaya', 'email' => 'mundurjaya@gmail.com'],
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
