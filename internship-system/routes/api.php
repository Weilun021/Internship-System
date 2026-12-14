<?php
/* Shared infrastructure. Module owners: Edward Long Wai Pin, Leow Wei Lun, Goh Ming Xin. */

use App\Core\Router as Route;
use App\Http\Controllers\Api\ModuleServiceController;
use App\Http\Controllers\Api\ReportingServiceController;

Route::prefix('v1')->middleware('throttle:120,1')->group(function (): void {
    Route::get('/reporting/placements-summary', [ReportingServiceController::class, 'placements'])->middleware('module.service:placements:read');
    Route::get('/reporting/progress-summary', [ReportingServiceController::class, 'progress'])->middleware('module.service:progress:read');
    Route::get('/reporting/evaluations-summary', [ReportingServiceController::class, 'evaluations'])->middleware('module.service:evaluations:read');
    Route::get('/reporting/company-summary', [ReportingServiceController::class, 'company'])->middleware('module.service:reports:read');
    Route::get('/opportunities/{opportunity}/eligibility', [ModuleServiceController::class, 'opportunity'])
        ->middleware('module.service:opportunities:read');
    Route::get('/accounts/{account}/eligibility', [ModuleServiceController::class, 'account'])
        ->middleware('module.service:accounts:read');
    Route::get('/placements/{placement}/assessment-context', [ModuleServiceController::class, 'placement'])
        ->middleware('module.service:placements:read');
    Route::get('/accounts/{account}/placement-summary', [ModuleServiceController::class, 'accountPlacements'])
        ->middleware('module.service:placements:read');
    Route::get('/placements/{placement}/progress-summary', [ModuleServiceController::class, 'progress'])
        ->middleware('module.service:progress:read');
});
