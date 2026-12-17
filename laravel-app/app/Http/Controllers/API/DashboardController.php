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
use Illuminate\Support\Facades\DB;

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

        $branches = fn () => Branch::query()->visibleTo($user);
        $classrooms = fn () => Classroom::query()->visibleTo($user);
        // Until teachers carry their own branch, a branch-limited user counts the teachers who teach there
        $teachers = fn () => Teacher::query()->when($branch !== null, fn ($q) => $q->where(fn ($q) => $q
            ->whereHas('schedules', fn ($s) => $s->visibleTo($user))
            ->orWhereHas('classes', fn ($c) => $c->where('classes.branch_id', $branch))));

        $summary = [
            'branches' => [
                'total' => $branches()->count(),
                'active' => $branches()->where('status', 'active')->count(),
            ],
            'classrooms' => [
                'total' => $classrooms()->count(),
                'available' => $classrooms()->where('status', 'available')
                    ->whereHas('branch', fn ($q) => $q->where('status', 'active'))
                    ->count(),
                'total_capacity' => (int) $classrooms()->sum('capacity'),
                'by_status' => $classrooms()
                    ->selectRaw('status, COUNT(*) as total')
                    ->groupBy('status')
                    ->pluck('total', 'status'),
            ],
            'teachers' => [
                'total' => $teachers()->count(),
                'active' => $teachers()->where('status', 'active')->count(),
            ],
            'courses' => Course::query()
                ->select(['id', 'course_code', 'course_name', 'status'])
                ->withCount([
                    'schedules' => fn ($q) => $q->where('status', 'active')->visibleTo($user),
                    'classes as open_classes_count' => fn ($q) => $q->where('status', 'open')->when($branch !== null, fn ($c) => $c->where('branch_id', $branch)),
                ])
                ->orderBy('course_name')
                ->get(),
            'schedules' => [
                'active' => Schedule::query()->visibleTo($user)->where('status', 'active')->count(),
            ],
            // Today's sessions (ISO weekday in the app timezone)
            'today' => ScheduleResource::collection(
                Schedule::query()
                    ->with(['course:id,course_code,course_name,status', 'teacher:id,teacher_code,full_name,phone,status',
                        'classroom:id,branch_id,classroom_code,classroom_name,status', 'classroom.branch:id,branch_code,branch_name'])
                    ->visibleTo($user)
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
                // Charts: new registrations per month, active enrollments per course
                'by_month' => $this->perMonth(fn (string $from, string $to) => Student::query()->visibleTo($user)
                    ->whereBetween('registration_date', [$from, $to])->count()),
                'by_course' => Enrollment::query()->visibleTo($user)->where('enrollments.status', 'active')
                    ->join('classes', 'classes.id', '=', 'enrollments.class_id')
                    ->join('courses', 'courses.id', '=', 'classes.course_id')
                    ->groupBy('courses.id', 'courses.course_name')
                    ->orderByDesc('total')->orderBy('courses.course_name')
                    ->get(['courses.id', 'courses.course_name', DB::raw('COUNT(*) as total')])
                    ->map(fn ($row) => ['id' => $row->id, 'course_name' => $row->course_name, 'total' => (int) $row->total]),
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
                // Chart: money collected per month
                'by_month' => $this->perMonth(fn (string $from, string $to) => (float) Money::fromCents(
                    Money::toCents($payments()->whereBetween('payment_date', [$from, $to])->sum('amount'))
                )),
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

    /**
     * One value per month for the last $months months (oldest first), e.g. [['month' => '2026-12', 'total' => 5], ...].
     * Counted month by month so it works the same on MySQL and SQLite.
     */
    private function perMonth(callable $valueFor, int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);

        return collect(range(0, $months - 1))->map(function (int $i) use ($start, $valueFor) {
            $month = $start->copy()->addMonths($i);

            return [
                'month' => $month->format('Y-m'),
                'total' => $valueFor($month->toDateString(), $month->copy()->endOfMonth()->toDateString()),
            ];
        })->all();
    }
}
