<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseInquiryRequest;
use App\Models\CourseInquiry;
use Illuminate\Http\RedirectResponse;

class CourseInquiryController extends Controller
{
    public function __invoke(StoreCourseInquiryRequest $request): RedirectResponse
    {
        // A filled honeypot gets the same answer, so bots learn nothing from it.
        if (! $request->filled('website')) {
            CourseInquiry::query()->create($request->validated());
        }

        return redirect()
            ->to(route('courses.laravel').'#contact')
            ->with('success', '已收到你的訊息，我會透過 Email 回覆。');
    }
}
