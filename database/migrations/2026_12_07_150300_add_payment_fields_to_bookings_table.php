<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('bookings', 'dp_percentage')) {
                $table->unsignedTinyInteger('dp_percentage')->default(30)->after('total_price');
            }

            if (! Schema::hasColumn('bookings', 'dp_amount')) {
                $table->unsignedInteger('dp_amount')->default(0)->after('dp_percentage');
            }

            if (! Schema::hasColumn('bookings', 'paid_amount')) {
                $table->unsignedInteger('paid_amount')->default(0)->after('dp_amount');
            }

            if (! Schema::hasColumn('bookings', 'remaining_amount')) {
                $table->unsignedInteger('remaining_amount')->default(0)->after('paid_amount');
            }

            if (! Schema::hasColumn('bookings', 'payment_expires_at')) {
                $table->dateTime('payment_expires_at')->nullable()->after('status');
            }
        });

        $defaultDpPercentage = 30;
        if (Schema::hasTable('app_settings')) {
            $configuredDp = DB::table('app_settings')
                ->where('key', 'dp_percentage')
                ->value('value');

            if (is_numeric($configuredDp) && (int) $configuredDp >= 1 && (int) $configuredDp <= 100) {
                $defaultDpPercentage = (int) $configuredDp;
            }
        }

        // Backfill aman untuk data booking yang sudah ada tanpa mengubah status booking lama.
        DB::table('bookings')
            ->select(['id', 'total_price', 'paid_amount'])
            ->orderBy('id')
            ->chunkById(100, function ($bookings) use ($defaultDpPercentage): void {
                foreach ($bookings as $booking) {
                    $totalPrice = max(0, (int) $booking->total_price);
                    $paidAmount = max(0, (int) $booking->paid_amount);
                    $dpAmount = (int) round(($totalPrice * $defaultDpPercentage) / 100);
                    $remainingAmount = max(0, $totalPrice - $paidAmount);

                    DB::table('bookings')
                        ->where('id', $booking->id)
                        ->update([
                            'dp_percentage' => $defaultDpPercentage,
                            'dp_amount' => $dpAmount,
                            'remaining_amount' => $remainingAmount,
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $columnsToDrop = array_values(array_filter([
                'dp_percentage',
                'dp_amount',
                'paid_amount',
                'remaining_amount',
                'payment_expires_at',
            ], fn (string $column): bool => Schema::hasColumn('bookings', $column)));

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
