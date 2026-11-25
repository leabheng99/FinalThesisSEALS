<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\Schedule\ScheduleResource;
use App\Models\Branch;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Summary counters for the dashboard. Student and finance figures follow the user's
     * permissions and branch scope.
     */
    public function getSummary(Request $request)
    {
        $user = $request->user();
        $branch = $user->branchScope();

        $summary = [
            'branches' => [
                'total' => Branch::count(),
                'active' => Branch::where('status', 'active')->count(),
            ],
            'classrooms' => [
                'total' => Classroom::count(),
                'available' => Classroom::where('status', 'available')
                    ->whereHas('branch', fn ($q) => $q->where('status', 'active'))
                    ->count(),
                'total_capacity' => (int) Classroom::sum('capacity'),
                'by_status' => Classroom::query()
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status'),
            ],
            'teachers' => [
                'total' => Teacher::count(),
                'active' => Teacher::where('status', 'active')->count(),
            ],
            'courses' => Course::query()
                ->select(['id', 'course_code', 'course_name', 'status'])
                ->withCount([
                    'schedules' => fn ($q) => $q->where('status', 'active'),
                    'classes as open_classes_count' => fn ($q) => $q->where('status', 'open')->when($branch, fn ($c) => $c->where('branch_id', $branch)),
                ])
                ->orderBy('course_name')
                ->get(),
            'schedules' => [
                'active' => Schedule::where('status', 'active')->count(),
            ],
            // Today's sessions (ISO weekday in the app timezone)
            'today' => ScheduleResource::collection(
                Schedule::query()
                    ->with(['course:id,course_code,course_name,status', 'teacher:id,teacher_code,full_name,phone,status',
                        'classroom:id,branch_id,classroom_code,classroom_name,status', 'classroom.branch:id,branch_code,branch_name'])
                    ->active()
                    ->onDay((int) now()->dayOfWeekIso)
                    ->orderBy('start_time')
                    ->limit(50)
                    ->get()
            ),
        ];

        if ($user->hasPermission('classes.view')) {
            $classes = SchoolClass::query()->visibleTo($user)->where('status', 'open')->withEnrolledCount()->with('classroom:id,capacity')->get();
            $summary['classes'] = [
                'open' => $classes->count(),
                'full' => $classes->filter(fn ($c) => $c->enrolled_count >= $c->effectiveCapacity())->count(),
                'seats' => $classes->sum(fn ($c) => $c->effectiveCapacity()),
                'enrolled' => (int) $classes->sum('enrolled_count'),
            ];
        }

        if ($user->hasPermission('students.view')) {
            $summary['students'] = [
                'total' => Student::query()->visibleTo($user)->count(),
                'active' => Student::query()->visibleTo($user)->where('status', 'active')->count(),
                'registered_this_month' => Student::query()->visibleTo($user)->where('registration_date', '>=', now()->startOfMonth()->toDateString())->count(),
                'active_enrollments' => Enrollment::query()->visibleTo($user)->where('status', 'active')->count(),
            ];
        }

        if ($user->hasPermission('payments.view')) {
            $payments = fn () => Payment::query()->completed()->where('type', 'payment')
                ->when($branch, fn ($q) => $q->whereHas('enrollment.schoolClass', fn ($c) => $c->where('branch_id', $branch)));
            $outstanding = Enrollment::query()->visibleTo($user)->whereIn('status', ['active', 'completed'])->where('balance', '>', 0);
            $summary['finance'] = [
                'today' => (float) Money::fromCents(Money::toCents($payments()->where('payment_date', now()->toDateString())->sum('amount'))),
                'this_month' => (float) Money::fromCents(Money::toCents($payments()->where('payment_date', '>=', now()->startOfMonth()->toDateString())->sum('amount'))),
                'outstanding' => (float) Money::fromCents(Money::toCents((clone $outstanding)->sum('balance'))),
                'outstanding_count' => (clone $outstanding)->count(),
            ];
        }

        if ($user->hasPermission('users.manage')) {
            $summary['users'] = [
                'total' => User::count(),
                'enabled' => User::where('status', 'ENABLED')->count(),
            ];
        }

        return response([
            'summary' => $summary,
        ], 200);
    }
}
