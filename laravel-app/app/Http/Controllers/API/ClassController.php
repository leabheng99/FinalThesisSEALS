<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolClass\GetClassesRequest;
use App\Http\Requests\SchoolClass\SaveClassRequest;
use App\Http\Resources\ClassResource;
use App\Http\Resources\EnrollmentResource;
use App\Models\SchoolClass;
use App\Services\ClassService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ClassController extends Controller
{
    private const RELATIONS = [
        'branch:id,branch_code,branch_name,status',
        'course:id,course_code,course_name,category,status',
        'level:id,course_id,level_name',
        'term:id,term_code,term_name,start_date,end_date,status',
        'classroom:id,branch_id,classroom_code,classroom_name,capacity,status',
        'teacher:id,teacher_code,full_name,phone',
    ];

    public function __construct(private ClassService $service)
    {
    }

    public function getClasses(GetClassesRequest $request)
    {
        $classes = SchoolClass::query()
            ->with(self::RELATIONS)
            ->withEnrolledCount()
            ->visibleTo($request->user())
            ->search($request->input('keyword'))
            ->when($this->branchFilter($request), fn ($q, $v) => $q->where('branch_id', $v))
            ->when($request->input('course_id'), fn ($q, $v) => $q->where('course_id', $v))
            ->when($request->input('course_level_id'), fn ($q, $v) => $q->where('course_level_id', $v))
            ->when($request->input('academic_term_id'), fn ($q, $v) => $q->where('academic_term_id', $v))
            ->when($request->input('classroom_id'), fn ($q, $v) => $q->where('classroom_id', $v))
            ->when($request->input('teacher_id'), fn ($q, $v) => $q->where('teacher_id', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('availability'), function ($q, $v) {
                // FULL = active enrollments >= class capacity (room capacity is applied on top by the resource)
                $count = '(SELECT COUNT(*) FROM enrollments WHERE enrollments.class_id = classes.id AND enrollments.status = \'active\')';
                $v === 'full' ? $q->whereRaw("{$count} >= classes.capacity") : $q->whereRaw("{$count} < classes.capacity");
            })
            ->orderByDesc('start_date')
            ->orderBy('class_code')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'classes' => ClassResource::collection($classes),
            'meta' => $this->paginationMeta($classes),
        ], 200);
    }

    /**
     * Classes for the enrollment form (not paginated), with live seat counts.
     */
    public function getClassOptions(Request $request)
    {
        $request->validate([
            'branch_id' => 'nullable|integer',
            'course_id' => 'nullable|integer',
            'status' => ['nullable', Rule::in(SchoolClass::STATUSES)],
        ]);

        $classes = SchoolClass::query()
            ->with(self::RELATIONS)
            ->withEnrolledCount()
            ->visibleTo($request->user())
            ->when($request->input('branch_id'), fn ($q, $v) => $q->where('branch_id', $v))
            ->when($request->input('course_id'), fn ($q, $v) => $q->where('course_id', $v))
            ->where('status', $request->input('status', 'open'))
            ->orderBy('class_name')
            ->limit(500)
            ->get();

        return response(['classes' => ClassResource::collection($classes)], 200);
    }

    /**
     * Class details with its student list (all enrollments; active ones first).
     */
    public function readClass(Request $request, int $id)
    {
        $class = SchoolClass::query()->with(self::RELATIONS)->withEnrolledCount()->visibleTo($request->user())->findOrFail($id);

        $enrollments = $class->enrollments()
            ->with('student:id,student_code,full_name,latin_name,gender,date_of_birth,phone,guardian_name,guardian_phone,branch_id,status')
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        // Teachers see the student list but not the money columns
        $showFinance = $request->user()->hasPermission('payments.view');

        return response([
            'class' => new ClassResource($class),
            'students' => $enrollments->map(function ($e) use ($showFinance) {
                $row = (new EnrollmentResource($e))->resolve();
                if (!$showFinance) {
                    $row = array_diff_key($row, array_flip(['unit_price', 'subtotal', 'discount_type', 'discount_value', 'discount_amount', 'total_fee', 'amount_paid', 'balance', 'payment_status']));
                }
                $row['student']['date_of_birth'] = $e->student?->date_of_birth?->toDateString();
                $row['student']['guardian_name'] = $e->student?->guardian_name;
                return $row;
            }),
        ], 200);
    }

    public function createClass(SaveClassRequest $request)
    {
        $class = $this->service->save($request->validated(), $request->user());

        return response([
            'message' => 'Class created.',
            'class' => new ClassResource($class->load(self::RELATIONS)->loadCount(['enrollments as enrolled_count' => fn ($q) => $q->where('status', 'active')])),
        ], 201);
    }

    public function updateClass(SaveClassRequest $request, int $id)
    {
        $class = SchoolClass::findOrFail($id);
        $this->authorizeBranch($request, $class->branch_id);
        $class = $this->service->save($request->validated(), $request->user(), $class);

        return response([
            'message' => 'Class updated.',
            'class' => new ClassResource($class->load(self::RELATIONS)->loadCount(['enrollments as enrolled_count' => fn ($q) => $q->where('status', 'active')])),
        ], 200);
    }

    /**
     * Open / close / complete / cancel. Re-opening runs the full validation again (room and teacher clashes).
     */
    public function updateClassStatus(Request $request, int $id)
    {
        $request->validate(['status' => ['required', Rule::in(SchoolClass::STATUSES)]]);
        $class = SchoolClass::findOrFail($id);
        $this->authorizeBranch($request, $class->branch_id);

        $data = $class->only((new SchoolClass())->getFillable());
        $data['start_date'] = $class->start_date->toDateString();
        $data['end_date'] = $class->end_date->toDateString();
        $data['fee'] = (string) $class->fee;
        $data['status'] = $request->input('status');
        $class = $this->service->save($data, $request->user(), $class);

        return response([
            'message' => 'Class status updated.',
            'class' => new ClassResource($class->load(self::RELATIONS)->loadCount(['enrollments as enrolled_count' => fn ($q) => $q->where('status', 'active')])),
        ], 200);
    }

    public function deleteClass(Request $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {
            $class = SchoolClass::lockForUpdate()->findOrFail($id);
            $this->authorizeBranch($request, $class->branch_id);
            $count = $class->enrollments()->count();
            if ($count > 0) {
                return response(['message' => "Cannot delete this class because it has {$count} enrollment(s). Close or cancel the class instead."], 409);
            }
            $class->delete();

            return response(['message' => 'Class deleted.'], 200);
        });
    }
}
