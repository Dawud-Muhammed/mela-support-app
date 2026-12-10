<?php

namespace Tests\Feature;

use App\Models\CampusCase;
use App\Models\CaseAttachment;
use App\Models\CaseUpdate;
use App\Models\Category;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicReportingAndTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_homepage_renders_main_actions_and_urgent_and_independent_paths(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Report a concern')
            ->assertSeeText('Track a report')
            ->assertSeeText('Get urgent help')
            ->assertSeeText('Independent BiT Oversight Path');

        $this->get('/urgent-help')
            ->assertOk()
            ->assertSeeText('BiT Campus Security');
    }

    public function test_anonymous_report_submission_hashes_code_keeps_attachments_private_and_hides_internal_notes(): void
    {
        Storage::fake('local');
        Http::fake();

        $category = Category::where('slug', 'lost-id-meal-card')->firstOrFail();
        $image = UploadedFile::fake()->image('meal-card.png', 400, 300);

        $response = $this->post(route('report.store'), [
            'category_id' => $category->id,
            'subject' => 'Lost student meal card near cafeteria',
            'description' => 'Dropped my meal card near the main dining entrance this morning.',
            'identity_mode' => 'anonymous',
            'attachments' => [$image],
        ]);

        $response->assertRedirect(route('report.receipt'));
        $receipt = session('case_receipt');
        $this->assertNotEmpty($receipt['reference']);
        $this->assertNotEmpty($receipt['access_code']);

        $case = CampusCase::where('reference', $receipt['reference'])->firstOrFail();
        $this->assertTrue($case->is_anonymous);
        $this->assertNotSame($receipt['access_code'], $case->access_code_hash);
        $this->assertTrue($case->verifyAccessCode($receipt['access_code']));

        // Access code is never in the receipt URL
        $this->assertStringNotContainsString($receipt['access_code'], route('report.receipt'));

        // Attachment is stored privately and blocked for unauthorized visitors
        $attachment = CaseAttachment::where('campus_case_id', $case->id)->firstOrFail();
        Storage::disk('local')->assertExists($attachment->storage_path);
        $this->get(route('attachments.show', $attachment))->assertForbidden();

        // Unverified visitor cannot view case tracking directly
        $this->get(route('track.show', ['case' => $case->reference]))
            ->assertRedirect(route('track.form', ['reference' => $case->reference]));

        // Add an internal note and a public update
        CaseUpdate::create([
            'campus_case_id' => $case->id,
            'author_role' => 'union',
            'is_internal' => true,
            'body' => 'SECRET_INTERNAL_PHONE_LOG',
        ]);
        CaseUpdate::create([
            'campus_case_id' => $case->id,
            'author_role' => 'union',
            'is_internal' => false,
            'body' => 'PUBLIC_UNION_CHECK_IN',
        ]);

        // Verify via private tracking form
        $this->post(route('track.lookup'), [
            'reference' => $case->reference,
            'access_code' => $receipt['access_code'],
        ])->assertRedirect(route('track.show', ['case' => $case->reference]));

        $this->get(route('track.show', ['case' => $case->reference]))
            ->assertOk()
            ->assertSeeText('PUBLIC_UNION_CHECK_IN')
            ->assertDontSeeText('SECRET_INTERNAL_PHONE_LOG');

        // Verified reporter can download their own private attachment and post a follow-up
        $this->get(route('attachments.show', $attachment))->assertOk();

        $this->post(route('track.updates.store', ['case' => $case->reference]), [
            'body' => 'Found a witness who saw the card turned in at Block A.',
        ])->assertRedirect(route('track.show', ['case' => $case->reference]));

        $this->assertDatabaseHas('case_updates', [
            'campus_case_id' => $case->id,
            'author_role' => 'reporter',
            'is_internal' => false,
            'body' => 'Found a witness who saw the card turned in at Block A.',
        ]);
    }

    public function test_named_report_validates_student_id_as_strictly_seven_digits(): void
    {
        Http::fake();
        $category = Category::firstOrFail();

        foreach (['ABC1234', '123456', '12345678', '160-268', '160126A'] as $badId) {
            $this->post(route('report.store'), [
                'category_id' => $category->id,
                'subject' => 'Academic grade inquiry',
                'description' => 'Need help reviewing an exam score entry.',
                'identity_mode' => 'named',
                'reporter_type' => 'student',
                'reporter_name' => 'Abebe Kebede',
                'reporter_id_number' => $badId,
            ])->assertSessionHasErrors('reporter_id_number');
        }

        $this->post(route('report.store'), [
            'category_id' => $category->id,
            'subject' => 'Academic grade inquiry',
            'description' => 'Need help reviewing an exam score entry.',
            'identity_mode' => 'named',
            'reporter_type' => 'student',
            'reporter_name' => 'Abebe Kebede',
            'reporter_id_number' => '1601268',
            'reporter_department' => 'Software Engineering',
            'reporter_contact' => 'abebe@bit.edu.et',
        ])->assertRedirect(route('report.receipt'));

        $this->assertDatabaseHas('campus_cases', [
            'is_anonymous' => false,
            'reporter_id_number' => '1601268',
        ]);
    }

    public function test_optional_video_upload_is_accepted_and_stored_privately(): void
    {
        Storage::fake('local');
        Http::fake();
        $category = Category::firstOrFail();
        $video = UploadedFile::fake()->create('clip.mp4', 1024, 'video/mp4');

        $this->post(route('report.store'), [
            'category_id' => $category->id,
            'subject' => 'Dormitory corridor water leak',
            'description' => 'Pipe leaking continuously outside Block B room 12.',
            'identity_mode' => 'anonymous',
            'attachments' => [$video],
        ])->assertRedirect(route('report.receipt'));

        $attachment = CaseAttachment::firstOrFail();
        $this->assertSame('video', $attachment->media_kind);
        Storage::disk('local')->assertExists($attachment->storage_path);
    }
}
