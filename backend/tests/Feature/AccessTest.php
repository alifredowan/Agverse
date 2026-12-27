<?php

namespace Tests\Feature;

use App\Models\CmsEntry;
use App\Models\ContactSubmission;
use App\Models\User;
use App\Support\TwoFactor;
use Database\Seeders\CmsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{User, string, array} user, secret, recovery codes */
    private function protectedUser(): array
    {
        $user = User::factory()->create();
        $secret = TwoFactor::begin($user)['secret'];
        $codes = TwoFactor::confirm($user, (new Google2FA)->getCurrentOtp($secret));
        $user->forceFill(['two_factor_last_used' => null])->save();

        return [$user, $secret, $codes];
    }

    private function password(User $user)
    {
        return $this->post('/admin/login', ['email' => $user->email, 'password' => 'password']);
    }

    public function test_two_factor_accounts_are_not_signed_in_by_password_alone(): void
    {
        [$user, $secret] = $this->protectedUser();

        $this->password($user)->assertRedirect('/admin/two-factor');
        $this->assertGuest();
        $this->get('/admin/media')->assertRedirect('/admin/login');
        $this->get('/admin/two-factor')->assertOk()->assertSee('Enter your code');

        $this->post('/admin/two-factor', ['code' => 'abcdef'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $code = (new Google2FA)->getCurrentOtp($secret);
        $this->post('/admin/two-factor', ['code' => $code])->assertRedirect('/admin/media');
        $this->assertAuthenticatedAs($user);

        // The same code does not work a second time.
        $this->assertFalse(TwoFactor::verify($user, $code));
    }

    public function test_recovery_codes_work_once(): void
    {
        [$user, , $codes] = $this->protectedUser();
        $this->assertCount(8, $codes);

        $this->assertTrue(TwoFactor::verify($user, strtoupper($codes[0])));
        $this->assertFalse(TwoFactor::verify($user, $codes[0]));
        $this->assertStringNotContainsString($codes[1], json_encode($user->fresh()->two_factor_recovery_codes));
        $this->assertStringNotContainsString('two_factor_secret', $user->fresh()->toJson());
    }

    public function test_code_guessing_is_limited_and_the_challenge_expires(): void
    {
        [$user, $secret] = $this->protectedUser();
        $this->password($user);
        foreach (range(1, 5) as $_) {
            $this->post('/admin/two-factor', ['code' => 'wrong']);
        }
        $this->post('/admin/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->travel(11)->minutes();
        $this->post('/admin/two-factor', ['code' => (new Google2FA)->getCurrentOtp($secret)])->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_setup_needs_the_password_and_a_valid_code(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->postJson('/admin/account/two-factor', ['password' => 'nope'])->assertUnprocessable();
        $setup = $this->postJson('/admin/account/two-factor', ['password' => 'password'])->assertOk()->json();
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $setup['qr']);
        $this->postJson('/admin/account/two-factor/confirm', ['code' => 'x'])->assertUnprocessable();
        $this->assertFalse($user->fresh()->hasTwoFactor());

        $this->postJson('/admin/account/two-factor/confirm', ['code' => (new Google2FA)->getCurrentOtp($setup['secret'])])->assertOk()->assertJsonCount(8, 'recovery_codes');
        $this->assertTrue($user->fresh()->hasTwoFactor());

        // An open browser must not be able to swap in a new phone.
        $this->postJson('/admin/account/two-factor', ['password' => 'password'])->assertConflict();
        $this->postJson('/admin/account/two-factor/disable', ['password' => 'nope'])->assertUnprocessable();
        $this->postJson('/admin/account/two-factor/disable', ['password' => 'password'])->assertOk();
        $this->assertFalse($user->fresh()->hasTwoFactor());
    }

    public function test_editors_manage_content_but_never_see_leads_or_settings(): void
    {
        $this->seed(CmsSeeder::class);
        ContactSubmission::create(['submission_id' => 'L1', 'full_name' => 'Private Person', 'email' => 'private@farm.ae', 'interest' => 'x', 'message' => 'secret message']);
        $settings = CmsEntry::where('kind', 'settings')->first();
        $this->actingAs(User::factory()->editor()->create());

        $this->get('/admin/media')->assertOk()->assertDontSee('private@farm.ae')->assertDontSee('Audit requests</a>', false)->assertDontSee('href="#/users"', false);
        $this->postJson('/admin/entries', ['kind' => 'article', 'slug' => 'news', 'action' => 'publish', 'draft' => ['en' => ['title' => 'T', 'body' => 'B'], 'ar' => ['title' => '']]])->assertSuccessful();

        $this->postJson('/admin/entries', ['id' => $settings->id, 'kind' => 'settings', 'slug' => 'site', 'action' => 'publish', 'draft' => $settings->draft])->assertForbidden();
        $this->getJson("/admin/entries/{$settings->id}/revisions")->assertForbidden();
        $this->postJson("/admin/entries/{$settings->id}/revisions/1/restore")->assertForbidden();
        foreach (['/admin/leads/audits.csv', '/admin/leads/messages.csv', '/admin/users', '/api/contact', '/api/audit-request', '/api/audit-request/AGV-1'] as $url) {
            $this->getJson($url)->assertForbidden();
        }
        foreach (['/admin/leads/messages/1', '/admin/media/delete', '/admin/users', '/admin/users/1/role', '/admin/users/1/delete', '/admin/users/1/reset-two-factor'] as $url) {
            $this->postJson($url, ['role' => 'admin'])->assertForbidden();
        }
    }

    public function test_admins_manage_the_team_and_one_admin_always_remains(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $made = $this->postJson('/admin/users', ['name' => 'Ed', 'email' => 'ed@agverse.test', 'role' => 'editor'])->assertCreated()->json();
        $ed = User::find($made['user']['id']);
        $this->assertFalse($ed->isAdmin());
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($made['password'], $ed->password));

        $this->postJson("/admin/users/{$admin->id}/role", ['role' => 'editor'])->assertUnprocessable();
        $this->postJson("/admin/users/{$admin->id}/delete")->assertUnprocessable();
        $this->postJson("/admin/users/{$ed->id}/role", ['role' => 'owner'])->assertUnprocessable();
        $this->postJson("/admin/users/{$ed->id}/role", ['role' => 'admin'])->assertOk();
        $this->assertTrue($ed->fresh()->isAdmin());
        $this->postJson("/admin/users/{$ed->id}/delete")->assertOk();
        $this->assertNull($ed->fresh());
    }

    public function test_password_change_needs_the_current_one(): void
    {
        $user = User::factory()->editor()->create();
        $this->actingAs($user);

        $this->postJson('/admin/account/password', ['current_password' => 'nope', 'password' => 'a-long-new-password'])->assertUnprocessable();
        $this->postJson('/admin/account/password', ['current_password' => 'password', 'password' => 'short'])->assertUnprocessable();
        $this->postJson('/admin/account/password', ['current_password' => 'password', 'password' => 'a-long-new-password'])->assertOk();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('a-long-new-password', $user->fresh()->password));
    }
}
