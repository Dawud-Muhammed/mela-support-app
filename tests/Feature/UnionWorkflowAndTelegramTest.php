<?php

namespace Tests\Feature;

use App\Models\CampusCase;
use App\Models\CaseUpdate;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class UnionWorkflowAndTelegramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_telegram_failure_does_not_lose_report_and_can_be_retried(): void
    {
        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.union_chat_id' => '-100123456789',
        ]);

        Http::fake([
            'api.telegram.org/*' => Http::sequence()
                ->push(['ok' => false, 'description' => 'Telegram temporarily unavailable'], 503)
                ->push(['ok' => true, 'result' => ['message_id' => 42]], 200),
        ]);

        $category = Category::where('slug', 'dorm-dining')->firstOrFail();

        $this->post(route('report.store'), [
            'category_id' => $category->id,
            'subject' => 'Cafeteria lunch shortage',
            'description' => 'Students in line at 12:30 could not receive meals.',
            'location' => 'Main Cafeteria',
            'identity_mode' => 'named',
            'reporter_type' => 'student',
            'reporter_name' => 'Secret Reporter Name',
            'reporter_id_number' => '1609999',
        ])->assertRedirect(route('report.receipt'));

        $case = CampusCase::firstOrFail();
        $this->assertSame(CampusCase::TELEGRAM_FAILED, $case->telegram_status);
        $this->assertSame(1, $case->telegram_attempts);

        // Now Telegram recovers and Union Lead retries
        $lead = User::factory()->unionLead()->create();
        $this->actingAs($lead)
            ->post(route('union.cases.retry-telegram', ['case' => $case->reference]))
            ->assertRedirect(route('union.cases.show', ['case' => $case->reference]));

        $case->refresh();
        $this->assertSame(CampusCase::TELEGRAM_SENT, $case->telegram_status);
        $this->assertSame(2, $case->telegram_attempts);

        // Verify Telegram payload was generic and excluded sensitive details
        Http::assertSent(function ($request) use ($case) {
            $text = $request['text'] ?? '';

            return str_contains($text, $case->reference)
                && str_contains($text, 'Dormitory or Dining Issue')
                && ! str_contains($text, 'Secret Reporter Name')
                && ! str_contains($text, '1609999')
                && ! str_contains($text, 'Main Cafeteria')
                && ! str_contains($text, 'Students in line');
        });
    }

    public function test_union_reviewer_can_triage_refer_and_resolve_case_recording_audit_trail(): void
    {
        Http::fake();
        $reviewer = User::factory()->create(['role' => User::ROLE_UNION_REVIEWER]);
        $category = Category::where('slug', 'academic-disagreement')->firstOrFail();

        $this->post(route('report.store'), [
            'category_id' => $category->id,
            'subject' => 'Missing lab mark in transcript',
            'description' => 'Lab score was submitted by instructor but is missing in SIMS.',
            'identity_mode' => 'anonymous',
        ])->assertRedirect(route('report.receipt'));

        $case = CampusCase::firstOrFail();

        $this->actingAs($reviewer)
            ->get(route('union.cases.index', ['q' => $case->reference]))
            ->assertOk()
            ->assertSeeText($case->reference);

        // Move to Sent to office with manual referral and follow-up date
        $followUp = now()->addDays(2)->format('Y-m-d\TH:i');
        $this->actingAs($reviewer)
            ->patch(route('union.cases.update', ['case' => $case->reference]), [
                'status' => CampusCase::STATUS_SENT_TO_OFFICE,
                'assigned_to' => $reviewer->id,
                'referred_office' => 'Registrar Office',
                'referred_contact' => 'Ato Dawit (Academic Records)',
                'next_follow_up_at' => $followUp,
                'public_note' => 'Contacted Registrar Office to verify your lab sheet.',
            ])->assertRedirect(route('union.cases.show', ['case' => $case->reference]));

        $case->refresh();
        $this->assertSame(CampusCase::STATUS_SENT_TO_OFFICE, $case->status);
        $this->assertSame($reviewer->id, $case->assigned_to);
        $this->assertSame('Registrar Office', $case->referred_office);

        // Add a private internal note
        $this->actingAs($reviewer)
            ->post(route('union.cases.notes.store', ['case' => $case->reference]), [
                'visibility' => 'internal',
                'body' => 'Called Registrar ext 214; waiting for department stamp.',
            ])->assertRedirect();

        // Mark resolved
        $this->actingAs($reviewer)
            ->patch(route('union.cases.update', ['case' => $case->reference]), [
                'status' => CampusCase::STATUS_RESOLVED,
                'assigned_to' => $reviewer->id,
                'referred_office' => 'Registrar Office',
                'referred_contact' => 'Ato Dawit (Academic Records)',
                'resolution_summary' => 'Registrar confirmed the lab grade was entered and updated in SIMS.',
            ])->assertRedirect();

        $case->refresh();
        $this->assertSame(CampusCase::STATUS_RESOLVED, $case->status);
        $this->assertSame($reviewer->id, $case->resolved_by);
        $this->assertNotNull($case->resolved_at);

        $this->assertDatabaseHas('case_updates', [
            'campus_case_id' => $case->id,
            'user_id' => $reviewer->id,
            'status_from' => CampusCase::STATUS_SENT_TO_OFFICE,
            'status_to' => CampusCase::STATUS_RESOLVED,
            'is_internal' => false,
        ]);
    }

    public function test_sensitive_and_independent_cases_have_strict_visibility_boundaries(): void
    {
        Http::fake();
        $standardReviewer = User::factory()->create([
            'role' => User::ROLE_UNION_REVIEWER,
            'can_view_sensitive' => false,
        ]);
        $unionLead = User::factory()->unionLead()->create();
        $oversight = User::factory()->independentOversight()->create();

        $category = Category::where('slug', 'safety-sensitive')->firstOrFail();

        // 1. Sensitive Union case
        $this->post(route('report.store'), [
            'category_id' => $category->id,
            'subject' => 'Harassment report in lab',
            'description' => 'Confidential safety concern requiring lead review.',
            'is_sensitive' => '1',
            'identity_mode' => 'anonymous',
        ])->assertRedirect(route('report.receipt'));

        $sensitiveCase = CampusCase::latest('id')->firstOrFail();

        // Standard reviewer cannot see it in inbox or open it
        $this->actingAs($standardReviewer)
            ->get(route('union.cases.index'))
            ->assertOk()
            ->assertDontSeeText($sensitiveCase->reference);

        $this->actingAs($standardReviewer)
            ->get(route('union.cases.show', ['case' => $sensitiveCase->reference]))
            ->assertForbidden();

        // Union Lead can see and open it
        $this->actingAs($unionLead)
            ->get(route('union.cases.show', ['case' => $sensitiveCase->reference]))
            ->assertOk();

        // 2. Independent complaint about the Union itself
        $this->post(route('report.store'), [
            'pathway' => CampusCase::PATHWAY_INDEPENDENT,
            'category_id' => $category->id,
            'subject' => 'Complaint about Union committee conduct',
            'description' => 'Reporting bias in Union student committee allocation.',
            'identity_mode' => 'anonymous',
        ])->assertRedirect(route('report.receipt'));

        $independentCase = CampusCase::latest('id')->firstOrFail();

        // Neither standard reviewer nor Union Lead can open independent oversight cases
        $this->actingAs($unionLead)
            ->get(route('union.cases.show', ['case' => $independentCase->reference]))
            ->assertForbidden();

        // Independent Oversight officer can view it
        $this->actingAs($oversight)
            ->get(route('union.cases.show', ['case' => $independentCase->reference]))
            ->assertOk();
    }

    public function test_inbox_ignores_malformed_filters_and_keeps_valid_filters_in_navigation(): void
    {
        $category = Category::firstOrFail();
        $category->update(['is_active' => false]);
        $case = $this->makeCase(['category_id' => $category->id]);
        $this->actingAs(User::factory()->create());

        $this->get(route('union.cases.index', ['q' => ['invalid'], 'status' => ['invalid'], 'scope' => ['invalid'], 'category' => ['invalid']]))
            ->assertOk()
            ->assertViewHas('filters', [])
            ->assertSeeText($case->reference);

        $this->get(route('union.cases.index', ['status' => 'unknown', 'scope' => 'sensitive', 'category' => 'invalid']))
            ->assertOk()
            ->assertViewHas('filters', [])
            ->assertSeeText($case->reference);

        $this->get(route('union.cases.index', ['category' => $category->id, 'q' => $case->reference, 'page' => 99]))
            ->assertOk()
            ->assertViewHas('filters', ['q' => $case->reference, 'category' => $category->id])
            ->assertSeeText($category->name.' (inactive)')
            ->assertSeeText('No cases on this page')
            ->assertSee(route('union.cases.index', ['q' => $case->reference, 'category' => $category->id, 'page' => 1]));
    }

    public function test_casework_validation_returns_to_the_case_with_displayable_errors(): void
    {
        $case = $this->makeCase();
        $reviewer = User::factory()->create();
        $oversight = User::factory()->independentOversight()->create();
        $caseUrl = route('union.cases.show', $case->reference);
        $this->actingAs($reviewer);

        $this->patch(route('union.cases.update', $case->reference), [
            'status' => CampusCase::STATUS_NEW,
            'assigned_to' => [$reviewer->id],
            'referred_office' => ['unexpected'],
        ])->assertRedirect($caseUrl)->assertSessionHasErrors(['assigned_to', 'referred_office']);
        $this->get($caseUrl)->assertOk()->assertSee('assigned-to-error');

        $this->patch(route('union.cases.update', $case->reference), [
            'status' => CampusCase::STATUS_NEW,
            'assigned_to' => $oversight->id,
        ])->assertRedirect($caseUrl)->assertSessionHasErrors('assigned_to');
        $this->assertNull($case->fresh()->assigned_to);

        $this->post(route('union.cases.notes.store', $case->reference), [
            'visibility' => 'internal',
            'body' => ['unexpected'],
        ])->assertRedirect($caseUrl)->assertSessionHasErrors('body');
        $this->get($caseUrl)->assertOk()->assertSee('update-body-error');
        $this->assertDatabaseCount('case_updates', 0);
    }

    public function test_editing_a_resolved_case_does_not_change_the_resolver_or_duplicate_assignment_notes(): void
    {
        $resolver = User::factory()->create();
        $editor = User::factory()->create();
        $case = $this->makeCase([
            'status' => CampusCase::STATUS_RESOLVED,
            'assigned_to' => $resolver->id,
            'resolution_summary' => 'Confirmed resolved.',
            'resolved_at' => now()->subDay(),
            'resolved_by' => $resolver->id,
        ]);

        $this->actingAs($editor)->patch(route('union.cases.update', $case->reference), [
            'status' => CampusCase::STATUS_RESOLVED,
            'assigned_to' => (string) $resolver->id,
            'resolution_summary' => 'Updated resolution wording.',
        ])->assertRedirect(route('union.cases.show', $case->reference));

        $updated = $case->fresh();
        $this->assertSame($resolver->id, $updated->resolved_by);
        $this->assertEquals($case->resolved_at, $updated->resolved_at);
        $this->assertSame('Updated resolution wording.', $updated->resolution_summary);
        $this->assertDatabaseCount('case_updates', 0);
    }

    public function test_failed_case_updates_roll_back_casework_and_discard_response_attachments(): void
    {
        config(['case-evidence.disk' => 'local']);
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $case = $this->makeCase();
        CaseUpdate::creating(fn () => throw new RuntimeException('Simulated case timeline write failure.'));

        $this->patch(route('union.cases.update', $case->reference), [
            'status' => CampusCase::STATUS_UNDER_REVIEW,
        ])->assertServerError();
        $this->assertSame(CampusCase::STATUS_NEW, $case->fresh()->status);

        $this->post(route('union.cases.notes.store', $case->reference), [
            'visibility' => 'public',
            'body' => 'The case is being reviewed.',
            'attachments' => [UploadedFile::fake()->image('review.png')],
        ])->assertServerError();
        $this->assertDatabaseCount('case_attachments', 0);
        $this->assertDatabaseCount('case_updates', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function makeCase(array $attributes = []): CampusCase
    {
        return CampusCase::create(array_replace([
            'reference' => CampusCase::generateUniqueReference(),
            'access_code_hash' => CampusCase::generateAccessCode()['hash'],
            'subject' => 'Union casework fixture',
            'description' => 'Sample campus report for Union workflow checks.',
        ], $attributes));
    }
}
