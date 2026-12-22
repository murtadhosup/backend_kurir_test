<?php

namespace App\Models;

use App\Enums\VehicleType;
use Database\Factories\CourierFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Courier extends Model
{
    /** @use HasFactory<CourierFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'name',
        'phone',
        'email',
        'level',
        'vehicle_type',
        'vehicle_plate',
        'address',
        'is_active',
        'registered_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'vehicle_type' => VehicleType::class,
            'is_active' => 'boolean',
            'registered_at' => 'datetime',
        ];
    }

    /**
     * Bootstrap model events to assign sensible defaults on creation.
     */
    protected static function booted(): void
    {
        static::creating(function (Courier $courier): void {
            if (empty($courier->code)) {
                $courier->code = static::generateCode();
            }

            if (empty($courier->registered_at)) {
                $courier->registered_at = now();
            }

            if ($courier->vehicle_type === null) {
                $courier->vehicle_type = VehicleType::Motorcycle;
            }

            if ($courier->is_active === null) {
                $courier->is_active = true;
            }
        });
    }

    /**
     * Generate a unique courier code (e.g. CUR-A1B2C3).
     */
    public static function generateCode(): string
    {
        do {
            $code = 'CUR-'.strtoupper(Str::random(6));
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    /**
     * Scope a query to match all whitespace-separated tokens against courier name.
     *
     * Example: "budi agung" matches "Budiono Hadi Agung".
     *
     * @param  Builder<Courier>  $query
     * @return Builder<Courier>
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        $trimmed = trim((string) $search);

        if ($trimmed === '') {
            return $query;
        }

        $tokens = preg_split('/\s+/', $trimmed, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($tokens as $token) {
            $escaped = str_replace(
                ['!', '%', '_'],
                ['!!', '!%', '!_'],
                mb_strtolower($token)
            );

            $query->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
        }

        return $query;
    }

    /**
     * Scope a query to filter couriers by one or more level values (1-5).
     *
     * @param  Builder<Courier>  $query
     * @param  list<int>  $levels
     * @return Builder<Courier>
     */
    public function scopeOfLevels(Builder $query, array $levels): Builder
    {
        if (empty($levels)) {
            return $query;
        }

        return $query->whereIn('level', $levels);
    }

    /**
     * Scope a query to sort by an allowlisted column with deterministic tie-breaking.
     *
     * @param  Builder<Courier>  $query
     * @return Builder<Courier>
     */
    public function scopeSortByField(Builder $query, string $sortBy = 'name', ?string $sortDir = null): Builder
    {
        $allowed = ['name', 'registered_at', 'created_at'];
        $column = in_array($sortBy, $allowed, true) ? $sortBy : 'name';

        $direction = in_array($sortDir, ['asc', 'desc'], true)
            ? $sortDir
            : ($column === 'name' ? 'asc' : 'desc');

        return $query->orderBy($column, $direction)->orderBy('id', 'asc');
    }
}
