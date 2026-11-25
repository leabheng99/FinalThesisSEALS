<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\GetStudentsRequest;
use App\Http\Requests\Student\SaveStudentRequest;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\StudentResource;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\Student;
use App\Services\EnrollmentService;
use App\Services\SequenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentController extends Controller
{
    public function __construct(
        private SequenceService $sequences,
        private EnrollmentService $enrollments,
    ) {
    }

    public function getStudents(GetStudentsRequest $request)
    {
        $students = Student::query()
            ->with('branch:id,branch_code,branch_name,status')
            ->withCount(['enrollments as active_enrollments_count' => fn ($q) => $q->where('status', 'active')])
            ->withSum(['enrollments as balance_total' => fn ($q) => $q->whereIn('status', ['active', 'completed'])], 'balance')
            ->visibleTo($request->user())
            ->search($request->input('keyword'))
            ->when($this->branchFilter($request), fn ($q, $v) => $q->where('branch_id', $v))
            ->when($request->input('gender'), fn ($q, $v) => $q->where('gender', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('class_id'), fn ($q, $v) => $q->whereHas('enrollments', fn ($e) => $e->where('class_id', $v)->where('status', 'active')))
            ->when($request->input('course_id'), fn ($q, $v) => $q->whereHas('enrollments', fn ($e) => $e->where('status', 'active')->whereHas('schoolClass', fn ($c) => $c->where('course_id', $v))))
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'students' => StudentResource::collection($students),
            'meta' => $this->paginationMeta($students),
        ], 200);
    }

    /**
     * Profile with every enrollment (class, course, branch, balance) and the payment history.
     */
    public function readStudent(Request $request, int $id)
    {
        $student = Student::query()
            ->with([
                'branch:id,branch_code,branch_name,status',
                'enrollments' => fn ($q) => $q->orderByDesc('id')->with([
                    'schoolClass' => fn ($c) => $c->withEnrolledCount()->with([
                        'branch:id,branch_code,branch_name,status', 'course:id,course_code,course_name,category,status',
                        'level:id,course_id,level_name', 'term:id,term_code,term_name,start_date,end_date,status',
                        'classroom:id,branch_id,classroom_code,classroom_name,capacity,status', 'teacher:id,teacher_code,full_name,phone',
                    ]),
                ]),
            ])
            ->visibleTo($request->user())
            ->findOrFail($id);

        $payments = $request->user()->hasPermission('payments.view')
            ? Payment::query()
                ->whereIn('enrollment_id', $student->enrollments->pluck('id'))
                ->with(['invoice:id,payment_id,invoice_number,status', 'receiver:id,name', 'voider:id,name'])
                ->orderByDesc('payment_date')->orderByDesc('id')
                ->get()
            : collect();

        return response([
            'student' => new StudentResource($student),
            'payments' => PaymentResource::collection($payments),
        ], 200);
    }

    /**
     * Register a student (code generated automatically) and, optionally, enroll them in a class
     * in the same transaction — either both are saved or neither is.
     */
    public function createStudent(SaveStudentRequest $request)
    {
        $user = $request->user();
        $data = $request->studentData();
        $this->authorizeBranch($request, (int) $data['branch_id']);

        $enrollmentData = $request->validated('enrollment');
        if ($enrollmentData && !$user->hasPermission('enrollments.manage')) {
            abort(403, 'You are not allowed to enroll students.');
        }

        $student = DB::transaction(function () use ($request, $data, $user, $enrollmentData) {
            $branch = Branch::lockForUpdate()->findOrFail($data['branch_id']);
            if (!$branch->isActive()) {
                throw ValidationException::withMessages(['branch_id' => 'The selected branch is inactive and cannot register students.']);
            }
            if (!$request->boolean('confirm_duplicate')) {
                $this->assertNotDuplicate($data);
            }

            $student = Student::create([
                ...$data,
                'student_code' => $this->sequences->nextStudentCode(),
                'status' => $data['status'] ?? 'active',
                'created_by' => $user->id,
            ]);

            if ($enrollmentData) {
                try {
                    $this->enrollments->enroll([
                        ...$enrollmentData,
                        'student_id' => $student->id,
                        'enrollment_date' => $data['registration_date'],
                        // Cross-branch classes are governed by allow_cross_branch, so no branch_id here
                    ], $user);
                } catch (ValidationException $e) {
                    // Report enrollment problems under the "enrollment." prefix used by the form
                    $errors = [];
                    foreach ($e->errors() as $key => $messages) {
                        $errors["enrollment.{$key}"] = $messages;
                    }
                    throw ValidationException::withMessages($errors);
                }
            }

            return $student;
        });

        return response([
            'message' => $enrollmentData ? 'Student registered and enrolled.' : 'Student registered.',
            'student' => new StudentResource($student->load('branch:id,branch_code,branch_name,status')),
        ], 201);
    }

    public function updateStudent(SaveStudentRequest $request, int $id)
    {
        $student = Student::findOrFail($id);
        $this->authorizeBranch($request, $student->branch_id);
        $data = $request->studentData();
        $this->authorizeBranch($request, (int) $data['branch_id']);

        DB::transaction(function () use ($request, $student, $data) {
            if ((int) $data['branch_id'] !== $student->branch_id) {
                $branch = Branch::lockForUpdate()->findOrFail($data['branch_id']);
                if (!$branch->isActive()) {
                    throw ValidationException::withMessages(['branch_id' => 'The selected branch is inactive.']);
                }
            }
            if (!$request->boolean('confirm_duplicate')) {
                $this->assertNotDuplicate($data, $student->id);
            }
            $student->update($data);
        });

        return response([
            'message' => 'Student updated.',
            'student' => new StudentResource($student->load('branch:id,branch_code,branch_name,status')),
        ], 200);
    }

    public function updateStudentStatus(Request $request, int $id)
    {
        $request->validate(['status' => ['required', Rule::in(Student::STATUSES)]]);
        $student = Student::findOrFail($id);
        $this->authorizeBranch($request, $student->branch_id);
        $student->update(['status' => $request->input('status')]);

        return response(['message' => 'Student status updated.', 'student' => new StudentResource($student)], 200);
    }

    /**
     * Only a registration made by mistake (no enrollment at all) can be deleted; otherwise change the status.
     */
    public function deleteStudent(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $student = Student::lockForUpdate()->findOrFail($id);
            $this->authorizeBranch($request, $student->branch_id);
            $count = $student->enrollments()->count();
            if ($count > 0) {
                return response(['message' => "Cannot delete this student because they have {$count} enrollment(s). Change the status to Inactive or Dropped instead."], 409);
            }
            $student->delete();

            return response(['message' => 'Student deleted.'], 200);
        });
    }

    /**
     * Accidental double registration: same name (case-insensitive) AND same date of birth or same phone.
     * Returns 422 with the matching records; the client may resend with confirm_duplicate=true.
     */
    private function assertNotDuplicate(array $data, ?int $ignoreId = null): void
    {
        $name = mb_strtolower(trim($data['full_name']));
        $phones = array_filter([$data['phone'] ?? null, $data['guardian_phone'] ?? null]);
        $dob = $data['date_of_birth'] ?? null;
        if (!$dob && !$phones) {
            return;
        }

        $matches = Student::query()
            ->whereRaw('LOWER(full_name) = ?', [$name])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(function ($q) use ($dob, $phones) {
                if ($dob) {
                    $q->orWhereDate('date_of_birth', $dob);
                }
                if ($phones) {
                    $q->orWhereIn('phone', $phones)->orWhereIn('guardian_phone', $phones);
                }
            })
            ->with('branch:id,branch_name')
            ->limit(5)
            ->get();

        if ($matches->isNotEmpty()) {
            $list = $matches->map(fn ($s) => "{$s->student_code} {$s->full_name} ({$s->branch?->branch_name})")->implode(', ');
            throw ValidationException::withMessages([
                'full_name' => "A student with the same name and date of birth / phone is already registered: {$list}. Confirm to register anyway.",
                'duplicate' => 'possible_duplicate',
            ]);
        }
    }
}
