<?php

namespace App\Http\Resources\Schedule;

use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $days = $this->days ?? [];

        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'teacher_id' => $this->teacher_id,
            'classroom_id' => $this->classroom_id,
            'days' => $days,
            'days_label' => Schedule::daysLabel($days),
            'start_time' => Schedule::hm($this->start_time),
            'end_time' => Schedule::hm($this->end_time),
            'note' => $this->note,
            'status' => $this->status,
            'course' => $this->whenLoaded('course', fn () => $this->course ? [
                'id' => $this->course->id,
                'course_code' => $this->course->course_code,
                'course_name' => $this->course->course_name,
                'status' => $this->course->status,
            ] : null),
            'teacher' => $this->whenLoaded('teacher', fn () => $this->teacher ? [
                'id' => $this->teacher->id,
                'teacher_code' => $this->teacher->teacher_code,
                'full_name' => $this->teacher->full_name,
                'phone' => $this->teacher->phone,
                'status' => $this->teacher->status,
            ] : null),
            'classroom' => $this->whenLoaded('classroom', fn () => $this->classroom ? [
                'id' => $this->classroom->id,
                'classroom_code' => $this->classroom->classroom_code,
                'classroom_name' => $this->classroom->classroom_name,
                'status' => $this->classroom->status,
                'branch' => $this->classroom->relationLoaded('branch') && $this->classroom->branch ? [
                    'id' => $this->classroom->branch->id,
                    'branch_code' => $this->classroom->branch->branch_code,
                    'branch_name' => $this->classroom->branch->branch_name,
                ] : null,
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
