<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportAndGoalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_preview_is_private_and_only_selected_rows_are_saved(): void
    {
        $owner = User::factory()->create()->refresh();
        $this->actingAs($owner)->get('/applications/import')->assertOk();
        $file = UploadedFile::fake()->createWithContent('jobs.csv', "\xEF\xBB\xBFcompany,position,url\nA,QA,https://example.com/1\nB,,\nC,UX,https://EXAMPLE.com/1#ref\nD,Dev,");
        $preview = $this->post('/applications/import/preview', ['csv' => $file])
            ->assertOk()->assertSee('Thiếu vị trí')->assertSee('Trùng đường dẫn');
        $this->assertDatabaseCount('applications', 0);
        $payload = ['batch' => $preview->viewData('batch'), 'lines' => [2]];
        $this->actingAs(User::factory()->create()->refresh())->post('/applications/import/confirm', $payload)->assertSessionHasErrors('csv');
        $this->actingAs($owner)->post('/applications/import/confirm', $payload)->assertSessionHas('ok', 'Đã lưu 1 hồ sơ.');
        $this->post('/applications/import/confirm', $payload)->assertSessionHasErrors('csv');
        $this->assertDatabaseCount('applications', 1);
        $this->assertDatabaseHas('applications', ['company' => 'A', 'user_id' => $owner->id, 'status' => 'Saved']);
    }

    public function test_expired_or_changed_import_does_not_create_duplicates(): void
    {
        $owner = User::factory()->create()->refresh();
        $this->actingAs($owner);
        $preview = fn () => $this->post('/applications/import/preview', [
            'csv' => UploadedFile::fake()->createWithContent('jobs.csv', "company,position,source,job_code\nA,QA,TopCV,123"),
        ])->assertOk()->viewData('batch');
        $expired = $preview();
        $this->travel(16)->minutes();
        $this->post('/applications/import/confirm', ['batch' => $expired, 'lines' => [2]])->assertSessionHasErrors('csv');
        $this->assertDatabaseCount('applications', 0);
        $batch = $preview();
        $other = $preview();
        $this->post('/applications/import/confirm', ['batch' => $batch, 'lines' => [2]])->assertSessionHas('ok', 'Đã lưu 1 hồ sơ.');
        $this->post('/applications/import/confirm', ['batch' => $other, 'lines' => [2]])->assertSessionHas('ok', 'Đã lưu 0 hồ sơ.')->assertSessionHas('failures.2');
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_goal_is_private_positive_and_can_be_disabled(): void
    {
        $owner = User::factory()->create()->refresh();
        $this->actingAs($owner)->put('/goals', ['weekly_applications' => 0])->assertSessionHasErrors('weekly_applications');
        $this->put('/goals', ['weekly_applications' => 11, 'monthly_interviews' => 4])->assertSessionDoesntHaveErrors();
        $this->get('/analytics')->assertOk()->assertSee('0 / 11');
        $this->actingAs(User::factory()->create()->refresh())->get('/analytics')->assertOk()->assertDontSee('0 / 11');
        $this->actingAs($owner)->put('/goals', ['weekly_applications' => null])->assertSessionDoesntHaveErrors();
        $this->assertDatabaseHas('analytics_goals', ['user_id' => $owner->id, 'weekly_applications' => null, 'monthly_interviews' => 4]);
    }
}
