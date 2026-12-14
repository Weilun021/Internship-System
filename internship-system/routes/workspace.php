<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use App\Core\Router as Route;
use App\Http\Controllers\Admin\StudentRecordController;
use App\Http\Controllers\Admin\TemplateController;
use App\Http\Controllers\Assessment\AssessmentController;
use App\Http\Controllers\Companies\CompanyController;
use App\Http\Controllers\Internship\PlacementSubmissionController;
use App\Http\Controllers\Internship\ReportMessageController;
use App\Http\Controllers\Internship\ResumeController;
use App\Http\Controllers\Internship\SavedItemsController;
use App\Http\Controllers\Internship\SessionController;
use App\Http\Controllers\Internship\StudentReportController;
use App\Http\Controllers\Internship\WorkplaceController;
use App\Http\Controllers\Notifications\NoticeController;
use App\Http\Controllers\Reporting\ReportController;

Route::get('/saved-jobs', [SavedItemsController::class, 'jobs'])->name('saved-jobs.index');
Route::get('/report-messages', [ReportMessageController::class, 'index'])->name('report-messages.index');
Route::get('/report-requirements/{requirement}/messages', [ReportMessageController::class, 'show'])->name('report-messages.show');
Route::post('/report-requirements/{requirement}/messages', [ReportMessageController::class, 'store'])->middleware('throttle:workflow-write')->name('report-messages.store');
Route::post('/report-requirements/{requirement}/alert', [ReportMessageController::class, 'alert'])->middleware('throttle:workflow-write')->name('report-messages.alert');
Route::post('/opportunities/{opportunity}/save', [SavedItemsController::class, 'storeJob'])->name('saved-jobs.store');
Route::delete('/saved-jobs/{savedOpportunity}', [SavedItemsController::class, 'destroyJob'])->name('saved-jobs.destroy');
Route::get('/saved-searches', [SavedItemsController::class, 'searches'])->name('saved-searches.index');
Route::post('/saved-searches', [SavedItemsController::class, 'storeSearch'])->name('saved-searches.store');
Route::delete('/saved-searches/{savedSearch}', [SavedItemsController::class, 'destroySearch'])->name('saved-searches.destroy');

Route::get('/supervisor-assignments', [SessionController::class, 'assignments'])->name('assignments.index');
Route::get('/sessions', [SessionController::class, 'index'])->name('sessions.index');
Route::post('/sessions', [SessionController::class, 'store'])->name('sessions.store');
Route::post('/sessions/{session}/assign', [SessionController::class, 'assign'])->name('sessions.assign');
Route::post('/sessions/{session}/archive', [SessionController::class, 'archive'])->name('sessions.archive');
Route::post('/sessions/{session}/unarchive', [SessionController::class, 'unarchive'])->name('sessions.unarchive');
Route::delete('/sessions/{session}', [SessionController::class, 'destroy'])->name('sessions.destroy');
Route::post('/sessions/{session}/restore', [SessionController::class, 'restore'])->name('sessions.restore');
Route::get('/students', [SessionController::class, 'students'])->name('students.index');
Route::get('/resumes', [ResumeController::class, 'index'])->name('resumes.index');
Route::post('/resumes', [ResumeController::class, 'store'])->name('resumes.store');
Route::get('/resumes/{resume}', [ResumeController::class, 'download'])->name('resumes.download');
Route::get('/approved-companies', [CompanyController::class, 'lookup'])->name('companies.lookup');
Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
Route::post('/companies', [CompanyController::class, 'save'])->name('companies.save');
Route::post('/companies/{company}/review', [CompanyController::class, 'review'])->name('companies.review');
Route::get('/companies/{company}/document', [CompanyController::class, 'document'])->name('companies.document');
Route::post('/applications/{application}/interview', [WorkplaceController::class, 'interview'])->name('applications.interview');
Route::get('/assessment-schemes', [AssessmentController::class, 'schemes'])->name('schemes.index');
Route::get('/assessment-schemes/rubrics/create', [AssessmentController::class, 'rubric'])->name('schemes.rubric.create');
Route::post('/assessment-schemes/rubrics', [AssessmentController::class, 'saveRubric'])->name('schemes.rubric.store');
Route::get('/assessment-schemes/{scheme}/rubric', [AssessmentController::class, 'rubric'])->name('schemes.rubric');
Route::put('/assessment-schemes/{scheme}/rubric', [AssessmentController::class, 'saveRubric'])->name('schemes.rubric.update');
Route::delete('/assessment-schemes/{scheme}/rubric', [AssessmentController::class, 'removeRubric'])->name('schemes.rubric.remove');
Route::post('/assessment-schemes/{scheme}/rubric/version', [AssessmentController::class, 'newRubricVersion'])->name('schemes.rubric.version');
Route::post('/assessment-schemes', [AssessmentController::class, 'createScheme'])->name('schemes.store');
Route::post('/assessment-schemes/{scheme}/criteria', [AssessmentController::class, 'criterion'])->name('schemes.criterion');
Route::delete('/assessment-schemes/{scheme}/criteria/{criterion}', [AssessmentController::class, 'removeCriterion'])->name('schemes.remove-criterion');
Route::post('/assessment-schemes/{scheme}/publish', [AssessmentController::class, 'publish'])->name('schemes.publish');
Route::get('/evaluations', [AssessmentController::class, 'index'])->name('evaluations.index');
Route::get('/evaluations/create', [AssessmentController::class, 'create'])->name('evaluations.create');
Route::get('/evaluations/cohorts/{cohort}', [AssessmentController::class, 'cohort'])->name('evaluations.cohort');
Route::post('/placements/{placement}/evaluation-scores', [AssessmentController::class, 'assess'])->name('evaluations.assess');
Route::get('/evaluations/{evaluation}', [AssessmentController::class, 'show'])->name('evaluations.show');
Route::post('/evaluations/{evaluation}', [AssessmentController::class, 'save'])->name('evaluations.save');
Route::post('/evaluations/{evaluation}/reopen', [AssessmentController::class, 'reopen'])->name('evaluations.reopen');
Route::post('/evaluations/{evaluation}/edit', [AssessmentController::class, 'editEvaluation'])->name('evaluations.edit');
Route::post('/placements/{placement}/evaluations', [AssessmentController::class, 'request'])->name('evaluations.request');
Route::get('/placements/{placement}/result', [AssessmentController::class, 'result'])->name('results.show');
Route::get('/assessment-results', [AssessmentController::class, 'results'])->name('results.index');
Route::post('/assessment-results/release', [AssessmentController::class, 'releaseMany'])->name('results.release-many');
Route::post('/placements/{placement}/result/finalise', [AssessmentController::class, 'finalise'])->name('results.finalise');
Route::post('/placements/{placement}/result/release', [AssessmentController::class, 'release'])->name('results.release');
Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/notifications', [NoticeController::class, 'index'])->name('notices.index');
Route::get('/notifications/status', [NoticeController::class, 'status'])->name('notices.status');
Route::post('/notifications/read-all', [NoticeController::class, 'readAll'])->name('notices.read-all');
Route::post('/announcements', [NoticeController::class, 'store'])->name('notices.store');
Route::post('/notifications/{alert}/read', [NoticeController::class, 'read'])->name('notices.read');

Route::get('/student-records', [StudentRecordController::class, 'index'])->name('student-records.index');
Route::post('/student-records', [StudentRecordController::class, 'store'])->name('student-records.store');
Route::post('/student-records/preview', [StudentRecordController::class, 'preview'])->name('student-records.preview');
Route::post('/student-records/import', [StudentRecordController::class, 'import'])->name('student-records.import');

Route::get('/submission-templates', [TemplateController::class, 'index'])->name('templates.index');
Route::post('/submission-templates', [TemplateController::class, 'store'])->name('templates.store');

Route::get('/resources', [TemplateController::class, 'studentIndex'])->name('resources.index');
Route::get('/resources/{resource}/preview', [TemplateController::class, 'preview'])->name('resources.preview');
Route::get('/resources/{resource}/files/{file}/preview', [TemplateController::class, 'preview'])->name('resources.files.preview');
Route::get('/resources/{resource}/download', [TemplateController::class, 'download'])->name('resources.download');
Route::get('/resources/{resource}/files/{file}', [TemplateController::class, 'download'])->name('resources.files.download');

Route::get('/my-reports', [StudentReportController::class, 'index'])->name('student-reports.index');
Route::get('/my-results', [StudentReportController::class, 'results'])->name('student-results.index');

Route::get('/placement-submissions/create', [PlacementSubmissionController::class, 'create'])->name('placement-submissions.create');
Route::post('/placement-submissions', [PlacementSubmissionController::class, 'store'])->name('placement-submissions.store');
Route::get('/applications/{application}/placement-details', [PlacementSubmissionController::class, 'create'])->name('placement-submissions.edit');
Route::post('/applications/{application}/placement-details', [PlacementSubmissionController::class, 'store'])->name('placement-submissions.update');
Route::get('/applications/{application}/placement-documents/{kind}', [PlacementSubmissionController::class, 'document'])->name('placement-submissions.document');

Route::get('/applications/{application}/placement-document-versions/{document}', [PlacementSubmissionController::class, 'versionDocument'])->name('placement-submissions.version-document');
