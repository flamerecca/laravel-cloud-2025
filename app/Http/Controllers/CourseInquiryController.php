<?php

namespace App\Http\Controllers;

use App\Enums\Course;
use App\Http\Requests\StoreCourseInquiryRequest;
use App\Mail\CourseInquiryReceived;
use App\Models\CourseInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class CourseInquiryController extends Controller
{
    public function __invoke(StoreCourseInquiryRequest $request, Course $course): RedirectResponse
    {
        // A filled honeypot gets the same answer, so bots learn nothing from it.
        if (! $request->filled('hp_field')) {
            // Stored first, so the inquiry survives a mail failure.
            $inquiry = CourseInquiry::query()->create([...$request->validated(), 'course' => $course]);

            if (filled($recipient = config('services.course_inquiry.to'))) {
                Mail::to($recipient)->queue(new CourseInquiryReceived($inquiry));
            }
        }

        return redirect()
            ->to(route($course->pageRoute()).'#contact')
            ->with('success', '已收到你的訊息，我會透過 Email 回覆。');
    }
}
