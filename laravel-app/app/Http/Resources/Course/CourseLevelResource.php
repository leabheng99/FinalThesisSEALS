<?php

namespace App\Http\Resources\Course;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseLevelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'course_id' => $this->course_id,
            'level_name' => $this->level_name,
            'sort_order' => $this->sort_order,
            'fee' => $this->fee === null ? null : (float) $this->fee,
            'duration_months' => $this->duration_months,
            'description' => $this->description,
            'status' => $this->status,
            'classes_count' => $this->whenCounted('classes'),
        ];
    }
}
