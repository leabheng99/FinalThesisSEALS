<?php

use App\Http\Controllers\API\AcademicTermController;
use App\Http\Controllers\API\AuditLogController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\BranchController;
use App\Http\Controllers\API\ClassController;
use App\Http\Controllers\API\ClassroomController;
use App\Http\Controllers\API\CourseController;
use App\Http\Controllers\API\DashboardController;
use App\Http\Controllers\API\EnrollmentController;
use App\Http\Controllers\API\InvoiceController;
use App\Http\Controllers\API\PaymentController;
use App\Http\Controllers\API\ReportController;
use App\Http\Controllers\API\RoleController;
use App\Http\Controllers\API\ScheduleController;
use App\Http\Controllers\API\SettingController;
use App\Http\Controllers\API\StudentController;
use App\Http\Controllers\API\TeacherController;
use App\Http\Controllers\API\UserController;
use Illuminate\Support\Facades\Route;

// Public: sign in (rate limited: 5 attempts per minute per IP)
Route::post('/signin', [AuthController::class, 'signin'])->middleware('throttle:5,1');

Route::middleware(['auth:sanctum', 'enabled'])->group(function () {
    // Authentication / account
    Route::post('/signout', [AuthController::class, 'signout']);
    Route::get('/verify', [AuthController::class, 'verify']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/profile/avatar', [AuthController::class, 'updateAvatar']);
    Route::delete('/profile/avatar', [AuthController::class, 'deleteAvatar']);
    Route::put('/change/password', [AuthController::class, 'changePassword']);

    Route::get('/dashboard', [DashboardController::class, 'getSummary']);
    Route::get('/settings', [SettingController::class, 'getSettings']);

    /* ------------------------------------------------------------------
     | School structure: read access for every signed-in user,
     | changes need the matching "*.manage" permission.
     * ------------------------------------------------------------------ */
    Route::prefix('branches')->group(function () {
        Route::get('/', [BranchController::class, 'getBranches']);
        Route::get('/options', [BranchController::class, 'getBranchOptions']);
        Route::get('/{id}', [BranchController::class, 'readBranch'])->whereNumber('id');
        Route::middleware('permission:branches.manage')->group(function () {
            Route::post('/', [BranchController::class, 'createBranch']);
            Route::put('/{id}', [BranchController::class, 'updateBranch'])->whereNumber('id');
            Route::patch('/{id}/status', [BranchController::class, 'updateBranchStatus'])->whereNumber('id');
            Route::delete('/{id}', [BranchController::class, 'deleteBranch'])->whereNumber('id');
        });
    });

    Route::prefix('classrooms')->group(function () {
        Route::get('/', [ClassroomController::class, 'getClassrooms']);
        Route::get('/options', [ClassroomController::class, 'getClassroomOptions']);
        Route::get('/{id}', [ClassroomController::class, 'readClassroom'])->whereNumber('id');
        Route::middleware('permission:classrooms.manage')->group(function () {
            Route::post('/', [ClassroomController::class, 'createClassroom']);
            Route::put('/{id}', [ClassroomController::class, 'updateClassroom'])->whereNumber('id');
            Route::patch('/{id}/status', [ClassroomController::class, 'updateClassroomStatus'])->whereNumber('id');
            Route::delete('/{id}', [ClassroomController::class, 'deleteClassroom'])->whereNumber('id');
        });
    });

    Route::prefix('courses')->group(function () {
        Route::get('/', [CourseController::class, 'getCourses']);
        Route::get('/options', [CourseController::class, 'getCourseOptions']);
        Route::get('/{id}', [CourseController::class, 'readCourse'])->whereNumber('id');
        Route::get('/{courseId}/levels', [CourseController::class, 'getLevels'])->whereNumber('courseId');
        Route::middleware('permission:courses.manage')->group(function () {
            Route::post('/', [CourseController::class, 'createCourse']);
            Route::put('/{id}', [CourseController::class, 'updateCourse'])->whereNumber('id');
            Route::patch('/{id}/status', [CourseController::class, 'updateCourseStatus'])->whereNumber('id');
            Route::delete('/{id}', [CourseController::class, 'deleteCourse'])->whereNumber('id');
            Route::post('/{courseId}/levels', [CourseController::class, 'createLevel'])->whereNumber('courseId');
            Route::put('/{courseId}/levels/{levelId}', [CourseController::class, 'updateLevel'])->whereNumber(['courseId', 'levelId']);
            Route::delete('/{courseId}/levels/{levelId}', [CourseController::class, 'deleteLevel'])->whereNumber(['courseId', 'levelId']);
        });
    });

    Route::prefix('teachers')->group(function () {
        Route::get('/', [TeacherController::class, 'getTeachers']);
        Route::get('/options', [TeacherController::class, 'getTeacherOptions']);
        Route::get('/{id}', [TeacherController::class, 'readTeacher'])->whereNumber('id');
        Route::middleware('permission:teachers.manage')->group(function () {
            Route::post('/', [TeacherController::class, 'createTeacher']);
            Route::put('/{id}', [TeacherController::class, 'updateTeacher'])->whereNumber('id');
            Route::patch('/{id}/status', [TeacherController::class, 'updateTeacherStatus'])->whereNumber('id');
            Route::delete('/{id}', [TeacherController::class, 'deleteTeacher'])->whereNumber('id');
        });
    });

    Route::prefix('schedules')->group(function () {
        Route::get('/', [ScheduleController::class, 'getSchedules']);
        Route::get('/timetable', [ScheduleController::class, 'getTimetable']);
        Route::get('/{id}', [ScheduleController::class, 'readSchedule'])->whereNumber('id');
        Route::middleware('permission:schedules.manage')->group(function () {
            Route::post('/', [ScheduleController::class, 'createSchedule']);
            Route::put('/{id}', [ScheduleController::class, 'updateSchedule'])->whereNumber('id');
            Route::patch('/{id}/status', [ScheduleController::class, 'updateScheduleStatus'])->whereNumber('id');
            Route::delete('/{id}', [ScheduleController::class, 'deleteSchedule'])->whereNumber('id');
        });
    });

    Route::prefix('terms')->group(function () {
        Route::get('/', [AcademicTermController::class, 'getTerms']);
        Route::get('/options', [AcademicTermController::class, 'getTermOptions']);
        Route::middleware('permission:terms.manage')->group(function () {
            Route::post('/', [AcademicTermController::class, 'createTerm']);
            Route::put('/{id}', [AcademicTermController::class, 'updateTerm'])->whereNumber('id');
            Route::delete('/{id}', [AcademicTermController::class, 'deleteTerm'])->whereNumber('id');
        });
    });

    /* ------------------------------------------------------------------
     | Classes, students and enrollments (branch-scoped)
     * ------------------------------------------------------------------ */
    Route::prefix('classes')->group(function () {
        Route::get('/', [ClassController::class, 'getClasses'])->middleware('permission:classes.view');
        Route::get('/options', [ClassController::class, 'getClassOptions'])->middleware('permission:classes.view|enrollments.manage');
        Route::get('/{id}', [ClassController::class, 'readClass'])->whereNumber('id')->middleware('permission:classes.view');
        Route::middleware('permission:classes.manage')->group(function () {
            Route::post('/', [ClassController::class, 'createClass']);
            Route::put('/{id}', [ClassController::class, 'updateClass'])->whereNumber('id');
            Route::patch('/{id}/status', [ClassController::class, 'updateClassStatus'])->whereNumber('id');
            Route::delete('/{id}', [ClassController::class, 'deleteClass'])->whereNumber('id');
        });
    });

    Route::prefix('students')->group(function () {
        Route::middleware('permission:students.view')->group(function () {
            Route::get('/', [StudentController::class, 'getStudents']);
            Route::get('/{id}', [StudentController::class, 'readStudent'])->whereNumber('id');
        });
        Route::middleware('permission:students.manage')->group(function () {
            Route::post('/', [StudentController::class, 'createStudent']);
            Route::put('/{id}', [StudentController::class, 'updateStudent'])->whereNumber('id');
            Route::patch('/{id}/status', [StudentController::class, 'updateStudentStatus'])->whereNumber('id');
            Route::delete('/{id}', [StudentController::class, 'deleteStudent'])->whereNumber('id');
        });
    });

    Route::prefix('enrollments')->group(function () {
        Route::middleware('permission:enrollments.view')->group(function () {
            Route::get('/', [EnrollmentController::class, 'getEnrollments']);
            Route::get('/{id}', [EnrollmentController::class, 'readEnrollment'])->whereNumber('id');
        });
        Route::middleware('permission:enrollments.manage')->group(function () {
            Route::post('/', [EnrollmentController::class, 'createEnrollment']);
            Route::put('/{id}', [EnrollmentController::class, 'updateEnrollment'])->whereNumber('id');
            Route::patch('/{id}/status', [EnrollmentController::class, 'updateEnrollmentStatus'])->whereNumber('id');
            Route::delete('/{id}', [EnrollmentController::class, 'deleteEnrollment'])->whereNumber('id');
        });
        // Money in / out of an enrollment
        Route::post('/{enrollmentId}/payments', [PaymentController::class, 'createPayment'])->whereNumber('enrollmentId')->middleware('permission:payments.create');
        Route::post('/{enrollmentId}/refunds', [PaymentController::class, 'createRefund'])->whereNumber('enrollmentId')->middleware('permission:payments.refund');
    });

    /* ------------------------------------------------------------------
     | Finance
     * ------------------------------------------------------------------ */
    Route::prefix('payments')->group(function () {
        Route::get('/', [PaymentController::class, 'getPayments'])->middleware('permission:payments.view');
        Route::get('/{id}', [PaymentController::class, 'readPayment'])->whereNumber('id')->middleware('permission:payments.view');
        Route::post('/{id}/void', [PaymentController::class, 'voidPayment'])->whereNumber('id')->middleware('permission:payments.void');
    });

    // Invoices are read-only: there is deliberately no update or delete route
    Route::prefix('invoices')->middleware('permission:payments.view')->group(function () {
        Route::get('/', [InvoiceController::class, 'getInvoices']);
        Route::get('/{id}', [InvoiceController::class, 'readInvoice'])->whereNumber('id');
    });

    /* ------------------------------------------------------------------
     | Reports
     * ------------------------------------------------------------------ */
    Route::prefix('reports')->group(function () {
        Route::get('/students', [ReportController::class, 'students'])->middleware('permission:reports.students');
        Route::get('/class-capacity', [ReportController::class, 'classCapacity'])->middleware('permission:reports.students');
        Route::get('/payments', [ReportController::class, 'payments'])->middleware('permission:reports.financial');
        Route::get('/balances', [ReportController::class, 'balances'])->middleware('permission:reports.financial');
    });

    /* ------------------------------------------------------------------
     | Administration
     * ------------------------------------------------------------------ */
    Route::prefix('users')->middleware('permission:users.manage')->group(function () {
        Route::get('/', [UserController::class, 'getUsers']);
        Route::post('/', [UserController::class, 'createUser']);
        Route::get('/{id}', [UserController::class, 'readUser'])->whereNumber('id');
        Route::put('/{id}', [UserController::class, 'updateUser'])->whereNumber('id');
        Route::patch('/{id}/status', [UserController::class, 'updateUserStatus'])->whereNumber('id');
        Route::delete('/{id}', [UserController::class, 'deleteUser'])->whereNumber('id');
    });

    Route::get('/roles', [RoleController::class, 'getRoles'])->middleware('permission:users.manage|roles.manage');
    Route::put('/roles/{id}/permissions', [RoleController::class, 'updateRolePermissions'])->whereNumber('id')->middleware('permission:roles.manage');

    Route::put('/settings', [SettingController::class, 'updateSettings'])->middleware('permission:settings.manage');
    Route::get('/audit-logs', [AuditLogController::class, 'getAuditLogs'])->middleware('permission:audit_logs.view');
});
