<?php

use App\Mail\CourseInquiryReceived;
use App\Models\CourseInquiry;
use Illuminate\Support\Facades\Mail;

dataset('payload', [fn () => ['name' => '王小明', 'email' => 'ming@example.com', 'message' => '想學 Laravel']]);

test('送出詢問後把通知信排入佇列', function (array $payload) {
    Mail::fake();
    config(['services.course_inquiry.to' => 'teacher@example.com']);

    $this->post(route('courses.laravel.inquiries.store'), $payload);

    Mail::assertQueued(CourseInquiryReceived::class, fn ($mail) => $mail->hasTo('teacher@example.com')
        && $mail->hasReplyTo('ming@example.com')
        && $mail->hasSubject('課程詢問：Laravel 基礎，王小明'));
})->with('payload');

test('收件人未設定時只儲存不寄信', function (array $payload, ?string $to) {
    Mail::fake();
    config(['services.course_inquiry.to' => $to]);

    $this->post(route('courses.laravel.inquiries.store'), $payload)->assertSessionHas('success');

    Mail::assertNothingOutgoing();
    expect(CourseInquiry::count())->toBe(1);
})->with('payload')->with([null, '']);

test('honeypot 有值時不寄信', function (array $payload) {
    Mail::fake();
    config(['services.course_inquiry.to' => 'teacher@example.com']);

    $this->post(route('courses.laravel.inquiries.store'), [...$payload, 'hp_field' => 'x']);

    Mail::assertNothingOutgoing();
})->with('payload');

test('訊息中的 HTML 與 Markdown 照原文顯示', function () {
    $inquiry = CourseInquiry::factory()->create(['message' => '<a href="https://spam.test">點我</a> [x](https://spam.test)']);

    $html = (new CourseInquiryReceived($inquiry))->render();

    expect($html)->toContain('&lt;a href=')
        ->toContain('[x](https://spam.test)')
        ->not->toContain('<a href="https://spam.test"');
});

test('SDD 詢問的通知信主旨與內文含課程名稱', function () {
    Mail::fake();
    config(['services.course_inquiry.to' => 'teacher@example.com']);

    $this->post(route('courses.sdd.inquiries.store'), ['name' => '王小明', 'email' => 'ming@example.com', 'message' => '想學 SDD']);

    Mail::assertQueued(CourseInquiryReceived::class, fn ($mail) => $mail->hasSubject('課程詢問：SDD 規格驅動開發，王小明')
        && str_contains($mail->render(), '課程：SDD 規格驅動開發'));
});
