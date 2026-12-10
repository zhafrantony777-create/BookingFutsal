<?php

namespace Database\Seeders;

use App\Models\Court;
use Illuminate\Database\Seeder;

class CourtSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $courts = [
            [
                'name' => 'Lapangan A',
                'description' => 'Lapangan futsal standar interlok dengan kualitas rumput/lantai terbaik dan pencahayaan terang.',
                'price_per_hour' => 110000,
                'status' => Court::STATUS_ACTIVE,
            ],
            [
                'name' => 'Lapangan B',
                'description' => 'Lapangan futsal indoor standar turnamen dengan sirkulasi udara nyaman dan fasilitas lengkap.',
                'price_per_hour' => 110000,
                'status' => Court::STATUS_ACTIVE,
            ],
        ];

        foreach ($courts as $courtData) {
            Court::query()->updateOrCreate(
                ['name' => $courtData['name']],
                [
                    'description' => $courtData['description'],
                    'price_per_hour' => $courtData['price_per_hour'],
                    'status' => $courtData['status'],
                ]
            );
        }
    }
}
