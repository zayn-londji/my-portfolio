<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\Notifications\ResetMemberPassword;
use App\Notifications\VerifyMemberEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class AuthGoogleAndVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    private function configureGoogleOAuth(): void
    {
        config([
            'services.google.client_id' => 'test-google-client-id',
            'services.google.client_secret' => 'test-google-client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
    }

    private function mockGoogleSocialiteUser(
        string $id,
        string $email,
        string $name = 'Google Member',
        bool $emailVerified = true,
        ?string $avatar = 'https://lh3.googleusercontent.com/test-avatar.png'
    ): void {
        $socialiteUser = (new SocialiteUser)->map([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'avatar' => $avatar,
        ]);
        $socialiteUser->user = [
            'sub' => $id,
            'email' => $email,
            'email_verified' => $emailVerified,
        ];

        $provider = Mockery::mock();
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    public function test_admin_is_isolated_from_member_login_google_and_password_reset(): void
    {
        Notification::fake();
        $this->configureGoogleOAuth();

        $admin = User::factory()->create([
            'email' => 'secret-admin@example.com',
            'password' => Hash::make('AdminPass123!'),
            'is_admin' => true,
            'role' => 'admin',
        ]);

        // 1. Old /admin URLs return 404; secret path redirects cleanly with noindex header.
        $adminPath = '/'.config('app.admin_path');
        $this->get('/admin')->assertNotFound();
        $this->get('/admin/login')->assertNotFound();
        $this->get($adminPath)
            ->assertRedirect($adminPath.'/login')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        // 2. Admin cannot sign in on public /connexion even with valid password.
        $this->post('/connexion', [
            'email' => $admin->email,
            'password' => 'AdminPass123!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // 3. Admin cannot sign in via Google OAuth callback.
        $this->mockGoogleSocialiteUser('google-admin-id', $admin->email, 'Admin');
        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertGuest();

        // 4. Admin cannot request member password reset (generic message, zero email sent).
        $this->post(route('password.email'), ['email' => $admin->email])
            ->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_registration_sends_verification_and_soft_blocks_sensitive_actions(): void
    {
        Notification::fake();
        Storage::fake('local');

        $response = $this->post('/inscription', [
            'name' => 'Nouveau Membre',
            'email' => 'NOUVEAU-TEST@example.com',
            'country' => 'Cameroun',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ]);

        $response->assertRedirect('/mon-espace');

        $member = User::where('email', 'nouveau-test@example.com')->firstOrFail();
        $this->assertNull($member->email_verified_at);
        Notification::assertSentTo($member, VerifyMemberEmail::class);

        // Allowed into dashboard & profile with reminder banner.
        $this->actingAs($member)
            ->get('/mon-espace')
            ->assertOk()
            ->assertSee('Email non confirmé');
        $this->actingAs($member)
            ->get('/mon-espace/profil')
            ->assertOk()
            ->assertSee('En attente');

        // Sensitive actions are soft-blocked and redirect to /verifier-email.
        $freeCourse = Course::published()->where('price_cents', 0)->where('price_xaf', 0)->firstOrFail();
        $this->actingAs($member)
            ->post(route('member.courses.enroll-free', $freeCourse))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($member)
            ->get(route('member.courses.learn', $freeCourse))
            ->assertRedirect(route('verification.notice'));

        $paidCourse = Course::published()->where('price_cents', '>', 0)->firstOrFail();
        $this->actingAs($member)
            ->get(route('member.courses.resources.download', [$paidCourse, 0]))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($member)
            ->post(route('checkout.paypal.create'), [
                'type' => 'course',
                'slug' => $paidCourse->slug,
                'customer_name' => 'Nouveau Membre',
                'customer_email' => $member->email,
            ])
            ->assertRedirect(route('verification.notice'));

        $member->forceFill(['cv_studio_enabled' => true])->save();
        $this->actingAs($member)
            ->get(route('cv.index'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($member)
            ->put(route('member.profile.update'), [
                'name' => 'Nouveau Membre',
                'current_password' => 'secret1234',
                'password' => 'newsecret1234',
                'password_confirmation' => 'newsecret1234',
            ])
            ->assertRedirect(route('verification.notice'));

        // Resend verification email.
        Notification::fake();
        $this->actingAs($member)
            ->post(route('verification.send'))
            ->assertSessionHas('status');
        Notification::assertSentTo($member, VerifyMemberEmail::class);

        // Verify via signed link.
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $member->id, 'hash' => sha1($member->getEmailForVerification())]
        );

        $this->actingAs($member)
            ->get($verificationUrl)
            ->assertRedirect(route('member.dashboard'));

        $this->assertTrue($member->fresh()->hasVerifiedEmail());

        // Now free course enrollment works cleanly.
        $this->actingAs($member->fresh())
            ->post(route('member.courses.enroll-free', $freeCourse))
            ->assertRedirect(route('member.courses.learn', $freeCourse));
    }

    public function test_new_google_user_creates_verified_passwordless_member_account(): void
    {
        $this->configureGoogleOAuth();
        $this->mockGoogleSocialiteUser('google-new-1001', 'new-google@example.com', 'Jane Google');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('member.dashboard'));

        $user = User::where('email', 'new-google@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-new-1001', $user->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->getAuthPassword());
        $this->assertFalse($user->hasPassword());
        $this->assertFalse($user->is_admin);

        // Logout & try password login → helpful Google guidance message.
        $this->post(route('logout'));
        $this->post('/connexion', [
            'email' => $user->email,
            'password' => 'anything123',
        ])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Google', session('errors')->first('email'));

        // Cannot unlink Google before setting a password.
        $this->actingAs($user)
            ->delete(route('member.profile.google.unlink'))
            ->assertSessionHasErrors('google');
        $this->assertTrue($user->fresh()->hasGoogleLinked());

        // Set a local password (no current_password required for Google-only member).
        $this->actingAs($user)
            ->put(route('member.profile.update'), [
                'name' => 'Jane Google',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue($user->hasPassword());
        $this->assertTrue($user->canDisconnectGoogle());

        // Now unlink Google works and password login works.
        $this->actingAs($user)
            ->delete(route('member.profile.google.unlink'))
            ->assertSessionHas('status');
        $this->assertFalse($user->fresh()->hasGoogleLinked());

        $this->post(route('logout'));
        $this->post('/connexion', [
            'email' => $user->email,
            'password' => 'NewPassword123!',
        ])->assertRedirect(route('member.dashboard'));
    }

    public function test_verified_password_member_keeps_password_when_linking_via_google_login(): void
    {
        $this->configureGoogleOAuth();

        $member = User::factory()->create([
            'email' => 'verified-member@example.com',
            'password' => Hash::make('OriginalPass123!'),
            'is_admin' => false,
            'role' => 'member',
        ]);
        $this->assertTrue($member->hasVerifiedEmail());

        $this->mockGoogleSocialiteUser('google-link-2002', $member->email, $member->name);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('member.dashboard'));

        $member->refresh();
        $this->assertSame('google-link-2002', $member->google_id);
        $this->assertTrue(Hash::check('OriginalPass123!', $member->getAuthPassword()));

        // Existing password still works after Google login.
        $this->post(route('logout'));
        $this->post('/connexion', [
            'email' => $member->email,
            'password' => 'OriginalPass123!',
        ])->assertRedirect(route('member.dashboard'));
    }

    public function test_unverified_password_member_has_password_cleared_on_google_login_to_prevent_pre_hijacking(): void
    {
        $this->configureGoogleOAuth();

        $member = User::factory()->unverified()->create([
            'email' => 'unverified-target@example.com',
            'password' => Hash::make('AttackerPass123!'),
            'is_admin' => false,
            'role' => 'member',
        ]);

        $this->mockGoogleSocialiteUser('google-real-owner-3003', $member->email, 'Real Owner');

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('member.dashboard'));

        $member->refresh();
        $this->assertSame('google-real-owner-3003', $member->google_id);
        $this->assertTrue($member->hasVerifiedEmail());
        $this->assertNull($member->getAuthPassword());
    }

    public function test_google_unverified_email_is_rejected(): void
    {
        $this->configureGoogleOAuth();
        $this->mockGoogleSocialiteUser('google-unverified-4004', 'sketchy@example.com', 'Sketchy', false);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'sketchy@example.com']);
    }

    public function test_authenticated_member_can_link_and_unlink_google_from_profile(): void
    {
        $this->configureGoogleOAuth();

        $member = User::factory()->create([
            'email' => 'profile-link@example.com',
            'password' => Hash::make('ProfilePass123!'),
            'is_admin' => false,
            'role' => 'member',
        ]);

        $this->actingAs($member)
            ->withSession(['google_auth_intent' => 'link']);
        $this->mockGoogleSocialiteUser('google-profile-5005', $member->email, $member->name);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('member.profile'))
            ->assertSessionHas('status');

        $this->assertSame('google-profile-5005', $member->fresh()->google_id);

        $this->actingAs($member->fresh())
            ->delete(route('member.profile.google.unlink'))
            ->assertSessionHas('status');

        $this->assertNull($member->fresh()->google_id);
    }

    public function test_member_and_google_only_user_can_reset_password(): void
    {
        Notification::fake();

        $member = User::factory()->unverified()->create([
            'email' => 'reset-member@example.com',
            'password' => null,
            'google_id' => 'google-reset-6006',
            'is_admin' => false,
            'role' => 'member',
        ]);

        $this->post(route('password.email'), ['email' => $member->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($member, ResetMemberPassword::class);

        $token = Password::broker()->createToken($member);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $member->email,
            'password' => 'ResetSuccess123!',
            'password_confirmation' => 'ResetSuccess123!',
        ])->assertRedirect(route('login'));

        $member->refresh();
        $this->assertTrue($member->hasVerifiedEmail());
        $this->assertTrue($member->hasGoogleLinked());
        $this->assertTrue(Hash::check('ResetSuccess123!', $member->getAuthPassword()));

        $this->post('/connexion', [
            'email' => $member->email,
            'password' => 'ResetSuccess123!',
        ])->assertRedirect(route('member.dashboard'));
    }
}
