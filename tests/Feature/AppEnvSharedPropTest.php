<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The shared `appEnv` Inertia prop (App\Http\Middleware\HandleInertiaRequests)
 * is what resources/js/Pages/Auth/Login.jsx reads to hide the demo-account
 * hint in production (audit/SECURITY.md, item C6). The rule under test: the
 * prop always mirrors config('app.env'), on the guest login page included.
 */
class AppEnvSharedPropTest extends TestCase
{
    public function test_login_page_shares_the_current_environment(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Auth/Login')->where('appEnv', 'testing'));
    }

    public function test_login_page_shares_production_when_running_in_production(): void
    {
        config(['app.env' => 'production']);

        $this->get(route('login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('appEnv', 'production'));
    }
}
