<?php

use App\Enums\NewsletterTopic;
use App\Models\User;
use Illuminate\Support\Facades\Vite;

test('首頁顯示 Recca Chao 的簡介', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Recca Chao')
        ->assertSee('後端開發者、講師與社群推廣者');
});

test('首頁列出所有電子報並連到各自的訂閱頁面', function () {
    $response = $this->get(route('home'))->assertOk();

    foreach (NewsletterTopic::cases() as $topic) {
        $response->assertSee($topic->title())
            ->assertSee('href="'.route('newsletter.show', $topic->slug()).'"', false);
    }
});

test('首頁不再有電子報訂閱表單', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('action="'.route('newsletter.subscribe').'"', false)
        ->assertDontSee('name="email"', false);
});

test('首頁使用 reccaChao.png 作為 favicon', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<link rel="icon" type="image/png" href="'.Vite::asset('resources/images/reccaChao.png').'">', false);
});

test('電子報頁面使用 reccaChao.png 作為 favicon', function () {
    $this->get(route('newsletter.index'))
        ->assertOk()
        ->assertSee('rel="icon"', false)
        ->assertSee(Vite::asset('resources/images/reccaChao.png'), false);
});

test('Filament 後台使用 reccaChao.png 作為 favicon', function () {
    $this->get('/admin/login')
        ->assertOk()
        ->assertSee(Vite::asset('resources/images/reccaChao.png'), false);
});

test('登入後的首頁不顯示 Dashboard 按鈕', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('Dashboard')
        ->assertDontSee('href="'.url('/dashboard').'"', false);
});

test('未登入的首頁仍顯示登入與註冊', function () {
    $this->get(route('home'))->assertSee('Log in')->assertSee('Register');
});

test('首頁連到 Laravel Rust Demo 網站', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Laravel Rust Demo')
        ->assertSee('href="https://laravel-rust-demo-production-9kep7f.laravel.cloud/"', false);
});

test('首頁使用大標題 Hero，電子報卡片帶有主題品牌色', function () {
    $response = $this->get(route('home'))
        ->assertOk()
        ->assertSee('hero-title', false);

    foreach (NewsletterTopic::cases() as $topic) {
        $response->assertSee('--topic-accent: '.$topic->accent(), false);
    }
});

test('首頁背景有 lidar 點雲畫布', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<canvas data-lidar', false);
});

test('首頁連結列有 Simon Says 站內入口', function () {
    $html = $this->get(route('home'))->assertOk()->getContent();

    preg_match('/<a [^>]*href="'.preg_quote(route('simon'), '/').'"[^>]*>/', $html, $simon);

    expect($simon)->not->toBeEmpty()
        ->and($simon[0])->not->toContain('target="_blank"');

    foreach (['https://gravatar.com/flamerecca', 'https://github.com/flamerecca', 'https://laravel-rust-demo-production-9kep7f.laravel.cloud/'] as $external) {
        preg_match('/<a [^>]*href="'.preg_quote($external, '/').'"[^>]*>/', $html, $link);
        expect($link[0] ?? '')->toContain('target="_blank"');
    }
});

test('首頁簡介區有「查看課程」按鈕，指向課程區塊', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="#courses"', false)
        ->assertSee('id="courses"', false)
        ->assertSeeInOrder(['查看課程', 'id="courses"', '想跟我學，可以從這裡開始'], false);
});

test('首頁課程卡片以兩欄並排呈現', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-courses', false)
        ->assertSee('lg:grid-cols-2', false);
});
