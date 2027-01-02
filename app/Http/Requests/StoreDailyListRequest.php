<?php

namespace App\Http\Requests;

use App\Models\DailyList;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class StoreDailyListRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'date' => ['bail', 'required', 'string', 'date_format:Y-m-d', 'after_or_equal:1900-01-01'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date.required' => __('Please choose a date.'),
            'date.*' => __('Please choose a valid date.'),
        ];
    }

    /**
     * The error for a date that already has a list, with the address of that
     * list so the form can link to it.
     */
    public function dateTakenException(DailyList $existing): ValidationException
    {
        return ValidationException::withMessages([
            'date' => __('You already have a list for that date.'),
            'existing_list_url' => route('daily-lists.show', $existing, absolute: false),
        ]);
    }
}
