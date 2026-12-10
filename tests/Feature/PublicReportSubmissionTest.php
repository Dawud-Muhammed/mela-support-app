<?php

namespace Tests\Feature;

use App\Models\CaseAttachment;
use App\Models\CaseUpdate;
use App\Models\Category;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class PublicReportSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        config([
            'case-evidence.disk' => 'local',
            'case-evidence.blob_token' => null,
            'case-evidence.blob_store_id' => null,
            'case-evidence.oidc_token' => null,
        ]);
    }

    public function test_report_rejects_inactive_and_invalid_category_ids(): void
    {
        $category = Category::active()->firstOrFail();
        $report = $this->reportData();

        foreach ([[$category->id], true] as $invalidId) {
            $this->postJson(route('report.store'), array_replace($report, ['category_id' => $invalidId]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('category_id');
        }

        $category->update(['is_active' => false]);

        $this->postJson(route('report.store'), array_replace($report, ['category_id' => $category->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('category_id');

        $this->assertDatabaseEmpty('campus_cases');
    }

    public function test_report_rejects_invalid_evidence_before_storing_any_file(): void
    {
        Storage::fake('local');
        config(['case-evidence.max_upload_kib' => 64]);

        $this->postJson(route('report.store'), $this->reportData([
            'attachments' => [
                UploadedFile::fake()->image('valid.png'),
                UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
                UploadedFile::fake()->image('oversized.png')->size(65),
            ],
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['attachments.1', 'attachments.2']);

        $this->assertDatabaseEmpty('campus_cases');
        Storage::disk('local')->assertDirectoryEmpty('case-evidence');
    }

    public function test_a_failed_blob_upload_removes_earlier_files_and_allows_a_retry(): void
    {
        config([
            'case-evidence.disk' => 'vercel-blob',
            'case-evidence.blob_token' => 'fixture-token',
            'case-evidence.blob_store_id' => 'store_fixture',
        ]);

        $uploadedPaths = [];
        Http::fake(function (Request $request) use (&$uploadedPaths) {
            if ($request->method() === 'PUT') {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);
                $uploadedPaths[] = $query['pathname'];

                return count($uploadedPaths) === 1
                    ? Http::response(['pathname' => $query['pathname']])
                    : Http::response(status: 503);
            }

            return Http::response(status: 204);
        });

        $report = $this->reportData([
            'pathway' => 'independent',
            'attachments' => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.png')],
        ]);

        $this->from(route('report.independent'))
            ->post(route('report.store'), $report)
            ->assertRedirect(route('report.independent'))
            ->assertSessionHasErrors('attachments')
            ->assertSessionHasInput('description', $report['description'])
            ->assertSessionMissing('case_receipt');

        $this->assertDatabaseEmpty('campus_cases');
        $this->assertDatabaseEmpty('case_attachments');

        $deletedPaths = Http::recorded(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://vercel.com/api/blob/delete'
            && $request->hasHeader('x-vercel-blob-store-id', 'fixture'))
            ->map(fn (array $pair) => $pair[0]['urls'][0])
            ->all();

        $this->assertCount(2, $uploadedPaths);
        $this->assertEqualsCanonicalizing($uploadedPaths, $deletedPaths);

        unset($report['attachments']);
        $this->post(route('report.store'), $report)->assertRedirect(route('report.receipt'));
        $this->assertDatabaseCount('campus_cases', 1);
    }

    public function test_a_rolled_back_report_removes_its_files(): void
    {
        Storage::fake('local');
        Event::listen('eloquent.creating: '.CaseUpdate::class, function () {
            throw new RuntimeException('Simulated update write failure.');
        });

        $this->post(route('report.store'), $this->reportData([
            'attachments' => [UploadedFile::fake()->image('evidence.png')],
        ]))
            ->assertInternalServerError()
            ->assertSessionMissing('case_receipt');

        $this->assertDatabaseEmpty('campus_cases');
        $this->assertDatabaseEmpty('case_attachments');
        Storage::disk('local')->assertDirectoryEmpty('case-evidence');
    }

    public function test_a_missing_local_attachment_returns_404_and_valid_blob_credentials_still_allow_fallback(): void
    {
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true]),
            'https://fixture.private.blob.vercel-storage.com/*' => Http::response(
                'historical evidence',
                200,
                ['Content-Type' => 'image/png'],
            ),
        ]);

        $this->post(route('report.store'), $this->reportData([
            'attachments' => [UploadedFile::fake()->image('evidence.png')],
        ]))->assertRedirect(route('report.receipt'));

        $attachment = CaseAttachment::sole();
        Storage::disk('local')->delete($attachment->storage_path);

        $this->withSession(["tracked_case_ids.{$attachment->campus_case_id}" => true])
            ->get(route('attachments.show', $attachment))
            ->assertNotFound();

        config([
            'case-evidence.blob_token' => 'fixture-token',
            'case-evidence.blob_store_id' => 'store_fixture',
        ]);

        $this->get(route('attachments.show', $attachment))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSeeText('historical evidence');
    }

    private function reportData(array $overrides = []): array
    {
        return array_replace([
            'category_id' => Category::active()->firstOrFail()->id,
            'subject' => 'Broken light near classroom',
            'description' => 'The light outside the classroom has been out since Monday.',
            'identity_mode' => 'anonymous',
        ], $overrides);
    }
}
