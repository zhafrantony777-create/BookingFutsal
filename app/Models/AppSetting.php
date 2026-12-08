<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;
use Throwable;

#[Fillable(['key', 'value', 'label', 'updated_by'])]
class AppSetting extends Model
{
    use HasFactory;

    public const KEY_DP_PERCENTAGE = 'dp_percentage';
    public const KEY_PAYMENT_EXPIRY_MINUTES = 'payment_expiry_minutes';

    public const DEFAULT_DP_PERCENTAGE = 30;
    public const DEFAULT_PAYMENT_EXPIRY_MINUTES = 60;

    /**
     * Cache per request agar pembacaan berulang tidak memicu query berulang.
     *
     * @var array<string, string>|null
     */
    protected static ?array $settingsCache = null;

    protected static function booted(): void
    {
        static::saved(static function (): void {
            static::clearCache();
        });

        static::deleted(static function (): void {
            static::clearCache();
        });
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        $settings = static::loadAllSettings();

        if (array_key_exists($key, $settings)) {
            return $settings[$key];
        }

        return $default ?? static::builtInDefault($key);
    }

    public static function getInt(string $key, int $default): int
    {
        $value = static::getValue($key);

        if ($value === null || ! is_numeric($value)) {
            return $default;
        }

        return (int) $value;
    }

    public static function dpPercentage(): int
    {
        $percentage = static::getInt(self::KEY_DP_PERCENTAGE, self::DEFAULT_DP_PERCENTAGE);

        if ($percentage < 1 || $percentage > 100) {
            return self::DEFAULT_DP_PERCENTAGE;
        }

        return $percentage;
    }

    public static function paymentExpiryMinutes(): int
    {
        $minutes = static::getInt(self::KEY_PAYMENT_EXPIRY_MINUTES, self::DEFAULT_PAYMENT_EXPIRY_MINUTES);

        if ($minutes < 1) {
            return self::DEFAULT_PAYMENT_EXPIRY_MINUTES;
        }

        return $minutes;
    }

    public static function clearCache(): void
    {
        static::$settingsCache = null;
    }

    /**
     * @return array<string, string>
     */
    protected static function loadAllSettings(): array
    {
        if (static::$settingsCache !== null) {
            return static::$settingsCache;
        }

        try {
            if (! Schema::hasTable('app_settings')) {
                return static::$settingsCache = [];
            }

            /** @var array<string, string> $pairs */
            $pairs = static::query()
                ->pluck('value', 'key')
                ->map(fn ($value): string => (string) $value)
                ->all();

            return static::$settingsCache = $pairs;
        } catch (Throwable) {
            return [];
        }
    }

    protected static function builtInDefault(string $key): ?string
    {
        return match ($key) {
            self::KEY_DP_PERCENTAGE => (string) self::DEFAULT_DP_PERCENTAGE,
            self::KEY_PAYMENT_EXPIRY_MINUTES => (string) self::DEFAULT_PAYMENT_EXPIRY_MINUTES,
            default => null,
        };
    }
}
