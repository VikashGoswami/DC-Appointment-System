<?php

namespace App\Http\Requests;

use App\Enums\MeetingType;
use App\Rules\AllowedDescription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('booking.upload.max_kb', 5120);

        return [
            'meeting_type' => ['required', Rule::enum(MeetingType::class)],
            'email' => ['required', 'string', 'email:rfc', 'max:255'],
            'otp_token' => ['required', 'string'],
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'purpose_id' => ['required', 'integer', Rule::exists('purposes', 'id')->where('is_active', true)],
            'description' => ['required', 'string', 'min:10', 'max:500', new AllowedDescription(500)],
            'pref1_date' => ['required', 'date_format:Y-m-d'],
            'pref1_start' => ['required', 'string', 'max:8'],
            'pref2_date' => ['required', 'date_format:Y-m-d', 'different:pref1_date'],
            'pref2_start' => ['required', 'string', 'max:8'],
            'pref3_date' => ['nullable', 'date_format:Y-m-d', 'different:pref1_date', 'different:pref2_date', 'required_with:pref3_start'],
            'pref3_start' => ['nullable', 'string', 'max:8', 'required_with:pref3_date'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.$maxKb],
            'website_url' => ['nullable', 'max:0'], // honeypot
            'form_loaded_at' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mobile.regex' => __('booking.validation.invalid_mobile'),
            'pref2_date.different' => __('booking.validation.distinct_dates'),
            'pref3_date.different' => __('booking.validation.distinct_dates'),
        ];
    }
}
