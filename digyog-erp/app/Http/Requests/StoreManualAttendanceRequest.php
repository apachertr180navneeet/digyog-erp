<?php

namespace App\Http\Requests;

use App\Services\AttendanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreManualAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('attendance.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'attendance_date' => ['required', 'date'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i', 'required_with:allow_overnight'],
            'status' => ['required', Rule::in(AttendanceService::STATUSES)],
            'break_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'source' => ['nullable', 'string', 'max:30'],
            'allow_overnight' => ['nullable', 'boolean'],
        ];
    }
}
