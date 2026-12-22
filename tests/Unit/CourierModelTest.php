<?php

namespace Tests\Unit;

use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CourierModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_code_returns_expected_format(): void
    {
        $code = Courier::generateCode();

        $this->assertNotEmpty($code);
        $this->assertMatchesRegularExpression('/^CUR-[A-Z0-9]{6}$/', $code);
    }

    public function test_model_casts_attributes_correctly(): void
    {
        $courier = Courier::factory()->create([
            'level' => '4',
            'vehicle_type' => 'motorcycle',
            'is_active' => 1,
            'registered_at' => '2026-01-15 10:30:00',
        ])->refresh();

        $this->assertIsInt($courier->level);
        $this->assertSame(4, $courier->level);
        $this->assertInstanceOf(VehicleType::class, $courier->vehicle_type);
        $this->assertSame(VehicleType::Motorcycle, $courier->vehicle_type);
        $this->assertIsBool($courier->is_active);
        $this->assertTrue($courier->is_active);
        $this->assertInstanceOf(Carbon::class, $courier->registered_at);
    }

    public function test_search_scope_escapes_sql_wildcards(): void
    {
        Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        $percentCourier = Courier::factory()->create(['name' => 'Diskon 100% Kurir']);
        $underscoreCourier = Courier::factory()->create(['name' => 'Kurir_Khusus']);

        $percentMatches = Courier::query()->search('%')->pluck('id')->all();
        $this->assertSame([$percentCourier->id], $percentMatches);

        $underscoreMatches = Courier::query()->search('_')->pluck('id')->all();
        $this->assertSame([$underscoreCourier->id], $underscoreMatches);
    }

    public function test_of_levels_and_sort_by_field_scopes(): void
    {
        $old = Courier::factory()->create(['name' => 'Zeta', 'level' => 2, 'registered_at' => '2025-01-01 00:00:00']);
        $new = Courier::factory()->create(['name' => 'Alpha', 'level' => 3, 'registered_at' => '2026-01-01 00:00:00']);
        Courier::factory()->create(['name' => 'Middle', 'level' => 5, 'registered_at' => '2025-06-01 00:00:00']);

        $filtered = Courier::query()->ofLevels([2, 3])->sortByField('name')->pluck('id')->all();
        $this->assertSame([$new->id, $old->id], $filtered);

        $fallbackSorted = Courier::query()->ofLevels([2, 3])->sortByField('non_existent')->pluck('id')->all();
        $this->assertSame([$new->id, $old->id], $fallbackSorted);

        $registeredDesc = Courier::query()->ofLevels([2, 3])->sortByField('registered_at')->pluck('id')->all();
        $this->assertSame([$new->id, $old->id], $registeredDesc);

        $registeredAsc = Courier::query()->ofLevels([2, 3])->sortByField('registered_at', 'asc')->pluck('id')->all();
        $this->assertSame([$old->id, $new->id], $registeredAsc);
    }
}
