<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $enrolled = $this->enrolled_count;
        $capacity = $this->relationLoaded('classroom') || !$this->classroom_id ? $this->resource->effectiveCapacity() : $this->capacity;

        return [
            'id' => $this->id,
            'branch_id' => $this->branch_id,
            'course_id' => $this->course_id,
            'course_level_id' => $this->course_level_id,
            'academic_term_id' => $this->academic_term_id,
            'classroom_id' => $this->classroom_id,
            'teacher_id' => $this->teacher_id,
            'class_code' => $this->class_code,
            'class_name' => $this->class_name,
            'capacity' => $this->capacity,
            // Seats really available (never more than the classroom holds)
            'effective_capacity' => $capacity,
            'enrolled_count' => $enrolled === null ? null : (int) $enrolled,
            'available_seats' => $enrolled === null ? null : max(0, $capacity - (int) $enrolled),
            'is_full' => $enrolled === null ? null : (int) $enrolled >= $capacity,
            'fee' => (float) $this->fee,
            'fee_unit' => $this->fee_unit,
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'days' => $this->days ?? [],
            'start_time' => $this->start_time ? substr($this->start_time, 0, 5) : null,
            'end_time' => $this->end_time ? substr($this->end_time, 0, 5) : null,
            'study_time' => $this->study_time,
            'note' => $this->note,
            'status' => $this->status,
            'branch' => $this->whenLoaded('branch', fn () => $this->branch?->only(['id', 'branch_code', 'branch_name', 'status'])),
            'course' => $this->whenLoaded('course', fn () => $this->course?->only(['id', 'course_code', 'course_name', 'category', 'status'])),
            'level' => $this->whenLoaded('level', fn () => $this->level?->only(['id', 'level_name'])),
            'term' => $this->whenLoaded('term', fn () => $this->term ? [
                'id' => $this->term->id, 'term_code' => $this->term->term_code, 'term_name' => $this->term->term_name,
                'start_date' => $this->term->start_date?->toDateString(), 'end_date' => $this->term->end_date?->toDateString(),
                'status' => $this->term->status,
            ] : null),
            'classroom' => $this->whenLoaded('classroom', fn () => $this->classroom?->only(['id', 'classroom_code', 'classroom_name', 'capacity', 'status'])),
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher?->only(['id', 'teacher_code', 'full_name', 'phone'])),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
