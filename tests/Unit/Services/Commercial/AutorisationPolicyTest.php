<?php

namespace Tests\Unit\Services\Commercial;

use App\Enums\NiveauAutorisation;
use App\Enums\Role;
use App\Services\Commercial\AutorisationPolicy;
use PHPUnit\Framework\TestCase;

/**
 * Coverage for the pure App\Services\Commercial\AutorisationPolicy (Phase 2
 * §5) — which role must validate a proposed remise, and who clears the bar.
 */
class AutorisationPolicyTest extends TestCase
{
    private AutorisationPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new AutorisationPolicy;
    }

    public function test_a_remise_below_the_manager_threshold_requires_no_authorization(): void
    {
        $this->assertNull($this->policy->niveauRequis(5.0, 10.0, 20.0));
    }

    public function test_a_remise_at_the_manager_threshold_requires_manager(): void
    {
        $this->assertSame(NiveauAutorisation::Manager, $this->policy->niveauRequis(10.0, 10.0, 20.0));
    }

    public function test_a_remise_between_manager_and_owner_thresholds_requires_manager(): void
    {
        $this->assertSame(NiveauAutorisation::Manager, $this->policy->niveauRequis(15.0, 10.0, 20.0));
    }

    public function test_a_remise_at_the_owner_threshold_requires_owner(): void
    {
        $this->assertSame(NiveauAutorisation::Owner, $this->policy->niveauRequis(20.0, 10.0, 20.0));
    }

    public function test_no_authorization_required_can_be_validated_by_any_role(): void
    {
        $this->assertTrue($this->policy->peutValider(Role::Operator, null));
        $this->assertTrue($this->policy->peutValider(Role::Manager, null));
        $this->assertTrue($this->policy->peutValider(Role::Owner, null));
    }

    public function test_operator_cannot_validate_a_manager_level_requirement(): void
    {
        $this->assertFalse($this->policy->peutValider(Role::Operator, NiveauAutorisation::Manager));
    }

    public function test_manager_can_validate_a_manager_level_requirement(): void
    {
        $this->assertTrue($this->policy->peutValider(Role::Manager, NiveauAutorisation::Manager));
    }

    public function test_manager_cannot_validate_an_owner_level_requirement(): void
    {
        $this->assertFalse($this->policy->peutValider(Role::Manager, NiveauAutorisation::Owner));
    }

    public function test_owner_can_validate_any_requirement(): void
    {
        $this->assertTrue($this->policy->peutValider(Role::Owner, NiveauAutorisation::Manager));
        $this->assertTrue($this->policy->peutValider(Role::Owner, NiveauAutorisation::Owner));
    }
}
