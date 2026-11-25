<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_code' => $this->student_code,
            'branch_id' => $this->branch_id,
            'full_name' => $this->full_name,
            'latin_name' => $this->latin_name,
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth?->toDateString(),
            'phone' => $this->phone,
            'address' => $this->address,
            'guardian_name' => $this->guardian_name,
            'guardian_relationship' => $this->guardian_relationship,
            'guardian_phone' => $this->guardian_phone,
            'registration_date' => $this->registration_date?->toDateString(),
            'status' => $this->status,
            'note' => $this->note,
            'branch' => $this->whenLoaded('branch', fn () => $this->branch?->only(['id', 'branch_code', 'branch_name', 'status'])),
            'active_enrollments_count' => $this->whenCounted('active_enrollments'),
            'balance_total' => $this->whenHas('balance_total', fn () => round((float) $this->balance_total, 2)),
            'enrollments' => EnrollmentResource::collection($this->whenLoaded('enrollments')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
