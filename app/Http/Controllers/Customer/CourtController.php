<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CourtController extends Controller
{
    public function index(): View
    {
        $hasCourtsTable = Schema::hasTable('courts');

        return view('customer.courts.index', [
            'courts' => $this->getCourts($hasCourtsTable),
            'hasCourtsDataSource' => $hasCourtsTable,
        ]);
    }

    public function show(string $court): View
    {
        if (! Schema::hasTable('courts')) {
            abort(404);
        }

        $courtModelClass = 'App\\Models\\Court';

        if (class_exists($courtModelClass)) {
            $record = $courtModelClass::query()->findOrFail($court);
        } else {
            $record = DB::table('courts')->where('id', $court)->first();

            if (! $record) {
                abort(404);
            }
        }

        $bookingRouteName = $this->resolveFirstAvailableRoute([
            'customer.bookings.create',
            'bookings.create',
        ]);

        $mappedCourt = $this->mapCourt($record);

        $bookingCreateUrl = null;
        if ($bookingRouteName !== null && $mappedCourt['is_bookable']) {
            $bookingCreateUrl = route($bookingRouteName, ['court' => $mappedCourt['id']]);
        }

        return view('customer.courts.show', [
            'court' => $mappedCourt,
            'bookingCreateUrl' => $bookingCreateUrl,
        ]);
    }

    private function getCourts(bool $hasCourtsTable): Collection
    {
        if (! $hasCourtsTable) {
            return collect();
        }

        $courtModelClass = 'App\\Models\\Court';
        $query = class_exists($courtModelClass)
            ? $courtModelClass::query()
            : DB::table('courts');

        if (Schema::hasColumn('courts', 'name')) {
            $query->orderBy('name');
        }

        return $query->get()->map(fn (object|array $court): array => $this->mapCourt($court));
    }

    /**
     * @return array{
     *     id: int|string|null,
     *     name: string,
     *     description: ?string,
     *     image_url: ?string,
     *     price_per_hour: ?float,
     *     status_key: string,
     *     status_label: string,
     *     status_badge_class: string,
     *     is_bookable: bool,
     *     facilities: list<string>
     * }
     */
    private function mapCourt(object|array $court): array
    {
        $imagePath = data_get($court, 'image')
            ?? data_get($court, 'photo')
            ?? data_get($court, 'photo_path')
            ?? data_get($court, 'thumbnail');

        $imageUrl = $this->resolveImageUrl($imagePath);

        $price = data_get($court, 'price_per_hour')
            ?? data_get($court, 'hourly_price')
            ?? data_get($court, 'price');

        $description = data_get($court, 'description')
            ?? data_get($court, 'short_description');

        $statusInfo = $this->resolveStatusInfo($court);
        $facilities = $this->resolveFacilities($court);

        return [
            'id' => data_get($court, 'id'),
            'name' => (string) (data_get($court, 'name') ?? 'Lapangan'),
            'description' => is_string($description) && trim($description) !== '' ? trim($description) : null,
            'image_url' => $imageUrl,
            'price_per_hour' => is_numeric($price) ? (float) $price : null,
            'status_key' => $statusInfo['key'],
            'status_label' => $statusInfo['label'],
            'status_badge_class' => $statusInfo['badge_class'],
            'is_bookable' => $statusInfo['is_bookable'],
            'facilities' => $facilities,
        ];
    }

    private function resolveImageUrl(mixed $imagePath): ?string
    {
        if (! is_string($imagePath) || trim($imagePath) === '') {
            return null;
        }

        $trimmed = trim($imagePath);

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://') || str_starts_with($trimmed, '/')) {
            return $trimmed;
        }

        if (str_starts_with($trimmed, 'storage/') || file_exists(public_path($trimmed))) {
            return asset($trimmed);
        }

        return Storage::url($trimmed);
    }

    /**
     * @return array{
     *     key: string,
     *     label: string,
     *     badge_class: string,
     *     is_bookable: bool
     * }
     */
    private function resolveStatusInfo(object|array $court): array
    {
        $rawStatus = data_get($court, 'status');
        $isActiveFlag = data_get($court, 'is_active');

        if ($rawStatus !== null && trim((string) $rawStatus) !== '') {
            $normalized = strtolower(trim((string) $rawStatus));

            if (in_array($normalized, ['maintenance', 'perbaikan'], true)) {
                return [
                    'key' => 'maintenance',
                    'label' => 'Perawatan',
                    'badge_class' => 'text-bg-warning',
                    'is_bookable' => false,
                ];
            }

            if (in_array($normalized, ['inactive', 'nonaktif', 'unavailable', 'disabled', 'tidak aktif'], true)) {
                return [
                    'key' => 'inactive',
                    'label' => 'Tidak Aktif',
                    'badge_class' => 'text-bg-secondary',
                    'is_bookable' => false,
                ];
            }

            if (in_array($normalized, ['active', 'aktif', 'available', 'tersedia'], true)) {
                if ($isActiveFlag !== null && ! (bool) $isActiveFlag) {
                    return [
                        'key' => 'inactive',
                        'label' => 'Tidak Aktif',
                        'badge_class' => 'text-bg-secondary',
                        'is_bookable' => false,
                    ];
                }

                return [
                    'key' => 'active',
                    'label' => 'Tersedia',
                    'badge_class' => 'bf-badge-active',
                    'is_bookable' => true,
                ];
            }

            return [
                'key' => $normalized,
                'label' => ucwords(str_replace('_', ' ', $normalized)),
                'badge_class' => 'text-bg-secondary',
                'is_bookable' => false,
            ];
        }

        if ($isActiveFlag !== null) {
            if ((bool) $isActiveFlag) {
                return [
                    'key' => 'active',
                    'label' => 'Tersedia',
                    'badge_class' => 'bf-badge-active',
                    'is_bookable' => true,
                ];
            }

            return [
                'key' => 'inactive',
                'label' => 'Tidak Aktif',
                'badge_class' => 'text-bg-secondary',
                'is_bookable' => false,
            ];
        }

        return [
            'key' => 'active',
            'label' => 'Tersedia',
            'badge_class' => 'bf-badge-active',
            'is_bookable' => true,
        ];
    }

    /**
     * @return list<string>
     */
    private function resolveFacilities(object|array $court): array
    {
        $raw = data_get($court, 'facilities')
            ?? data_get($court, 'facility')
            ?? data_get($court, 'fasilitas');

        if ($raw instanceof Collection) {
            $raw = $raw->all();
        }

        if (is_array($raw)) {
            return array_values(array_filter(array_map(
                fn ($item): string => trim((string) $item),
                $raw
            ), fn (string $item): bool => $item !== ''));
        }

        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $trimmed = trim($raw);

        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map(
                    fn ($item): string => trim((string) $item),
                    $decoded
                ), fn (string $item): bool => $item !== ''));
            }
        }

        $parts = preg_split('/[\r\n,;]+/', $trimmed) ?: [];

        return array_values(array_filter(array_map(
            fn (string $item): string => trim($item),
            $parts
        ), fn (string $item): bool => $item !== ''));
    }

    /**
     * @param  list<string>  $candidates
     */
    private function resolveFirstAvailableRoute(array $candidates): ?string
    {
        foreach ($candidates as $routeName) {
            if (Route::has($routeName)) {
                return $routeName;
            }
        }

        return null;
    }
}
