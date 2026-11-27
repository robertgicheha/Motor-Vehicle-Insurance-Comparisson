<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

/**
 * The analytic reports (with charts' data, forecasts and insights) render through
 * their own PDF templates that share one style partial. These make sure every
 * template still renders to a real PDF, empty or populated, in every output.
 */
class AnalyticReportPdfTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('super-admin');

        return $u;
    }

    public static function pdfRoutes(): array
    {
        return [
            'quotations preview' => ['/admin/reports/preview-pdf'],
            'quotations download' => ['/admin/reports/export-pdf'],
            'certificates preview' => ['/admin/reports/stickers/preview-pdf'],
            'certificates download' => ['/admin/reports/stickers/export-pdf'],
            'users preview' => ['/admin/reports/users/preview-pdf'],
            'users download' => ['/admin/reports/users/export-pdf'],
            'underwriters preview' => ['/admin/reports/underwriters/preview-pdf'],
            'underwriters download' => ['/admin/reports/underwriters/export-pdf'],
            'claims preview' => ['/admin/claims/reports/preview-pdf'],
            'claims download' => ['/admin/claims/reports/export-pdf'],
        ];
    }

    #[DataProvider('pdfRoutes')]
    public function test_analytic_report_renders_a_pdf_when_empty(string $url): void
    {
        $r = $this->actingAs($this->admin())->get($url);

        $r->assertOk();
        $this->assertStringContainsString('application/pdf', $r->headers->get('content-type'));
    }

    #[DataProvider('pdfRoutes')]
    public function test_analytic_report_renders_a_pdf_with_data(string $url): void
    {
        Company::create(['name' => 'Test Co', 'slug' => 'test-co', 'is_active' => true]);
        User::factory()->count(3)->create();

        $this->actingAs($this->admin())->get($url)->assertOk();
    }

    public function test_shared_style_partial_is_used_by_the_analytic_templates(): void
    {
        foreach (['report', 'stickers-report', 'users-report', 'underwriters-report'] as $tpl) {
            $src = file_get_contents(resource_path("views/pdf/{$tpl}.blade.php"));
            $this->assertStringContainsString("@include('pdf.partials.report-styles')", $src, $tpl);
            $this->assertStringNotContainsString('.kpi-label {', $src, "{$tpl} should not redefine shared styles");
        }
    }
}
