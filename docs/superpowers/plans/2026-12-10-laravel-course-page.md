# Laravel 基礎課程介紹頁 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. 本專案固定使用 Native 執行。Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 新增 `/courses/laravel` 課程介紹頁，讀者可透過站內表單聯繫講師上課。

**Architecture:** Blade 靜態頁加傳統 POST 表單，比照電子報訂閱的 Controller 加 Form Request。詢問存進 `course_inquiries`，通知信走佇列，後台用唯讀的 Filament resource 查看。

**Tech Stack:** Laravel 13、Flux UI、Filament 5、Pest、Mailgun。實際版本是 Filament 5，`CLAUDE.md` 寫的 v4 已過時。

**Spec:** `docs/superpowers/specs/2026-12-10-laravel-course-page-design.md`

## Global Constraints

- 不新增 Composer 或 npm 套件。
- 沿用首頁終端機風格：`term-title`、`term-card`、`max-w-2xl` 以上的置中版面、`class="dark"`。
- 介面文字用台灣正體中文。頁面不寫價格、時數與開課日期。
- 按鈕文字「聯繫我上課」。
- 欄位限制：`name` 必填 100 字，`email` 必填合法格式 255 字，`message` 必填 2000 字。
- 送出限流 `throttle:6,1`。
- 收件人 `config('services.course_inquiry.to')`，環境變數 `COURSE_INQUIRY_EMAIL`，程式碼不寫死任何收件 Email。
- PHP 在 `~/.config/herd-lite/bin/php`。完成前執行 `vendor/bin/pint --dirty`。

## Review Focus

- 訊息含 HTML 或 Markdown 連結：通知信照原文顯示，不渲染。Task 3。
- 姓名含換行字元：表單拒絕，避免進到信件主旨。Task 2。
- 欄位以陣列送出：回傳確認錯誤，不是 500。Task 2。
- 送出或失敗後：畫面回到 `#contact`，保留已填內容並看得到訊息。Task 2。
- `COURSE_INQUIRY_EMAIL` 為空字串：視為未設定，只儲存。Task 3。

---

### Task 1: 課程頁與首頁入口

**Files:**
- Create: `routes/web/course.php`, `resources/views/courses/laravel.blade.php`
- Modify: `bootstrap/app.php`，在 `fallback.php` 之前加入 `course.php`
- Modify: `resources/views/welcome.blade.php`
- Test: `tests/Feature/CoursePageTest.php`

**Interfaces:**
- Produces: route `courses.laravel`，`GET /courses/laravel`。

- [ ] **Step 1: Write the failing test**

```php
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
```

- [ ] **Step 2:** Run `php artisan test tests/Feature/CoursePageTest.php`，預期 FAIL，route 未定義。
- [ ] **Step 3: Implement**
  - 路由用 `Route::view`。
  - 頁面結構比照 `newsletter/show.blade.php`：`partials.head`，含 `title`、`description`、`canonical`；`<x-home-button />`；各區塊依 spec「頁面內容」順序。
  - 適合對象：「學過基本 PHP 與 HTML，想開始用 Laravel 做網站的人。」
  - 首頁在 Hero 與電子報之間加「課程」區塊，一張 `term-card` 連到課程頁，同分頁開啟。
- [ ] **Step 4:** Run 同上指令，預期 PASS。
- [ ] **Step 5: Commit** spec、plan 與本 Task 檔案，訊息 `Add the Laravel basics course page`。

### Task 2: 聯絡表單與儲存

**Files:**
- Create: `app/Models/CourseInquiry.php`、migration、factory
- Create: `app/Http/Requests/StoreCourseInquiryRequest.php`、`app/Http/Controllers/CourseInquiryController.php`
- Modify: `routes/web/course.php`、`resources/views/courses/laravel.blade.php`
- Test: `tests/Feature/CourseInquiryTest.php`

**Interfaces:**
- Produces: `CourseInquiry`，fillable `name`、`email`、`message`；`CourseInquiry::factory()`。
- Produces: route `courses.laravel.inquiries.store`，`POST /courses/laravel/inquiries`。
- 用 `php artisan make:model CourseInquiry -mf --no-interaction` 產生檔案。

- [ ] **Step 1: Write the failing tests**

```php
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

test('honeypot 有值時顯示成功但不儲存', function () {
    $this->post(route('courses.laravel.inquiries.store'), inquiry(['website' => 'http://spam.test']))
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
        ->assertSee('name="website"', false)
        ->assertSee('資料只用於回覆課程詢問');
});
```

- [ ] **Step 2:** Run `php artisan test tests/Feature/CourseInquiryTest.php`，預期 FAIL。
- [ ] **Step 3: Implement**
  - Migration：`string name 100`、`string email`、`text message`、timestamps。
  - `StoreCourseInquiryRequest::rules()`：三欄皆 `required`、`string`；`name` 加 `max:100` 與 `not_regex:/[\r\n]/`；`email` 加 `email`、`max:255`；`message` 加 `max:2000`。`messages()` 全部中文。覆寫 `getRedirectUrl(): string` 回傳 `route('courses.laravel').'#contact'`。
  - `CourseInquiryController::__invoke(StoreCourseInquiryRequest $request): RedirectResponse`：`$request->filled('website')` 時略過儲存；兩種情況都導回 `#contact` 並帶 `success`「已收到你的訊息，我會透過 Email 回覆。」
  - 表單區塊 `id="contact"`，用 `flux:input`、`flux:textarea`，以 `old()` 保留內容。`website` 欄位移出畫面，加 `tabindex="-1"`、`autocomplete="off"`、`aria-hidden="true"`。
- [ ] **Step 4:** Run 同上指令，預期 PASS。
- [ ] **Step 5: Commit** `Add the course inquiry form`。

### Task 3: 通知信

**Files:**
- Create: `app/Mail/CourseInquiryReceived.php`、`resources/views/mail/course-inquiry.blade.php`
- Modify: `app/Http/Controllers/CourseInquiryController.php`、`config/services.php`、`.env.example`
- Test: `tests/Feature/CourseInquiryMailTest.php`

**Interfaces:**
- Consumes: `CourseInquiry`、route `courses.laravel.inquiries.store`。
- Produces: `CourseInquiryReceived implements ShouldQueue`，`__construct(public readonly CourseInquiry $inquiry)`。

- [ ] **Step 1: Write the failing tests**

```php
$payload = ['name' => '王小明', 'email' => 'ming@example.com', 'message' => '想學 Laravel'];

test('送出詢問後把通知信排入佇列', function () use ($payload) {
    Mail::fake();
    config(['services.course_inquiry.to' => 'teacher@example.com']);

    $this->post(route('courses.laravel.inquiries.store'), $payload);

    Mail::assertQueued(CourseInquiryReceived::class, fn ($mail) => $mail->hasTo('teacher@example.com')
        && $mail->hasReplyTo('ming@example.com')
        && $mail->hasSubject('課程詢問：王小明'));
});

test('收件人未設定時只儲存不寄信', function (?string $to) use ($payload) {
    Mail::fake();
    config(['services.course_inquiry.to' => $to]);

    $this->post(route('courses.laravel.inquiries.store'), $payload)->assertSessionHas('success');

    Mail::assertNothingOutgoing();
    expect(CourseInquiry::count())->toBe(1);
})->with([null, '']);

test('honeypot 有值時不寄信', function () use ($payload) {
    Mail::fake();
    config(['services.course_inquiry.to' => 'teacher@example.com']);

    $this->post(route('courses.laravel.inquiries.store'), [...$payload, 'website' => 'x']);

    Mail::assertNothingOutgoing();
});

test('訊息中的 HTML 與 Markdown 照原文顯示', function () {
    $inquiry = CourseInquiry::factory()->create(['message' => '<a href="https://spam.test">點我</a> [x](https://spam.test)']);

    $html = (new CourseInquiryReceived($inquiry))->render();

    expect($html)->toContain('&lt;a href=')
        ->toContain('[x](https://spam.test)')
        ->not->toContain('<a href="https://spam.test"');
});
```

- [ ] **Step 2:** Run `php artisan test tests/Feature/CourseInquiryMailTest.php`，預期 FAIL。
- [ ] **Step 3: Implement**
  - `config/services.php`：`'course_inquiry' => ['to' => env('COURSE_INQUIRY_EMAIL')]`；`.env.example` 加 `COURSE_INQUIRY_EMAIL=`。
  - Envelope：`from` 用 `config('mail.newsletter_from')`，`replyTo` 是詢問者，主旨 `課程詢問：{name}`。
  - Content 用 `view:` 的 HTML 模板，不用 `markdown:`；內容以 `{{ }}` 輸出，訊息加 `white-space: pre-wrap`。
  - Controller 先 `CourseInquiry::create()`，再於 `filled(config(...))` 時 `Mail::to(...)->queue(...)`。
- [ ] **Step 4:** Run 同上指令，預期 PASS。
- [ ] **Step 5: Commit** `Email the instructor about new course inquiries`。

### Task 4: 後台詢問紀錄

**Files:**
- Create: `app/Filament/Resources/CourseInquiries/CourseInquiryResource.php`、`Pages/ListCourseInquiries.php`
- Test: `tests/Feature/Filament/CourseInquiryResourceTest.php`

**Interfaces:**
- Consumes: `CourseInquiry`。
- Produces: `CourseInquiryResource`，標籤「課程詢問」，只有 `index` 頁。

- [ ] **Step 1: Write the failing tests**

```php
beforeEach(fn () => $this->actingAs(User::factory()->create(['email' => 'flamerecca711@gmail.com'])));

test('管理員可以看到詢問紀錄', function () {
    $inquiries = CourseInquiry::factory()->count(2)->create();

    $this->get(CourseInquiryResource::getUrl('index'))->assertOk();
    livewire(ListCourseInquiries::class)->assertCanSeeTableRecords($inquiries);
});

test('非管理員無法開啟詢問紀錄', function () {
    $this->actingAs(User::factory()->create());

    $this->get(CourseInquiryResource::getUrl('index'))->assertForbidden();
});

test('可以查看完整訊息與刪除，不能新增或編輯', function () {
    $inquiry = CourseInquiry::factory()->create();

    livewire(ListCourseInquiries::class)
        ->mountAction(TestAction::make('view')->table($inquiry))
        ->assertSee($inquiry->message)
        ->unmountAction()
        ->callAction(TestAction::make('delete')->table($inquiry));

    expect(CourseInquiry::count())->toBe(0)
        ->and(CourseInquiryResource::canCreate())->toBeFalse()
        ->and(CourseInquiryResource::getPages())->toHaveKeys(['index'])->toHaveCount(1);
});
```

- [ ] **Step 2:** Run `php artisan test tests/Feature/Filament/CourseInquiryResourceTest.php`，預期 FAIL。
- [ ] **Step 3: Implement** 比照 `NewsletterSubscriberResource`。欄位：`name`、`email` 可搜尋與複製，`message` 截 50 字，`created_at` 預設新到舊。`infolist(Schema $schema): Schema` 顯示完整內容，`recordActions` 放 `ViewAction`、`DeleteAction`。`canCreate()` 回傳 `false`。
- [ ] **Step 4:** Run `php artisan test`，預期全部 PASS。再執行 `vendor/bin/pint --dirty` 與 `npm run build`。
- [ ] **Step 5: Commit** `List course inquiries in the admin panel`。

---

## 上線

push 到 `main` 前要先詢問。上線後需要：在 Laravel Cloud 設定 `COURSE_INQUIRY_EMAIL`、執行遷移、確認佇列 worker 有在執行，否則通知信不會寄出。
