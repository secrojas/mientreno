<?php

namespace App\Http\Requests;

class UpdateDoctorRequest extends StoreDoctorRequest
{
    public function authorize(): bool
    {
        return $this->route('doctor')->user_id === $this->user()->id;
    }
}
