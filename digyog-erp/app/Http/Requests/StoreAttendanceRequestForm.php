<?php

namespace App\Http\Requests;

use App\Services\AttendanceService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRequestForm extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && ($user->hasPermission('attendance.request') || $user->hasPermission('attendance.mark') || $user->hasPermission('attendance.view'));
    }

    public function rules(): array
    {
        return [
            'attendance_date' => ['required', 'date'],
            'issue_type' => ['required', 'string', 'max:60'],
            'requested_status' => ['nullable', Rule::in(AttendanceService::STATUSES)],
            'requested_check_in_time' => ['nullable', 'date_format:H:i'],
            'requested_check_out_time' => ['nullable', 'date_format:H:i'],
            'requested_break_minutes' => ['nullable', 'integer', 'min:0', 'max:720'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'allow_overnight' => ['nullable', 'boolean'],
        ];
    }
}
