<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\HolidayPreset;
use App\Models\PlannerTheme;
use Database\Seeders\DatabaseSeeder;
use Tests\TestCase;

class PlannerTest extends TestCase
{
    public function test_planner_page_is_open_and_contains_no_user_data(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Yearly Planner');
        $response->assertSee('Executive Minimalist');
        $response->assertSee('Christmas');
        $response->assertSee("openDialog('backup-dialog')", false);
        $response->assertSee('id="backup-dialog"', false);

        $html = $response->getContent();
        $styleStart = strpos($html, 'id="style-dialog"');
        $backupStart = strpos($html, 'id="backup-dialog"');
        $this->assertNotFalse($styleStart);
        $this->assertNotFalse($backupStart);
        $this->assertLessThan($backupStart, $styleStart);
        $styleSection = substr($html, $styleStart, $backupStart - $styleStart);
        $this->assertStringNotContainsString('Local backup &amp; reset', $styleSection);
        $this->assertStringNotContainsString('downloadBackup', $styleSection);
        $this->assertStringNotContainsString('requestClearAll', $styleSection);
    }

    public function test_holiday_presets_are_read_only_json(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->getJson('/api/presets/holidays/us');

        $response->assertOk()->assertJsonPath('code', 'us')->assertJsonStructure([
            'code', 'name', 'region', 'items' => [['month', 'day', 'year', 'title', 'color']],
        ]);
    }

    public function test_holiday_presets_are_year_aware_and_sorted(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response2025 = $this->getJson('/api/presets/holidays/us/2025');
        $response2026 = $this->getJson('/api/presets/holidays/us/2026');

        $response2025->assertOk()
            ->assertHeader('Cache-Control', 'max-age=3600, public, s-maxage=3600')
            ->assertJsonPath('items.0.date', '2025-01-01')
            ->assertJsonPath('items.1.date', '2025-01-20');
        $response2026->assertOk()
            ->assertJsonPath('items.0.date', '2026-01-01')
            ->assertJsonPath('items.1.date', '2026-01-19');

        $dates2025 = collect($response2025->json('items'))->pluck('date')->all();
        $this->assertSame($dates2025, collect($dates2025)->sort()->values()->all());
    }

    public function test_year_specific_holidays_are_isolated_to_their_year(): void
    {
        $this->seed(DatabaseSeeder::class);

        $titles2025 = collect($this->getJson('/api/presets/holidays/sg/2025')->json('items'))
            ->pluck('title')
            ->all();
        $titles2026 = collect($this->getJson('/api/presets/holidays/sg/2026')->json('items'))
            ->pluck('title')
            ->all();

        $this->assertContains('Chinese New Year', $titles2025);
        $this->assertContains('Chinese New Year', $titles2026);
        $this->assertNotContains('Vesak Day', collect($this->getJson('/api/presets/holidays/sg/2025')->json('items'))->where('date', '2026-05-31')->pluck('title')->all());
    }

    public function test_security_headers_are_present_on_html_responses(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Content-Security-Policy');
    }

    public function test_export_requires_a_csrf_token_outside_the_test_bypass(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->app->detectEnvironment(static fn (): string => 'local');

        $this->withMiddleware()->post('/export/pdf', [
            'year' => 2025,
            'week_start' => 'monday',
            'theme' => 'executive-minimalist',
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
        ])->assertStatus(419);
    }

    public function test_export_accepts_a_session_csrf_token(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/');
        $token = session()->token();

        $this->withMiddleware()->withHeader('X-CSRF-TOKEN', $token)->post('/export/pdf', [
            'year' => 2025,
            'week_start' => 'monday',
            'theme' => 'executive-minimalist',
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
        ])->assertOk();
    }

    public function test_export_rate_limit_returns_json_429(): void
    {
        $this->seed(DatabaseSeeder::class);
        $payload = [
            'year' => 2025,
            'week_start' => 'monday',
            'theme' => 'executive-minimalist',
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
        ];

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/export/pdf', $payload)->assertOk();
        }

        $this->post('/export/pdf', $payload)
            ->assertStatus(429)
            ->assertJson(['message' => 'Too many PDF exports. Please try again later.']);
    }

    public function test_export_rejects_duplicate_ids_invalid_dates_and_unrelated_ranges(): void
    {
        $this->seed(DatabaseSeeder::class);
        $payload = [
            'year' => 2025,
            'week_start' => 'monday',
            'theme' => 'executive-minimalist',
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
            'categories' => [
                ['id' => 'work', 'name' => 'Work', 'color' => '#5877a5'],
                ['id' => 'work', 'name' => 'Duplicate', 'color' => '#a7644f'],
            ],
            'events' => [[
                'id' => 'event-1',
                'date' => '2025-02-30',
                'endDate' => '2027-01-01',
                'title' => 'Invalid event',
                'categoryId' => 'missing',
            ]],
            'holidays' => [['date' => '2026-01-01', 'title' => 'Wrong year', 'color' => '#d78b58']],
        ];

        $this->post('/export/pdf', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'categories.1.id',
                'events.0.date',
                'events.0.categoryId',
                'holidays.0.date',
            ]);
    }

    public function test_export_resolves_selected_holiday_preset_on_the_server(): void
    {
        $this->seed(DatabaseSeeder::class);
        $payload = [
            'year' => 2026,
            'week_start' => 'monday',
            'theme' => 'executive-minimalist',
            'holiday_preset' => 'us',
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
            'categories' => [],
            'events' => [],
            'holidays' => [[
                'date' => '2026-01-01',
                'title' => 'Tampered browser holiday',
                'color' => '#ffffff',
            ]],
        ];

        $response = $this->post('/export/pdf', $payload);

        $response->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertStringNotContainsString('Tampered browser holiday', $response->getContent());
    }

    public function test_export_rejects_untrusted_or_invalid_payloads(): void
    {
        $response = $this->post('/export/pdf', [
            'year' => 2025,
            'theme' => 'executive-minimalist',
            'layout' => 'unsupported',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
        ]);

        $response->assertStatus(422)->assertJsonStructure(['message', 'errors']);
        $this->assertFalse(session()->has('_old_input'));
    }

    public function test_export_uses_server_theme_variables(): void
    {
        $this->seed(DatabaseSeeder::class);

        $payload = [
            'year' => 2025,
            'week_start' => 'monday',
            'theme' => 'executive-minimalist',
            'theme_variables' => ['header' => '#111111'],
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
            'categories' => [['id' => 'work', 'name' => 'Work', 'color' => '#5877a5']],
            'events' => [],
            'holidays' => [],
        ];

        $this->post('/export/pdf', $payload)->assertOk();
        $this->assertDatabaseHas('export_metrics', ['theme_slug' => 'executive-minimalist']);
    }

    public function test_export_rejects_inactive_or_unknown_theme(): void
    {
        $this->post('/export/pdf', [
            'year' => 2025,
            'week_start' => 'monday',
            'theme' => 'not-a-server-theme',
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
        ])->assertStatus(422)->assertJsonValidationErrors(['theme']);
    }

    public function test_export_does_not_store_planner_content(): void
    {
        $this->seed(DatabaseSeeder::class);

        $payload = [
            'year' => 2025,
            'week_start' => 'monday',
            'title' => 'Private title should never become a record',
            'subtitle' => 'Private subtitle',
            'owner' => 'Private owner',
            'description' => 'Private description',
            'vision' => 'Private vision',
            'notes' => 'Private notes',
            'milestones' => 'Private milestones',
            'theme' => 'executive-minimalist',
            'theme_variables' => ['accent' => '#5d6673'],
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
            'categories' => [['id' => 'work', 'name' => 'Work', 'color' => '#5877a5']],
            'events' => [['id' => 'event-1', 'date' => '2025-01-03', 'title' => 'Private event', 'details' => 'Private details', 'categoryId' => 'work']],
            'holidays' => [],
        ];

        $response = $this->post('/export/pdf', $payload);

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertDatabaseCount('export_metrics', 1);
        $this->assertDatabaseMissing('export_metrics', ['theme_slug' => 'Private title should never become a record']);
        $this->assertDatabaseMissing('planner_themes', ['name' => 'Private title should never become a record']);
        $this->assertDatabaseHas('export_metrics', ['theme_slug' => 'executive-minimalist', 'export_count' => 1]);
        $this->assertSame(5, PlannerTheme::count());
        $this->assertSame(4, HolidayPreset::count());
    }

    public function test_export_supports_all_layouts_and_repeated_same_day_exports(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['matrix', 'quarterly', 'monthly'] as $layout) {
            $payload = [
                'year' => 2026,
                'week_start' => 'monday',
                'title' => 'Yearly Plan',
                'theme' => 'executive-minimalist',
                'layout' => $layout,
                'paper_size' => 'A4',
                'orientation' => 'landscape',
                'categories' => [['id' => 'work', 'name' => 'Work', 'color' => '#5877a5']],
                'events' => [['id' => 'event-1', 'date' => '2026-01-05', 'endDate' => '2026-01-07', 'title' => 'Kickoff', 'details' => 'Planning', 'categoryId' => 'work']],
                'holidays' => [['date' => '2026-01-01', 'title' => 'New Year', 'color' => '#d78b58']],
            ];

            $this->post('/export/pdf', $payload)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        }

        $this->post('/export/pdf', [
            'year' => 2026,
            'week_start' => 'monday',
            'title' => 'Christmas Year',
            'theme' => 'christmas',
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
            'categories' => [],
            'events' => [],
            'holidays' => [],
        ])->assertOk()->assertHeader('Content-Type', 'application/pdf');

        // Repeat matrix export on the same day to ensure daily metric increment does not fail unique constraint.
        $this->post('/export/pdf', [
            'year' => 2026,
            'week_start' => 'monday',
            'theme' => 'executive-minimalist',
            'layout' => 'matrix',
            'paper_size' => 'A4',
            'orientation' => 'landscape',
            'categories' => [],
            'events' => [],
            'holidays' => [],
        ])->assertOk();

        $this->assertDatabaseHas('export_metrics', [
            'theme_slug' => 'executive-minimalist',
            'layout_type' => 'matrix',
            'paper_size' => 'A4',
            'export_count' => 2,
        ]);
    }
}
