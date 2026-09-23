<?php

namespace Tests\Feature\Console;

use App\Enums\Role;
use App\Models\Company;
use App\Models\ConsoleImpersonationToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupportSessionTest extends TestCase
{
    use RefreshDatabase;

    private const IP_ADMIN = '10.0.0.5';

    private const USER_AGENT_ADMIN = 'ConsoleAdminBrowser/1.0';

    private function creerJeton(Company $company, array $overrides = []): array
    {
        $secret = 'un-secret-de-test-suffisamment-long';

        $jeton = ConsoleImpersonationToken::create(array_merge([
            'company_id' => $company->id,
            'console_user_id' => 1,
            'selecteur' => bin2hex(random_bytes(8)),
            'verificateur_hash' => hash('sha256', $secret),
            'motif' => 'Ticket support #482 — le client ne voit pas ses stocks.',
            'ip_emission' => self::IP_ADMIN,
            'user_agent_hash_emission' => hash('sha256', self::USER_AGENT_ADMIN),
            'expire_le' => now()->addMinutes(2),
        ], $overrides));

        return [$jeton, $secret];
    }

    public function test_entering_with_the_correct_ip_and_user_agent_opens_a_real_read_write_session_flagged_as_support(): void
    {
        $company = Company::factory()->create();
        $owner = User::factory()->create(['company_id' => $company->id, 'role' => Role::Owner]);
        [$jeton, $secret] = $this->creerJeton($company);

        $response = $this
            ->withServerVariables(['REMOTE_ADDR' => self::IP_ADMIN])
            ->withHeaders(['User-Agent' => self::USER_AGENT_ADMIN])
            ->post(route('support.entrer'), ['selecteur' => $jeton->selecteur, 'secret' => $secret]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner->fresh());
    }

    public function test_entering_from_a_different_ip_is_rejected(): void
    {
        $company = Company::factory()->create();
        User::factory()->create(['company_id' => $company->id, 'role' => Role::Owner]);
        [$jeton, $secret] = $this->creerJeton($company);

        $this
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->withHeaders(['User-Agent' => self::USER_AGENT_ADMIN])
            ->post(route('support.entrer'), ['selecteur' => $jeton->selecteur, 'secret' => $secret])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull($jeton->fresh()->consomme_le);
    }

    private function ouvrirSession(Company $company): ConsoleImpersonationToken
    {
        User::factory()->create(['company_id' => $company->id, 'role' => Role::Owner]);
        [$jeton, $secret] = $this->creerJeton($company);

        $this
            ->withServerVariables(['REMOTE_ADDR' => self::IP_ADMIN])
            ->withHeaders(['User-Agent' => self::USER_AGENT_ADMIN])
            ->post(route('support.entrer'), ['selecteur' => $jeton->selecteur, 'secret' => $secret]);

        return $jeton;
    }

    public function test_a_get_request_succeeds_during_an_active_support_session(): void
    {
        $company = Company::factory()->create();
        $this->ouvrirSession($company);

        $this->get(route('dashboard'))->assertOk();
    }

    public function test_a_non_get_request_is_blocked_during_an_active_support_session_but_the_session_survives(): void
    {
        $company = Company::factory()->create();
        $jeton = $this->ouvrirSession($company);

        $this->post(route('zones-stockage.store'), [])->assertRedirect();

        $this->get(route('dashboard'))->assertOk();
        $this->assertNull($jeton->fresh()->revoque_le);
    }

    public function test_revoking_from_the_client_side_ends_the_session_on_the_very_next_request(): void
    {
        $company = Company::factory()->create();
        $jeton = $this->ouvrirSession($company);

        $jeton->update(['revoque_le' => now(), 'revoque_par' => 'client:owner@example.test']);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_quitter_ends_the_session_immediately(): void
    {
        $company = Company::factory()->create();
        $this->ouvrirSession($company);

        $this->get(route('support.quitter'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_entering_with_a_different_user_agent_is_rejected(): void
    {
        $company = Company::factory()->create();
        User::factory()->create(['company_id' => $company->id, 'role' => Role::Owner]);
        [$jeton, $secret] = $this->creerJeton($company);

        $this
            ->withServerVariables(['REMOTE_ADDR' => self::IP_ADMIN])
            ->withHeaders(['User-Agent' => 'UnAutreNavigateur/9.0'])
            ->post(route('support.entrer'), ['selecteur' => $jeton->selecteur, 'secret' => $secret])
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull($jeton->fresh()->consomme_le);
    }

    public function test_an_already_consumed_token_cannot_be_reused(): void
    {
        $company = Company::factory()->create();
        User::factory()->create(['company_id' => $company->id, 'role' => Role::Owner]);
        [$jeton, $secret] = $this->creerJeton($company, ['consomme_le' => now()->subMinute()]);

        $this
            ->withServerVariables(['REMOTE_ADDR' => self::IP_ADMIN])
            ->withHeaders(['User-Agent' => self::USER_AGENT_ADMIN])
            ->post(route('support.entrer'), ['selecteur' => $jeton->selecteur, 'secret' => $secret])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_an_expired_token_is_rejected(): void
    {
        $company = Company::factory()->create();
        User::factory()->create(['company_id' => $company->id, 'role' => Role::Owner]);
        [$jeton, $secret] = $this->creerJeton($company, ['expire_le' => now()->subMinute()]);

        $this
            ->withServerVariables(['REMOTE_ADDR' => self::IP_ADMIN])
            ->withHeaders(['User-Agent' => self::USER_AGENT_ADMIN])
            ->post(route('support.entrer'), ['selecteur' => $jeton->selecteur, 'secret' => $secret])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_a_wrong_secret_is_rejected(): void
    {
        $company = Company::factory()->create();
        User::factory()->create(['company_id' => $company->id, 'role' => Role::Owner]);
        [$jeton] = $this->creerJeton($company);

        $this
            ->withServerVariables(['REMOTE_ADDR' => self::IP_ADMIN])
            ->withHeaders(['User-Agent' => self::USER_AGENT_ADMIN])
            ->post(route('support.entrer'), ['selecteur' => $jeton->selecteur, 'secret' => 'mauvais-secret'])
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_an_expired_session_is_ended_on_the_next_request_even_though_the_token_itself_was_never_revoked(): void
    {
        $company = Company::factory()->create();
        $owner = User::factory()->create(['company_id' => $company->id, 'role' => Role::Owner]);
        [$jeton] = $this->creerJeton($company, ['consomme_le' => now()->subHours(2)]);

        $this->actingAs($owner)->withSession(['support_session' => [
            'token_id' => $jeton->id,
            'motif' => 'Test',
            'expire_at' => now()->subMinute()->toIso8601String(),
        ]]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_the_client_can_revoke_its_own_active_support_session_from_settings(): void
    {
        $companyA = Company::factory()->create();
        $ownerA = User::factory()->create(['company_id' => $companyA->id, 'role' => Role::Owner]);
        [$jeton] = $this->creerJeton($companyA, ['consomme_le' => now()]);

        $this->actingAs($ownerA)
            ->post(route('parametres.sessions-support.revoquer', $jeton->id))
            ->assertRedirect();

        $jeton->refresh();
        $this->assertNotNull($jeton->revoque_le);
        $this->assertSame("client:{$ownerA->email}", $jeton->revoque_par);
    }

    public function test_a_user_cannot_revoke_another_companys_support_session(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();
        $ownerA = User::factory()->create(['company_id' => $companyA->id, 'role' => Role::Owner]);
        [$jetonB] = $this->creerJeton($companyB, ['consomme_le' => now()]);

        $this->actingAs($ownerA)
            ->post(route('parametres.sessions-support.revoquer', $jetonB->id))
            ->assertNotFound();

        $this->assertNull($jetonB->fresh()->revoque_le);
    }
}
