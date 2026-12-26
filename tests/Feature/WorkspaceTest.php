<?php

namespace Tests\Feature;

use App\Models\ResumeVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_corrections_retain_original_and_exclude_milestone_from_metrics(): void
    {
        $this->actingAs($user = User::factory()->create()->refresh());
        $this->post('/applications', ['company' => 'An', 'position' => 'Dev', 'applied_at' => today()->subDay()->toDateString(), 'response' => 1, 'status' => 'Interview', 'request_key' => (string) Str::uuid()])->assertSessionHasNoErrors();
        $app = $user->applications()->sole();
        $this->get('/analytics')->assertViewHas('values', ['submitted' => 1, 'response_received' => 1, 'Interview' => 1, 'Offer' => 0]);
        foreach (['response_received', 'status_changed'] as $kind) {
            $event = $app->events()->where('kind', $kind)->sole();
            $data = ['request_key' => (string) Str::uuid(), 'reason' => 'Nhập nhầm', 'version' => $app->fresh()->version, 'event' => $event->id];
            $this->post("/applications/$app->id/events", $data)->assertSessionHasNoErrors()->assertRedirect("/applications/$app->id");
            $this->assertDatabaseHas('application_events', ['corrects_id' => $event->id]);
            $this->assertDatabaseHas('application_events', ['id' => $event->id]);
        }
        $this->assertSame('Saved', $app->fresh()->status);
        $this->get('/analytics')->assertViewHas('values', ['submitted' => 0, 'response_received' => 0, 'Interview' => 0, 'Offer' => 0]);
    }

    public function test_calendar_rejects_skipped_hour_resolves_fold_and_removes_mistake(): void
    {
        $this->actingAs($owner = User::factory()->create()->refresh());
        $app = $owner->applications()->create(['company' => 'Test', 'position' => 'Dev', 'status' => 'Saved']);
        $data = ['application_id' => $app->id, 'request_key' => (string) Str::uuid(), 'title' => 'Demo', 'format' => 'Online', 'status' => 'Scheduled', 'timezone' => 'America/New_York', 'duration_minutes' => 45];
        $this->post('/calendar', $data + ['starts_at' => '2026-03-08T02:30'])->assertSessionHasErrors('starts_at');
        $this->post('/calendar', $data + ['starts_at' => '2026-11-01T01:30'])->assertSessionHasErrors('fold');
        $this->post('/calendar', $data + ['starts_at' => '2026-11-01T01:30', 'fold' => 'second'])->assertSessionHasNoErrors();
        $meeting = $app->interviews()->sole();
        $this->assertSame('06:30', $meeting->starts_at->utc()->format('H:i'));
        $this->delete('/calendar/'.$meeting->id, ['request_key' => (string) Str::uuid(), 'version' => 1, 'confirm' => 1])->assertRedirect('/calendar');
        $this->assertDatabaseCount('interviews', 0);
    }

    public function test_private_draft_and_one_confirmed_version(): void
    {
        $this->actingAs($user = User::factory()->create()->refresh());
        $this->post('/resumes', ['request_key' => Str::uuid()->toString(), 'name' => 'CV Frontend', 'title' => 'Developer', 'summary' => 'React'])->assertSessionHasNoErrors();
        $source = ResumeVersion::sole();
        $body = ['request_key' => Str::uuid()->toString(), 'version' => $source->id, 'cv' => 'React', 'jd' => 'React, SQL'];
        $this->post('/optimizations', $body)->assertSessionHasNoErrors();
        $id = DB::table('resume_optimizations')->sole()->id;
        $url = '/optimizations/'.$id;
        $this->post('/optimizations', $body)->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('React, SQL');
        $this->post($url.'/apply', ['summary' => 'React'])->assertRedirect('/versions/'.$source->id);
        $this->assertDatabaseCount('resume_versions', 1);
        foreach ([1, 2] as $_) {
            $this->post($url.'/apply', ['summary' => 'React developer'])->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('resume_versions', 2);
        $this->post('/versions/'.$source->id.'/duplicate', ['request_key' => (string) Str::uuid()])->assertRedirect();
        $this->assertDatabaseCount('resumes', 2);
        $this->assertSame('React', $source->fresh()->snapshot['summary']);
        $this->assertSame('React developer', ResumeVersion::where('number', 2)->sole()->snapshot['summary']);
        $this->actingAs(User::factory()->create()->refresh());
        $this->get($url)->assertNotFound();
        $this->post($url.'/apply', ['summary' => 'Other'])->assertNotFound();
        $this->post('/optimizations', $body)->assertNotFound();
    }

    public function test_suggestions_require_consent_only_use_jd_release_errors_and_enforce_limit(): void
    {
        $this->actingAs(User::factory()->create()->refresh());
        config(['assistant.url' => 'https://demo.test/ai', 'assistant.key' => 'fake', 'assistant.model' => 'stub', 'assistant.free' => 1]);
        Http::preventStrayRequests();
        Http::fake(['demo.test/*' => Http::sequence()
            ->push(['choices' => [['message' => ['content' => '{"terms":["invented"]}']]]])
            ->push(['choices' => [['message' => ['content' => '{"terms":["SQL"]}']]]])]);
        $create = function () {
            $key = Str::uuid()->toString();
            $this->post('/optimizations', ['request_key' => $key, 'cv' => 'CV riêng', 'jd' => 'React, SQL'])->assertRedirect();

            return '/optimizations/'.DB::table('resume_optimizations')->where('request_key', $key)->sole()->id;
        };
        $url = $create();
        $this->post($url.'/suggest')->assertSessionHasErrors('consent');
        $this->post($url.'/suggest', ['consent' => 1])->assertSessionHasErrors('ai');
        $this->assertDatabaseHas('ai_usage_events', ['status' => 'released']);
        foreach ([1, 2] as $_) {
            $this->post($url.'/suggest', ['consent' => 1])->assertRedirect($url);
        }
        $this->get($url)->assertOk()->assertSee('Từ khóa gợi ý');
        $this->post($create().'/suggest', ['consent' => 1])->assertSessionHasErrors('ai');
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['messages'][1]['content'] === 'React, SQL');
        $this->assertDatabaseCount('ai_usage_events', 1);
    }

    public function test_chat_calendar_uses_local_day_and_history_scope(): void
    {
        $this->travelTo(now()->parse('2026-12-26 15:00:00 UTC'));
        $this->actingAs($user = User::factory()->create()->refresh());
        foreach ([$user, User::factory()->create()->refresh()] as $owner) {
            $job = $owner->applications()->create(['company' => $owner->is($user) ? 'Mây Studio' : 'Other Co', 'position' => 'Dev', 'status' => 'Saved']);
            $job->interviews()->create(['title' => 'Vòng 1', 'starts_at' => '2026-12-26 18:00:00+00', 'timezone' => 'UTC', 'duration_minutes' => 30, 'format' => 'Online']);
        }
        $payload = ['question' => 'Ngày mai tôi có lịch phỏng vấn nào?', 'request_key' => Str::uuid()->toString()];
        $this->post('/chat', $payload)->assertRedirect('/chat/history');
        $this->post('/chat', $payload)->assertRedirect();
        $this->assertDatabaseCount('chat_messages', 1);
        $this->get('/chat/history')->assertOk()->assertSee('27/12/2026')->assertSee('01:00')->assertSee('Mây Studio')->assertDontSee('Other Co');
        $this->actingAs($owner)->get('/chat/history')->assertDontSee('Mây Studio');
        $this->delete('/chat/history');
        $this->assertDatabaseCount('chat_messages', 1);
        $this->actingAs($user)->delete('/chat/history');
        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_google_disabled_then_verified_subject_and_no_email_merge(): void
    {
        config(['services.google.enabled' => false]);
        $this->get('/auth/google')->assertNotFound();
        config(['services.google.enabled' => true]);
        $profile = (new \Laravel\Socialite\Two\User)->setRaw(['email_verified' => true])->map(['id' => 'abc', 'name' => 'Demo', 'email' => 'a@example.test']);
        Socialite::shouldReceive('driver->user')->andReturn($profile);
        $this->get('/auth/google/callback')->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs(User::sole());
        $this->post('/logout');
        $profile->id = 'another';
        $this->get('/auth/google/callback')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseCount('oauth_identities', 1);
    }
}
