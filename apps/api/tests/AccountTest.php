<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

final class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_login_private_profile_and_revocation(): void
    {
        $data = ['email' => 'learner@example.test', 'password' => 'Synthetic passphrase', 'adult' => true];
        $this->postJson('/api/v1/register', $data)->assertStatus(202);
        $mail = Mail::mailer()->getSymfonyTransport()->messages()->last()->getOriginalMessage()->getTextBody();
        preg_match('/\b\d{6}\b/', $mail, $matches);
        $this->postJson('/api/v1/login', $data)->assertForbidden();
        $token = $this->postJson('/api/v1/login', $data + ['code' => $matches[0]])->assertOk()->json('token');
        $this->withToken($token)->getJson('/api/v1/me/profile')->assertOk()->assertJsonPath('ai', false);
        $profile = ['goal' => 'Explain a proposal', 'minutes' => 30, 'timezone' => 'America/Edmonton', 'target' => 'B2', 'adult' => true, 'ai' => true, 'microphone' => false, 'save_audio' => false];
        $this->patchJson('/api/v1/me/profile', $profile)->assertOk()->assertJsonPath('goal', $profile['goal']);
        $this->assertStringNotContainsString($profile['goal'], User::first()->getRawOriginal('profile'));
        $this->postJson('/api/v1/logout')->assertNoContent();
        Auth::forgetGuards();
        $this->getJson('/api/v1/me/profile')->assertUnauthorized();
    }

    public function test_guest_and_underage_registration(): void
    {
        $this->getJson('/api/v1/me/profile')->assertUnauthorized();
        $this->postJson('/api/v1/register', ['adult' => false])->assertUnprocessable();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_expired_unverified_signup_can_restart_with_a_new_passphrase(): void
    {
        $original = ['email' => 'restart@example.test', 'password' => 'First synthetic passphrase', 'adult' => true];
        $replacement = array_replace($original, ['password' => 'Second synthetic passphrase']);
        $messages = Mail::mailer()->getSymfonyTransport()->messages();
        $this->postJson('/api/v1/register', $original)->assertAccepted();
        $this->postJson('/api/v1/register', $replacement)->assertAccepted();
        $this->assertCount(1, $messages);

        $this->travel(11)->minutes();
        $this->postJson('/api/v1/register', $replacement)->assertAccepted();
        $this->assertCount(2, $messages);
        preg_match('/\b\d{6}\b/', $messages->last()->getOriginalMessage()->getTextBody(), $matches);
        $this->postJson('/api/v1/login', $original + ['code' => $matches[0]])->assertUnauthorized();
        $this->postJson('/api/v1/login', $replacement)->assertForbidden();
        $this->postJson('/api/v1/login', $replacement + ['code' => $matches[0]])->assertOk();

        $this->travel(11)->minutes();
        $this->postJson('/api/v1/register', $original)->assertAccepted();
        $this->assertCount(2, $messages);
        $this->postJson('/api/v1/login', $original)->assertUnauthorized();
        $this->postJson('/api/v1/login', $replacement)->assertOk();
    }
}
