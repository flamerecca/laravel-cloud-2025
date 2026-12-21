<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCourseInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // No line breaks: the name ends up in the notification mail subject.
            'name' => ['required', 'string', 'max:100', 'not_regex:/[\r\n]/'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => '請輸入姓名。',
            'name.string' => '姓名格式不正確。',
            'name.max' => '姓名最多 100 字。',
            'name.not_regex' => '姓名不能換行。',
            'email.required' => '請輸入 Email。',
            'email.string' => '請輸入正確的 Email 格式。',
            'email.email' => '請輸入正確的 Email 格式。',
            'email.max' => 'Email 最多 255 字。',
            'message.required' => '請寫下想學什麼與目前程度。',
            'message.string' => '訊息格式不正確。',
            'message.max' => '訊息最多 2000 字。',
        ];
    }

    protected function getRedirectUrl(): string
    {
        $course = $this->route('course');

        return route($course->pageRoute()).'#contact';
    }
}
