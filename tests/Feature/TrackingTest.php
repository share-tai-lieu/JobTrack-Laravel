<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationEvent;
use App\Models\ApplicationResumeLink;
use App\Models\Interview;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\Tracking;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-06-15 03:00:00', 'UTC'));
        $this->owner = User::factory()->create()->refresh();
        $this->actingAs($this->owner);
    }

    private function key(): array
    {
        return ['request_key' => (string) Str::uuid()];
    }

    private function job(array $extra = []): array
    {
        return $extra + $this->key() + ['company' => 'Mây', 'position' => 'Frontend', 'status' => 'Saved'];
    }

    private function makeJob(array $data = []): Application
    {
        $this->post('/applications', $this->job($data))->assertRedirect()->assertSessionDoesntHaveErrors();

        return $this->owner->applications()->orderByDesc('id')->firstOrFail();
    }

    private function meeting(Application $job, string $start = '2026-06-16T09:00'): array
    {
        return $this->key() + ['title' => 'Kỹ thuật', 'application_id' => $job->id, 'timezone' => 'Asia/Ho_Chi_Minh',
            'format' => 'Online', 'starts_at' => $start, 'status' => 'Scheduled', 'duration_minutes' => 60];
    }

    public function test_submit_replay_conflicting_key_and_stale_version(): void
    {
        $payload = $this->job(['status' => 'Interview', 'applied_at' => '2026-06-15']);
        $this->post('/applications', $payload)->assertRedirect();
        $job = Application::sole();
        $this->post('/applications', $payload)->assertRedirect(route('applications.show', $job));
        $this->assertSame(3, $job->events()->count());
        $this->assertSame(1, $job->events()->where('kind', 'submitted')->count());
        $this->assertSame(0, $job->events()->where('to_status', 'Screening')->count());
        $this->postJson('/applications', ['position' => 'Other'] + $payload)->assertConflict();
        $edit = $this->job(['status' => 'Offer', 'version' => 1, 'response' => 1]);
        $this->put("/applications/$job->id", $edit)->assertRedirect();
        $this->put("/applications/$job->id", $edit)->assertRedirect();
        $this->put("/applications/$job->id", $this->key() + $edit)->assertConflict()->assertSee('Hồ sơ đã thay đổi');
        $this->assertEquals(2, $job->refresh()->version);
        $this->assertSame(1, $job->events()->where('kind', 'response_received')->count());
        $this->putJson("/applications/$job->id", $this->job(['version' => 2]))->assertUnprocessable();
    }

    public function test_dates_money_and_early_withdrawal(): void
    {
        foreach ([['company' => '   '], ['position' => ''], ['url' => 'ftp://example.test'], ['status' => 'Interview'],
            ['status' => 'Applied', 'applied_at' => '2026-06-16'], ['salary_min' => 10, 'salary_max' => 8, 'period' => 'month', 'currency' => 'VND'],
            ['salary_min' => 0], ['salary_min' => -20], ['applied_at' => '2026-06-12'], ['response' => 1]] as $case) {
            $this->postJson('/applications', $this->job($case))->assertUnprocessable();
        }
        $job = $this->makeJob(['status' => 'Withdrawn']);
        $this->assertNull($job->applied_at);
        $this->assertSame(0, Tracking::filtered($this->owner, ['metric' => 'submitted'])->count());
    }

    public function test_duplicates_by_normalized_url_or_code_trash_and_restore(): void
    {
        $job = $this->makeJob(['url' => 'https://EXAMPLE.test:443/x?a=1#hello', 'source' => 'TopCV', 'job_code' => 'T-1']);
        $this->postJson('/applications', $this->job(['source' => ' topcv ', 'job_code' => 't-1']))->assertConflict();
        $same = $this->job(['url' => 'https://example.test/x?a=1']);
        $this->post('/applications', $same)->assertSessionHasErrors('url')->assertSessionHas('duplicate', $job->id);
        $trash = $this->key() + ['version' => 1];
        $this->delete("/applications/$job->id", $trash)->assertRedirect();
        $this->delete("/applications/$job->id", $trash)->assertRedirect();
        $this->assertSoftDeleted($job);
        $this->post('/applications', $same)->assertRedirect();
        $this->postJson("/applications/$job->id/restore", $this->key() + ['version' => 2])->assertConflict();
        $this->assertSoftDeleted($job);
        $this->assertEquals(1, Application::count());
    }

    public function test_other_account_cannot_read_update_delete_restore_or_link_resources(): void
    {
        $job = $this->makeJob(['url' => 'https://example.test/job']);
        $this->post('/calendar', $this->meeting($job))->assertRedirect();
        $this->post('/resumes', $this->key() + ['name' => 'Private', 'title' => 'An', 'summary' => 'React'])->assertRedirect();
        $cv = ResumeVersion::sole();
        $round = Interview::sole();
        $other = User::factory()->create()->refresh();
        $this->actingAs($other);
        foreach (["/applications/$job->id", "/applications/$job->id/edit", "/calendar/$round->id/ics",
            "/calendar/$round->id/edit", "/versions/$cv->id"] as $path) {
            $this->get($path)->assertNotFound();
        }
        $this->get('/applications')->assertOk()->assertDontSee('Frontend');
        $this->get('/calendar')->assertOk()->assertDontSee('Kỹ thuật');
        $this->get('/resumes')->assertOk()->assertDontSee('Private');
        $this->put("/applications/$job->id", $this->job(['version' => 1]))->assertNotFound();
        $this->delete("/applications/$job->id", $this->key() + ['version' => 1])->assertNotFound();
        $this->post("/applications/$job->id/restore", $this->key() + ['version' => 1])->assertNotFound();
        $this->post('/calendar', $this->meeting($job))->assertNotFound();
        $this->post('/applications', $this->job(['url' => $job->url]))->assertSessionDoesntHaveErrors();
        $own = $other->applications()->sole();
        $this->post("/applications/$own->id/cv-links", $this->key() + ['resume_version_id' => $cv->id])->assertNotFound();
        $this->assertDatabaseCount('application_resume_links', 0);
    }

    public function test_calendar_overlap_timezone_reschedule_cancel_and_sequence(): void
    {
        $job = $this->makeJob();
        $create = $this->meeting($job);
        $this->post('/calendar', $create)->assertRedirect();
        $this->post('/calendar', $create)->assertRedirect();
        $round = Interview::sole();
        $this->assertSame('Saved', $job->refresh()->status);
        $this->assertSame('02:00', $round->starts_at->format('H:i'));
        $this->post('/calendar', $this->meeting($job, '2026-06-16T09:59'))->assertSessionHasErrors('overlap');
        $this->put("/calendar/$round->id", $this->meeting($job, '2026-06-16T10:00') + ['version' => 1])->assertRedirect();
        $this->get("/calendar/$round->id/ics")->assertOk()->assertSee('DTSTART:20260616T030000Z')
            ->assertSee('DTEND:20260616T040000Z')->assertSee("UID:$round->id@jobtrack")->assertSee('SEQUENCE:1');
        $this->post('/calendar', $this->meeting($job))->assertSessionDoesntHaveErrors();
        $this->assertDatabaseCount('interviews', 2);
        $close = $this->job(['status' => 'Rejected', 'applied_at' => '2026-06-15', 'version' => 1]);
        $this->put("/applications/$job->id", $close)->assertSessionHasErrors('cancel_interviews');
        $this->put("/applications/$job->id", $close + ['cancel_interviews' => 1])->assertSessionDoesntHaveErrors();
        $this->assertSame(2, Interview::where('status', 'Cancelled')->count());
        $this->get('/dashboard')->assertDontSee('Kỹ thuật');
        $this->get("/calendar/$round->id/ics")->assertSee('STATUS:CANCELLED');
    }

    public function test_deleted_application_hides_children_until_restored(): void
    {
        $job = $this->makeJob();
        $this->post('/calendar', $this->meeting($job));
        $round = Interview::sole();
        $this->delete("/applications/$job->id", $this->key() + ['version' => 1]);
        $this->get("/calendar/$round->id/ics")->assertNotFound();
        $this->get('/dashboard')->assertDontSee('Kỹ thuật');
        $this->post("/applications/$job->id/restore", $this->key() + ['version' => 2])->assertRedirect();
        $this->get("/calendar/$round->id/ics")->assertOk();
        $this->assertSame(['created', 'trashed', 'restored'], $job->events()->orderBy('seq')->pluck('kind')->all());
    }

    public function test_cv_version_sent_is_preserved_even_after_archive(): void
    {
        $job = $this->makeJob(['status' => 'Applied', 'applied_at' => '2026-06-01']);
        $payload = $this->key() + ['name' => 'CV 1', 'title' => 'Ứng viên', 'summary' => 'React'];
        $this->post('/resumes', $payload)->assertRedirect();
        $this->post('/resumes', $payload)->assertRedirect();
        $v1 = ResumeVersion::sole();
        $this->post("/applications/$job->id/cv-links", $this->key() + ['resume_version_id' => $v1->id])->assertRedirect();
        $link = ApplicationResumeLink::sole();
        $this->assertNull($link->submitted_at);
        $this->post("/cv-links/$link->id/submit", $this->key())->assertRedirect();
        $this->post("/resumes/$v1->resume_id/versions", $this->key() + ['summary' => 'Vue'] + $payload)->assertRedirect();
        $this->assertEquals('Vue', ResumeVersion::where('number', 2)->sole()->snapshot['summary']);
        $this->patch("/resumes/$v1->resume_id", $this->key() + ['action' => 'archive'])->assertRedirect();
        $this->assertNotNull($link->refresh()->submitted_at);
        $this->assertSame('React', $link->resumeVersion->snapshot['summary']);
        $this->get("/versions/$v1->id")->assertOk()->assertSee('React');
    }

    public function test_report_07_dataset_seeded_twice_has_exact_results_and_drilldown(): void
    {
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('applications', 7);
        $this->assertDatabaseCount('interviews', 3);
        $an = User::where('email', 'demo-1@example.test')->sole();
        $this->actingAs($an);
        $this->get('/analytics?from=2026-06-01&to=2026-06-15')->assertOk()
            ->assertViewHas('values', ['submitted' => 4, 'response_received' => 3, 'Interview' => 2, 'Offer' => 1])
            ->assertSee('75%')->assertSee('50%')->assertSee('25%');
        $this->get('/applications?metric=Interview')->assertOk()->assertSee('Lime Creative')->assertSee('Nova Tech')->assertDontSee('Công ty của Bình');
        $this->get('/applications?metric=submitted&source=topcv')->assertOk()->assertViewHas('jobs', fn ($jobs) => $jobs->total() === 2);
        $this->get('/applications?metric=submitted&unknown=1')->assertOk()->assertViewHas('jobs', fn ($jobs) => $jobs->total() === 1);
        $this->assertEqualsCanonicalizing(['Mây Studio', 'Hạt Nắng'], Tracking::actions($an)->pluck('app.company')->all());
    }

    public function test_count_once_across_rounds_and_group_due_reasons_in_local_time(): void
    {
        $job = $this->makeJob(['status' => 'Applied', 'applied_at' => '2026-06-08', 'next_action' => 'Gọi lại', 'next_action_at' => '2026-06-15T10:00']);
        $this->assertCount(2, Tracking::actions($this->owner)->sole()['reasons']);
        foreach ([1, 2] as $version) {
            $this->put("/applications/$job->id", $this->job(['version' => $version, 'status' => 'Applied', 'response' => 1]))->assertSessionDoesntHaveErrors();
        }
        $this->assertCount(1, Tracking::actions($this->owner)->sole()['reasons']);
        $this->assertSame(1, Tracking::filtered($this->owner, ['metric' => 'response_received'])->count());
        $this->assertSame(2, ApplicationEvent::where('kind', 'response_received')->count());
    }
}
