<?php

namespace App\Http\Resources\Course;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_code' => $this->course_code,
            'course_name' => $this->course_name,
            'category' => $this->category,
            'description' => $this->description,
            'duration_months' => $this->duration_months,
            'fee' => (float) $this->fee,
            'status' => $this->status,
            'schedules_count' => $this->whenCounted('schedules'),
            'classes_count' => $this->whenCounted('classes'),
            'levels_count' => $this->whenCounted('levels'),
            'teachers_count' => $this->whenHas('teachers_count', fn () => (int) $this->teachers_count),
            'levels' => CourseLevelResource::collection($this->whenLoaded('levels')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
