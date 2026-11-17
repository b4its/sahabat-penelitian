<?php

namespace Tests\Feature;

use App\Models\AiProvider;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ProviderSelectionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function createApplication()
    {
        $app = parent::createApplication();

        $app['config']->set([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);

        return $app;
    }

    public function test_selection_list_includes_all_pages_and_inactive_providers_without_secrets(): void
    {
        $providers = collect(range(1, 7))->map(fn ($i) => AiProvider::create([
            'name' => "Provider {$i}",
            'provider' => 'openai',
            'models' => [],
            'api_key' => 'secret-key',
            'is_active' => $i !== 1,
        ]));

        $response = $this->getJson(route('panel.ai-studio.providers.all-uuids'));

        $response->assertOk()->assertJsonCount(7, 'providers');
        foreach ($providers as $provider) {
            $response->assertJsonFragment(['uuid' => $provider->uuid, 'name' => $provider->name]);
        }
        $response->assertJsonMissingPath('providers.0.api_key');
        $response->assertDontSee('secret-key');
    }

    public function test_connection_page_shows_selection_options_and_counts(): void
    {
        for ($i = 0; $i < 7; $i++) {
            AiProvider::create(['name' => "Provider {$i}", 'provider' => 'openai', 'models' => [], 'is_active' => false]);
        }

        $this->get(route('panel.ai-studio.index', ['tab' => 'connections']))
            ->assertOk()
            ->assertSee('Seluruh record di paginasi ini (5)')
            ->assertSee('Keseluruhan record koneksi provider (7)')
            ->assertSee(route('panel.ai-studio.providers.all-uuids'), false);
    }

    public function test_bulk_delete_accepts_providers_from_all_pages(): void
    {
        $providers = collect(range(1, 7))->map(fn ($i) => AiProvider::create([
            'name' => "Provider {$i}",
            'provider' => 'openai',
            'models' => [],
            'is_active' => false,
        ]));

        $uuids = collect($this->getJson(route('panel.ai-studio.providers.all-uuids'))->json('providers'))
            ->pluck('uuid')->all();

        $this->postJson(route('panel.ai-studio.providers.bulk-destroy'), ['uuids' => $uuids])
            ->assertOk()
            ->assertJsonPath('count', 7);

        foreach ($providers as $provider) {
            $this->assertDatabaseMissing('ai_providers', ['uuid' => $provider->uuid]);
        }
    }
}
