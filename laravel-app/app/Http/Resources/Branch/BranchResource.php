<?php

namespace App\Http\Resources\Branch;

use App\Http\Resources\Classroom\ClassroomResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BranchResource extends JsonResource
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
            'branch_code' => $this->branch_code,
            'branch_name' => $this->branch_name,
            'manager_name' => $this->manager_name,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->city,
            'description' => $this->description,
            'status' => $this->status,
            'classrooms_count' => $this->whenCounted('classrooms'),
            'available_classrooms_count' => $this->whenCounted('available_classrooms'),
            'students_count' => $this->whenCounted('students'),
            'open_classes_count' => $this->whenCounted('open_classes'),
            'total_capacity' => $this->whenAggregated('classrooms', 'capacity', 'sum', fn ($v) => (int) $v),
            'classrooms' => ClassroomResource::collection($this->whenLoaded('classrooms')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
