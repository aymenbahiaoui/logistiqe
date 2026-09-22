<?php

namespace Tests\Unit\Services\Narrative;

use App\Services\Narrative\Clients\AnthropicClient;
use App\Services\Narrative\Exceptions\LlmIndisponibleException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AnthropicClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.anthropic.api_key', 'test-key');
        Config::set('services.anthropic.model', 'claude-sonnet-5');
    }

    public function test_sends_the_system_and_user_prompts_with_the_expected_auth_headers(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => 'Réponse générée.']],
                'usage' => ['input_tokens' => 42, 'output_tokens' => 17],
            ]),
        ]);

        $reponse = (new AnthropicClient)->generer('Consigne système.', 'Faits à reformuler.');

        $this->assertSame('Réponse générée.', $reponse->texte);
        $this->assertSame(42, $reponse->tokensEntree);
        $this->assertSame(17, $reponse->tokensSortie);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.anthropic.com/v1/messages'
                && $request->hasHeader('x-api-key', 'test-key')
                && $request->hasHeader('anthropic-version')
                && $request['system'] === 'Consigne système.'
                && $request['messages'][0]['content'] === 'Faits à reformuler.'
                && $request['model'] === 'claude-sonnet-5';
        });
    }

    public function test_throws_when_no_api_key_is_configured(): void
    {
        Config::set('services.anthropic.api_key', null);
        Http::fake();

        $this->expectException(LlmIndisponibleException::class);

        (new AnthropicClient)->generer('Consigne système.', 'Faits à reformuler.');

        Http::assertNothingSent();
    }

    public function test_throws_on_a_non_success_response(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response(['error' => 'rate limited'], 429),
        ]);

        $this->expectException(LlmIndisponibleException::class);

        (new AnthropicClient)->generer('Consigne système.', 'Faits à reformuler.');
    }

    public function test_throws_when_the_connection_itself_fails(): void
    {
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('Timeout.');
        });

        $this->expectException(LlmIndisponibleException::class);

        (new AnthropicClient)->generer('Consigne système.', 'Faits à reformuler.');
    }
}
