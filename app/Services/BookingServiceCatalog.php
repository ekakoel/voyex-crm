<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\FoodBeverage;
use App\Models\HotelRoom;
use App\Models\IslandTransfer;
use App\Models\TouristAttraction;
use App\Models\TransportUnit;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BookingServiceCatalog
{
    /** @var array<string, class-string<Model>> */
    private const MODELS = [
        'hotels' => HotelRoom::class,
        'activities' => Activity::class,
        'island_transfers' => IslandTransfer::class,
        'food_beverages' => FoodBeverage::class,
        'transports' => TransportUnit::class,
        'tourist_attractions' => TouristAttraction::class,
    ];

    public function categories(): array
    {
        return [
            'hotels' => ui_phrase('Hotels'),
            'activities' => ui_phrase('Activities'),
            'island_transfers' => ui_phrase('Island Transfers'),
            'food_beverages' => ui_phrase('F&B'),
            'transports' => ui_phrase('Transports'),
            'tourist_attractions' => ui_phrase('Tourist Attractions'),
        ];
    }

    public function search(string $category, string $term, ?string $serviceDate = null): Collection
    {
        $query = $this->activeQuery($category, $serviceDate);
        $term = trim($term);
        if ($term !== '') {
            $like = '%'.$term.'%';
            $query->where(function (Builder $searchQuery) use ($category, $like): void {
                if ($category === 'hotels') {
                    $searchQuery->where('rooms', 'like', $like)
                        ->orWhereHas('hotel', fn (Builder $hotelQuery) => $hotelQuery
                            ->where('name', 'like', $like)
                            ->orWhere('region', 'like', $like)
                            ->orWhere('city', 'like', $like)
                            ->orWhere('province', 'like', $like))
                        ->orWhereHas('roomView', fn (Builder $roomViewQuery) => $roomViewQuery->where('name', 'like', $like));

                    return;
                }

                $searchQuery->where('name', 'like', $like);

                if (in_array($category, ['activities', 'island_transfers', 'food_beverages', 'transports'], true)) {
                    $searchQuery->orWhereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery
                        ->where('name', 'like', $like)
                        ->orWhere('location', 'like', $like)
                        ->orWhere('city', 'like', $like)
                        ->orWhere('province', 'like', $like));
                }

                if ($category === 'island_transfers') {
                    $searchQuery->orWhere('departure_point_name', 'like', $like)
                        ->orWhere('arrival_point_name', 'like', $like)
                        ->orWhere('transfer_type', 'like', $like);
                } elseif ($category === 'food_beverages') {
                    $searchQuery->orWhere('meal_period', 'like', $like)
                        ->orWhere('service_type', 'like', $like);
                } elseif ($category === 'transports') {
                    $searchQuery->orWhere('brand_model', 'like', $like)
                        ;
                } elseif ($category === 'tourist_attractions') {
                    $searchQuery->orWhere('location', 'like', $like)
                        ->orWhere('city', 'like', $like)
                        ->orWhere('province', 'like', $like)
                        ->orWhereHas('destination', fn (Builder $destinationQuery) => $destinationQuery->where('name', 'like', $like));
                }
            });
        }

        return $query->limit(30)->get()->map(fn (Model $item): array => $this->present($category, $item, $serviceDate));
    }

    public function resolve(string $category, int $id, ?string $serviceDate = null): array
    {
        $item = $this->activeQuery($category, $serviceDate)->whereKey($id)->first();
        if (! $item) {
            throw ValidationException::withMessages([
                'catalog_item_id' => ui_phrase('Selected service is no longer available. Refresh the service list and choose an active item.'),
            ]);
        }

        return array_merge($this->present($category, $item, $serviceDate), ['model' => $item]);
    }

    private function activeQuery(string $category, ?string $serviceDate): Builder
    {
        $model = self::MODELS[$category] ?? null;
        if (! $model) {
            throw ValidationException::withMessages([
                'service_category' => ui_phrase('Select a valid service category.'),
            ]);
        }

        $columns = [
            'hotels' => ['id', 'hotels_id', 'room_view_id', 'rooms', 'status'],
            'activities' => ['id', 'name', 'vendor_id', 'is_active', 'adult_publish_rate', 'adult_contract_rate'],
            'island_transfers' => ['id', 'name', 'vendor_id', 'is_active', 'departure_point_name', 'arrival_point_name', 'transfer_type', 'publish_rate', 'contract_rate'],
            'food_beverages' => ['id', 'name', 'vendor_id', 'is_active', 'service_type', 'meal_period', 'adult_publish_rate', 'adult_contract_rate', 'publish_rate', 'contract_rate'],
            'transports' => ['id', 'name', 'brand_model', 'vendor_id', 'is_active', 'publish_rate', 'contract_rate'],
            'tourist_attractions' => ['id', 'name', 'destination_id', 'location', 'is_active', 'publish_rate_per_pax', 'contract_rate_per_pax'],
        ];
        $query = $model::query()->select($columns[$category]);
        if ($category === 'hotels') {
            $date = $this->resolveDate($serviceDate);

            return $query
                ->where('status', 'active')
                ->whereHas('hotel', fn (Builder $hotelQuery) => $hotelQuery->where('status', 'active'))
                ->with([
                    'hotel:id,name,status,contact_person,region,address',
                    'roomView:id,name',
                    'prices' => fn ($priceQuery) => $priceQuery
                        ->select(['id', 'rooms_id', 'start_date', 'end_date', 'publish_rate', 'contract_rate'])
                        ->where('start_date', '<=', $date)
                        ->where('end_date', '>=', $date)
                        ->orderByDesc('start_date')
                        ->orderByDesc('id'),
                ]);
        }

        $query->where('is_active', true);
        if (in_array($category, ['activities', 'island_transfers', 'food_beverages', 'transports'], true)) {
            $query->whereHas('vendor', fn (Builder $vendorQuery) => $vendorQuery->where('is_active', true))
                ->with('vendor:id,name,is_active,location,city,province');
        } elseif ($category === 'tourist_attractions') {
            $query->with('destination:id,name');
        }

        return $query->orderBy($this->nameColumn($category));
    }

    private function present(string $category, Model $item, ?string $serviceDate): array
    {
        $vendor = $category === 'hotels'
            ? null
            : ($item->relationLoaded('vendor') ? $item->vendor : null);
        $price = 0.0;
        $priceSource = 'manual';

        if ($category === 'hotels') {
            $hotel = $item->hotel;
            $roomName = trim((string) ($item->roomView?->name ?? $item->rooms ?? ''));
            $label = trim((string) $hotel?->name.' · '.$roomName);
            $priceRow = $item->prices->first();
            [$price, $priceSource] = $this->rate($priceRow?->publish_rate, $priceRow?->contract_rate, 'hotel_price');
            $vendorName = trim((string) ($hotel?->name ?? ''));
            $location = trim((string) ($hotel?->region ?? $hotel?->city ?? $hotel?->province ?? ''));
            $snapshot = [
                'hotel_id' => (int) ($hotel?->id ?? 0),
                'hotel_name' => (string) ($hotel?->name ?? ''),
                'room_id' => (int) $item->id,
                'room_name' => $roomName,
                'hotel_price_id' => $priceRow?->id ? (int) $priceRow->id : null,
                'location' => $location,
            ];
        } else {
            $vendorName = trim((string) ($vendor?->name ?? ''));
            $serviceName = trim((string) $item->name);
            $location = $category === 'tourist_attractions'
                ? trim((string) ($item->destination?->name ?? $item->location ?? ''))
                : trim(implode(', ', array_filter([
                    (string) ($vendor?->location ?? ''),
                    (string) ($vendor?->city ?? ''),
                    (string) ($vendor?->province ?? ''),
                ])));
            $label = match ($category) {
                'island_transfers' => trim(implode(' · ', array_filter([
                    (string) ($item->departure_point_name ?? ''),
                    (string) ($item->arrival_point_name ?? ''),
                    (string) ($item->transfer_type ?? ''),
                ]))) ?: $serviceName,
                'food_beverages' => trim($serviceName.' · '.(string) ($item->meal_period ?? '')),
                'transports' => trim(implode(' · ', array_filter([
                    (string) ($item->brand_model ?? ''),
                    $serviceName,
                ]))),
                default => $serviceName,
            };
            [$price, $priceSource] = $this->defaultRate($category, $item);
            $snapshot = [
                'catalog_id' => (int) $item->getKey(),
                'catalog_name' => $serviceName,
                'vendor_id' => $vendor?->id ? (int) $vendor->id : null,
                'vendor_name' => $vendorName,
                'location' => $location,
            ];
            if ($category === 'island_transfers') {
                $snapshot['departure_point_name'] = (string) ($item->departure_point_name ?? '');
                $snapshot['arrival_point_name'] = (string) ($item->arrival_point_name ?? '');
                $snapshot['transfer_type'] = (string) ($item->transfer_type ?? '');
            }
            if ($category === 'food_beverages') {
                $snapshot['meal_period'] = (string) ($item->meal_period ?? '');
            }
            if ($category === 'tourist_attractions') {
                $snapshot['destination_name'] = (string) ($item->destination?->name ?? '');
            }
        }

        return [
            'id' => (int) $item->getKey(),
            'category' => $category,
            'label' => $label,
            'serviceable_type' => $item->getMorphClass(),
            'vendor_id' => $vendor?->id ? (int) $vendor->id : null,
            'vendor_name' => $vendorName,
            'location' => $location,
            'default_price_idr' => round($price, 2),
            'price_source' => $priceSource,
            'snapshot' => $snapshot,
        ];
    }

    private function defaultRate(string $category, Model $item): array
    {
        return match ($category) {
            'activities', 'food_beverages' => $this->rate(
                $item->adult_publish_rate ?? $item->publish_rate ?? null,
                $item->adult_contract_rate ?? $item->contract_rate ?? null,
                'adult_rate'
            ),
            'island_transfers', 'transports' => $this->rate($item->publish_rate, $item->contract_rate, 'publish_rate'),
            'tourist_attractions' => $this->rate($item->publish_rate_per_pax, $item->contract_rate_per_pax, 'publish_rate_per_pax'),
            default => [0.0, 'manual'],
        };
    }

    private function rate(mixed $publish, mixed $contract, string $source): array
    {
        $publish = max(0, (float) ($publish ?? 0));
        if ($publish > 0) {
            return [$publish, $source];
        }

        $contract = max(0, (float) ($contract ?? 0));
        return $contract > 0 ? [$contract, 'contract_rate'] : [0.0, 'manual'];
    }

    private function resolveDate(?string $date): string
    {
        try {
            return Carbon::parse($date ?: today())->toDateString();
        } catch (\Throwable) {
            return today()->toDateString();
        }
    }

    private function nameColumn(string $category): string
    {
        return $category === 'hotels' ? 'rooms' : 'name';
    }
}
