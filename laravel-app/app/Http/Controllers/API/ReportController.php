<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ReportRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Student and financial reports. All figures are aggregated in SQL; branch-limited users always
 * see only their own branch. Every row list supports pagination or all=1 (max 5000 rows) for export.
 */
class ReportController extends Controller
{
    private const MAX_EXPORT_ROWS = 5000;

    /* ---------------------------------------------------------------- Students */

    public function students(ReportRequest $request)
    {
        $base = fn () => $this->enrollmentQuery($request)
            ->when($request->input('date_from'), fn ($q, $v) => $q->where('e.enrollment_date', '>=', $v))
            ->when($request->input('date_to'), fn ($q, $v) => $q->where('e.enrollment_date', '<=', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('e.status', $v))
            ->when($request->input('payment_status'), fn ($q, $v) => $q->where('e.payment_status', $v));

        $group = fn (string $key, string $label) => $base()
            ->selectRaw("{$key} AS id, {$label} AS label, COUNT(DISTINCT e.student_id) AS students, COUNT(*) AS enrollments")
            ->groupByRaw("{$key}, {$label}")
            ->orderByRaw('students DESC')
            ->get();

        $registered = Student::query()
            ->when($this->branchFilter($request), fn ($q, $v) => $q->where('branch_id', $v))
            ->when($request->input('date_from'), fn ($q, $v) => $q->where('registration_date', '>=', $v))
            ->when($request->input('date_to'), fn ($q, $v) => $q->where('registration_date', '<=', $v));

        $summary = [
            'registered_students' => (clone $registered)->count(),
            'registered_by_status' => (clone $registered)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status'),
            'enrolled_students' => (int) $base()->selectRaw('COUNT(DISTINCT e.student_id) AS n')->value('n'),
            'enrollments' => (int) $base()->count(),
            'by_branch' => $group('b.id', 'b.branch_name'),
            'by_course' => $group('co.id', 'co.course_name'),
            'by_classroom' => $group('r.id', "COALESCE(r.classroom_name, '(no classroom)')"),
            'by_status' => $group('e.status', 'e.status'),
        ];

        $showMoney = $request->user()->hasPermission('payments.view');
        $columns = [
            'e.id', 's.id AS student_id', 's.student_code', 's.full_name', 's.latin_name', 's.gender', 's.phone', 's.guardian_phone',
            'b.branch_name', 'co.course_name', 'l.level_name', 'c.class_code', 'c.class_name', 'r.classroom_name', 't.term_name',
            'e.enrollment_date', 'e.status', 'e.payment_status',
        ];
        if ($showMoney) {
            array_push($columns, 'e.total_fee', 'e.amount_paid', 'e.balance');
        }

        $rows = $this->sorted($base()->select($columns), $request, [
            'student_code' => 's.student_code', 'full_name' => 's.full_name', 'branch_name' => 'b.branch_name',
            'course_name' => 'co.course_name', 'class_name' => 'c.class_name', 'classroom_name' => 'r.classroom_name',
            'enrollment_date' => 'e.enrollment_date', 'status' => 'e.status', 'balance' => 'e.balance',
        ], 'e.enrollment_date');

        return response(['summary' => $summary, ...$this->rows($rows, $request)], 200);
    }

    public function classCapacity(ReportRequest $request)
    {
        $request->validate(['class_status' => ['nullable', Rule::in(SchoolClass::STATUSES)]]);

        $enrolled = '(SELECT COUNT(*) FROM enrollments x WHERE x.class_id = c.id AND x.status = \'active\')';
        // Effective capacity = class capacity, capped by the classroom capacity
        $capacity = 'CASE WHEN r.capacity IS NOT NULL AND r.capacity < c.capacity THEN r.capacity ELSE c.capacity END';

        $query = $this->classQuery($request)
            ->when($request->input('class_status'), fn ($q, $v) => $q->where('c.status', $v))
            ->select([
                'c.id', 'c.class_code', 'c.class_name', 'c.status', 'c.start_date', 'c.end_date', 'c.start_time', 'c.end_time',
                'b.branch_name', 'co.course_name', 'l.level_name', 'r.classroom_name', 't.term_name', 'tc.full_name AS teacher_name',
            ])
            ->selectRaw("{$capacity} AS capacity")
            ->selectRaw("{$enrolled} AS enrolled")
            ->selectRaw("({$capacity}) - {$enrolled} AS available");

        $all = (clone $query)->get();
        $summary = [
            'classes' => $all->count(),
            'full_classes' => $all->filter(fn ($c) => $c->enrolled >= $c->capacity)->count(),
            'total_capacity' => (int) $all->sum('capacity'),
            'total_enrolled' => (int) $all->sum('enrolled'),
        ];
        $summary['utilization'] = $summary['total_capacity'] ? round($summary['total_enrolled'] * 100 / $summary['total_capacity'], 1) : 0;

        $rows = $this->sorted($query, $request, [
            'class_name' => 'c.class_name', 'branch_name' => 'b.branch_name', 'course_name' => 'co.course_name',
            'enrolled' => 'enrolled', 'available' => 'available', 'start_date' => 'c.start_date',
        ], 'c.start_date');

        $result = $this->rows($rows, $request);
        $result['rows'] = collect($result['rows'])->map(function ($r) {
            $r->is_full = (int) $r->enrolled >= (int) $r->capacity;
            return $r;
        });

        return response(['summary' => $summary, ...$result], 200);
    }

    /* ---------------------------------------------------------------- Finance */

    public function payments(ReportRequest $request)
    {
        $length = ['day' => 10, 'month' => 7, 'year' => 4][$request->input('group', 'day')];
        $base = fn () => $this->paymentQuery($request);

        $sums = "SUM(CASE WHEN p.type = 'payment' THEN p.amount ELSE 0 END) AS collected,
                 SUM(CASE WHEN p.type = 'refund' THEN p.amount ELSE 0 END) AS refunded,
                 SUM(CASE WHEN p.type = 'payment' THEN p.amount ELSE -p.amount END) AS net,
                 COUNT(*) AS transactions";
        $grouped = fn (string $key, string $label) => $base()
            ->selectRaw("{$key} AS id, {$label} AS label, {$sums}")
            ->groupByRaw("{$key}, {$label}")
            ->orderByRaw('net DESC')
            ->get()
            ->map(fn ($r) => $this->money($r));

        $summary = [
            'totals' => $this->money($base()->selectRaw($sums)->first()),
            'periods' => $base()
                ->selectRaw("SUBSTR(p.payment_date, 1, {$length}) AS period, {$sums}")
                ->groupByRaw("SUBSTR(p.payment_date, 1, {$length})")
                ->orderBy('period')
                ->get()
                ->map(fn ($r) => $this->money($r)),
            'by_branch' => $grouped('b.id', 'b.branch_name'),
            'by_course' => $grouped('co.id', 'co.course_name'),
            'by_method' => $grouped('p.method', 'p.method'),
        ];

        $rows = $this->sorted($base()->select([
            'p.id', 'p.payment_date', 'p.type', 'p.amount', 'p.method', 'p.reference_no', 'p.status', 'p.reason', 'p.balance_after',
            'i.id AS invoice_id', 'i.invoice_number', 's.id AS student_id', 's.student_code', 's.full_name',
            'b.branch_name', 'co.course_name', 'c.class_name', 'u.name AS received_by',
        ]), $request, [
            'payment_date' => 'p.payment_date', 'amount' => 'p.amount', 'full_name' => 's.full_name',
            'invoice_number' => 'i.invoice_number', 'branch_name' => 'b.branch_name', 'method' => 'p.method',
        ], 'p.payment_date');

        return response(['summary' => $summary, ...$this->rows($rows, $request)], 200);
    }

    /**
     * Outstanding balances / paid / partially paid / unpaid / refunded enrollments.
     * Cancelled enrollments are excluded unless asked for explicitly.
     */
    public function balances(ReportRequest $request)
    {
        $base = fn () => $this->enrollmentQuery($request)
            ->when($request->input('status'), fn ($q, $v) => $q->where('e.status', $v), fn ($q) => $q->where('e.status', '!=', 'cancelled'))
            ->when($request->input('date_from'), fn ($q, $v) => $q->where('e.enrollment_date', '>=', $v))
            ->when($request->input('date_to'), fn ($q, $v) => $q->where('e.enrollment_date', '<=', $v));

        $filtered = fn () => $base()->when($request->input('payment_status'), fn ($q, $v) => $q->where('e.payment_status', $v));

        $summary = [
            'totals' => $this->money($filtered()->selectRaw('COUNT(*) AS enrollments, SUM(e.total_fee) AS total_fee, SUM(e.amount_paid) AS amount_paid, SUM(e.balance) AS balance')->first()),
            'by_payment_status' => $base()
                ->selectRaw('e.payment_status AS status, COUNT(*) AS enrollments, SUM(e.balance) AS balance')
                ->groupBy('e.payment_status')
                ->get()
                ->map(fn ($r) => $this->money($r)),
        ];

        $rows = $this->sorted($filtered()->select([
            'e.id', 's.id AS student_id', 's.student_code', 's.full_name', 's.phone', 's.guardian_phone',
            'b.branch_name', 'co.course_name', 'c.class_name', 'e.enrollment_date', 'e.status', 'e.payment_status',
            'e.total_fee', 'e.amount_paid', 'e.balance',
        ]), $request, [
            'full_name' => 's.full_name', 'balance' => 'e.balance', 'total_fee' => 'e.total_fee',
            'enrollment_date' => 'e.enrollment_date', 'branch_name' => 'b.branch_name', 'course_name' => 'co.course_name',
        ], 'e.balance');

        return response(['summary' => $summary, ...$this->rows($rows, $request)], 200);
    }

    /* ---------------------------------------------------------------- Query builders */

    private function enrollmentQuery(Request $request): Builder
    {
        $keyword = $request->input('keyword');

        return DB::table('enrollments AS e')
            ->join('students AS s', 's.id', '=', 'e.student_id')
            ->join('classes AS c', 'c.id', '=', 'e.class_id')
            ->join('branches AS b', 'b.id', '=', 'c.branch_id')
            ->join('courses AS co', 'co.id', '=', 'c.course_id')
            ->join('academic_terms AS t', 't.id', '=', 'c.academic_term_id')
            ->leftJoin('course_levels AS l', 'l.id', '=', 'c.course_level_id')
            ->leftJoin('classrooms AS r', 'r.id', '=', 'c.classroom_id')
            ->when($this->branchFilter($request), fn ($q, $v) => $q->where('c.branch_id', $v))
            ->when($request->input('course_id'), fn ($q, $v) => $q->where('c.course_id', $v))
            ->when($request->input('classroom_id'), fn ($q, $v) => $q->where('c.classroom_id', $v))
            ->when($request->input('class_id'), fn ($q, $v) => $q->where('c.id', $v))
            ->when($request->input('academic_term_id'), fn ($q, $v) => $q->where('c.academic_term_id', $v))
            ->when($keyword, fn ($q) => $q->where(fn ($w) => $w->where('s.full_name', 'like', "%{$keyword}%")
                ->orWhere('s.latin_name', 'like', "%{$keyword}%")
                ->orWhere('s.student_code', 'like', "%{$keyword}%")
                ->orWhere('s.phone', 'like', "%{$keyword}%")
                ->orWhere('c.class_name', 'like', "%{$keyword}%")));
    }

    private function classQuery(Request $request): Builder
    {
        $keyword = $request->input('keyword');

        return DB::table('classes AS c')
            ->join('branches AS b', 'b.id', '=', 'c.branch_id')
            ->join('courses AS co', 'co.id', '=', 'c.course_id')
            ->join('academic_terms AS t', 't.id', '=', 'c.academic_term_id')
            ->leftJoin('course_levels AS l', 'l.id', '=', 'c.course_level_id')
            ->leftJoin('classrooms AS r', 'r.id', '=', 'c.classroom_id')
            ->leftJoin('teachers AS tc', 'tc.id', '=', 'c.teacher_id')
            ->when($this->branchFilter($request), fn ($q, $v) => $q->where('c.branch_id', $v))
            ->when($request->input('course_id'), fn ($q, $v) => $q->where('c.course_id', $v))
            ->when($request->input('classroom_id'), fn ($q, $v) => $q->where('c.classroom_id', $v))
            ->when($request->input('academic_term_id'), fn ($q, $v) => $q->where('c.academic_term_id', $v))
            ->when($keyword, fn ($q) => $q->where(fn ($w) => $w->where('c.class_name', 'like', "%{$keyword}%")->orWhere('c.class_code', 'like', "%{$keyword}%")));
    }

    /** Completed transactions (voided ones never count in financial totals). */
    private function paymentQuery(Request $request): Builder
    {
        $keyword = $request->input('keyword');

        return DB::table('payments AS p')
            ->join('enrollments AS e', 'e.id', '=', 'p.enrollment_id')
            ->join('students AS s', 's.id', '=', 'e.student_id')
            ->join('classes AS c', 'c.id', '=', 'e.class_id')
            ->join('branches AS b', 'b.id', '=', 'c.branch_id')
            ->join('courses AS co', 'co.id', '=', 'c.course_id')
            ->join('users AS u', 'u.id', '=', 'p.received_by')
            ->leftJoin('invoices AS i', 'i.payment_id', '=', 'p.id')
            ->where('p.status', 'completed')
            ->when($this->branchFilter($request), fn ($q, $v) => $q->where('c.branch_id', $v))
            ->when($request->input('course_id'), fn ($q, $v) => $q->where('c.course_id', $v))
            ->when($request->input('classroom_id'), fn ($q, $v) => $q->where('c.classroom_id', $v))
            ->when($request->input('class_id'), fn ($q, $v) => $q->where('c.id', $v))
            ->when($request->input('academic_term_id'), fn ($q, $v) => $q->where('c.academic_term_id', $v))
            ->when($request->input('type'), fn ($q, $v) => $q->where('p.type', $v))
            ->when($request->input('method'), fn ($q, $v) => $q->where('p.method', $v))
            ->when($request->input('date_from'), fn ($q, $v) => $q->where('p.payment_date', '>=', $v))
            ->when($request->input('date_to'), fn ($q, $v) => $q->where('p.payment_date', '<=', $v))
            ->when($keyword, fn ($q) => $q->where(fn ($w) => $w->where('s.full_name', 'like', "%{$keyword}%")
                ->orWhere('s.student_code', 'like', "%{$keyword}%")
                ->orWhere('i.invoice_number', 'like', "%{$keyword}%")
                ->orWhere('p.reference_no', 'like', "%{$keyword}%")));
    }

    /* ---------------------------------------------------------------- Helpers */

    /**
     * Apply a whitelisted sort column (never raw user input in ORDER BY).
     */
    private function sorted(Builder $query, Request $request, array $allowed, string $default): Builder
    {
        $column = $allowed[$request->input('sort')] ?? $default;
        $direction = $request->input('direction', 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($column, $direction)->orderBy(str_contains($default, '.') ? explode('.', $default)[0] . '.id' : 'id', $direction);
    }

    private function rows(Builder $query, Request $request): array
    {
        if ($request->boolean('all')) {
            $rows = $query->limit(self::MAX_EXPORT_ROWS)->get()->map(fn ($r) => $this->money($r));
            return ['rows' => $rows, 'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => $rows->count(), 'total' => $rows->count()]];
        }

        $page = $query->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return ['rows' => collect($page->items())->map(fn ($r) => $this->money($r)), 'meta' => $this->paginationMeta($page)];
    }

    /** Cast numeric strings returned by the database (DECIMAL / SUM) to numbers. */
    private function money(?object $row): ?object
    {
        if (!$row) {
            return $row;
        }
        foreach (['amount', 'collected', 'refunded', 'net', 'total_fee', 'amount_paid', 'balance', 'balance_after'] as $key) {
            if (property_exists($row, $key)) {
                $row->{$key} = round((float) $row->{$key}, 2);
            }
        }
        foreach (['transactions', 'enrollments', 'students', 'enrolled', 'capacity', 'available'] as $key) {
            if (property_exists($row, $key)) {
                $row->{$key} = (int) $row->{$key};
            }
        }
        return $row;
    }
}
