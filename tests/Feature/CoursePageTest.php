<?php

use Illuminate\Support\Facades\Vite;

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

test('Laravel 基礎旁顯示 Laravel logo', function (string $route) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee('src="'.Vite::asset('resources/images/Laravel.png').'" alt="Laravel"', false);
})->with(['home', 'courses.laravel']);

test('SDD 課程頁介紹規格驅動開發', function () {
    $this->get(route('courses.sdd'))
        ->assertOk()
        ->assertSeeInOrder(['SDD 規格驅動開發', '適合對象', '課程大綱', '設計 OpenAPI 契約', 'Mocking', 'SDK 與 Stub 生成', '契約測試與 CI 驗證', '講師'])
        ->assertSee('action="'.route('courses.sdd.inquiries.store').'"', false)
        ->assertSee('name="hp_field"', false)
        ->assertSee('資料只用於回覆課程詢問');
});

test('首頁課程區塊在 Laravel 基礎之後有 SDD 入口', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('courses.sdd').'"', false)
        ->assertSeeInOrder(['Laravel 基礎', 'SDD 規格驅動開發']);
});

test('兩個課程頁的表單送往各自的路由', function (string $page, string $store) {
    $this->get(route($page))->assertSee('action="'.route($store).'"', false);
})->with([
    ['courses.laravel', 'courses.laravel.inquiries.store'],
    ['courses.sdd', 'courses.sdd.inquiries.store'],
]);

test('SDD 表單驗證失敗後頁面保留內容並顯示錯誤', function () {
    $this->from(route('courses.sdd'))
        ->followingRedirects()
        ->post(route('courses.sdd.inquiries.store'), ['name' => '王小明', 'email' => 'bad', 'message' => '想學 SDD'])
        ->assertOk()
        ->assertSee('王小明')
        ->assertSee('請輸入正確的 Email 格式。');
});

test('對 SDD 表單送陣列欄位後頁面仍可顯示', function (string $field) {
    $this->from(route('courses.sdd'))
        ->followingRedirects()
        ->post(route('courses.sdd.inquiries.store'), ['name' => '王小明', 'email' => 'ming@example.com', 'message' => '想學 SDD', $field => ['a']])
        ->assertOk();
})->with(['name', 'email', 'message']);

test('SDD 送出成功後顯示感謝訊息', function () {
    $this->followingRedirects()
        ->post(route('courses.sdd.inquiries.store'), ['name' => '王小明', 'email' => 'ming@example.com', 'message' => '想學 SDD'])
        ->assertSee('已收到你的訊息');
});

test('Laravel Rust 基礎課程頁介紹課程並送往自己的表單', function () {
    $this->get(route('courses.rust'))
        ->assertOk()
        ->assertSeeInOrder(['Laravel Rust 基礎', '適合對象', '課程大綱', 'Rust 語法與 Cargo', '所有權與借用', '用 Rust 寫 Laravel 呼叫的模組', '編成 WebAssembly 放進網頁', '講師'])
        ->assertSee('action="'.route('courses.rust.inquiries.store').'"', false);
});

test('首頁課程區塊有 Laravel Rust 基礎入口', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('courses.rust').'"', false)
        ->assertSeeInOrder(['SDD 規格驅動開發', 'Laravel Rust 基礎']);
});

test('Laravel Rust 基礎送出成功後顯示感謝訊息', function () {
    $this->followingRedirects()
        ->post(route('courses.rust.inquiries.store'), ['name' => '王小明', 'email' => 'ming@example.com', 'message' => '想學 Rust'])
        ->assertSee('已收到你的訊息');
    $this->assertDatabaseHas('course_inquiries', ['email' => 'ming@example.com', 'course' => 'rust']);
});

test('Laravel Rust 基礎旁顯示 Laravel Rust logo', function (string $route) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee('src="'.Vite::asset('resources/images/LaravelRust.png').'" alt="Laravel Rust"', false);
})->with(['home', 'courses.rust']);

test('AI 滲透測試課程頁介紹課程並送往自己的表單', function () {
    $this->get(route('courses.pentest'))
        ->assertOk()
        ->assertSeeInOrder(['AI 滲透測試', '適合對象', '課程大綱', '攻擊面盤點與威脅建模', '用 AI 輔助弱點掃描與程式碼審查', '驗證弱點與撰寫修補建議', '授權範圍與法律界線', '講師'])
        ->assertSee('action="'.route('courses.pentest.inquiries.store').'"', false);
});

test('首頁課程區塊有 AI 滲透測試入口', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('courses.pentest').'"', false)
        ->assertSeeInOrder(['Laravel Rust 基礎', 'AI 滲透測試']);
});

test('AI 滲透測試送出成功後顯示感謝訊息', function () {
    $this->followingRedirects()
        ->post(route('courses.pentest.inquiries.store'), ['name' => '王小明', 'email' => 'ming@example.com', 'message' => '想學滲透測試'])
        ->assertSee('已收到你的訊息');
    $this->assertDatabaseHas('course_inquiries', ['email' => 'ming@example.com', 'course' => 'pentest']);
});

test('Laravel Cloud 部署課程頁介紹課程並送往自己的表單', function () {
    $this->get(route('courses.cloud'))
        ->assertOk()
        ->assertSeeInOrder(['Laravel Cloud 部署', '適合對象', '課程大綱', '建立應用程式與連接 GitHub', '環境變數與資料庫設定', '佇列、排程與快取', '自訂網域與持續部署', '講師'])
        ->assertSee('action="'.route('courses.cloud.inquiries.store').'"', false);
});

test('首頁課程區塊有 Laravel Cloud 部署入口', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('href="'.route('courses.cloud').'"', false)
        ->assertSeeInOrder(['AI 滲透測試', 'Laravel Cloud 部署']);
});

test('Laravel Cloud 部署送出成功後顯示感謝訊息', function () {
    $this->followingRedirects()
        ->post(route('courses.cloud.inquiries.store'), ['name' => '王小明', 'email' => 'ming@example.com', 'message' => '想學部署'])
        ->assertSee('已收到你的訊息');
    $this->assertDatabaseHas('course_inquiries', ['email' => 'ming@example.com', 'course' => 'cloud']);
});

test('Laravel Cloud 部署旁顯示 Laravel Cloud logo', function (string $route) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee('src="'.Vite::asset('resources/images/LaravelCloud.png').'" alt="Laravel Cloud"', false);
})->with(['home', 'courses.cloud']);
