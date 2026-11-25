<?php

namespace App\Http\Requests\Schedule;

/**
 * Same rules as creating a session; conflict checks exclude the session being edited (ScheduleService).
 */
class UpdateScheduleRequest extends CreateScheduleRequest
{
}
