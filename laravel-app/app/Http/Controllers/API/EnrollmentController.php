<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Enrollment\CreateEnrollmentRequest;
use App\Http\Requests\Enrollment\UpdateEnrollmentRequest;
use App\Http\Requests\Enrollment\UpdateEnrollmentStatusRequest;
use App\Http\Resources\EnrollmentResource;
use App\Models\Enrollment;
use App\Services\EnrollmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EnrollmentController extends Controller
{
    private const RELATIONS = [
        'student:id,student_code,full_name,latin_name,gender,phone,guardian_phone,branch_id,status',
        'schoolClass:id,branch_id,course_id,course_level_id,academic_term_id,classroom_id,teacher_id,class_code,class_name,capacity,fee,fee_unit,start_date,end_date,days,start_time,end_time,status',
        'schoolClass.branch:id,branch_code,branch_name,status',
        'schoolClass.course:id,course_code,course_name,category,status',
        'schoolClass.level:id,course_id,level_name',
        'schoolClass.term:id,term_code,term_name,start_date,end_date,status',
        'schoolClass.classroom:id,branch_id,classroom_code,classroom_name,capacity,status',
    ];

    public function __construct(private EnrollmentService $service)
    {
    }

    public function getEnrollments(Request $request)
    {
        $request->validate([
            'keyword' => 'nullable|string|max:100',
            'branch_id' => 'nullable|integer',
            'course_id' => 'nullable|integer',
            'class_id' => 'nullable|integer',
            'student_id' => 'nullable|integer',
            'status' => ['nullable', Rule::in(Enrollment::STATUSES)],
            'payment_status' => ['nullable', Rule::in(Enrollment::PAYMENT_STATUSES)],
            'per_page' => 'nullable|integer|in:10,25,50,100',
            'page' => 'nullable|integer|min:1',
        ]);
        $keyword = $request->input('keyword');
        $branch = $this->branchFilter($request);

        $enrollments = Enrollment::query()
            ->with(self::RELATIONS)
            ->visibleTo($request->user())
            ->when($branch, fn ($q) => $q->whereHas('schoolClass', fn ($c) => $c->where('branch_id', $branch)))
            ->when($request->input('course_id'), fn ($q, $v) => $q->whereHas('schoolClass', fn ($c) => $c->where('course_id', $v)))
            ->when($request->input('class_id'), fn ($q, $v) => $q->where('class_id', $v))
            ->when($request->input('student_id'), fn ($q, $v) => $q->where('student_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('payment_status'), fn ($q, $v) => $q->where('payment_status', $v))
            ->when($keyword, fn ($q) => $q->whereHas('student', fn ($s) => $s->search($keyword)))
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'enrollments' => EnrollmentResource::collection($enrollments),
            'meta' => $this->paginationMeta($enrollments),
        ], 200);
    }

    public function readEnrollment(Request $request, int $id)
    {
        $enrollment = Enrollment::with([...self::RELATIONS, 'payments.invoice:id,payment_id,invoice_number,status', 'payments.receiver:id,name', 'enrolledBy:id,name'])
            ->visibleTo($request->user())
            ->findOrFail($id);

        return response(['enrollment' => new EnrollmentResource($enrollment)], 200);
    }

    public function createEnrollment(CreateEnrollmentRequest $request)
    {
        $enrollment = $this->service->enroll($request->validated(), $request->user());

        return response([
            'message' => $enrollment->capacity_override ? 'Student enrolled (capacity override recorded).' : 'Student enrolled.',
            'enrollment' => new EnrollmentResource($enrollment->load(self::RELATIONS)),
        ], 201);
    }

    public function updateEnrollment(UpdateEnrollmentRequest $request, int $id)
    {
        $enrollment = Enrollment::with('schoolClass:id,branch_id')->findOrFail($id);
        $this->authorizeBranch($request, $enrollment->schoolClass->branch_id);
        $enrollment = $this->service->updateFees($enrollment, $request->validated());

        return response(['message' => 'Enrollment updated.', 'enrollment' => new EnrollmentResource($enrollment->load(self::RELATIONS))], 200);
    }

    public function updateEnrollmentStatus(UpdateEnrollmentStatusRequest $request, int $id)
    {
        $enrollment = Enrollment::with('schoolClass:id,branch_id')->findOrFail($id);
        $this->authorizeBranch($request, $enrollment->schoolClass->branch_id);
        $enrollment = $this->service->changeStatus($enrollment, $request->input('status'), $request->user(), $request->only(['override_capacity', 'override_reason']));

        return response(['message' => 'Enrollment status updated.', 'enrollment' => new EnrollmentResource($enrollment->load(self::RELATIONS))], 200);
    }

    /**
     * An enrollment with any payment history is kept forever (cancel it instead).
     */
    public function deleteEnrollment(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $enrollment = Enrollment::with('schoolClass:id,branch_id')->lockForUpdate()->findOrFail($id);
            $this->authorizeBranch($request, $enrollment->schoolClass->branch_id);
            if ($enrollment->payments()->exists()) {
                return response(['message' => 'Cannot delete an enrollment with payment history. Cancel or withdraw it instead.'], 409);
            }
            $enrollment->delete();

            return response(['message' => 'Enrollment deleted.'], 200);
        });
    }
}
