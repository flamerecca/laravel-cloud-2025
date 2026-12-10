<?php

test('課程頁介紹 Laravel 基礎', function () {
    $this->get(route('courses.laravel'))
        ->assertOk()
        ->assertSee('Laravel 基礎')
        ->assertSeeInOrder(['適合對象', '課程大綱', '路由與控制器', 'Blade', '資料庫遷移與 Eloquent', '表單確認', '認證', '自動化測試', '講師']);
});

test('首頁有課程頁入口', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('courses.laravel').'"', false);
});
