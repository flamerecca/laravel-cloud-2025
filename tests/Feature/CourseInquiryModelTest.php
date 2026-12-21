<?php

use App\Enums\Course;
use App\Models\CourseInquiry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('course 預設為 laravel', function () {
    DB::table('course_inquiries')->insert([
        'name' => '王小明',
        'email' => 'ming@example.com',
        'message' => '想學 Laravel',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(CourseInquiry::query()->first()->course)->toBe(Course::Laravel);
});

test('course 轉型為列舉', function () {
    $inquiry = CourseInquiry::factory()->create(['course' => 'sdd']);

    expect($inquiry->fresh()->course)->toBe(Course::Sdd);
});

test('label 與 pageRoute 對應兩門課', function (Course $course, string $label, string $route) {
    expect($course->label())->toBe($label)
        ->and($course->pageRoute())->toBe($route);
})->with([
    'laravel' => [Course::Laravel, 'Laravel 基礎', 'courses.laravel'],
    'sdd' => [Course::Sdd, 'SDD 規格驅動開發', 'courses.sdd'],
]);

test('course 欄位的 migration 可以還原', function () {
    $this->artisan('migrate:rollback', ['--path' => 'database/migrations/2026_12_21_182230_add_course_to_course_inquiries_table.php'])->assertSuccessful();

    expect(Schema::hasColumn('course_inquiries', 'course'))->toBeFalse();
});
