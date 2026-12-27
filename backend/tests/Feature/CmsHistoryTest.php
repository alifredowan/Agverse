<?php

namespace Tests\Feature;

use App\Mail\LeadReceivedMail;
use App\Mail\RoiReportMail;
use App\Models\CmsEntry;
use App\Models\ContactSubmission;
use App\Models\User;
use Database\Seeders\CmsSeeder;
use Database\Seeders\ProductPagesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function article(string $title, ?int $id = null, string $cover = ''): array
    {
        return $this->postJson('/admin/entries', array_filter(['id' => $id]) + [
            'kind' => 'article', 'slug' => 'soil', 'action' => 'publish',
            'draft' => ['en' => ['title' => $title, 'body' => 'Body', 'cover' => $cover], 'ar' => ['title' => '']],
        ])->assertSuccessful()->json();
    }

    public function test_an_older_version_can_be_restored_without_touching_the_live_site(): void
    {
        $this->actingAs(User::factory()->create());
        $id = $this->article('First')['id'];
        $this->article('Second', $id);

        $revisions = $this->getJson("/admin/entries/$id/revisions")->assertOk()->assertJsonCount(2)->json();
        $this->postJson("/admin/entries/$id/revisions/{$revisions[1]['id']}/restore")->assertOk();

        $entry = CmsEntry::find($id);
        $this->assertSame('First', $entry->draft['en']['title']);
        $this->assertSame('Second', $entry->published['en']['title']);
    }

    public function test_history_and_media_deletion_require_sign_in(): void
    {
        $this->getJson('/admin/entries/1/revisions')->assertUnauthorized();
        $this->postJson('/admin/media/delete', ['name' => 'a.jpg'])->assertUnauthorized();
    }

    public function test_only_unused_uploads_can_be_deleted(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('cms/used.jpg', 'x');
        Storage::disk('public')->put('cms/spare.jpg', 'x');
        $this->actingAs(User::factory()->create());
        $this->article('Cover', null, '/cms-media/used.jpg');

        $this->postJson('/admin/media/delete', ['name' => 'used.jpg'])->assertUnprocessable();
        $this->postJson('/admin/media/delete', ['name' => '../../.env'])->assertUnprocessable();
        $this->postJson('/admin/media/delete', ['name' => 'spare.jpg'])->assertOk();
        Storage::disk('public')->assertExists('cms/used.jpg');
        Storage::disk('public')->assertMissing('cms/spare.jpg');
    }

    public function test_roi_report_is_calculated_on_the_server_and_saved_as_a_lead(): void
    {
        Mail::fake();
        $this->seed(CmsSeeder::class);
        $input = ['fullName' => 'Sara', 'email' => 'sara@farm.ae', 'hectares' => 50, 'waterCost' => 120000, 'cropId' => 'dates'];

        $this->postJson('/api/roi-report', $input)->assertOk();
        $this->postJson('/api/roi-report', ['cropId' => 'nope'] + $input)->assertStatus(400);

        Mail::assertSent(RoiReportMail::class, fn ($mail) => $mail->hasTo('sara@farm.ae') && $mail->report['waterSaved'] === 98400 && str_contains($mail->render(), '98,400'));
        Mail::assertNotSent(LeadReceivedMail::class);
        $this->assertDatabaseHas('contact_submissions', ['email' => 'sara@farm.ae', 'interest' => 'ROI report']);
    }

    public function test_visitor_text_cannot_add_links_to_emails(): void
    {
        $lead = new ContactSubmission(['submission_id' => 'X', 'full_name' => '[Win](https://evil.example)', 'email' => 'a@b.ae', 'message' => 'Hi']);

        $this->assertStringNotContainsString('href="https://evil.example"', (new LeadReceivedMail($lead, 'message'))->render());
    }

    public function test_product_pages_are_built_from_the_homepage(): void
    {
        $this->seed([CmsSeeder::class, ProductPagesSeeder::class]);

        $this->getJson('/api/cms?path=/drone-fleet')->assertOk()->assertJsonPath('content.content.en.photo.image', '/assets/AI-brain-3.jpeg');
    }
}
