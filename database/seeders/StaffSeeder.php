<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StaffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminUsername = env('ADMIN_USERNAME', 'admin');
        $adminPassword = env('ADMIN_PASSWORD', 'admin123');

        User::query()->updateOrCreate(
            ['name' => $adminUsername],
            [
                'email' => 'admin@bookingfutsal.test',
                'phone' => '081234567890',
                'role' => User::ROLE_ADMIN,
                'password' => Hash::make($adminPassword),
            ]
        );

        $cashierUsername = env('CASHIER_USERNAME', 'kasir');
        $cashierPassword = env('CASHIER_PASSWORD', 'kasir123');

        User::query()->updateOrCreate(
            ['name' => $cashierUsername],
            [
                'email' => 'kasir@bookingfutsal.test',
                'phone' => '081234567891',
                'role' => User::ROLE_CASHIER,
                'password' => Hash::make($cashierPassword),
            ]
        );
    }
}
