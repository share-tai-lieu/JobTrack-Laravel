<?php

namespace Tests\Feature;

use App\Models\ResumeVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class JobListingTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = 'https://www.topcv.vn/viec-lam/ke-toan-truong-chi-tuyen-nu-nhan-viec-ngay/2370180.html';

    public function test_dashboard_suggests_only_unexpired_jobs_without_saving_them(): void
    {
        $this->actingAs(User::factory()->create()->refresh());
        $this->travelTo(Carbon::parse('2026-12-26', 'Asia/Ho_Chi_Minh'));
        $this->get('/dashboard')->assertOk()->assertSee('JD gợi ý')->assertSee('Ô tô CKC')->assertViewHas('total', 0);
        $this->travelTo(Carbon::parse('2027-01-03', 'Asia/Ho_Chi_Minh'));
        $this->get('/dashboard')->assertDontSee('Ô tô CKC')->assertSee('Minh Giao');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_catalogue_and_drafts_do_not_create_or_submit_applications(): void
    {
        $this->get('/jobs')->assertRedirect('/login');
        $this->get('/compare')->assertRedirect('/login');
        $owner = User::factory()->create()->refresh();
        $this->actingAs($owner);
        $this->travelTo(Carbon::parse('2026-12-26', 'Asia/Ho_Chi_Minh'));
        $this->get('/jobs')->assertOk()->assertSee('Ô tô CKC')->assertSee('Đại Dương')->assertSee('Minh Giao')
            ->assertDontSee('Đã hết hạn');
        $this->get(route('applications.create', ['listing_url' => self::LINK.'?ta_source=SuggestSimilarJobApply_LinkDetail']))
            ->assertOk()->assertSee('2027-01-02T23:59')->assertSee('40000000')->assertSee('chứng chỉ kế toán trưởng')
            ->assertViewHas('app', fn ($app) => $app->status === 'Saved' && $app->url === self::LINK && $app->source === 'TopCV');
        $this->get('/dashboard')->assertOk()->assertViewHas('total', 0);
        $this->travelTo(Carbon::parse('2027-01-01', 'Asia/Ho_Chi_Minh'));
        $this->get('/jobs')->assertSee('Đã hết hạn 31/12/2026')->assertDontSee('Đã hết hạn 02/01/2027');
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_an_unknown_link_only_prefills_known_fields(): void
    {
        $this->actingAs(User::factory()->create()->refresh());
        $url = 'https://jobs.example.org/viec-lam/chief/2370180.html';
        $this->get(route('applications.create', ['listing_url' => $url]))->assertOk()
            ->assertSee($url)->assertDontSee('Ô tô CKC')
            ->assertViewHas('app', fn ($app) => $app->position === null && $app->source === null);
        $this->get(route('applications.create', ['listing_url' => 'https://www.topcv.vn/viec-lam/other/12345.html']))
            ->assertOk()->assertViewHas('app', fn ($app) => $app->job_code === '12345' && $app->source === 'TopCV' && $app->job_description === null);
        $this->from('/jobs')->get('/applications/create?listing_url=invalid')->assertRedirect('/jobs')->assertSessionHasErrors('listing_url');
    }

    public function test_different_topcv_posts_and_the_same_code_on_another_source_can_coexist(): void
    {
        $user = User::factory()->create()->refresh();
        $this->actingAs($user);
        $fields = ['position' => 'Kế toán', 'company' => 'Ví dụ', 'status' => 'Saved'];
        foreach ([['TopCV', null], ['TopCV', '2370180'], ['TopCV', '2369329'], ['Khác', '2370180']] as [$source, $code]) {
            $this->post('/applications', $fields + ['request_key' => (string) Str::uuid(), 'source' => $source, 'job_code' => $code])
                ->assertSessionDoesntHaveErrors();
        }
        $this->post('/applications', $fields + ['request_key' => (string) Str::uuid(), 'source' => 'topcv', 'job_code' => '2370180'])
            ->assertSessionHasErrors('url');
        $this->assertDatabaseCount('applications', 4);
    }

    public function test_import_can_be_saved_once_and_compared_only_by_its_owner(): void
    {
        $user = User::factory()->create()->refresh();
        $this->actingAs($user);
        $response = $this->get(route('applications.create', ['listing_url' => self::LINK]))->assertOk();
        $draft = $response->viewData('app');
        $fields = $draft->toArray();
        $fields['deadline_at'] = $draft->deadline_at->tz($user->timezone)->format('Y-m-d\TH:i');
        $this->post('/applications', $fields + ['request_key' => (string) Str::uuid()])->assertSessionDoesntHaveErrors();
        $job = $user->applications()->sole();
        $this->assertSame('CKC', $job->companyInitials());
        $this->assertNull($job->applied_at);
        $this->assertSame('2027-01-02 16:59', $job->deadline_at->utc()->format('Y-m-d H:i'));
        $this->get('/jobs')->assertSee('Xem hồ sơ');
        $this->post('/applications', $fields + ['request_key' => (string) Str::uuid()])->assertSessionHasErrors();
        $this->assertDatabaseCount('applications', 1);
        $this->post('/resumes', ['request_key' => (string) Str::uuid(), 'name' => 'CV kế toán', 'title' => 'Kế toán',
            'summary' => 'Có kinh nghiệm quản lý nhóm', 'skills' => 'ngân quỹ'])->assertSessionDoesntHaveErrors();
        $version = ResumeVersion::sole();
        $this->get("/compare?job=$job->id&version=$version->id")->assertOk()->assertSee('quản lý nhóm')->assertSee('Ô tô CKC');
        $this->get('/applications?view=pipeline')->assertOk()->assertSee('Ô tô CKC');
        $this->get('/resumes?mode=grid')->assertOk()->assertSee('CV kế toán');
        $this->actingAs(User::factory()->create()->refresh());
        $this->get('/jobs')->assertDontSee('Xem hồ sơ');
        $this->get("/compare?job=$job->id")->assertNotFound();
        $this->get("/compare?version=$version->id")->assertNotFound();
        $this->get('/compare')->assertOk()->assertDontSee('CV kế toán')->assertDontSee('Ô tô CKC');
    }
}
