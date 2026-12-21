<?php

use App\Models\CourseInquiry;

function inquiry(array $overrides = []): array
{
    return [...['name' => '王小明', 'email' => 'ming@example.com', 'message' => '想從零學 Laravel'], ...$overrides];
}

test('合法送出會儲存詢問並回到表單位置', function () {
    $this->post(route('courses.laravel.inquiries.store'), inquiry())
        ->assertRedirect(route('courses.laravel').'#contact')
        ->assertSessionHas('success');

    $this->assertDatabaseHas('course_inquiries', inquiry());
});

test('不合法的欄位回傳錯誤且不儲存', function (string $field, mixed $value) {
    $this->post(route('courses.laravel.inquiries.store'), inquiry([$field => $value]))
        ->assertRedirect(route('courses.laravel').'#contact')
        ->assertSessionHasErrors($field);

    expect(CourseInquiry::count())->toBe(0);
})->with([
    '缺姓名' => ['name', ''],
    '姓名過長' => ['name', str_repeat('王', 101)],
    '姓名含換行' => ['name', "王小明\r\nBcc: x@example.com"],
    '姓名是陣列' => ['name', ['a']],
    'Email 格式錯' => ['email', 'not-an-email'],
    'Email 過長' => ['email', str_repeat('a', 250).'@example.com'],
    '缺訊息' => ['message', ''],
    '訊息過長' => ['message', str_repeat('學', 2001)],
    '訊息是陣列' => ['message', ['a']],
]);

test('錯誤訊息是中文', function () {
    $this->post(route('courses.laravel.inquiries.store'), inquiry(['email' => '']))
        ->assertSessionHasErrors(['email' => '請輸入 Email。']);
});

test('驗證失敗後表單保留內容並顯示錯誤', function () {
    $this->from(route('courses.laravel'))
        ->followingRedirects()
        ->post(route('courses.laravel.inquiries.store'), inquiry(['email' => 'bad']))
        ->assertSee('王小明')
        ->assertSee('想從零學 Laravel')
        ->assertSee('請輸入正確的 Email 格式。');
});

test('honeypot 有值時顯示成功但不儲存', function () {
    $this->post(route('courses.laravel.inquiries.store'), inquiry(['hp_field' => 'http://spam.test']))
        ->assertSessionHas('success');

    expect(CourseInquiry::count())->toBe(0);
});

test('同一來源一分鐘內第 7 次送出會被限流', function () {
    foreach (range(1, 6) as $i) {
        $this->post(route('courses.laravel.inquiries.store'), inquiry());
    }

    $this->post(route('courses.laravel.inquiries.store'), inquiry())->assertTooManyRequests();
});

test('課程頁有聯絡表單', function () {
    $this->get(route('courses.laravel'))
        ->assertSee('action="'.route('courses.laravel.inquiries.store').'"', false)
        ->assertSee('聯繫我上課')
        ->assertSee('name="hp_field"', false)
        ->assertSee('資料只用於回覆課程詢問');
});

test('陣列輸入被拒絕後，課程頁仍可顯示', function (string $field) {
    $this->from(route('courses.laravel'))
        ->followingRedirects()
        ->post(route('courses.laravel.inquiries.store'), inquiry([$field => ['a']]))
        ->assertOk();
})->with(['name', 'email', 'message']);

test('自動填入常見欄位名稱不會讓詢問消失', function () {
    $this->post(route('courses.laravel.inquiries.store'), inquiry(['website' => 'https://example.com']));

    expect(CourseInquiry::count())->toBe(1);
});

test('SDD 表單送出會儲存為 sdd 並回到 SDD 頁', function () {
    $this->post(route('courses.sdd.inquiries.store'), inquiry())
        ->assertRedirect(route('courses.sdd').'#contact')
        ->assertSessionHas('success');

    $this->assertDatabaseHas('course_inquiries', [...inquiry(), 'course' => 'sdd']);
});

test('Laravel 表單送出會儲存為 laravel', function () {
    $this->post(route('courses.laravel.inquiries.store'), inquiry());

    $this->assertDatabaseHas('course_inquiries', [...inquiry(), 'course' => 'laravel']);
});

test('表單偽造 course 欄位不影響結果', function (string $route, string $forged, string $expected) {
    $this->post(route($route), inquiry(['course' => $forged]));

    expect(CourseInquiry::query()->sole()->course->value)->toBe($expected);
})->with([
    'SDD 路由偽造 laravel' => ['courses.sdd.inquiries.store', 'laravel', 'sdd'],
    'Laravel 路由偽造 sdd' => ['courses.laravel.inquiries.store', 'sdd', 'laravel'],
]);

test('SDD 表單驗證失敗回到 SDD 頁且不儲存', function (string $field, mixed $value) {
    $this->post(route('courses.sdd.inquiries.store'), inquiry([$field => $value]))
        ->assertRedirect(route('courses.sdd').'#contact')
        ->assertSessionHasErrors($field);

    expect(CourseInquiry::count())->toBe(0);
})->with([
    '缺姓名' => ['name', ''],
    '姓名含換行' => ['name', "王小明\r\nBcc: x@example.com"],
    '姓名是陣列' => ['name', ['a']],
    'Email 格式錯' => ['email', 'not-an-email'],
    '訊息是陣列' => ['message', ['a']],
]);

test('SDD 表單的 honeypot 有值時顯示成功但不儲存', function () {
    $this->post(route('courses.sdd.inquiries.store'), inquiry(['hp_field' => 'http://spam.test']))
        ->assertRedirect(route('courses.sdd').'#contact')
        ->assertSessionHas('success');

    expect(CourseInquiry::count())->toBe(0);
});
