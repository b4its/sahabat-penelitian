<?php

namespace Tests\Feature;

use App\Models\Document;
use Tests\TestCase;

class PanelDashboardFeatureTest extends TestCase
{
    /**
     * Test panel dashboard route loads successfully and renders layout.
     */
    public function test_panel_dashboard_view_loads_successfully_at_routes(): void
    {
        $responseHome = $this->get('/panel');
        $responseHome->assertStatus(200);

        $responseDashboard = $this->get('/panel/dashboard');
        $responseDashboard->assertStatus(200);
    }

    /**
     * Test panel contains core brand, title and academic header.
     */
    public function test_panel_renders_brand_identity_and_academic_header(): void
    {
        $response = $this->get('/panel/dashboard');
        $response->assertStatus(200);

        $response->assertSee('Sahabat', false);
        $response->assertSee('Penelitian', false);
        $response->assertSee('Panel Riset', false);
        $response->assertSee('Ruang kerja', false);
    }

    /**
     * Test panel layout has collapsible and responsive sidebar elements.
     */
    public function test_panel_has_collapsible_and_responsive_sidebar(): void
    {
        $response = $this->get('/panel/dashboard');
        $response->assertStatus(200);

        // Sidebar container and elements
        $response->assertSee('id="panel-sidebar"', false);
        $response->assertSee('sidebar-nav-item', false);
        $response->assertSee('sidebar-text-label', false);

        // Desktop collapse toggle button
        $response->assertSee('id="btn-toggle-desktop-sidebar"', false);
        $response->assertSee('id="sidebar-toggle-icon"', false);
        $response->assertSee('Kecilkan Menu', false);

        // Mobile drawer controls and backdrop
        $response->assertSee('id="btn-open-mobile-sidebar"', false);
        $response->assertSee('id="btn-close-mobile-sidebar"', false);
        $response->assertSee('id="sidebar-mobile-backdrop"', false);
    }

    /**
     * Test panel layout has dark and light theme switch with persistence.
     */
    public function test_panel_has_dark_and_light_theme_switch(): void
    {
        $response = $this->get('/panel/dashboard');
        $response->assertStatus(200);

        $response->assertSee('id="theme-toggle-btn"', false);
        $response->assertSee('id="theme-icon-sun"', false);
        $response->assertSee('id="theme-icon-moon"', false);
        $response->assertSee('sahabat_theme', false);
        $response->assertSee('localStorage', false);
    }

    public function test_panel_uses_a_shared_layout_without_sidebar_badges(): void
    {
        $response = $this->get('/panel/dashboard');
        $response->assertOk();
        $response->assertDontSee('sidebar-badge', false);
        $response->assertSee('desk-columns', false);

        // Responsive non-colliding layout
        $response->assertSee('overflow-hidden', false);
        $response->assertSee('max-w-7xl', false);
        $response->assertSee('flex-1 flex flex-col min-w-0', false);
    }

    /**
     * Test panel dashboard renders KPIs and recent document list.
     */
    public function test_panel_dashboard_renders_metrics_and_recent_documents(): void
    {
        $doc = new Document([
            'title' => 'Riset Bioinformatika Terapan 2026',
            'content_html' => '<p>Konten riset genetika.</p>',
            'restricted_mode' => 'none',
        ]);
        $doc->created_at = now()->addHour();
        $doc->updated_at = now()->addHour();
        $doc->save();

        $response = $this->get('/panel/dashboard');
        $response->assertStatus(200);

        $response->assertSee('Total naskah', false);
        $response->assertSee('Versi tersimpan', false);
        $response->assertSee('Naskah terproteksi', false);
        $response->assertSee('Lanjutkan menulis', false);
        $response->assertSee('Riset Bioinformatika Terapan 2026', false);
    }

    /**
     * Test panel dashboard paginates recent documents when total exceeds 5.
     */
    public function test_panel_dashboard_paginates_recent_documents_when_count_exceeds_five(): void
    {
        for ($i = 1; $i <= 7; $i++) {
            Document::create([
                'title' => "Draf Laporan Publikasi Seri {$i}",
                'content_html' => "<p>Isi laporan {$i}.</p>",
                'restricted_mode' => 'none',
            ]);
        }

        $responsePage1 = $this->get('/panel/dashboard');
        $responsePage1->assertStatus(200);
        $responsePage1->assertSee('recent_page=2', false);
        $responsePage1->assertSee('Halaman', false);

        $responsePage2 = $this->get('/panel/dashboard?recent_page=2');
        $responsePage2->assertStatus(200);
        $responsePage2->assertSee('Halaman', false);
    }

    /**
     * Test panel dashboard ensures audit logs card does not leak document pagination and prevents visual collision.
     */
    public function test_panel_dashboard_prevents_pagination_collision_in_audit_card(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            Document::create([
                'title' => "Dokumen Uji Tabrakan {$i}",
                'content_html' => "<p>Isi dokumen {$i}.</p>",
                'restricted_mode' => 'none',
            ]);
        }

        $response = $this->get('/panel/dashboard');
        $response->assertStatus(200);

        // Naskah Terbaru card must have pagination container with responsive overflow containment
        $response->assertSee('overflow-x-auto max-w-full', false);

        // Audit Trail card must NOT have duplicate document pagination links
        $html = $response->getContent();
        $auditSectionStart = strpos($html, 'Aktivitas penyuntingan');
        $this->assertNotFalse($auditSectionStart);
        $auditSection = substr($html, $auditSectionStart);

        // Verify the audit section does not contain recent_page or duplicate pagination
        $this->assertStringNotContainsString('recent_page=2', $auditSection);
    }

    /**
     * Test responsive layout classes across panel components prevent container clipping.
     */
    public function test_panel_responsive_classes_prevent_content_collision(): void
    {
        $response = $this->get('/panel/dashboard');
        $response->assertStatus(200);

        // Grid columns have min-w-0 to prevent flex/grid blowout
        $response->assertSee('desk-columns', false);
        $response->assertSee('desk-notes', false);

        // Modal has max-h-[90vh] and overflow-y-auto for small/landscape devices
        $response->assertSee('max-h-[90vh] overflow-y-auto', false);
    }
}
