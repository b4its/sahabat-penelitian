<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingPageTest extends TestCase
{
    /**
     * Test landing page loads successfully at root and /landing routes.
     */
    public function test_landing_page_loads_successfully_at_root_and_landing_routes(): void
    {
        $responseRoot = $this->get('/');
        $responseRoot->assertStatus(200);

        $responseLanding = $this->get('/landing');
        $responseLanding->assertStatus(200);
    }

    /**
     * Test landing page contains the official system title "Sahabat Penelitian".
     */
    public function test_landing_page_contains_system_title_sahabat_penelitian(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('Sahabat', false);
        $response->assertSee('Penelitian', false);
        $response->assertSee('<title>Penulisan Naskah Ilmiah | Sahabat Penelitian</title>', false);
        $response->assertSee('Dari catatan pertama hingga', false);
    }

    /**
     * Test landing page contains dark and light theme switch controls.
     */
    public function test_landing_page_has_dark_and_light_theme_switch(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // Theme toggle button and SVG icons
        $response->assertSee('id="theme-toggle"', false);
        $response->assertSee('id="theme-toggle-light-icon"', false);
        $response->assertSee('id="theme-toggle-dark-icon"', false);
        $response->assertSee('sahabat_theme', false);
        $response->assertSee('localStorage', false);
    }

    public function test_landing_page_has_no_decorative_motion(): void
    {
        $this->get('/')->assertOk()
            ->assertDontSee('animate-float')
            ->assertDontSee('animate-pulse')
            ->assertDontSee('text-gradient');
    }

    public function test_demo_links_each_claim_to_an_external_source(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('id="evidence"', false)
            ->assertSee('id="source-url"', false)
            ->assertSee('https://www.gofair.foundation/fair-principles')
            ->assertSee('https://journals.plos.org/plosone/s/data-availability');
    }

    /**
     * Test landing page interactive components and links to editor.
     */
    public function test_landing_page_has_interactive_simulator_calculator_faq_and_editor_cta(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        // 1. Live Simulator
        $response->assertSee('id="demo-studio"', false);
        $response->assertSee('citation-btn', false);
        $response->assertSee('id="demo-inline-citation"', false);
        $response->assertSee('id="btn-toggle-demo-track"', false);

        // 2. Publication Readiness Calculator
        $response->assertSee('id="calculator"', false);
        $response->assertSee('readiness-check', false);
        $response->assertSee('id="readiness-percentage"', false);

        // 3. FAQ Accordion
        $response->assertSee('id="faq"', false);
        $response->assertSee('faq-toggle', false);
        $response->assertSee('faq-content', false);

        $response->assertSee('href="'.route('editor.index').'"', false);
        $response->assertSee('href="'.route('panel.dashboard').'"', false);
        $response->assertDontSee('Coming Soon', false);
    }

    /**
     * Test landing page uses non-colliding responsive grid and header structures across screen sizes.
     */
    public function test_landing_page_responsive_structures_prevent_collision(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response->assertSee('class="opening"', false);
        $response->assertSee('aria-controls="mobile-nav-menu"', false);
        $response->assertSee('id="mobile-menu-toggle"', false);
    }
}
