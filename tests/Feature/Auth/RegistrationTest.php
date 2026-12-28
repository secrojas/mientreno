<?php

namespace Tests\Feature\Auth;

use App\Enums\ProfileFocus;
use App\Models\Business;
use App\Models\User;
use App\Support\InvitationToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'focus' => ProfileFocus::Training->value,
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Quiero entrenar')
            ->assertSee('Quiero ordenar mi salud');
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', $this->payload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::firstWhere('email', 'test@example.com');
        $this->assertSame('runner', $user->role);
        $this->assertSame(ProfileFocus::Training, $user->focus);
    }

    public function test_user_can_register_with_health_focus(): void
    {
        $this->post('/register', $this->payload(['focus' => ProfileFocus::Health->value]));

        $this->assertSame(ProfileFocus::Health, User::firstWhere('email', 'test@example.com')->focus);
    }

    public function test_coach_is_always_registered_with_training_focus(): void
    {
        $this->post('/register', $this->payload([
            'is_coach' => '1',
            'focus' => ProfileFocus::Health->value,
        ]));

        $user = User::firstWhere('email', 'test@example.com');
        $this->assertSame('coach', $user->role);
        $this->assertSame(ProfileFocus::Training, $user->focus);
    }

    public function test_focus_is_required_and_must_be_valid(): void
    {
        $this->post('/register', $this->payload(['focus' => '']))->assertSessionHasErrors('focus');
        $this->post('/register', $this->payload(['focus' => 'otro']))->assertSessionHasErrors('focus');

        $this->assertGuest();
    }

    public function test_role_cannot_be_forced_from_the_request(): void
    {
        $this->post('/register', $this->payload(['role' => 'admin']));

        $this->assertSame('runner', User::firstWhere('email', 'test@example.com')->role);
    }

    public function test_valid_invitation_assigns_the_business(): void
    {
        $business = Business::create(['name' => 'Equipo Uno']);
        $token = InvitationToken::for($business->id);

        $this->get('/register?invitation='.$token)->assertOk()->assertSee('Equipo Uno');
        $this->post('/register', $this->payload(['invitation_token' => $token]));

        $this->assertSame($business->id, User::firstWhere('email', 'test@example.com')->business_id);
    }

    public function test_forged_invitation_is_rejected(): void
    {
        $business = Business::create(['name' => 'Equipo Uno']);
        $forged = base64_encode("business:{$business->id}");

        $this->get('/register?invitation='.$forged)->assertOk()->assertDontSee('Equipo Uno');
        $this->post('/register', $this->payload(['invitation_token' => $forged]))
            ->assertSessionHasErrors('invitation_token');

        $this->assertGuest();
    }

    public function test_invitation_signature_cannot_be_reused_for_another_business(): void
    {
        $signature = explode('.', InvitationToken::for(1))[1];

        $this->assertNull(InvitationToken::businessId('2.'.$signature));
        $this->assertSame(1, InvitationToken::businessId(InvitationToken::for(1)));
    }
}
