<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingSeeder extends Seeder
{
    /**
     * Seed default payment settings idempotently without overwriting admin updates.
     */
    public function run(): void
    {
        $defaults = [
            [
                'key' => AppSetting::KEY_DP_PERCENTAGE,
                'value' => (string) AppSetting::DEFAULT_DP_PERCENTAGE,
                'label' => 'Persentase DP (%)',
            ],
            [
                'key' => AppSetting::KEY_PAYMENT_EXPIRY_MINUTES,
                'value' => (string) AppSetting::DEFAULT_PAYMENT_EXPIRY_MINUTES,
                'label' => 'Batas Waktu Pembayaran (Menit)',
            ],
        ];

        foreach ($defaults as $setting) {
            AppSetting::query()->firstOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'label' => $setting['label'],
                ]
            );
        }

        AppSetting::clearCache();
    }
}
