<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\RawWellDataset;
use App\Models\RealtimeSensorLog;
use App\Models\User;
use App\Models\Well;
use App\Services\SensorSimulationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SensorApiTest extends TestCase
{
    use RefreshDatabase;

    private function createWell(): Well
    {
        $company = Company::create(['name' => 'Test Energy', 'code' => 'TST-01']);

        return Well::create([
            'company_id' => $company->id,
            'name' => 'Well Alpha',
            'well_code' => 'ALPHA-1',
            'status' => 'active',
        ]);
    }

    private function createLog(Well $well, float $md): RealtimeSensorLog
    {
        return RealtimeSensorLog::create([
            'well_id' => $well->id, 'activity_type' => 'drilling',
            'md' => $md, 'bitdepth' => $md,
            'recorded_at' => now(),
        ]);
    }

    public function test_company_relation_and_well_filters(): void
    {
        $well = $this->createWell();
        $this->getJson('/api/companies')->assertOk()->assertJsonPath('data.0.wells_count', 1);
        $this->getJson('/api/wells?status=active&company_id='.$well->company_id)
            ->assertOk()->assertJsonPath('data.0.well_code', 'ALPHA-1');
        $this->getJson('/api/companies?per_page=1')->assertOk()->assertJsonPath('data.total', 1);
    }

    public function test_mutations_require_authentication(): void
    {
        $this->postJson('/api/companies', ['name' => 'New', 'code' => 'NEW'])
            ->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/companies', ['name' => 'New', 'code' => 'NEW'])
            ->assertCreated()->assertJsonPath('data.code', 'NEW');
    }

    public function test_stream_cursor_and_summary(): void
    {
        $well = $this->createWell();
        $first = $this->createLog($well, 100.0);
        $second = $this->createLog($well, 200.0);

        $this->getJson("/api/wells/{$well->id}/sensor/stream?after_id=0&limit=1")
            ->assertOk()->assertJsonPath('next_cursor', $first->id)
            ->assertJsonPath('has_more', true)
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/wells/{$well->id}/sensor/stream?after_id={$first->id}")
            ->assertOk()->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('has_more', false);

        $this->getJson("/api/wells/{$well->id}/sensor/summary?metric=md")
            ->assertOk()->assertJsonPath('data.count', 2)
            ->assertJsonPath('data.min', 100)
            ->assertJsonPath('data.max', 200)
            ->assertJsonPath('data.avg', 150);
    }

    public function test_invalid_sensor_queries_are_rejected(): void
    {
        $well = $this->createWell();
        $this->getJson("/api/wells/{$well->id}/sensor/logs?limit=-3")->assertUnprocessable();
        $this->getJson("/api/wells/{$well->id}/sensor/history?per_page=100000")->assertUnprocessable();
        $this->getJson("/api/wells/{$well->id}/sensor/summary?metric=not_a_column")->assertUnprocessable();
        $this->getJson('/api/wells/999999/sensor/stream')->assertNotFound();
    }

    public function test_protects_wells_with_existing_sensor_data_from_deletion(): void
    {
        $well = $this->createWell();
        $this->createLog($well, 100);
        Sanctum::actingAs(User::factory()->create());

        $this->deleteJson('/api/wells/'.$well->id)->assertStatus(409);
        $this->assertDatabaseHas('wells', ['id' => $well->id]);
    }

    public function test_simulator_persists_cursor_and_loops(): void
    {
        $well = $this->createWell();
        foreach ([10, 20] as $n => $md) {
            RawWellDataset::create([
                'well_id' => $well->id,
                'activity_type' => 'drilling',
                'sequence_number' => $n + 1,
                'md' => $md,
            ]);
        }
        $service = app(SensorSimulationService::class);
        $this->assertSame(10.0, (float) $service->tick($well, 'drilling')->md);
        $this->assertSame(20.0, (float) app(SensorSimulationService::class)->tick($well, 'drilling')->md);
        $this->assertSame(10.0, (float) app(SensorSimulationService::class)->tick($well, 'drilling')->md);
        $this->assertDatabaseCount('realtime_sensor_logs', 3);
    }

    public function test_csv_import_rollback_preserves_old_dataset(): void
    {
        $well = $this->createWell();
        RawWellDataset::create([
            'well_id' => $well->id,
            'activity_type' => 'drilling',
            'sequence_number' => 1,
            'md' => 999,
        ]);
        $file = storage_path('app/sensor-import-bad-test.csv');
        file_put_contents($file, "bitdepth,md,hookload\n1,2,3\n1,invalid,3\n");
        try {
            $this->artisan('dataset:import', [
                'well_code' => $well->well_code,
                'csv_file' => basename($file),
                '--type' => 'drilling',
            ])->assertExitCode(1);

            $this->assertDatabaseHas('raw_well_datasets', [
                'well_id' => $well->id, 'activity_type' => 'drilling', 'md' => 999,
            ]);
            $this->assertDatabaseCount('raw_well_datasets', 1);
        } finally {
            @unlink($file);
        }
    }
}
