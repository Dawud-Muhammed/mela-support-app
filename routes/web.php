<?php

use App\Http\Controllers\CaseAttachmentController;
use App\Http\Controllers\CaseTrackingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicPortalController;
use App\Http\Controllers\UnionCmsController;
use App\Http\Controllers\UnionInboxController;
use App\Http\Controllers\UnionInviteController;
use App\Http\Controllers\UnionTeamController;
use App\Http\Middleware\AddNoIndexHeaders;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\PrivateCaseHeaders;
use Illuminate\Support\Facades\Route;

// Public Campus Portal (No account required)
Route::get('/', [PublicPortalController::class, 'landing'])->name('landing');
Route::get('/urgent-help', [PublicPortalController::class, 'urgentHelp'])->name('urgent-help');

Route::get('/report', [PublicPortalController::class, 'create'])->name('report.create');
Route::get('/report/independent', [PublicPortalController::class, 'createIndependent'])->name('report.independent');
Route::post('/report', [PublicPortalController::class, 'store'])->name('report.store');
Route::get('/report/receipt', [PublicPortalController::class, 'receipt'])
    ->middleware(PrivateCaseHeaders::class)
    ->name('report.receipt');

// Private Case Tracking (Reference + Private Access Code, never in URL)
Route::middleware(PrivateCaseHeaders::class)->group(function () {
    Route::get('/track', [CaseTrackingController::class, 'form'])->name('track.form');
    Route::post('/track', [CaseTrackingController::class, 'lookup'])
        ->middleware('throttle:12,1')
        ->name('track.lookup');
    Route::get('/track/{case:reference}', [CaseTrackingController::class, 'show'])->name('track.show');
    Route::post('/track/{case:reference}/updates', [CaseTrackingController::class, 'storeUpdate'])->name('track.updates.store');
    Route::post('/track/{case:reference}/lock', [CaseTrackingController::class, 'forget'])->name('track.forget');

    Route::get('/attachments/{attachment}', CaseAttachmentController::class)->name('attachments.show');
});

// Secure Invited Onboarding (No public signup, no default password)
Route::middleware(['guest', AddNoIndexHeaders::class])->group(function () {
    Route::get('/union/invite/{token}', [UnionInviteController::class, 'show'])->name('union.invite.show');
    Route::post('/union/invite/{token}', [UnionInviteController::class, 'complete'])->name('union.invite.complete');
});

// Students' Union & Independent Oversight Workspace
Route::middleware(['auth', EnsureActiveUser::class, AddNoIndexHeaders::class])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('union.cases.index'))->name('dashboard');

    Route::get('/union', [UnionInboxController::class, 'index'])->name('union.cases.index');
    Route::get('/union/cases/{case:reference}', [UnionInboxController::class, 'show'])->name('union.cases.show');
    Route::patch('/union/cases/{case:reference}', [UnionInboxController::class, 'update'])->name('union.cases.update');
    Route::post('/union/cases/{case:reference}/notes', [UnionInboxController::class, 'storeNote'])->name('union.cases.notes.store');
    Route::post('/union/cases/{case:reference}/retry-telegram', [UnionInboxController::class, 'retryTelegram'])->name('union.cases.retry-telegram');

    // Union Lead CMS & Team Management
    Route::get('/union/cms', [UnionCmsController::class, 'edit'])->name('union.cms.edit');
    Route::patch('/union/cms/settings', [UnionCmsController::class, 'updateSettings'])->name('union.cms.settings.update');
    Route::post('/union/cms/telegram-test', [UnionCmsController::class, 'testTelegram'])->name('union.cms.telegram.test');
    Route::post('/union/cms/contacts', [UnionCmsController::class, 'storeContact'])->name('union.cms.contacts.store');
    Route::patch('/union/cms/contacts/{contact}', [UnionCmsController::class, 'updateContact'])->name('union.cms.contacts.update');
    Route::delete('/union/cms/contacts/{contact}', [UnionCmsController::class, 'destroyContact'])->name('union.cms.contacts.destroy');
    Route::post('/union/cms/categories', [UnionCmsController::class, 'storeCategory'])->name('union.cms.categories.store');
    Route::patch('/union/cms/categories/{category}', [UnionCmsController::class, 'updateCategory'])->name('union.cms.categories.update');

    Route::get('/union/team', [UnionTeamController::class, 'index'])->name('union.team.index');
    Route::post('/union/team/invite', [UnionTeamController::class, 'invite'])->name('union.team.invite');
    Route::patch('/union/team/{user}/toggle-active', [UnionTeamController::class, 'toggleActive'])->name('union.team.toggle-active');
    Route::patch('/union/team/{user}/toggle-sensitive', [UnionTeamController::class, 'toggleSensitive'])->name('union.team.toggle-sensitive');
    Route::post('/union/team/{user}/regenerate-invite', [UnionTeamController::class, 'regenerateInvite'])->name('union.team.regenerate-invite');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

require __DIR__.'/auth.php';
