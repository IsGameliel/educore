<?php

use Illuminate\Support\Facades\Route;
use App\Models\Department;
use App\Http\Controllers\Admin\AdminCourseRegistrationController;
use App\Http\Controllers\{
    AdminController, StudentController, LecturerController, VcController, RegistrarController,
    BursarController, HomeController, CourseRegistrationController, CourseController,
    FacultyController, DepartmentController, ClassScheduleController, StudentScheduleController,
    CourseMaterialController, TestController, StudentManagementController, StaffManagementController,
    CustomProfileController, ResultController, AcademicSessionController, DashboardWidgetController,
    AttendanceController, AdmissionController
};

use App\Http\Controllers\AcademicPortalController;
use App\Http\Controllers\PaymentController;

Route::get('/dashboard/login', [\App\Http\Controllers\Platform\AuthController::class, 'login'])->middleware('platform.domain')->name('platform.login');
Route::post('/dashboard/login', [\App\Http\Controllers\Platform\AuthController::class, 'authenticate'])->middleware(['platform.domain', 'throttle:platform-sensitive'])->name('platform.authenticate');
Route::get('/dashboard', [\App\Http\Controllers\Platform\AuthController::class, 'index'])->middleware(['platform.domain', \App\Http\Middleware\PlatformAccess::class])->name('platform.index');
Route::post('/dashboard/logout', [\App\Http\Controllers\Platform\AuthController::class, 'logout'])->middleware(['platform.domain', \App\Http\Middleware\PlatformAccess::class])->name('platform.logout');
Route::middleware(['platform.domain', \App\Http\Middleware\PlatformAccess::class, \App\Http\Middleware\AuditPlatformChange::class])->group(function () {
    Route::get('/dashboard/plans', [\App\Http\Controllers\Platform\PlanController::class, 'index'])->name('platform.plans.index');
    Route::get('/dashboard/plans/create', [\App\Http\Controllers\Platform\PlanController::class, 'create'])->name('platform.plans.create');
    Route::post('/dashboard/plans', [\App\Http\Controllers\Platform\PlanController::class, 'save'])->name('platform.plans.store');
    Route::get('/dashboard/plans/{plan}/edit', [\App\Http\Controllers\Platform\PlanController::class, 'edit'])->name('platform.plans.edit');
    Route::put('/dashboard/plans/{plan}', [\App\Http\Controllers\Platform\PlanController::class, 'save'])->name('platform.plans.update');
    Route::get('/dashboard/institutions/{institution}', [\App\Http\Controllers\Platform\AuthController::class, 'show'])->name('platform.institutions.show');
    Route::post('/dashboard/institutions/{institution}/database-copy', [\App\Http\Controllers\Platform\InstitutionDatabaseCopyController::class, 'save'])->name('platform.institutions.copy.save');
    Route::post('/dashboard/institutions/{institution}/database-copy/sync', [\App\Http\Controllers\Platform\InstitutionDatabaseCopyController::class, 'sync'])->name('platform.institutions.copy.sync');
    Route::post('/dashboard/institutions/{institution}/database-copy/resume', [\App\Http\Controllers\Platform\InstitutionDatabaseCopyController::class, 'resume'])->name('platform.institutions.copy.resume');
    Route::post('/dashboard/institutions/{institution}/database-copy/pause', [\App\Http\Controllers\Platform\InstitutionDatabaseCopyController::class, 'pause'])->name('platform.institutions.copy.pause');
    Route::post('/dashboard/institutions/{institution}/features', [\App\Http\Controllers\Platform\AuthController::class, 'overrideFeature'])->name('platform.institutions.features');
    Route::put('/dashboard/institutions/{institution}/domain', [\App\Http\Controllers\Platform\AuthController::class,'domain'])->name('platform.institutions.domain');
    Route::patch('/dashboard/institutions/{institution}/status', [\App\Http\Controllers\Platform\AuthController::class, 'status'])->name('platform.institutions.status');
});

// Admin and exam officers can register a cohort in one operation.
Route::middleware(['auth', 'usertype:admin,exam_officer'])->prefix('admin/course-registrations')->name('admin.course-registrations.')->group(function () {
    Route::get('/bulk', [AdminCourseRegistrationController::class, 'bulkCreate'])->name('bulk');
    Route::post('/bulk', [AdminCourseRegistrationController::class, 'bulkStore'])->name('bulk.store');
});
Route::middleware(['platform.domain', 'throttle:platform-sensitive'])->group(function () {
    Route::get('/dashboard/two-factor-challenge', [\App\Http\Controllers\Platform\AccountController::class, 'challengeForm'])->name('platform.challenge.form');
    Route::post('/dashboard/two-factor-challenge', [\App\Http\Controllers\Platform\AccountController::class, 'challenge'])->name('platform.challenge');
    Route::get('/dashboard/forgot-password', [\App\Http\Controllers\Platform\AccountController::class, 'forgot'])->name('platform.forgot');
    Route::post('/dashboard/forgot-password', [\App\Http\Controllers\Platform\AccountController::class, 'sendReset'])->name('platform.forgot.send');
    Route::get('/dashboard/reset-password/{token}', [\App\Http\Controllers\Platform\AccountController::class, 'resetForm'])->name('platform.reset.form');
    Route::post('/dashboard/reset-password', [\App\Http\Controllers\Platform\AccountController::class, 'reset'])->name('platform.reset');
});
Route::middleware(['platform.domain', \App\Http\Middleware\PlatformAccess::class, 'throttle:60,1,platform-navigation'])->prefix('dashboard')->name('platform.')->group(function () {
    Route::get('/institutions', [\App\Http\Controllers\Platform\AuthController::class, 'index'])->name('institutions.index');
    foreach (['billing' => 'Billing', 'operations' => 'Operations', 'reports' => 'Reports'] as $section => $title) {
        Route::get('/'.$section, fn () => view('platform.section', ['section' => $section, 'title' => $title]))->name($section);
    }
    Route::get('/confirm-password', [\App\Http\Controllers\Platform\AccountController::class, 'confirmForm'])->name('confirm.form');
    Route::post('/confirm-password', [\App\Http\Controllers\Platform\AccountController::class, 'confirm'])->middleware('throttle:platform-sensitive')->name('confirm');
    Route::get('/account', [\App\Http\Controllers\Platform\AccountController::class, 'show'])->name('account.show');
    Route::post('/account/password', [\App\Http\Controllers\Platform\AccountController::class, 'password'])->middleware('throttle:platform-sensitive')->name('account.password');
    Route::delete('/account/sessions/{session}', [\App\Http\Controllers\Platform\AccountController::class, 'revoke'])->name('account.sessions.revoke');
    Route::post('/account/two-factor/setup', [\App\Http\Controllers\Platform\AccountController::class, 'setup'])->middleware('throttle:platform-sensitive')->name('account.two-factor.setup');
    Route::post('/account/two-factor/enable', [\App\Http\Controllers\Platform\AccountController::class, 'enable'])->middleware('throttle:platform-sensitive')->name('account.two-factor.enable');
    Route::delete('/account/two-factor', [\App\Http\Controllers\Platform\AccountController::class, 'disable'])->middleware('throttle:platform-sensitive')->name('account.two-factor.disable');
    Route::get('/administrators', [\App\Http\Controllers\Platform\AdministrationController::class, 'index'])->name('administrators.index');
    Route::post('/administrators', [\App\Http\Controllers\Platform\AdministrationController::class, 'invite'])->middleware('throttle:platform-sensitive')->name('administrators.invite');
    Route::patch('/administrators/{administrator}', [\App\Http\Controllers\Platform\AdministrationController::class, 'update'])->name('administrators.update');
    Route::post('/administrators/{administrator}/resend', [\App\Http\Controllers\Platform\AdministrationController::class, 'resend'])->middleware('throttle:platform-sensitive')->name('administrators.resend');
    Route::get('/audit-log', [\App\Http\Controllers\Platform\AdministrationController::class, 'audit'])->name('audit');
});
Route::any('/platform/{path?}', function (\Illuminate\Http\Request $request, ?string $path = null) {
    $target = '/dashboard'.($path ? '/'.$path : '');
    return redirect($target.($request->getQueryString() ? '?'.$request->getQueryString() : ''), 307);
})->where('path', '.*')->middleware('platform.domain');
Route::middleware('platform.domain')->prefix('subscribe')->group(function () {
    Route::get('/onboarding', [\App\Http\Controllers\InstitutionOnboardingController::class, 'show'])->name('subscription.onboarding');
    Route::post('/onboarding', [\App\Http\Controllers\InstitutionOnboardingController::class, 'store'])->middleware('throttle:10,1,onboarding')->name('subscription.onboarding.store');
    Route::post('/portal', [\App\Http\Controllers\InstitutionOnboardingController::class, 'enter'])->middleware('throttle:10,1,portal')->name('subscription.portal');
    Route::get('/login', [\App\Http\Controllers\Platform\SignupController::class, 'login'])->name('subscription.login');
    Route::post('/login', [\App\Http\Controllers\Platform\SignupController::class, 'authenticate'])->middleware('throttle:5,1');
    Route::post('/logout', [\App\Http\Controllers\Platform\SignupController::class, 'logout'])->name('subscription.logout');
    Route::get('/', [\App\Http\Controllers\Platform\SignupController::class, 'show'])->name('subscription.show');
    Route::post('/renew', [\App\Http\Controllers\Platform\SignupController::class, 'renew'])->middleware('throttle:5,1')->name('subscription.renew');
    Route::post('/checkout', [\App\Http\Controllers\Platform\SignupController::class, 'checkout'])->middleware('throttle:10,1')->name('subscription.checkout');
    Route::get('/callback', [\App\Http\Controllers\Platform\SignupController::class, 'callback'])->middleware('throttle:30,1')->name('subscription.callback');
    Route::post('/refresh', [\App\Http\Controllers\Platform\SignupController::class, 'refresh'])->middleware('throttle:10,1')->name('subscription.refresh');
    Route::post('/provision', [\App\Http\Controllers\Platform\SignupController::class, 'provision'])->middleware('throttle:5,1')->name('subscription.provision');
    Route::post('/webhook', [\App\Http\Controllers\Platform\SignupController::class, 'webhook'])->name('subscription.webhook');
    Route::get('/{plan}', [\App\Http\Controllers\Platform\SignupController::class, 'create'])->name('subscription.create');
    Route::post('/{plan}', [\App\Http\Controllers\Platform\SignupController::class, 'store'])->middleware('throttle:5,1')->name('subscription.store');
});
Route::get('/institution/logo', [\App\Http\Controllers\InstitutionSettingsController::class, 'logo'])->middleware('institution')->name('institution.logo');
Route::post('/institution/enter', [\App\Http\Controllers\InstitutionOnboardingController::class, 'accept'])->middleware(['institution', 'throttle:10,1,portal-entry'])->name('institution.enter');
Route::get('/tenant-assets/{path}', [\App\Http\Controllers\InstitutionSettingsController::class, 'asset'])->where('path', '.*')->middleware(['institution', 'auth'])->name('institution.asset');
Route::middleware(['institution','auth','usertype:admin'])->prefix('institution/exports')->name('institution.exports.')->group(function () {
    Route::get('/', [\App\Http\Controllers\InstitutionExportController::class,'index'])->name('index');
    Route::post('/', [\App\Http\Controllers\InstitutionExportController::class,'store'])->middleware('throttle:3,60')->name('store');
    Route::get('/{export}/download', [\App\Http\Controllers\InstitutionExportController::class,'download'])->name('download');
    Route::post('/{export}/restore', [\App\Http\Controllers\InstitutionExportController::class,'restore'])->middleware('throttle:3,60')->name('restore');
    Route::delete('/{export}', [\App\Http\Controllers\InstitutionExportController::class,'destroy'])->middleware('throttle:5,60')->name('destroy');
});
Route::get('/institution/integrations', [\App\Http\Controllers\InstitutionIntegrationController::class, 'edit'])->middleware(['institution','auth','usertype:admin'])->name('institution.integrations');
Route::put('/institution/integrations', [\App\Http\Controllers\InstitutionIntegrationController::class, 'update'])->middleware(['institution','auth','usertype:admin','throttle:5,1'])->name('institution.integrations.update');
Route::get('/institution/settings', [\App\Http\Controllers\InstitutionSettingsController::class, 'edit'])->middleware(['institution', 'auth', 'usertype:admin'])->name('institution.settings');
Route::put('/institution/settings', [\App\Http\Controllers\InstitutionSettingsController::class, 'update'])->middleware(['institution', 'auth', 'usertype:admin'])->name('institution.settings.update');

Route::post('/payments/paystack/webhook', [PaymentController::class, 'webhook'])->name('payments.webhook');

Route::get('/verify-transcript/{code}', [AcademicPortalController::class, 'verify'])->whereUuid('code')->middleware('throttle:30,1')->name('academic.verify');

// Public Routes
Route::get('/', function () {
    if (app(\App\Services\Tenancy\TenantState::class)->id()) { return redirect()->route(auth()->check() ? 'dashboard' : 'login'); }
    return view('welcome');
});

Route::get('/pricing', [\App\Http\Controllers\Platform\SignupController::class, 'pricing'])->name('pricing');

Route::get('/faq', function () {
    return view('faq');
});

Route::get('/resources', function () {
    return view('resources');
});

Route::get('/support', function () {
    return view('support');
});

Route::get('/request-demo', [\App\Http\Controllers\DemoRequestController::class, 'show'])->name('demo.show');
Route::post('/request-demo', [\App\Http\Controllers\DemoRequestController::class, 'store'])->middleware('throttle:3,10')->name('demo.store');

Route::get('/register', function () {
    $departments = Department::orderBy('name')->get(['id', 'name']);
    return view('auth.register', compact('departments'));
})->middleware(['guest'])->name('register');


// Email verification must be accessible before the verified middleware.
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [\App\Http\Controllers\EmailOtpController::class, 'show'])->name('verification.notice');
    Route::post('/email/verify', [\App\Http\Controllers\EmailOtpController::class, 'verify'])
        ->middleware('throttle:5,1')->name('verification.otp');
    Route::post('/email/verification-notification', [\App\Http\Controllers\EmailOtpController::class, 'resend'])
        ->middleware('throttle:3,1')->name('verification.send');
    // Retire the link-based endpoint: email verification now requires a code.
    Route::get('/profile/name-change-requests', [\App\Http\Controllers\NameChangeRequestController::class, 'index'])->name('name-changes.index');
    Route::post('/profile/name-change-requests', [\App\Http\Controllers\NameChangeRequestController::class, 'store'])->name('name-changes.store');
    Route::get('/profile/name-change-requests/{nameChange}/document', [\App\Http\Controllers\NameChangeRequestController::class, 'document'])->name('name-changes.document');
    Route::post('/profile/name-change-requests/{nameChange}/review', [\App\Http\Controllers\NameChangeRequestController::class, 'review'])->name('name-changes.review');
    Route::get('/email/verify/{id}/{hash}', fn () => abort(404))->name('verification.verify');
});

// Authenticated Routes
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/documents/transcripts/{filename}', [ResultController::class, 'viewStoredTranscript'])
        ->where('filename', '.*')
        ->name('documents.transcripts.show');

    Route::get('/home', [HomeController::class, 'index'])->name('dashboard');
    Route::delete('/results/bulk-delete', [ResultController::class, 'bulkDestroy'])->middleware('usertype:admin,exam_officer,lecturer')->name('results.bulk-delete');
    Route::get('/academic-assistance', [\App\Http\Controllers\AcademicAssistanceController::class, 'index'])->name('academic.assistance');
    Route::get('/student-services', [\App\Http\Controllers\StudentServicesController::class, 'index'])->name('student.services');
    Route::get('/payments/paystack/callback', [PaymentController::class, 'callback'])->middleware('throttle:30,1')->name('payments.callback');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/receipts', [PaymentController::class, 'receipts'])->name('payments.receipts');
    Route::get('/payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/checkout', [PaymentController::class, 'checkout'])->middleware('throttle:10,1')->name('payments.checkout');
    Route::post('/payments/{payment}/refresh', [PaymentController::class, 'refresh'])->middleware('throttle:10,1')->name('payments.refresh');

    Route::middleware('usertype:student')->prefix('tuition')->name('tuition.')->group(function () {
        Route::get('/', [\App\Http\Controllers\TuitionController::class, 'index'])->name('index');
        Route::get('/{invoice}', [\App\Http\Controllers\TuitionController::class, 'show'])->name('show');
        Route::post('/{invoice}/pay', [\App\Http\Controllers\TuitionController::class, 'pay'])->middleware('throttle:10,1')->name('pay');
    });
    Route::middleware('usertype:admin,bursar,accountant')->prefix('finance')->name('finance.')->group(function () {
        Route::get('/controls', [\App\Http\Controllers\Finance\FinancialControlController::class, 'index'])->name('controls');
        Route::post('/approvals/{approval}/review', [\App\Http\Controllers\Finance\FinancialControlController::class, 'review'])->name('approvals.review');
        Route::get('/payments/export', [\App\Http\Controllers\Admin\PaymentController::class, 'export'])->name('payments.export');
        Route::get('/templates', [\App\Http\Controllers\Finance\TuitionTemplateController::class, 'index'])->name('templates');
        Route::post('/templates', [\App\Http\Controllers\Finance\TuitionTemplateController::class, 'store'])->name('templates.store');
        Route::post('/templates/{template}/apply', [\App\Http\Controllers\Finance\TuitionTemplateController::class, 'apply'])->name('templates.apply');
        Route::delete('/templates/{template}', [\App\Http\Controllers\Finance\TuitionTemplateController::class, 'destroy'])->name('templates.destroy');
        Route::get('/reminders', [\App\Http\Controllers\Finance\TuitionController::class, 'reminders'])->name('reminders');
        Route::post('/invoices/{invoice}/withdrawal', [\App\Http\Controllers\Finance\TuitionController::class, 'resolveWithdrawal'])->name('invoices.withdrawal');
        Route::get('/payments', [\App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments');
        Route::get('/schedules', [\App\Http\Controllers\Finance\TuitionController::class, 'schedules'])->name('schedules');
        Route::post('/schedules', [\App\Http\Controllers\Finance\TuitionController::class, 'save'])->name('schedules.store');
        Route::put('/schedules/{schedule}', [\App\Http\Controllers\Finance\TuitionController::class, 'save'])->name('schedules.update');
        Route::delete('/schedules/{schedule}', [\App\Http\Controllers\Finance\TuitionController::class, 'destroy'])->name('schedules.destroy');
        Route::post('/schedules/{schedule}/publish', [\App\Http\Controllers\Finance\TuitionController::class, 'publish'])->name('schedules.publish');
        Route::post('/sessions/{session}/enable', [\App\Http\Controllers\Finance\TuitionController::class, 'enable'])->name('sessions.enable');
        Route::post('/sessions/{session}/generate', [\App\Http\Controllers\Finance\TuitionController::class, 'generate'])->name('sessions.generate');
        Route::get('/invoices', [\App\Http\Controllers\Finance\TuitionController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/export', [\App\Http\Controllers\Finance\TuitionController::class, 'exportInvoices'])->name('invoices.export');
        Route::get('/invoices/{invoice}', [\App\Http\Controllers\Finance\TuitionController::class, 'show'])->name('invoices.show');
        Route::post('/invoices/{invoice}/adjust', [\App\Http\Controllers\Finance\TuitionController::class, 'adjust'])->name('invoices.adjust');
        Route::post('/invoices/{invoice}/exempt', [\App\Http\Controllers\Finance\TuitionController::class, 'exempt'])->name('invoices.exempt');
        Route::post('/clearances/{clearance}/revoke', [\App\Http\Controllers\Finance\TuitionController::class, 'revoke'])->name('clearances.revoke');
    });

    Route::prefix('academic')->name('academic.')->group(function () {
        Route::get('/', [AcademicPortalController::class, 'index'])->name('index');
        Route::get('/policies', [AcademicPortalController::class, 'policies'])->name('policies');
        Route::post('/policies', [AcademicPortalController::class, 'storePolicy'])->name('policies.store');
        Route::get('/reports', [AcademicPortalController::class, 'reports'])->name('reports');
        Route::get('/appeals', [AcademicPortalController::class, 'appeals'])->name('appeals');
        Route::post('/appeals', [AcademicPortalController::class, 'storeAppeal'])->middleware('throttle:10,1')->name('appeals.store');
        Route::post('/appeals/{appeal}/resolve', [AcademicPortalController::class, 'resolveAppeal'])->name('appeals.resolve');
        Route::get('/appeals/{appeal}/evidence', [AcademicPortalController::class, 'evidence'])->name('appeals.evidence');
        Route::get('/transcripts', [AcademicPortalController::class, 'transcripts'])->name('transcripts');
        Route::post('/transcripts', [AcademicPortalController::class, 'requestTranscript'])->middleware('throttle:5,1')->name('transcripts.request');
        Route::post('/transcripts/{transcriptRequest}/decide', [AcademicPortalController::class, 'decideTranscript'])->name('transcripts.decide');
        Route::post('/documents/{document}/revoke', [AcademicPortalController::class, 'revoke'])->name('transcripts.revoke');
        Route::post('/batch', [AcademicPortalController::class, 'batch'])->name('batch');
        Route::post('/corrections/{correction}/decide', [AcademicPortalController::class, 'decideCorrection'])->name('correction.decide');
        Route::middleware('usertype:admin,exam_officer')->group(function () {
            Route::get('/entry', [ResultController::class, 'create'])->name('entry');
            Route::get('/upload', [ResultController::class, 'upload'])->name('upload');
            Route::post('/results', [ResultController::class, 'store'])->name('results.store');
            Route::post('/results/upload', [ResultController::class, 'storeUpload'])->name('results.storeUpload');
            Route::get('/results/template', [ResultController::class, 'downloadTemplate'])->name('results.template.download');
            Route::get('/results/get-students/{department_id}', [ResultController::class, 'getStudentsByDepartment'])->name('results.students');
        });
        Route::get('/result/{result}', [AcademicPortalController::class, 'show'])->name('show');
        Route::post('/result/{result}/resit', [AcademicPortalController::class, 'resit'])->name('resit');
        Route::post('/result/{result}/resit/revoke', [AcademicPortalController::class, 'revokeResit'])->name('resit.revoke');
        Route::put('/result/{result}', [AcademicPortalController::class, 'update'])->name('update');
        Route::post('/result/{result}/transition', [AcademicPortalController::class, 'transition'])->name('transition');
        Route::post('/result/{result}/correction', [AcademicPortalController::class, 'correction'])->name('correction');
    });

    Route::get('/admission', [AdmissionController::class, 'create'])->name('admissions.create');
    Route::post('/admission', [AdmissionController::class, 'store'])->name('admissions.store');
    Route::get('/attendance/scan/{token}', [AttendanceController::class, 'registerByScan'])
        ->name('attendance.scan.register');

    Route::prefix('dashboard/widgets')->name('dashboard.widgets.')->group(function () {
        Route::post('/todos', [DashboardWidgetController::class, 'storeTodo'])->name('todos.store');
        Route::patch('/todos/{todo}', [DashboardWidgetController::class, 'updateTodo'])->name('todos.update');
        Route::delete('/todos/{todo}', [DashboardWidgetController::class, 'destroyTodo'])->name('todos.destroy');
        Route::delete('/todos/completed/clear', [DashboardWidgetController::class, 'clearCompletedTodos'])->name('todos.clearCompleted');
        Route::post('/projects', [DashboardWidgetController::class, 'storeProject'])->name('projects.store');
        Route::patch('/projects/{project}', [DashboardWidgetController::class, 'updateProject'])->name('projects.update');
        Route::delete('/projects/{project}', [DashboardWidgetController::class, 'destroyProject'])->name('projects.destroy');
    });

    // -------------------------
    // STUDENT ROUTES
    // -------------------------
    Route::middleware('usertype:student')->prefix('student/id-card')->name('student.id-card.')->group(function () {
        Route::get('/', [\App\Http\Controllers\StudentIdCardController::class, 'index'])->name('index');
        Route::get('/image', [\App\Http\Controllers\StudentIdCardController::class, 'image'])->name('image');
        Route::get('/pdf', [\App\Http\Controllers\StudentIdCardController::class, 'pdf'])->name('pdf');
    });

    Route::prefix('student')->name('student.')->group(function () {
        Route::prefix('courses')->name('courses.')->group(function () {
            Route::get('/registration', [CourseRegistrationController::class, 'showRegistrationForm'])->name('registration');
            Route::post('/register', [CourseRegistrationController::class, 'registerForCourses'])->name('register');
            Route::post('/late-registration-payment', [CourseRegistrationController::class, 'lateRegistrationPayment'])->name('late-payment');
            Route::get('/by-level', [CourseRegistrationController::class, 'getCoursesByLevel'])->name('byLevel');
            Route::get('/{semester}', [CourseRegistrationController::class, 'getRegisteredCourses'])->name('registered');
            Route::post('/withdraw', [CourseRegistrationController::class, 'withdrawFromCourse'])->name('withdraw');
            Route::post('/queue', [CourseRegistrationController::class, 'addCourseToQueue'])->name('queue');
            Route::get('/download/pdf', [CourseRegistrationController::class, 'downloadCoursesPDF'])->name('download.pdf');
            Route::get('/download/excel', [CourseRegistrationController::class, 'downloadCoursesExcel'])->name('download.excel');

        });

        Route::get('/user/profile', [CustomProfileController::class, 'show'])->name('profile.show');
        Route::get('schedule', [StudentScheduleController::class, 'index'])->name('schedule');
        Route::get('/course-materials', [StudentController::class, 'courseMaterial'])->name('course-materials');

        Route::prefix('tests')->name('tests.')->middleware('usertype:student')->group(function () {
            Route::get('/', [TestController::class, 'index'])->name('index');
            Route::get('/{testId}/result', [TestController::class, 'studentResult'])->name('result');
            Route::get('/{testId}/{questionIndex?}', [TestController::class, 'startTest'])->name('start');
            Route::post('/{testId}/submit', [TestController::class, 'submitTest'])->name('submit');
            Route::post('/{testId}/{questionIndex?}', [TestController::class, 'storeAnswer'])->name('storeAnswer');
        });

        Route::prefix('results')->name('results.')->group(function () {
            Route::get('/', [ResultController::class, 'index'])->name('index');
            Route::get('/{userId}/{semester}', [ResultController::class, 'show'])
                ->where(['userId' => '[0-9]+', 'semester' => 'First|Second'])
                ->name('show.bySemester');
            Route::get('/{userId}/{session}/{semester}', [ResultController::class, 'show'])
                ->where(['userId' => '[0-9]+', 'session' => '.*'])
                ->name('show');

            // ✅ Student transcript route
            Route::post('/{userId}/{semester}/transcript', [ResultController::class, 'generateTranscriptForSemester'])
                ->where(['userId' => '[0-9]+', 'semester' => 'First|Second'])
                ->name('transcript.bySemester');
            Route::post('/{userId}/{session}/{semester}/transcript', [ResultController::class, 'generateTranscriptForSemester'])
                ->where('session', '.*')
                ->name('transcript');
        });
    });

    // -------------------------
    // ADMIN ROUTES
    // -------------------------
    Route::prefix('admin')->name('admin.')->middleware('usertype:admin')->group(function () {
        Route::get('/registration-settings', [\App\Http\Controllers\Admin\RegistrationSettingsController::class, 'edit'])->name('registration-settings.edit');
        Route::put('/registration-settings', [\App\Http\Controllers\Admin\RegistrationSettingsController::class, 'update'])->name('registration-settings.update');
        Route::get('/promotion-policy', [\App\Http\Controllers\Admin\PromotionPolicyController::class, 'edit'])->name('promotion-policy.edit');
        Route::put('/promotion-policy', [\App\Http\Controllers\Admin\PromotionPolicyController::class, 'update'])->name('promotion-policy.update');
        Route::get('/system-health', [\App\Http\Controllers\Admin\SystemHealthController::class, 'index'])->name('system-health');
        Route::get('/payments', [\App\Http\Controllers\Admin\PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/export', [\App\Http\Controllers\Admin\PaymentController::class, 'export'])->name('payments.export');
        Route::prefix('backups')->name('backups.')->controller(\App\Http\Controllers\Admin\BackupController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('throttle:3,1')->name('store');
            Route::get('/{backup}/download', 'download')->where('backup', '[a-f0-9]{64}')->name('download');
            Route::get('/{backup}/restore', 'confirm')->where('backup', '[a-f0-9]{64}')->name('confirm');
            Route::post('/{backup}/restore', 'restore')->where('backup', '[a-f0-9]{64}')->middleware('throttle:3,1')->name('restore');
        });

        Route::get('/admitted-students', [App\Http\Controllers\AdmittedStudentController::class, 'index'])->name('admitted-students.index');
        Route::get('/admitted-students/{application}', [App\Http\Controllers\AdmittedStudentController::class, 'show'])->name('admitted-students.show');
        Route::get('/admitted-students/{application}/documents/{document}', [App\Http\Controllers\AdmittedStudentController::class, 'document'])->name('admitted-students.document');
        Route::get('/faculty/import', [FacultyController::class, 'ShowImportForm'])->name('faculties.import.form');
        Route::post('/faculty/import', [FacultyController::class, 'import'])->name('faculties.import');
        Route::get('/departments/import', [DepartmentController::class, 'showImportForm'])->name('departments.import.form');
        Route::post('/departments/import', [DepartmentController::class, 'import'])->name('departments.import');

        // pass mark configuration page
        Route::post('/courses/pass-marks', [DepartmentController::class, 'updateCoursePassMarks'])->name('courses.passmarks.update');
        Route::get('/departments/pass-marks', [DepartmentController::class, 'showPassMarks'])
            ->name('departments.passmarks');
        Route::post('/departments/pass-marks', [DepartmentController::class, 'updatePassMarks'])
            ->name('departments.passmarks.update');
        Route::get('/courses/import', [CourseController::class, 'showImportForm'])->name('courses.import.form');
        Route::post('/courses/import', [CourseController::class, 'import'])->name('courses.import');
        Route::get('/courses/export', [CourseController::class, 'export'])->name('courses.export');
        Route::patch('/courses/{course}/status', [CourseController::class, 'updateStatus'])->name('courses.status.update');
        Route::patch('/courses/{course}/code', [CourseController::class, 'updateCode'])->name('courses.code.update');
        Route::delete('/courses/bulk-delete', [CourseController::class, 'bulkDestroy'])->name('courses.bulk-delete');
        Route::resource('courses', CourseController::class);
        Route::get('courses/{course}/prerequisites', [CourseController::class, 'showPrerequisites'])->name('courses.prerequisites');
        Route::post('courses/{course}/prerequisites', [CourseController::class, 'assignPrerequisites'])->name('courses.assignPrerequisites');
        
        // Class schedules routes - define custom routes before resource
        Route::get('/class-schedules/courses/filtered', [ClassScheduleController::class, 'getFilteredCourses'])
            ->name('class-schedules.courses.filtered');
        
        Route::delete('/staffs/bulk-delete', [StaffManagementController::class, 'bulkDestroy'])->name('staffs.bulk-delete');
        Route::resources([
            'faculties' => FacultyController::class,
            'departments' => DepartmentController::class,
            'class-schedules' => ClassScheduleController::class,
        ]);
        Route::post('attendance/scan-code', [AttendanceController::class, 'createScanSession'])
            ->name('attendance.scan-code.store');
        Route::post('attendance/{attendance}/scan-code', [AttendanceController::class, 'sendScanCode'])
            ->name('attendance.scan-code.send');
        Route::resource('attendance', AttendanceController::class)
            ->parameters(['attendance' => 'attendance']);

        Route::get('/course-registrations', [AdminCourseRegistrationController::class, 'index'])
            ->name('course-registrations.index');
        Route::put('/course-registrations/bulk-session-level', [AdminCourseRegistrationController::class, 'bulkUpdateSessionLevel'])
            ->name('course-registrations.bulk-session-level');
        Route::put('/course-registrations/department-credit-limit', [AdminCourseRegistrationController::class, 'updateDepartmentCreditLimit'])
            ->name('course-registrations.department-credit-limit');

        Route::get('/course-registrations/{student}/registrations/{registration}/edit', [\App\Http\Controllers\Admin\RegistrationEditController::class, 'edit'])->name('course-registrations.record.edit');
        Route::put('/course-registrations/{student}/registrations/{registration}', [\App\Http\Controllers\Admin\RegistrationEditController::class, 'update'])->name('course-registrations.record.update');
        Route::get('/course-registrations/{student}', [AdminCourseRegistrationController::class, 'show'])
            ->name('course-registrations.show');

        Route::get('/course-registrations/{student}/edit', [AdminCourseRegistrationController::class, 'edit'])
            ->name('course-registrations.edit');

        Route::put('/course-registrations/{student}/credit-limit', [AdminCourseRegistrationController::class, 'updateCreditLimit'])
            ->name('course-registrations.credit-limit');
        Route::put('/course-registrations/{student}/session-level', [AdminCourseRegistrationController::class, 'updateSessionLevel'])
            ->name('course-registrations.session-level');
        Route::post('/course-registrations/{student}/carryovers', [AdminCourseRegistrationController::class, 'addCarryovers'])
            ->name('course-registrations.carryovers.store');
        Route::post('/course-registrations/{student}/previous-level-courses', [AdminCourseRegistrationController::class, 'addPreviousLevelCourses'])
            ->name('course-registrations.previous-level-courses.store');

        Route::put('/course-registrations/{student}', [AdminCourseRegistrationController::class, 'update'])
            ->name('course-registrations.update');

        Route::prefix('course-materials')->name('course-materials.')->group(function () {
            Route::get('/', [CourseMaterialController::class, 'index'])->name('index');
            Route::get('/create', [CourseMaterialController::class, 'create'])->name('create');
            Route::post('/', [CourseMaterialController::class, 'store'])->name('store');
            Route::get('/{id}', [CourseMaterialController::class, 'show']);
            Route::get('/{id}/download', [CourseMaterialController::class, 'download'])->name('download');
            Route::delete('/{id}', [CourseMaterialController::class, 'destroy'])->name('destroy');
            Route::get('/{id}/edit', [CourseMaterialController::class, 'edit'])->name('edit');
            Route::put('/{id}', [CourseMaterialController::class, 'update'])->name('update');
        });

        Route::prefix('tests')->name('tests.')->group(function () {
            Route::get('/', [TestController::class, 'adminIndex'])->name('index');
            Route::get('/create', [TestController::class, 'create'])->name('create');
            Route::post('/', [TestController::class, 'store'])->name('store');
            Route::get('/{testId}/edit', [TestController::class, 'edit'])->name('edit');
            Route::put('/{testId}', [TestController::class, 'update'])->name('update');
            Route::delete('/{testId}', [TestController::class, 'destroy'])->name('destroy');
            Route::get('/{testId}/questions', [TestController::class, 'manageQuestions'])->name('questions');
            Route::post('/{testId}/questions', [TestController::class, 'storeQuestions'])->name('questions.store');
            Route::get('/{testId}/questions/{questionId}/edit', [TestController::class, 'editQuestion'])->name('questions.edit');
            Route::put('/{testId}/questions/{questionId}', [TestController::class, 'updateQuestion'])->name('questions.update');
            Route::get('/{testId}/responses', [TestController::class, 'viewResponses'])->name('responses');
            Route::delete('/{testId}/questions/{questionId}', [TestController::class, 'deleteQuestion'])->name('questions.delete');
        });

        Route::get('/students/merge', [\App\Http\Controllers\Admin\StudentAccountMergeController::class, 'index'])->name('students.merge.index');
        Route::get('/students/merge/preview', [\App\Http\Controllers\Admin\StudentAccountMergeController::class, 'preview'])->name('students.merge.preview');
        Route::post('/students/merge', [\App\Http\Controllers\Admin\StudentAccountMergeController::class, 'store'])->middleware('throttle:5,1')->name('students.merge.store');
        Route::get('/students/import', [StudentManagementController::class, 'showImportForm'])
            ->name('students.import.form');
        Route::post('/students/bulk-entry-year', [StudentManagementController::class, 'bulkEntryYear'])->name('students.bulk-entry-year');
        Route::post('/students/bulk-level', [StudentManagementController::class, 'bulkLevel'])->name('students.bulk-level');
        Route::post('/students/import', [StudentManagementController::class, 'import'])
            ->name('students.import');

        Route::resources([
            '/students' => StudentManagementController::class,
            '/staffs' => StaffManagementController::class,
        ]);
        Route::post('/staffs/{staff}/restore', [StaffManagementController::class, 'restore'])->withTrashed()->name('staffs.restore');
        Route::delete('/staffs/{staff}/permanent', [StaffManagementController::class, 'forceDestroy'])->withTrashed()->name('staffs.permanent-delete');

        Route::prefix('academic-sessions')->name('academic-sessions.')->group(function () {
            Route::get('/{academicSession}/review', [AcademicSessionController::class, 'review'])->name('review');
            Route::post('/', [AcademicSessionController::class, 'store'])->name('store');
            Route::put('/{academicSession}', [AcademicSessionController::class, 'update'])->name('update');
            Route::post('/{academicSession}/activate', [AcademicSessionController::class, 'activate'])->name('activate');
        });

        Route::prefix('results')->name('results.')->group(function () {
            Route::get('/', [ResultController::class, 'index'])->name('index');
            // put specific editing endpoints before the general show route
            Route::get('/edit-group/{user_id}/{semester}', [ResultController::class, 'editGroup'])
                ->where('semester', 'First|Second')
                ->name('editGroup.bySemester');
            Route::get('/edit-group/{user_id}/{session}/{semester}', [ResultController::class, 'editGroup'])
                ->where('session', '.*')
                ->name('editGroup');
            Route::put('/update-group/{user_id}/{semester}', [ResultController::class, 'updateGroup'])
                ->where('semester', 'First|Second')
                ->name('updateGroup.bySemester');
            Route::put('/update-group/{user_id}/{session}/{semester}', [ResultController::class, 'updateGroup'])
                ->where('session', '.*')
                ->name('updateGroup');
            Route::delete('/group/{user_id}/{semester}', [ResultController::class, 'destroyGroup'])
                ->where('semester', 'First|Second')
                ->name('destroyGroup.bySemester');
            Route::delete('/group/{user_id}/{session}/{semester}', [ResultController::class, 'destroyGroup'])
                ->where('session', '.*')
                ->name('destroyGroup');

            Route::get('/{userId}/{semester}', [ResultController::class, 'show'])
                ->where(['userId' => '[0-9]+', 'semester' => 'First|Second'])
                ->name('show.bySemester');
            Route::get('/{userId}/{session}/{semester}', [ResultController::class, 'show'])
                ->where(['userId' => '[0-9]+', 'session' => '.*'])
                ->name('show');
            Route::get('/export', [ResultController::class, 'export'])->name('export');
            Route::get('/template/download', [ResultController::class, 'downloadTemplate'])->name('template.download');

            Route::middleware('usertype:admin')->group(function () {
                Route::get('/create', [ResultController::class, 'create'])->name('create');
                Route::get('/get-students/{department_id}', [App\Http\Controllers\ResultController::class, 'getStudentsByDepartment']);
                Route::post('/migrate-department-results/{userId}', [ResultController::class, 'migrateDepartmentResults'])
                    ->name('migrateDepartmentResults');
                Route::post('/', [ResultController::class, 'store'])->name('store');
                Route::get('/{result}/edit', [ResultController::class, 'edit'])->name('edit');
                Route::put('/{result}', [ResultController::class, 'update'])->name('update');
                Route::delete('/{result}', [ResultController::class, 'destroy'])->name('destroy');
                Route::get('/upload', [ResultController::class, 'upload'])->name('upload');
                Route::post('/upload', [ResultController::class, 'storeUpload'])->name('storeUpload');

                // ✅ Single student transcript
                Route::post('/{userId}/{semester}/transcript', [ResultController::class, 'generateTranscriptForSemester'])
                    ->where(['userId' => '[0-9]+', 'semester' => 'First|Second'])
                    ->name('transcript.generate.bySemester');
                Route::post('/{userId}/{session}/{semester}/transcript', [ResultController::class, 'generateTranscriptForSemester'])
                    ->where('session', '.*')
                    ->name('transcript.generate');
                Route::post('/{userId}/full-transcript', [ResultController::class, 'generateFullTranscriptForStudent'])
                    ->name('transcript.full');

                // ✅ Bulk transcripts
                Route::post('/{semester}/transcripts', [ResultController::class, 'generateTranscriptsForAll'])
                    ->where('semester', 'First|Second')
                    ->name('transcripts.bulk.bySemester');
                Route::post('/{session}/{semester}/transcripts', [ResultController::class, 'generateTranscriptsForAll'])
                    ->where('session', '.*')
                    ->name('transcripts.bulk');
            });
        });
    });

    Route::prefix('lecturer')->name('lecturer.')->middleware('usertype:lecturer')->group(function () {
        Route::post('attendance/scan-code', [AttendanceController::class, 'createScanSession'])
            ->name('attendance.scan-code.store');
        Route::post('attendance/{attendance}/scan-code', [AttendanceController::class, 'sendScanCode'])
            ->name('attendance.scan-code.send');
        Route::resource('attendance', AttendanceController::class)
            ->parameters(['attendance' => 'attendance']);

        Route::prefix('tests')->name('tests.')->group(function () {
            Route::get('/', [TestController::class, 'adminIndex'])->name('index');
            Route::get('/create', [TestController::class, 'create'])->name('create');
            Route::post('/', [TestController::class, 'store'])->name('store');
            Route::get('/{testId}/edit', [TestController::class, 'edit'])->name('edit');
            Route::put('/{testId}', [TestController::class, 'update'])->name('update');
            Route::delete('/{testId}', [TestController::class, 'destroy'])->name('destroy');
            Route::get('/{testId}/questions', [TestController::class, 'manageQuestions'])->name('questions');
            Route::post('/{testId}/questions', [TestController::class, 'storeQuestions'])->name('questions.store');
            Route::get('/{testId}/questions/{questionId}/edit', [TestController::class, 'editQuestion'])->name('questions.edit');
            Route::put('/{testId}/questions/{questionId}', [TestController::class, 'updateQuestion'])->name('questions.update');
            Route::get('/{testId}/responses', [TestController::class, 'viewResponses'])->name('responses');
            Route::delete('/{testId}/questions/{questionId}', [TestController::class, 'deleteQuestion'])->name('questions.delete');
        });

        Route::prefix('results')->name('results.')->group(function () {
            Route::get('/', [ResultController::class, 'index'])->name('index');
            Route::get('/create', [ResultController::class, 'create'])->name('create');
            Route::post('/', [ResultController::class, 'store'])->name('store');
            Route::get('/upload', [ResultController::class, 'upload'])->name('upload');
            Route::post('/upload', [ResultController::class, 'storeUpload'])->name('storeUpload');
            Route::get('/template/download', [ResultController::class, 'downloadTemplate'])->name('template.download');
            Route::get('/get-students/{department_id}', [ResultController::class, 'getStudentsByDepartment'])->name('students');
            Route::get('/edit-group/{user_id}/{semester}', [ResultController::class, 'editGroup'])
                ->where('semester', 'First|Second')
                ->name('editGroup.bySemester');
            Route::get('/edit-group/{user_id}/{session}/{semester}', [ResultController::class, 'editGroup'])
                ->where('session', '.*')
                ->name('editGroup');
            Route::put('/update-group/{user_id}/{semester}', [ResultController::class, 'updateGroup'])
                ->where('semester', 'First|Second')
                ->name('updateGroup.bySemester');
            Route::put('/update-group/{user_id}/{session}/{semester}', [ResultController::class, 'updateGroup'])
                ->where('session', '.*')
                ->name('updateGroup');
            Route::delete('/group/{user_id}/{semester}', [ResultController::class, 'destroyGroup'])
                ->where('semester', 'First|Second')
                ->name('destroyGroup.bySemester');
            Route::delete('/group/{user_id}/{session}/{semester}', [ResultController::class, 'destroyGroup'])
                ->where('session', '.*')
                ->name('destroyGroup');
            Route::get('/{result}/edit', [ResultController::class, 'edit'])->name('edit');
            Route::put('/{result}', [ResultController::class, 'update'])->name('update');
            Route::delete('/{result}', [ResultController::class, 'destroy'])->name('destroy');
            Route::get('/{userId}/{semester}', [ResultController::class, 'show'])
                ->where(['userId' => '[0-9]+', 'semester' => 'First|Second'])
                ->name('show.bySemester');
            Route::get('/{userId}/{session}/{semester}', [ResultController::class, 'show'])
                ->where(['userId' => '[0-9]+', 'session' => '.*'])
                ->name('show');
        });
    });
});
