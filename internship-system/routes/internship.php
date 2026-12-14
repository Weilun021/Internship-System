<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

// Inherits the shared authentication and account middleware.

use App\Core\Router as Route;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Internship\ApplicationController;
use App\Http\Controllers\Internship\ApplicationMessagingController;
use App\Http\Controllers\Internship\InterviewSlotController;
use App\Http\Controllers\Internship\OpportunityController;
use App\Http\Controllers\Internship\OpportunityToolsController;
use App\Http\Controllers\Internship\PlacementController;
use App\Http\Controllers\Internship\AcademicWorkController;
use App\Http\Controllers\Internship\ProgressController;
use App\Http\Controllers\Internship\RecruitmentToolsController;
use App\Http\Controllers\Internship\TalentPoolController;

Route::middleware('throttle:workflow-write')->group(function (): void {
    require __DIR__.'/workspace.php';
    Route::middleware('role:company')->prefix('talent')->name('talent.')->group(function () {
        Route::get('/', [TalentPoolController::class, 'index'])->name('index');
        Route::get('/{student}', [TalentPoolController::class, 'show'])->name('show');
        Route::get('/{student}/resume', [TalentPoolController::class, 'resume'])->name('resume');
        Route::post('/{student}/invite', [TalentPoolController::class, 'invite'])->name('invite');
    });
    Route::prefix('admin/accounts')->name('admin.accounts.')->middleware('role:admin')->group(function (): void {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::post('/search', [AccountController::class, 'search'])->name('search');
        Route::get('/active', [AccountController::class, 'active'])->name('active');
        Route::get('/{account}', [AccountController::class, 'show'])->name('show');
        Route::patch('/{account}', [AccountController::class, 'update'])->middleware('throttle:30,1')->name('update');
    });
    Route::get('/opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
    Route::get('/opportunities/review-queue', [OpportunityController::class, 'reviewQueue'])->name('opportunities.queue');
    Route::get('/opportunities/create', [OpportunityController::class, 'create'])->name('opportunities.create');
    Route::post('/opportunities', [OpportunityController::class, 'store'])->middleware('throttle:30,1')->name('opportunities.store');
    Route::get('/opportunities/recommended', [OpportunityToolsController::class, 'recommended'])->name('opportunities.recommended');
    Route::get('/opportunities/compare', [OpportunityToolsController::class, 'compare'])->name('opportunities.compare');
    Route::post('/opportunities/compare', [OpportunityToolsController::class, 'select'])->name('opportunities.compare-select')->block(10, 10);
    Route::post('/opportunities/compare/selection', [OpportunityToolsController::class, 'setSelection'])->name('opportunities.compare-set')->block(10, 10);
    Route::get('/opportunities/{opportunity}', [OpportunityController::class, 'show'])->name('opportunities.show');
    Route::get('/opportunities/{opportunity}/edit', [OpportunityController::class, 'edit'])->name('opportunities.edit');
    Route::get('/opportunities/{opportunity}/company-photo', [OpportunityController::class, 'companyPhoto'])->name('opportunities.company-photo');
    Route::patch('/opportunities/{opportunity}', [OpportunityController::class, 'update'])->name('opportunities.update');
    Route::post('/opportunities/{opportunity}/review', [OpportunityController::class, 'review'])->name('opportunities.review');
    Route::post('/opportunities/{opportunity}/apply', [ApplicationController::class, 'store'])->name('applications.store');
    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::middleware('role:student,company')->group(function (): void {
        Route::get('/messaging', [ApplicationMessagingController::class, 'index'])->name('messaging.index');
        Route::get('/messages', [ApplicationMessagingController::class, 'inbox'])->name('messaging.inbox');
        Route::get('/messages/{application}', [ApplicationMessagingController::class, 'page'])->name('messaging.page');
        Route::get('/messaging/{application}', [ApplicationMessagingController::class, 'show'])->name('messaging.thread');
        Route::post('/messaging/{application}', [ApplicationMessagingController::class, 'send'])->middleware('throttle:30,1')->name('messaging.send');
        Route::post('/messaging/{application}/read', [ApplicationMessagingController::class, 'read'])->name('messaging.read');
        Route::post('/messages/{application}/read', [ApplicationMessagingController::class, 'readPage'])->name('messaging.read-page');
        Route::get('/messaging/{application}/participants/{participant}/photo', [ApplicationMessagingController::class, 'photo'])->name('messaging.photo');
    });
    Route::post('/applications/{application}/slots', [InterviewSlotController::class, 'store'])->name('interview-slots.store');
    Route::post('/applications/{application}/slots/{slot}/book', [InterviewSlotController::class, 'book'])->name('interview-slots.book');
    Route::delete('/applications/{application}/slots/{slot}', [InterviewSlotController::class, 'destroy'])->name('interview-slots.destroy');
    Route::get('/applications/{application}/interviews/{meeting}/calendar', [InterviewSlotController::class, 'calendar'])->name('interviews.calendar');
    Route::patch('/applications/{application}/interviews/{meeting}', [InterviewSlotController::class, 'updateMeeting'])->name('interviews.update');
    Route::delete('/applications/{application}/interviews/{meeting}', [InterviewSlotController::class, 'cancelMeeting'])->name('interviews.cancel');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show');
    Route::post('/applications/{application}/recruitment/{action}', [ApplicationController::class, 'recruitment'])
        ->whereIn('action', ['review', 'withdraw', 'message', 'complete', 'reply'])->name('applications.recruitment');
    Route::get('/applications/{application}/offers/{version}', [ApplicationController::class, 'offerVersion'])->name('applications.offer-version');
    Route::post('/applications/{application}/response', [ApplicationController::class, 'response'])->name('applications.response');
    Route::post('/applications/{application}/offer', [ApplicationController::class, 'offer'])->name('applications.offer');
    Route::post('/applications/{application}/placement-request', [ApplicationController::class, 'requestPlacement'])->name('applications.request');
    Route::get('/applications/{application}/agreement', [ApplicationController::class, 'agreement'])->name('applications.agreement');
    Route::get('/applications/{application}/resume', [ApplicationController::class, 'resume'])->name('applications.resume');
    Route::post('/applications/{application}/review', [ApplicationController::class, 'review'])->name('applications.review');
    Route::post('/applications/{application}/confirm', [ApplicationController::class, 'confirm'])->name('applications.confirm');
    Route::get('/applications/{application}/offer-letter', [ApplicationController::class, 'letter'])->name('applications.letter');
    Route::get('/placements', [PlacementController::class, 'index'])->name('placements.index');
    Route::get('/submission-schedule', [AcademicWorkController::class, 'schedules'])->name('schedules.index');
    Route::get('/report-assignments/create', [\App\Http\Controllers\Internship\ReportAssignmentController::class, 'create'])->name('report-assignments.create');
    Route::post('/report-assignments', [\App\Http\Controllers\Internship\ReportAssignmentController::class, 'store'])->name('report-assignments.store');
    Route::get('/report-assignments/{assignment}', [\App\Http\Controllers\Internship\ReportAssignmentController::class, 'show'])->name('report-assignments.show');
    Route::get('/report-assignments/{assignment}/edit', [\App\Http\Controllers\Internship\ReportAssignmentController::class, 'edit'])->name('report-assignments.edit');
    Route::put('/report-assignments/{assignment}', [\App\Http\Controllers\Internship\ReportAssignmentController::class, 'update'])->name('report-assignments.update');
    Route::get('/logbooks', [AcademicWorkController::class, 'logbooks'])->name('logbooks.index');
    Route::get('/placements/{placement}/schedule', [AcademicWorkController::class, 'schedule'])->name('schedules.show');
    Route::get('/placements/{placement}/logbooks', [AcademicWorkController::class, 'submissions'])->name('logbooks.show');
    Route::post('/placements/start-all', [PlacementController::class, 'startAll'])->name('placements.start-all');
    Route::get('/placements/requests/{application}', [PlacementController::class, 'requestDetails'])->name('placements.request');
    Route::get('/placements/{placement}', [PlacementController::class, 'show'])->name('placements.show');
    Route::post('/placements/{placement}/transition', [PlacementController::class, 'transition'])->name('placements.transition');
    Route::post('/placements/{placement}/requirements', [PlacementController::class, 'requirement'])->name('requirements.store');
    Route::get('/placements/{placement}/submissions/create', [ProgressController::class, 'create'])->name('submissions.create');
    Route::post('/placements/{placement}/submissions', [ProgressController::class, 'store'])->name('submissions.store');
    Route::get('/submissions/{submission}', [ProgressController::class, 'show'])->name('submissions.show');
    Route::get('/submissions/{submission}/edit', [ProgressController::class, 'edit'])->name('submissions.edit');
    Route::put('/submissions/{submission}', [ProgressController::class, 'update'])->name('submissions.update');
    Route::post('/submissions/{submission}/review', [ProgressController::class, 'review'])->name('submissions.review');
    Route::get('/submissions/{submission}/document', [ProgressController::class, 'document'])->name('submissions.document');
    Route::get('/submissions/{submission}/attachments/{attachment}', [ProgressController::class, 'attachment'])->name('submissions.attachment');
    Route::get('/submissions/{submission}/versions/{version}/attachments/{attachment}', [ProgressController::class, 'versionAttachment'])->name('submissions.version-attachment');
    Route::get('/submissions/{submission}/versions/{version}/document', [ProgressController::class, 'versionDocument'])->name('submissions.version-document');
});
