<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\PerformanceTest;
use App\Models\PersonalBest;
use App\Models\PersonalBestRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PersonalBestHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $athlete;

    private PerformanceTest $test;

    protected function setUp(): void
    {
        parent::setUp();
        $this->athlete = User::factory()->create(['rol' => 'socorrista']);
        $this->test = PerformanceTest::create(['name' => '100 m', 'structure' => 'x', 'sort_order' => 1, 'is_active' => true]);
    }

    private function addTime(string $time, ?string $date = null)
    {
        return $this->actingAs($this->athlete)->patchJson(
            route('profile.personal-bests.update', $this->test),
            array_filter(['time' => $time, 'recorded_at' => $date]),
        );
    }

    public function test_every_time_is_kept_and_best_is_the_fastest(): void
    {
        $this->addTime('01:10.00', '2026-01-10')->assertOk()->assertJsonPath('message', '¡Nueva mejor marca!');
        $this->addTime('01:05.00', '2026-02-10')->assertOk()->assertJsonPath('personal_best.time', '01:05.00');
        $this->addTime('01:08.00', '2026-03-10')
            ->assertOk()
            ->assertJsonPath('personal_best.time', '01:05.00')
            ->assertJsonPath('personal_best.recorded_at', '2026-02-10')
            ->assertJsonPath('records_count', 3);

        $this->getJson(route('users.personal-bests.history', [$this->athlete, $this->test]))
            ->assertOk()
            ->assertJsonPath('records.*.time', ['01:10.00', '01:05.00', '01:08.00']);
    }

    public function test_saving_the_same_time_twice_does_not_duplicate_it(): void
    {
        $this->addTime('01:10.00', '2026-01-10');
        $this->addTime('01:10.00', '2026-01-10')->assertJsonPath('records_count', 1);
    }

    public function test_future_dates_are_rejected(): void
    {
        $this->addTime('01:10.00', now()->addDays(3)->toDateString())->assertJsonValidationErrors('recorded_at');
    }

    public function test_deleting_the_best_time_restores_the_previous_one(): void
    {
        $this->addTime('01:10.00', '2026-01-10');
        $this->addTime('00:05.00', '2026-02-10');
        $typo = PersonalBestRecord::where('time_centiseconds', 500)->firstOrFail();

        $this->actingAs(User::factory()->create(['rol' => 'socorrista']))
            ->deleteJson(route('profile.personal-best-records.destroy', $typo))->assertForbidden();

        $this->actingAs($this->athlete)
            ->deleteJson(route('profile.personal-best-records.destroy', $typo))
            ->assertOk()->assertJsonPath('personal_best.time', '01:10.00');

        $this->deleteJson(route('profile.personal-best-records.destroy', PersonalBestRecord::firstOrFail()))
            ->assertOk()->assertJsonPath('personal_best', null);
        $this->assertSame(0, PersonalBest::count());
    }

    public function test_only_trainers_of_the_same_club_can_see_the_history(): void
    {
        $trainer = User::factory()->create(['rol' => 'entrenador']);
        $club = Club::create(['name' => 'Club A', 'admin_user_id' => $trainer->id]);
        $trainer->update(['club_id' => $club->id]);
        $url = route('users.personal-bests.history', [$this->athlete, $this->test]);

        $this->actingAs($trainer)->getJson($url)->assertForbidden();
        $this->athlete->update(['club_id' => $club->id]);
        $this->actingAs($trainer->fresh())->getJson($url)->assertOk();
    }

    public function test_migration_turns_existing_bests_into_history(): void
    {
        $best = PersonalBest::create([
            'user_id' => $this->athlete->id,
            'performance_test_id' => $this->test->id,
            'time_centiseconds' => 7000,
            'recorded_at' => '2026-05-01',
        ]);
        PersonalBest::whereKey($best->id)->update(['recorded_at' => null, 'created_at' => '2026-04-30 10:00:00']);

        $migration = require database_path('migrations/2026_12_29_100000_create_personal_best_records_table.php');
        $migration->down();
        $migration->up();

        $record = DB::table('personal_best_records')->sole();
        $this->assertSame(7000, (int) $record->time_centiseconds);
        $this->assertStringStartsWith('2026-04-30', $record->recorded_at);
    }
}
