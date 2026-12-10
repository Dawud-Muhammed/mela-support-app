<?php

namespace Tests\Feature;

use App\Models\CampusCase;
use App\Models\CaseUpdate;
use App\Models\Category;
use App\Services\FileUploadService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CaseTrackingEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_short_descriptions_stay_visible_and_long_ones_are_in_a_closed_disclosure(): void
    {
        $short = $this->createCase('The tap in the dormitory has been leaking since this morning.');
        $longDescription = "Skip to main content\nConcern category\nPrivacy preference\n".str_repeat('Submitted text. ', 36).'<strong>Original text</strong>';
        $long = $this->createCase($longDescription);

        $this->withSession(['tracked_case_ids' => [$short->id => true, $long->id => true]]);

        $this->get(route('track.show', ['case' => $short]))
            ->assertOk()
            ->assertSeeText($short->description)
            ->assertDontSeeText('View full description');

        $page = $this->get(route('track.show', ['case' => $long]))
            ->assertOk()
            ->assertSeeText('View full description')
            ->assertSee($longDescription);

        $this->assertMatchesRegularExpression('/<details\s+class="group[^"]*">\s*<summary/', $page->getContent());
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
    }

    public function test_malformed_tracking_input_renders_validation_without_flashing_the_access_code(): void
    {
        $this->get('/track?reference[]=invalid')->assertOk()->assertSee('value=""', false);

        $privateCode = 'PRIVATE-TEST-CODE';
        $this->from(route('track.form'))->post(route('track.lookup'), [
            'reference' => ['invalid'],
            'access_code' => $privateCode,
        ])->assertRedirect(route('track.form'))
            ->assertSessionHasErrors('reference')
            ->assertSessionMissing('_old_input.access_code');

        $this->get(route('track.form'))
            ->assertOk()
            ->assertSeeText('The reference field must be a string.')
            ->assertDontSee($privateCode);
    }

    public function test_locked_and_unknown_cases_show_the_same_unlock_prompt(): void
    {
        $case = $this->createCase('The library service desk was closed during posted hours.');

        foreach ([$case->reference, 'UNKNOWN-REFERENCE'] as $reference) {
            $this->get(route('track.show', ['case' => $reference]))
                ->assertRedirect(route('track.form', ['reference' => $reference]))
                ->assertSessionHasErrors([
                    'access_code' => 'Please enter your Private Access Code to view this case.',
                ]);
        }
    }

    public function test_locking_a_tracker_clears_its_credentials_without_locking_a_different_case(): void
    {
        $case = $this->createCase('The library service desk was closed during posted hours.');
        $other = $this->createCase('The water fountain near the cafeteria does not work.');
        $this->withSession([
            'tracked_case_ids' => [$case->id => true, $other->id => true],
            'case_receipt' => ['reference' => $case->reference, 'access_code' => 'PRIVATE-TEST-CODE'],
        ]);

        $this->post(route('track.forget', ['case' => $case]))
            ->assertRedirect(route('track.form'))
            ->assertSessionMissing('case_receipt')
            ->assertSessionMissing("tracked_case_ids.{$case->id}")
            ->assertSessionHas("tracked_case_ids.{$other->id}", true);

        $this->get(route('report.receipt'))->assertRedirect(route('track.form'));

        $this->post(route('track.updates.store', ['case' => $case]), ['body' => 'Expired reply'])
            ->assertRedirect(route('track.form', ['reference' => $case->reference]))
            ->assertSessionHasErrors('access_code');

        $this->assertDatabaseCount('case_updates', 0);
    }

    public function test_invalid_follow_up_body_redirects_to_the_case_and_keeps_the_form_usable(): void
    {
        $case = $this->createCase('The library service desk was closed during posted hours.');

        $this->withSession(['tracked_case_ids' => [$case->id => true]])
            ->post(route('track.updates.store', ['case' => $case]), ['body' => ['invalid']])
            ->assertRedirect(route('track.show', ['case' => $case]))
            ->assertSessionHasErrors('body');

        $this->get(route('track.show', ['case' => $case]))
            ->assertOk()
            ->assertSeeText('The body field must be a string.');

        $this->assertDatabaseCount('case_updates', 0);
    }

    public function test_follow_up_keeps_the_reply_for_retry_when_the_upload_fails(): void
    {
        $case = $this->createCase('The library service desk was closed during posted hours.');
        $body = 'The posted schedule is also available on the library noticeboard.';
        $this->partialMock(FileUploadService::class)
            ->shouldReceive('storeCaseAttachments')->once()
            ->andThrow(new RuntimeException('Simulated storage timeout'));

        $this->withSession(['tracked_case_ids' => [$case->id => true]])
            ->post(route('track.updates.store', ['case' => $case]), [
                'body' => $body,
                'attachments' => [UploadedFile::fake()->image('notice.png')],
            ])->assertRedirect(route('track.show', ['case' => $case]))
            ->assertSessionHasErrors('attachments')
            ->assertSessionHasInput('body', $body);

        $this->assertDatabaseCount('case_updates', 0);
        $this->assertDatabaseCount('case_attachments', 0);
        $this->assertSame(CampusCase::STATUS_WAITING_FOR_INFO, $case->fresh()->status);
    }

    public function test_failed_follow_up_transaction_discards_uploaded_files(): void
    {
        config(['case-evidence.disk' => 'local']);
        Storage::fake('local');
        $case = $this->createCase('The library service desk was closed during posted hours.');
        Event::listen('eloquent.creating: '.CaseUpdate::class, function () {
            throw new RuntimeException('Simulated follow-up write failure');
        });

        $this->withSession(['tracked_case_ids' => [$case->id => true]])
            ->post(route('track.updates.store', ['case' => $case]), [
                'body' => 'The posted schedule is also available on the library noticeboard.',
                'attachments' => [UploadedFile::fake()->image('notice.png')],
            ])->assertServerError();

        $this->assertDatabaseCount('case_updates', 0);
        $this->assertDatabaseCount('case_attachments', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(CampusCase::STATUS_WAITING_FOR_INFO, $case->fresh()->status);
    }

    public function test_tracking_lookup_still_throttles_repeated_failures(): void
    {
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $this->post(route('track.lookup'), [
                'reference' => 'UNRECOGNIZED-REFERENCE',
                'access_code' => 'INVALID-CODE',
            ])->assertRedirect(route('track.form'));
        }

        $this->post(route('track.lookup'), [
            'reference' => 'UNRECOGNIZED-REFERENCE',
            'access_code' => 'INVALID-CODE',
        ])->assertTooManyRequests()->assertHeader('Retry-After');
    }

    private function createCase(string $description): CampusCase
    {
        if (! Category::exists()) {
            $this->seed(CategorySeeder::class);
        }

        return CampusCase::create([
            'reference' => CampusCase::generateUniqueReference(),
            'access_code_hash' => CampusCase::generateAccessCode()['hash'],
            'pathway' => CampusCase::PATHWAY_UNION,
            'category_id' => Category::firstOrFail()->id,
            'subject' => 'Campus repair request',
            'description' => $description,
            'is_anonymous' => true,
            'status' => CampusCase::STATUS_WAITING_FOR_INFO,
        ]);
    }
}
