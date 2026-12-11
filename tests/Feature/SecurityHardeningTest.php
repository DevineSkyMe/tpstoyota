<?php

namespace Tests\Feature;

use App\Models\Message;
use App\Models\UserAccount;
use App\Support\SafeUrl;
use App\Support\WeakPasswords;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use DatabaseTransactions;

    private function as(string $role): UserAccount
    {
        $user = UserAccount::where('role', $role)->orderBy('id')->firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    public function test_safe_url_blocks_script_schemes_and_allows_normal_links(): void
    {
        foreach (['javascript:alert(1)', ' javascript:alert(1)', 'JaVaScRiPt:alert(1)', 'data:text/html,<script>', 'vbscript:x', '//evil.example/x', "http://a.test/\"onmouseover=\"x", 'java\\script:alert(1)'] as $bad) {
            $this->assertFalse(SafeUrl::isSafe($bad), "expected unsafe: {$bad}");
            $this->assertSame('#', SafeUrl::href($bad));
        }

        foreach (['https://portal.example.com/reports/1', 'http://localhost:8000/x?a=1', '/reports/workshop/1', 'reports/score_reports/a.pdf'] as $good) {
            $this->assertTrue(SafeUrl::isSafe($good), "expected safe: {$good}");
        }
    }

    public function test_message_attachment_with_script_scheme_is_rejected(): void
    {
        $this->as(UserAccount::ROLE_OMDD);
        $admin = UserAccount::where('role', UserAccount::ROLE_ADMIN)->firstOrFail();

        $this->post(route('messages.store'), [
            'receiver_id' => $admin->id,
            'message' => 'halo',
            'attachment_path' => 'javascript:alert(document.cookie)',
        ])->assertSessionHasErrors('attachment_path');

        $this->assertFalse(Message::where('attachment_path', 'like', 'javascript:%')->exists());
    }

    public function test_stored_unsafe_attachment_is_not_rendered_as_link(): void
    {
        $admin = $this->as(UserAccount::ROLE_ADMIN);
        $message = Message::create([
            'sender_id' => $admin->id,
            'receiver_id' => $admin->id,
            'related_type' => 'manual_message',
            'message' => 'legacy row',
            'attachment_path' => 'javascript:alert(1)',
        ]);

        $this->get(route('messages.show', $message))
            ->assertOk()
            ->assertDontSee('javascript:alert(1)', false);
    }

    public function test_removed_api_endpoints_are_not_exposed(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        foreach (['/api/dashboard/stats', '/api/employees', '/api/activities', '/api/workshops', '/api/messages'] as $uri) {
            $this->getJson($uri)->assertNotFound();
        }
    }

    public function test_security_headers_are_present(): void
    {
        $this->as(UserAccount::ROLE_ADMIN);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy');
    }

    public function test_default_password_login_is_forced_to_change_password_first(): void
    {
        $user = UserAccount::where('role', UserAccount::ROLE_KARYAWAN)->orderBy('id')->firstOrFail();
        $user->forceFill(['password' => 'password'])->save();

        $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])->assertRedirect();

        $this->get(route('dashboard'))->assertRedirect(route('settings'));
        $this->get(route('settings'))->assertOk()->assertSee('masih password default');

        $this->put(route('settings.password'), [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');

        $this->put(route('settings.password'), [
            'current_password' => 'password',
            'password' => 'Str0ng!Portal-2026',
            'password_confirmation' => 'Str0ng!Portal-2026',
        ])->assertSessionHasNoErrors();

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_weak_password_helper(): void
    {
        $this->assertTrue(WeakPasswords::isWeak('password'));
        $this->assertTrue(WeakPasswords::isWeak('Password'));
        $this->assertTrue(WeakPasswords::isWeak('short1'));
        $this->assertFalse(WeakPasswords::isWeak('Str0ng!Portal-2026'));
    }
}
