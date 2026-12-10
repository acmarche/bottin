<?php

declare(strict_types=1);

namespace App\Http\Resources\Api\V1;

use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Schedule */
final class ScheduleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'day' => $this->day,
            'is_closed' => (bool) $this->is_closed,
            'morning_start' => $this->morning_start,
            'morning_end' => $this->morning_end,
            'noon_start' => $this->noon_start,
            'noon_end' => $this->noon_end,
            'is_morning_by_appointment' => (bool) $this->is_morning_by_appointment,
            'is_noon_by_appointment' => (bool) $this->is_noon_by_appointment,
        ];
    }
}
