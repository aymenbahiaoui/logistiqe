<?php

namespace Tests\Feature\Console;

use App\Models\Company;
use App\Models\ConsoleImpersonationToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Intelligence Logistique Console (back-office éditeur, dépôt séparé) —
 * `companies.suspended_at` is written only by that back-office (a column-
 * grained MySQL GRANT, see docs/architecture-console.md §1 in that other
 * repo); coverage here is entirely about how THIS app reacts to it.
 */
class CompanySuspensionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_suspended_company_cannot_log_in(): void
    {
        $company = Company::factory()->create(['suspended_at' => now()]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    /**
     * The exact scenario named in the correction: a session already open
     * at the moment of suspension must be cut at its NEXT request, not
     * merely at its next login attempt.
     */
    public function test_a_session_open_at_the_moment_of_suspension_is_cut_on_the_very_next_request(): void
    {
        $company = Company::factory()->create(['suspended_at' => null]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $company->update(['suspended_at' => now()]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_an_active_company_is_never_affected(): void
    {
        $company = Company::factory()->create(['suspended_at' => null]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_a_support_session_bypasses_the_suspension_lockout(): void
    {
        $company = Company::factory()->create(['suspended_at' => now()]);
        $user = User::factory()->create(['company_id' => $company->id]);

        $jeton = ConsoleImpersonationToken::create([
            'company_id' => $company->id,
            'console_user_id' => 1,
            'selecteur' => 'test-selecteur',
            'verificateur_hash' => hash('sha256', 'peu-importe'),
            'motif' => 'Test',
            'ip_emission' => '127.0.0.1',
            'user_agent_hash_emission' => hash('sha256', 'test'),
            'expire_le' => now()->addMinutes(2),
            'consomme_le' => now(),
        ]);

        $this->withSession(['support_session' => ['token_id' => $jeton->id, 'motif' => 'Test', 'expire_at' => now()->addMinutes(60)->toIso8601String()]])
            ->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();
    }
}
