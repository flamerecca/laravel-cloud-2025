<?php

use App\Enums\Course;
use App\Http\Controllers\CourseInquiryController;
use Illuminate\Support\Facades\Route;

Route::view('/courses/laravel', 'courses.laravel')->name('courses.laravel');
Route::view('/courses/sdd', 'courses.sdd')->name('courses.sdd');
Route::view('/courses/rust', 'courses.rust')->name('courses.rust');
Route::view('/courses/pentest', 'courses.pentest')->name('courses.pentest');
Route::view('/courses/cloud', 'courses.cloud')->name('courses.cloud');

// The course comes from the route, never from the form, so visitors cannot forge it.
Route::post('/courses/laravel/inquiries', CourseInquiryController::class)
    ->defaults('course', Course::Laravel->value)
    ->middleware('throttle:6,1')
    ->name('courses.laravel.inquiries.store');

Route::post('/courses/sdd/inquiries', CourseInquiryController::class)
    ->defaults('course', Course::Sdd->value)
    ->middleware('throttle:6,1')
    ->name('courses.sdd.inquiries.store');

Route::post('/courses/rust/inquiries', CourseInquiryController::class)
    ->defaults('course', Course::Rust->value)
    ->middleware('throttle:6,1')
    ->name('courses.rust.inquiries.store');

Route::post('/courses/pentest/inquiries', CourseInquiryController::class)
    ->defaults('course', Course::Pentest->value)
    ->middleware('throttle:6,1')
    ->name('courses.pentest.inquiries.store');

Route::post('/courses/cloud/inquiries', CourseInquiryController::class)
    ->defaults('course', Course::Cloud->value)
    ->middleware('throttle:6,1')
    ->name('courses.cloud.inquiries.store');
