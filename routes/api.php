<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AcademicSettingsController;
use App\Http\Controllers\Api\V1\AdmissionsController;
use App\Http\Controllers\Api\V1\AdvancedSettingsController;
use App\Http\Controllers\Api\V1\AuditController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BrandMediaController;
use App\Http\Controllers\Api\V1\CmsRevisionController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\DocumentTemplateController;
use App\Http\Controllers\Api\V1\IntegrationSettingsController;
use App\Http\Controllers\Api\V1\ProviderTransactionController;
use App\Http\Controllers\Api\V1\PublicInboxController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\SettingsDataController;
use App\Http\Controllers\Api\V1\SmsController;
use App\Http\Controllers\Api\V1\StudentController;
use App\Http\Controllers\Api\V1\StudentImportController;
use App\Http\Controllers\Api\V1\StudentOperationsController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\UploadController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Web\PublicDownloadController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('throttle:api')->group(function (): void {
    Route::get('/health', fn () => response()->json([
        'data' => [
            'version' => config('app.version'),
            'time' => now()->toIso8601String(),
        ],
        'meta' => [],
    ]))->name('api.v1.health');

    Route::get('/settings/public', [SettingsController::class, 'public'])->name('api.v1.settings.public');
    Route::get('/admissions/intakes/public', [AdmissionsController::class, 'publicIntakes'])->name('api.v1.admissions.public-intakes');
    Route::post('/admissions/apply', [AdmissionsController::class, 'publicApply'])->middleware('throttle:admissions-public')->name('api.v1.admissions.public-apply');
    Route::post('/admissions/track', [AdmissionsController::class, 'track'])->middleware('throttle:admissions-public')->name('api.v1.admissions.track');
    Route::post('/sms/delivery-report', [SmsController::class, 'deliveryReport'])->name('api.v1.sms.delivery-report');
    Route::get('/brand-media/{id}', [BrandMediaController::class, 'publicImage'])->whereUlid('id')->name('api.v1.brand-media.public');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('api.v1.auth.login');
    Route::post('/auth/password/forgot', [AuthController::class, 'forgotPassword'])->middleware('throttle:login')->name('api.v1.auth.password.forgot');
    Route::post('/auth/password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:login')->name('api.v1.auth.password.reset');
    Route::middleware(['auth:sanctum', 'device.active'])->group(function (): void {
        Route::get('/admissions/intakes', [AdmissionsController::class, 'intakes'])->name('api.v1.admissions.intakes');
        Route::post('/admissions/intakes', [AdmissionsController::class, 'saveIntake'])->name('api.v1.admissions.intakes.store');
        Route::put('/admissions/intakes/{id}', [AdmissionsController::class, 'saveIntake'])->whereUlid('id')->name('api.v1.admissions.intakes.update');
        Route::get('/admissions/applications', [AdmissionsController::class, 'index'])->name('api.v1.admissions.applications');
        Route::post('/admissions/walk-in', [AdmissionsController::class, 'walkIn'])->name('api.v1.admissions.walk-in');
        Route::patch('/admissions/applications/{id}', [AdmissionsController::class, 'transition'])->whereUlid('id')->name('api.v1.admissions.applications.transition');
        Route::post('/admissions/applications/{id}/convert', [AdmissionsController::class, 'convert'])->whereUlid('id')->name('api.v1.admissions.applications.convert');
        Route::get('/admissions/analytics', [AdmissionsController::class, 'analytics'])->name('api.v1.admissions.analytics');
        Route::get('/admissions/merit-list.csv', [AdmissionsController::class, 'meritList'])->name('api.v1.admissions.merit-list');
        Route::get('/admissions/analytics.csv', [AdmissionsController::class, 'analyticsExport'])->name('api.v1.admissions.analytics-export');
        Route::get('/admissions/applications/{id}/letter', [AdmissionsController::class, 'letter'])->whereUlid('id')->name('api.v1.admissions.letter');
        Route::post('/settings/brand/media', [BrandMediaController::class, 'store'])->name('api.v1.settings.brand-media.store');
        Route::get('/settings/brand/media/{id}', [BrandMediaController::class, 'privateImage'])->whereUlid('id')->name('api.v1.settings.brand-media.private');
        Route::post('/uploads', [UploadController::class, 'store'])->name('api.v1.uploads.store');
        Route::get('/cms/downloads/{id}/signed-link', [PublicDownloadController::class, 'signedUrl'])->whereUlid('id')->name('api.v1.cms.downloads.signed-link');
        Route::get('/website/enquiries', [PublicInboxController::class, 'enquiries'])->name('api.v1.website.enquiries.index');
        Route::patch('/website/enquiries/{id}', [PublicInboxController::class, 'updateEnquiry'])->name('api.v1.website.enquiries.update');
        Route::get('/website/support-pledges', [PublicInboxController::class, 'pledges'])->name('api.v1.website.pledges.index');
        Route::patch('/website/support-pledges/{id}', [PublicInboxController::class, 'updatePledge'])->name('api.v1.website.pledges.update');
        Route::get('/website/support-pledges/report.csv', [PublicInboxController::class, 'impactReport'])->name('api.v1.website.pledges.report');
        Route::get('/cms/{type}/{id}/revisions', [CmsRevisionController::class, 'index'])->name('api.v1.cms.revisions.index');
        Route::post('/cms/{type}/{id}/revisions/{revision}/restore', [CmsRevisionController::class, 'restore'])->name('api.v1.cms.revisions.restore');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');
        Route::post('/auth/change-password', [AuthController::class, 'changePassword'])->name('api.v1.auth.change-password');
        Route::get('/me', [AuthController::class, 'me'])->name('api.v1.me');
        Route::get('/settings/{group}', [SettingsController::class, 'show'])->name('api.v1.settings.show');
        Route::get('/integrations/{provider}', [IntegrationSettingsController::class, 'show'])->name('api.v1.integrations.show');
        Route::post('/integrations/{provider}/test', [IntegrationSettingsController::class, 'test'])->name('api.v1.integrations.test');
        Route::post('/integrations/{provider}/live', [IntegrationSettingsController::class, 'live'])->name('api.v1.integrations.live');
        Route::get('/integrations/sms/balance', [IntegrationSettingsController::class, 'balance'])->name('api.v1.integrations.sms.balance');
        Route::get('/sms/messages', [SmsController::class, 'index'])->name('api.v1.sms.index');
        Route::post('/sms/messages', [SmsController::class, 'store'])->name('api.v1.sms.store');
        Route::post('/sms/messages/{id}/retry', [SmsController::class, 'retry'])->whereUlid('id')->name('api.v1.sms.retry');
        Route::get('/schoolpay/provider-transactions', [ProviderTransactionController::class, 'index'])->name('api.v1.schoolpay.provider-transactions');
        Route::post('/settings/{group}/reset', [SettingsController::class, 'reset'])->name('api.v1.settings.reset');
        Route::get('/settings-export', [SettingsDataController::class, 'export'])->name('api.v1.settings.export');
        Route::post('/settings-import', [SettingsDataController::class, 'import'])->name('api.v1.settings.import');
        Route::get('/document-templates', [DocumentTemplateController::class, 'index'])->name('api.v1.document-templates.index');
        Route::post('/document-templates', [DocumentTemplateController::class, 'store'])->name('api.v1.document-templates.store');
        Route::put('/document-templates/{template}', [DocumentTemplateController::class, 'update'])->name('api.v1.document-templates.update');
        Route::get('/document-templates/{template}/revisions', [DocumentTemplateController::class, 'revisions'])->name('api.v1.document-templates.revisions');
        Route::post('/document-templates/{template}/revisions/{revision}/restore', [DocumentTemplateController::class, 'restore'])->name('api.v1.document-templates.restore');
        Route::put('/settings/{group}', [SettingsController::class, 'update'])->name('api.v1.settings.update');
        Route::get('/settings/advanced/{collection}', [AdvancedSettingsController::class, 'index'])->name('api.v1.settings.advanced.index');
        Route::post('/settings/advanced/{collection}', [AdvancedSettingsController::class, 'store'])->name('api.v1.settings.advanced.store');
        Route::put('/settings/advanced/{collection}/{id}', [AdvancedSettingsController::class, 'update'])->name('api.v1.settings.advanced.update');
        Route::post('/settings/grading-schemes/{scheme}/copy', [AdvancedSettingsController::class, 'copyScheme'])->name('api.v1.settings.grading-schemes.copy');
        Route::put('/settings/grading-schemes/{scheme}', [AdvancedSettingsController::class, 'updateCopiedScheme'])->name('api.v1.settings.grading-schemes.update-copy');
        Route::get('/audit', [AuditController::class, 'index'])->name('api.v1.audit.index');
        Route::post('/audit/{id}/restore', [AuditController::class, 'restore'])->name('api.v1.audit.restore');
        Route::get('/academics/{collection}', [AcademicSettingsController::class, 'index'])->name('api.v1.academics.index');
        Route::post('/academics/{collection}', [AcademicSettingsController::class, 'store'])->name('api.v1.academics.store');
        Route::put('/academics/{collection}/{id}', [AcademicSettingsController::class, 'update'])->name('api.v1.academics.update');
        Route::get('/roles', [RoleController::class, 'index'])->name('api.v1.roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('api.v1.roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('api.v1.roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('api.v1.roles.destroy');
        Route::get('/users/template', [UserController::class, 'template'])->name('api.v1.users.template');
        Route::get('/students', [StudentController::class, 'index'])->name('api.v1.students.index');
        Route::post('/students', [StudentController::class, 'store'])->name('api.v1.students.store');
        Route::get('/students/{student}', [StudentController::class, 'show'])->whereUlid('student')->name('api.v1.students.show');
        Route::get('/students/{student}/id-card', [StudentController::class, 'idCard'])->whereUlid('student')->name('api.v1.students.id-card');
        Route::get('/students/import/template', [StudentImportController::class, 'template'])->name('api.v1.students.import.template');
        Route::post('/students/import/preview', [StudentImportController::class, 'preview'])->name('api.v1.students.import.preview');
        Route::post('/students/import', [StudentImportController::class, 'commit'])->name('api.v1.students.import.commit');
        Route::get('/students/import/{id}/report.csv', [StudentImportController::class, 'report'])->whereUlid('id')->name('api.v1.students.import.report');
        Route::get('/students/import/{id}', [StudentImportController::class, 'status'])->whereUlid('id')->name('api.v1.students.import.status');
        Route::get('/students/groups', [StudentOperationsController::class, 'groups'])->name('api.v1.students.groups.index');
        Route::post('/students/groups', [StudentOperationsController::class, 'createGroup'])->name('api.v1.students.groups.store');
        Route::get('/students/groups/{group}/roll', [StudentOperationsController::class, 'groupRoll'])->whereUlid('group')->name('api.v1.students.groups.roll');
        Route::post('/students/{student}/groups', [StudentOperationsController::class, 'assignGroup'])->whereUlid('student')->name('api.v1.students.groups.assign');
        Route::patch('/students/{student}/status', [StudentOperationsController::class, 'changeStatus'])->whereUlid('student')->name('api.v1.students.status');
        Route::get('/students/colour-chart', [StudentOperationsController::class, 'colourChart'])->name('api.v1.students.colour-chart');
        Route::post('/students/promotions/preview', [StudentOperationsController::class, 'previewPromotion'])->name('api.v1.students.promotions.preview');
        Route::post('/students/promotions', [StudentOperationsController::class, 'commitPromotion'])->name('api.v1.students.promotions.commit');
        Route::post('/students/promotions/{batch}/undo', [StudentOperationsController::class, 'undoPromotion'])->whereUlid('batch')->name('api.v1.students.promotions.undo');
        Route::get('/students/{student}/sensitive', [StudentOperationsController::class, 'sensitive'])->whereUlid('student')->name('api.v1.students.sensitive.show');
        Route::put('/students/{student}/sensitive', [StudentOperationsController::class, 'saveSensitive'])->whereUlid('student')->name('api.v1.students.sensitive.save');
        Route::post('/users/import/preview', [UserController::class, 'previewImport'])->name('api.v1.users.import.preview');
        Route::post('/users/import', [UserController::class, 'import'])->name('api.v1.users.import');
        Route::post('/users/credential-slips', [UserController::class, 'slips'])->name('api.v1.users.slips');
        Route::get('/users', [UserController::class, 'index'])->name('api.v1.users.index');
        Route::post('/users', [UserController::class, 'store'])->name('api.v1.users.store');
        Route::get('/users/{user}', [UserController::class, 'show'])->name('api.v1.users.show');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('api.v1.users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('api.v1.users.destroy');
        Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('api.v1.users.reset-password');
        Route::get('/devices', [DeviceController::class, 'index'])->name('api.v1.devices.index');
        Route::post('/devices/health', [DeviceController::class, 'report'])->name('api.v1.devices.health');
        Route::post('/devices/{device}/revoke', [DeviceController::class, 'revoke'])->name('api.v1.devices.revoke');
        Route::middleware('throttle:sync')->prefix('sync')->group(function (): void {
            Route::post('/push', [SyncController::class, 'push'])->name('api.v1.sync.push');
            Route::get('/pull', [SyncController::class, 'pull'])->name('api.v1.sync.pull');
            Route::get('/snapshot', [SyncController::class, 'snapshot'])->name('api.v1.sync.snapshot');
            Route::get('/conflicts', [SyncController::class, 'conflicts'])->name('api.v1.sync.conflicts');
            Route::post('/conflicts/{id}/resolve', [SyncController::class, 'resolve'])->name('api.v1.sync.conflicts.resolve');
            Route::get('/health', [SyncController::class, 'health'])->name('api.v1.sync.health');
        });
    });
});
