<?php

use App\Http\Controllers\CourseInquiryController;
use Illuminate\Support\Facades\Route;

Route::view('/courses/laravel', 'courses.laravel')->name('courses.laravel');

Route::post('/courses/laravel/inquiries', CourseInquiryController::class)
    ->middleware('throttle:6,1')
    ->name('courses.laravel.inquiries.store');
