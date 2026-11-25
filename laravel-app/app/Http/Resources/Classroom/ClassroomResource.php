<?php

namespace App\Http\Resources\Classroom;

use App\Http\Resources\Schedule\ScheduleResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassroomResource extends JsonResource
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
            'branch_id' => $this->branch_id,
            'classroom_code' => $this->classroom_code,
            'classroom_name' => $this->classroom_name,
            'building' => $this->building,
            'floor' => $this->floor,
            'capacity' => $this->capacity,
            'description' => $this->description,
            'status' => $this->status,
            'is_available' => $this->is_available,
            'branch' => $this->whenLoaded('branch', fn () => $this->branch ? [
                'id' => $this->branch->id,
                'branch_code' => $this->branch->branch_code,
                'branch_name' => $this->branch->branch_name,
                'status' => $this->branch->status,
            ] : null),
            'schedules_count' => $this->whenCounted('schedules'),
            'open_classes_count' => $this->whenCounted('open_classes'),
            // Largest number of active students in any open class using this room
            'current_occupancy' => $this->whenHas('current_occupancy'),
            'classes' => \App\Http\Resources\ClassResource::collection($this->whenLoaded('classes')),
            'schedules' => ScheduleResource::collection($this->whenLoaded('schedules')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
