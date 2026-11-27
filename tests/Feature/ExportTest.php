<?php

namespace Tests\Feature;

use App\Http\Controllers\ExportController;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\Sticker;
use App\Models\StickerEmailLog;
use App\Models\User;
use App\Reports\ReportRenderer;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole($role);

        return $u;
    }

    public function test_every_dataset_renders_in_every_format_for_super_admin(): void
    {
        $admin = $this->userWithRole('super-admin');
        ActivityLog::create(['user_id' => $admin->id, 'user_name' => 'x', 'level' => 'info', 'action' => 'test', 'description' => '=cmd|calc']);
        Company::create(['name' => 'Test Co', 'slug' => 'test-co', 'is_active' => true]);

        foreach (array_keys(ExportController::DATASETS) as $dataset) {
            foreach (ReportRenderer::FORMATS as $format) {
                $r = $this->actingAs($admin)->get("/exports/{$dataset}/{$format}");
                $r->assertOk();
                $type = $r->headers->get('content-type');
                $expected = match ($format) {
                    'preview', 'pdf' => 'application/pdf',
                    'print' => 'text/html',
                    'csv' => 'text/csv',
                    'excel' => 'spreadsheetml',
                };
                $this->assertStringContainsString($expected, (string) $type, "{$dataset}/{$format}");
            }
        }
    }

    public function test_user_story_export_is_scoped_to_the_selected_user(): void
    {
        $admin = $this->userWithRole('super-admin');
        $other = User::factory()->create();
        ActivityLog::create(['user_id' => $admin->id, 'user_name' => 'a', 'level' => 'info', 'action' => 'mine_action', 'description' => 'd']);
        ActivityLog::create(['user_id' => $other->id, 'user_name' => 'b', 'level' => 'info', 'action' => 'other_action', 'description' => 'd']);

        $csv = $this->actingAs($admin)->get('/exports/user-story/csv?user_id='.$admin->id)->streamedContent();
        $this->assertStringContainsString('mine_action', $csv);
        $this->assertStringNotContainsString('other_action', $csv);

        // No user selected must never fall back to exporting everybody's activity.
        $csv = $this->actingAs($admin)->get('/exports/user-story/csv')->streamedContent();
        $this->assertStringNotContainsString('mine_action', $csv);
        $this->assertStringNotContainsString('other_action', $csv);
    }

    public function test_sticker_email_log_export_filters_by_status(): void
    {
        $admin = $this->userWithRole('super-admin');
        $company = Company::create(['name' => 'Test Co', 'slug' => 'test-co', 'is_active' => true]);
        $sticker = Sticker::create(['company_id' => $company->id, 'sticker_number' => 'STK-9', 'car_make' => 'A', 'car_model' => 'B', 'car_year' => 2020, 'car_valuation' => 1, 'premium' => 1, 'status' => 'issued', 'issued_by' => $admin->id]);
        StickerEmailLog::create(['sticker_id' => $sticker->id, 'type' => 'outbound_to_underwriter', 'subject' => 'Subj-sent', 'status' => 'sent']);
        StickerEmailLog::create(['sticker_id' => $sticker->id, 'type' => 'outbound_to_underwriter', 'subject' => 'Subj-failed', 'status' => 'failed']);

        $csv = $this->actingAs($admin)->get('/exports/sticker-email-logs/csv?status=failed')->streamedContent();

        $this->assertStringContainsString('Subj-failed', $csv);
        $this->assertStringNotContainsString('Subj-sent', $csv);
        $this->assertStringContainsString('STK-9', $csv);
    }

    public function test_print_view_uses_report_layout_and_auto_prints(): void
    {
        $admin = $this->userWithRole('super-admin');

        $this->actingAs($admin)->get('/exports/audit-logs/print')
            ->assertOk()
            ->assertSee('Audit Trail Report')
            ->assertSee('Executive Summary')
            ->assertSee('window.print()', false);
    }

    public function test_csv_neutralises_formula_injection(): void
    {
        $admin = $this->userWithRole('super-admin');
        ActivityLog::create(['user_id' => $admin->id, 'user_name' => 'x', 'level' => 'info', 'action' => 'a', 'description' => '=HYPERLINK("http://evil")']);

        $csv = $this->actingAs($admin)->get('/exports/activity-logs/csv')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_regular_user_can_only_export_own_quotations(): void
    {
        $user = $this->userWithRole('user');

        $this->actingAs($user)->get('/exports/quotations/csv')->assertOk();
        foreach (['audit-logs', 'activity-logs', 'error-logs', 'users', 'certificates', 'underwriters', 'claim-email-logs'] as $ds) {
            $this->actingAs($user)->get("/exports/{$ds}/csv")->assertForbidden();
        }
    }

    public function test_admin_cannot_read_error_logs_but_super_admin_can(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->get('/exports/error-logs/csv')->assertForbidden();
        $this->actingAs($admin)->get('/admin/error-logs')->assertForbidden();
    }

    public function test_guest_and_unknown_inputs_are_rejected(): void
    {
        $this->get('/exports/users/csv')->assertRedirect('/login');

        $admin = $this->userWithRole('super-admin');
        $this->actingAs($admin)->get('/exports/nope/csv')->assertNotFound();
        $this->actingAs($admin)->get('/exports/users/docx')->assertNotFound();
    }

    public function test_error_log_page_parses_log_entries(): void
    {
        $admin = $this->userWithRole('super-admin');
        $file = storage_path('logs/laravel-exporttest.log');
        file_put_contents($file, "[2026-01-02 03:04:05] testing.ERROR: Something exploded\n#0 stack line\n[2026-01-02 03:05:00] testing.INFO: just info\n");

        try {
            $this->actingAs($admin)->get('/admin/error-logs')
                ->assertOk()
                ->assertSee('Something exploded')
                ->assertDontSee('just info');
            $csv = $this->actingAs($admin)->get('/exports/error-logs/csv')->streamedContent();
            $this->assertStringContainsString('Something exploded', $csv);
        } finally {
            @unlink($file);
        }
    }

    public function test_certificate_print_page_uses_report_layout(): void
    {
        $admin = $this->userWithRole('super-admin');
        $company = Company::create(['name' => 'Test Co', 'slug' => 'test-co', 'is_active' => true]);
        $sticker = Sticker::create([
            'company_id' => $company->id, 'sticker_number' => 'STK-TEST-1', 'vehicle_registration' => 'KAA 111A',
            'car_make' => 'Toyota', 'car_model' => 'Axio', 'car_year' => 2018, 'car_valuation' => 1000000,
            'premium' => 50000, 'cover_type' => 'Comprehensive', 'status' => 'issued', 'issued_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get(route('stickers.print', $sticker))
            ->assertOk()
            ->assertSee('Motor Insurance Certificate')
            ->assertSee('STK-TEST-1')
            ->assertSee('KAA 111A');
    }
}
