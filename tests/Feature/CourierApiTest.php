<?php

namespace Tests\Feature;

use App\Enums\VehicleType;
use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_results_with_default_per_page(): void
    {
        Courier::factory()->count(20)->create();

        $response = $this->getJson('/api/couriers');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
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
                        'created_at',
                        'updated_at',
                    ],
                ],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 20);
    }

    public function test_index_supports_custom_pagination(): void
    {
        Courier::factory()->count(12)->create();

        $response = $this->getJson('/api/couriers?per_page=5&page=2');

        $response->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.total', 12);
    }

    public function test_index_sorts_by_name_ascending_by_default(): void
    {
        Courier::factory()->create(['name' => 'Zaki Pratama']);
        Courier::factory()->create(['name' => 'Andi Saputra']);
        Courier::factory()->create(['name' => 'Budi Santoso']);

        $response = $this->getJson('/api/couriers');

        $response->assertOk();
        $names = array_column($response->json('data'), 'name');

        $this->assertSame(['Andi Saputra', 'Budi Santoso', 'Zaki Pratama'], $names);
    }

    public function test_index_can_override_default_sort_by_registered_at(): void
    {
        Courier::factory()->create(['name' => 'Alpha', 'registered_at' => '2025-01-10 08:00:00']);
        Courier::factory()->create(['name' => 'Bravo', 'registered_at' => '2026-03-15 08:00:00']);
        Courier::factory()->create(['name' => 'Charlie', 'registered_at' => '2025-07-20 08:00:00']);

        $descResponse = $this->getJson('/api/couriers?sort_by=registered_at');
        $descResponse->assertOk();
        $this->assertSame(
            ['Bravo', 'Charlie', 'Alpha'],
            array_column($descResponse->json('data'), 'name')
        );

        $ascResponse = $this->getJson('/api/couriers?sort_by=registered_at&sort_dir=asc');
        $ascResponse->assertOk();
        $this->assertSame(
            ['Alpha', 'Charlie', 'Bravo'],
            array_column($ascResponse->json('data'), 'name')
        );

        $nameDescResponse = $this->getJson('/api/couriers?sort_by=name&sort_dir=desc');
        $nameDescResponse->assertOk();
        $this->assertSame(
            ['Charlie', 'Bravo', 'Alpha'],
            array_column($nameDescResponse->json('data'), 'name')
        );
    }

    public function test_index_search_matches_multi_word_partial_names_case_insensitively(): void
    {
        $match = Courier::factory()->create(['name' => 'Budiono Hadi Agung']);
        Courier::factory()->create(['name' => 'Budiono Santoso']);
        Courier::factory()->create(['name' => 'Agung Wijaya']);
        Courier::factory()->create(['name' => 'Siti Rahmawati']);

        $response = $this->getJson('/api/couriers?search=budi+agung');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('data.0.name', 'Budiono Hadi Agung');

        $extraSpacesResponse = $this->getJson('/api/couriers?search=%20%20BUDI%20%20%20aGuNg%20');
        $extraSpacesResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_index_filters_by_single_and_multiple_levels(): void
    {
        Courier::factory()->create(['name' => 'Level 1', 'level' => 1]);
        $level2 = Courier::factory()->create(['name' => 'Level 2', 'level' => 2]);
        $level3 = Courier::factory()->create(['name' => 'Level 3', 'level' => 3]);
        Courier::factory()->create(['name' => 'Level 4', 'level' => 4]);
        $level5 = Courier::factory()->create(['name' => 'Level 5', 'level' => 5]);

        $multiResponse = $this->getJson('/api/couriers?level=2,3');
        $multiResponse->assertOk()
            ->assertJsonCount(2, 'data');

        $ids = array_column($multiResponse->json('data'), 'id');
        $this->assertEqualsCanonicalizing([$level2->id, $level3->id], $ids);

        $singleResponse = $this->getJson('/api/couriers?level=5');
        $singleResponse->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $level5->id);
    }

    public function test_index_combines_search_level_sort_and_pagination(): void
    {
        Courier::factory()->create([
            'name' => 'Budiono Hadi Agung',
            'level' => 2,
            'registered_at' => '2025-05-01 09:00:00',
        ]);
        $newestMatch = Courier::factory()->create([
            'name' => 'Budi Agung Nugroho',
            'level' => 3,
            'registered_at' => '2026-02-01 09:00:00',
        ]);
        Courier::factory()->create([
            'name' => 'Budi Agung Senior',
            'level' => 5,
            'registered_at' => '2026-06-01 09:00:00',
        ]);

        $response = $this->getJson('/api/couriers?search=budi+agung&level=2,3&sort_by=registered_at&sort_dir=desc&per_page=1');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $newestMatch->id);
    }

    public function test_index_validates_invalid_query_parameters(): void
    {
        $this->getJson('/api/couriers?level=2,6')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level_list.1']);

        $this->getJson('/api/couriers?level=abc')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['level_list.0']);

        $this->getJson('/api/couriers?sort_by=invalid_column')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_by']);

        $this->getJson('/api/couriers?sort_dir=sideways')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_dir']);

        $this->getJson('/api/couriers?per_page=500')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    }

    public function test_show_returns_all_courier_data(): void
    {
        $courier = Courier::factory()->create([
            'code' => 'CUR-SHOW1',
            'name' => 'Raka Maulana',
            'phone' => '081234567899',
            'email' => 'raka@example.com',
            'level' => 4,
            'vehicle_type' => VehicleType::Car,
            'vehicle_plate' => 'L 4321 XY',
            'address' => 'Jl. Tunjungan No. 10, Surabaya',
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/couriers/{$courier->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $courier->id)
            ->assertJsonPath('data.code', 'CUR-SHOW1')
            ->assertJsonPath('data.name', 'Raka Maulana')
            ->assertJsonPath('data.phone', '081234567899')
            ->assertJsonPath('data.email', 'raka@example.com')
            ->assertJsonPath('data.level', 4)
            ->assertJsonPath('data.vehicle_type', 'car')
            ->assertJsonPath('data.vehicle_plate', 'L 4321 XY')
            ->assertJsonPath('data.address', 'Jl. Tunjungan No. 10, Surabaya')
            ->assertJsonPath('data.is_active', true);

        $this->assertNotNull($response->json('data.registered_at'));
        $this->assertNotNull($response->json('data.created_at'));
        $this->assertNotNull($response->json('data.updated_at'));
    }

    public function test_show_returns_json_404_for_missing_courier_even_without_accept_header(): void
    {
        $response = $this->get('/api/couriers/999999');

        $response->assertNotFound()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_store_creates_courier_and_persists_to_database(): void
    {
        $payload = [
            'name' => 'Fajar Hidayat',
            'phone' => '081298765432',
            'email' => 'fajar.hidayat@example.com',
            'level' => 3,
            'vehicle_type' => 'van',
            'vehicle_plate' => 'L 8888 FJ',
            'address' => 'Jl. Diponegoro No. 55, Surabaya',
        ];

        $response = $this->postJson('/api/couriers', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Fajar Hidayat')
            ->assertJsonPath('data.phone', '081298765432')
            ->assertJsonPath('data.email', 'fajar.hidayat@example.com')
            ->assertJsonPath('data.level', 3)
            ->assertJsonPath('data.vehicle_type', 'van')
            ->assertJsonPath('data.is_active', true);

        $this->assertNotEmpty($response->json('data.code'));
        $this->assertNotNull($response->json('data.registered_at'));

        $this->assertDatabaseHas('couriers', [
            'name' => 'Fajar Hidayat',
            'phone' => '081298765432',
            'email' => 'fajar.hidayat@example.com',
            'level' => 3,
            'vehicle_type' => 'van',
            'vehicle_plate' => 'L 8888 FJ',
            'is_active' => 1,
        ]);
    }

    public function test_store_validates_required_and_invalid_inputs(): void
    {
        $this->postJson('/api/couriers', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'level']);

        $this->postJson('/api/couriers', [
            'name' => 'A',
            'phone' => 'invalid-phone!!',
            'email' => 'not-an-email',
            'level' => 6,
            'vehicle_type' => 'spaceship',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'phone', 'email', 'level', 'vehicle_type']);

        $this->postJson('/api/couriers', [
            'name' => 'Zero Level',
            'phone' => '081234560000',
            'level' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['level']);
    }

    public function test_store_rejects_duplicate_unique_fields(): void
    {
        $existing = Courier::factory()->create([
            'code' => 'CUR-DUP1',
            'phone' => '081234567777',
            'email' => 'dup@example.com',
        ]);

        $this->postJson('/api/couriers', [
            'code' => $existing->code,
            'name' => 'Duplicate Tester',
            'phone' => $existing->phone,
            'email' => $existing->email,
            'level' => 2,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'phone', 'email']);
    }

    public function test_update_via_put_updates_courier_in_database(): void
    {
        $courier = Courier::factory()->create([
            'name' => 'Old Name',
            'phone' => '081200001111',
            'email' => 'old@example.com',
            'level' => 1,
        ]);

        $payload = [
            'name' => 'Updated Name',
            'phone' => '081200002222',
            'email' => 'updated@example.com',
            'level' => 5,
            'vehicle_type' => 'truck',
            'is_active' => false,
        ];

        $response = $this->putJson("/api/couriers/{$courier->id}", $payload);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.phone', '081200002222')
            ->assertJsonPath('data.level', 5)
            ->assertJsonPath('data.vehicle_type', 'truck')
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'name' => 'Updated Name',
            'phone' => '081200002222',
            'email' => 'updated@example.com',
            'level' => 5,
            'vehicle_type' => 'truck',
            'is_active' => 0,
        ]);
    }

    public function test_update_via_patch_allows_partial_update(): void
    {
        $courier = Courier::factory()->create([
            'name' => 'Keep My Name',
            'phone' => '081233334444',
            'level' => 2,
        ]);

        $response = $this->patchJson("/api/couriers/{$courier->id}", [
            'level' => 4,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.name', 'Keep My Name')
            ->assertJsonPath('data.level', 4);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'name' => 'Keep My Name',
            'level' => 4,
        ]);
    }

    public function test_update_allows_own_unique_values_and_rejects_other_couriers_values(): void
    {
        $first = Courier::factory()->create([
            'code' => 'CUR-OWN1',
            'phone' => '081211110001',
            'email' => 'first@example.com',
        ]);
        $second = Courier::factory()->create([
            'code' => 'CUR-OWN2',
            'phone' => '081211110002',
            'email' => 'second@example.com',
        ]);

        $this->putJson("/api/couriers/{$first->id}", [
            'code' => $first->code,
            'name' => 'First Renamed',
            'phone' => $first->phone,
            'email' => $first->email,
            'level' => 3,
        ])->assertOk()
            ->assertJsonPath('data.name', 'First Renamed');

        $this->putJson("/api/couriers/{$first->id}", [
            'code' => $second->code,
            'name' => 'First Conflict',
            'phone' => $second->phone,
            'email' => $second->email,
            'level' => 9,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'phone', 'email', 'level']);

        $this->putJson('/api/couriers/999999', [
            'name' => 'Ghost',
            'phone' => '081299990000',
            'level' => 1,
        ])->assertNotFound();
    }

    public function test_destroy_permanently_deletes_courier_from_database(): void
    {
        $courier = Courier::factory()->create();

        $response = $this->deleteJson("/api/couriers/{$courier->id}");

        $response->assertOk()
            ->assertJsonPath('message', 'Courier deleted successfully.');

        $this->assertDatabaseMissing('couriers', [
            'id' => $courier->id,
        ]);

        $this->deleteJson('/api/couriers/999999')->assertNotFound();
    }
}
