# SDD 課程介紹頁 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** 首頁課程區塊新增 SDD 規格驅動開發入口，並新增 `/courses/sdd` 課程頁，與 Laravel 基礎共用可區分課程的詢問表單。

**Architecture:** 新增 `Course` 列舉決定課程代碼、名稱與頁面網址。`course_inquiries` 加 `course` 欄位，課程由路由決定，不由表單取得。詢問表單抽成 Blade 元件，兩個課程頁共用。

**Tech Stack:** Laravel 13、Blade、Flux、Filament 5、Pest。本機 PHP 是 `~/.config/herd-lite/bin/php`。

**Spec:** `docs/superpowers/specs/2026-12-22-sdd-course-page-design.md`

## Global Constraints

- 表單、錯誤訊息與頁面文字使用台灣正體中文，中英文之間加半形空格，句中不用括號補充。
- 驗證寫在 Form Request，連結一律用具名路由與 `route()`。
- 詢問表單沿用 `throttle:6,1`、honeypot 欄位 `hp_field`、姓名不可換行、`old()` 的 `is_string` 防護。
- 頁面不寫價格、時數與日期。
- 完成前執行 `vendor/bin/pint --dirty`，最後跑完整測試 `php artisan test --compact`。
- 既有路由名稱 `courses.laravel` 與 `courses.laravel.inquiries.store` 不變。

## Review Focus

- 表單偽造 `course` 欄位：SDD 路由仍存 `sdd`，Laravel 路由仍存 `laravel`。
- 既有詢問資料在 migration 後 `course` 為 `laravel`。
- 對 SDD 表單送陣列欄位後，被導回的頁面不可 500。
- SDD 表單的 honeypot 有值時不儲存也不寄信，且仍導回 `/courses/sdd#contact`。
- 通知信主旨含課程名稱，姓名含換行仍被拒絕。

---

### Task 1: Course 列舉與資料欄位

**Files:**
- Create: `app/Enums/Course.php`, `database/migrations/2026_12_22_000000_add_course_to_course_inquiries_table.php`
- Modify: `app/Models/CourseInquiry.php`, `database/factories/CourseInquiryFactory.php`
- Test: `tests/Feature/CourseInquiryModelTest.php`

**Interfaces:**
- Produces: `enum App\Enums\Course: string` 的 case `Laravel = 'laravel'` 與 `Sdd = 'sdd'`；`label(): string` 回傳 `Laravel 基礎` 與 `SDD 規格驅動開發`；`pageRoute(): string` 回傳 `courses.laravel` 與 `courses.sdd`。
- Produces: `CourseInquiry->course` 轉型為 `Course`，`course` 可批量填入，factory 預設 `Course::Laravel`。

- [ ] **Step 1: 寫失敗的測試** `CourseInquiryModelTest.php`：`course 預設為 laravel`（用 `DB::table('course_inquiries')->insert` 不給 course，再讀回 model，斷言 `Course::Laravel`）、`course 轉型為列舉`、`label 與 pageRoute 對應兩門課`。
- [ ] **Step 2: 執行確認失敗**。Run: `php artisan test --compact --filter=CourseInquiryModelTest`。Expected: FAIL，找不到 `Course` 或欄位。
- [ ] **Step 3: 實作** 列舉、migration（字串欄位 `course`，預設 `laravel`，加索引）、model 的 `$fillable` 與 `casts()`、factory 預設值。用 `php artisan make:enum`、`make:migration`。
- [ ] **Step 4: 執行確認通過**，同一指令。Expected: PASS。
- [ ] **Step 5: Commit** `git add -A && git commit -m "Add a course column to course inquiries"`

### Task 2: 依課程儲存詢問並寄信

**Files:**
- Modify: `routes/web/course.php`, `app/Http/Controllers/CourseInquiryController.php`, `app/Http/Requests/StoreCourseInquiryRequest.php`, `app/Mail/CourseInquiryReceived.php`, `resources/views/mail/course-inquiry.blade.php`
- Test: `tests/Feature/CourseInquiryTest.php`, `tests/Feature/CourseInquiryMailTest.php`

**Interfaces:**
- Consumes: Task 1 的 `Course` 與 `CourseInquiry->course`。
- Produces: 路由 `POST /courses/sdd/inquiries`，名稱 `courses.sdd.inquiries.store`，與既有 laravel 路由共用 Controller。Controller 取得 `Course $course`，成功與驗證失敗都導回 `route($course->pageRoute()).'#contact'`。
- Produces: 通知信主旨 `課程詢問：{課程名稱}，{name}`，內文新增一行 `課程：{課程名稱}`。
- Produces: 頁面路由 `courses.sdd` 在 Task 3 才建立，本 Task 先以測試用的暫時路由名稱失敗為止，見 Step 1。

- [ ] **Step 1: 寫失敗的測試**：
  - 在 `CourseInquiryTest.php` 把既有案例改成 dataset 同時跑兩門課，斷言存入的 `course` 分別是 `laravel` 與 `sdd`，導回網址分別是 `route('courses.laravel')` 與 `route('courses.sdd')` 加 `#contact`。
  - `表單偽造 course 欄位不影響結果`：對 SDD 路由送 `course => 'laravel'`，斷言存入 `sdd`。
  - `SDD 表單的 honeypot 有值時不儲存`。
  - `SDD 表單對陣列欄位回傳錯誤而非 500`。
  - 在 `CourseInquiryMailTest.php` 把既有主旨斷言改成 `課程詢問：Laravel 基礎，王小明`，並新增 SDD 主旨 `課程詢問：SDD 規格驅動開發，王小明` 與內文含課程名稱。
- [ ] **Step 2: 執行確認失敗**。Run: `php artisan test --compact --filter=CourseInquiry`。Expected: FAIL，SDD 路由與課程欄位不存在。
- [ ] **Step 3: 實作**。`routes/web/course.php` 新增 SDD 的 POST 路由與 `Route::view('/courses/sdd', 'courses.sdd')->name('courses.sdd')`，兩條 POST 路由各用 `->defaults('course', ...)` 讓 Controller 取得 `Course`，若預設值無法隱含綁定到列舉，改在 Controller 用 `Course::from($request->route()->defaults['course'])`。Controller 用 `[...$request->validated(), 'course' => $course]` 建立。Form Request 的 `getRedirectUrl()` 依路由課程決定網址。Mailable 與信件視圖依 Spec 更新。
- [ ] **Step 4: 執行確認通過**，同一指令。Expected: PASS，其中頁面導回測試不需要頁面存在，因為只斷言重新導向網址。
- [ ] **Step 5: Commit** `git commit -am "Route course inquiries by course"`

### Task 3: 共用表單元件、SDD 頁面與首頁卡片

**Files:**
- Create: `resources/views/components/course/inquiry-form.blade.php`, `resources/views/courses/sdd.blade.php`
- Modify: `resources/views/courses/laravel.blade.php`, `resources/views/welcome.blade.php`
- Test: `tests/Feature/CoursePageTest.php`, `tests/Feature/HomePageTest.php`

**Interfaces:**
- Consumes: Task 2 的路由 `courses.sdd`、`courses.sdd.inquiries.store`，Task 1 的 `Course`。
- Produces: Blade 元件 `<x-course.inquiry-form :course="Course::Sdd" />`，內含標題「聯繫我上課」、表單、honeypot、成功訊息與 `id="contact"`，表單送出網址由課程決定。

- [ ] **Step 1: 寫失敗的測試**：
  - `SDD 課程頁介紹規格驅動開發`：`assertSeeInOrder` 依序為 `SDD 規格驅動開發`、`適合對象`、`課程大綱`、`設計 OpenAPI 契約`、`Mocking`、`SDK 與 Stub 生成`、`契約測試與 CI 驗證`、`講師`，並含 `action="`加 `route('courses.sdd.inquiries.store')`。
  - `首頁課程區塊有 SDD 入口`：首頁含 `href="`加 `route('courses.sdd')`，且 `SDD 規格驅動開發` 出現在 `Laravel 基礎` 之後。
  - `兩個課程頁的表單送往各自的路由`。
  - 既有 Laravel 基礎頁測試保持不變。
- [ ] **Step 2: 執行確認失敗**。Run: `php artisan test --compact --filter="CoursePageTest|HomePageTest"`。Expected: FAIL，視圖不存在。
- [ ] **Step 3: 實作**。先把 Laravel 基礎頁的表單區塊原樣抽成元件並改用在 Laravel 頁，跑既有測試確認沒壞，再建立 `courses/sdd.blade.php`，版型、`head` 參數與 canonical 比照 Laravel 頁，內容依 Spec，講師文字與 Laravel 頁相同。首頁在 Laravel 基礎卡片後新增 SDD 卡片，沿用 `topic-card`，不放圖片，用一個文字符號，`--topic-accent` 用 `#b5e853`。
- [ ] **Step 4: 執行確認通過**，同一指令加 `--filter=CourseInquiry`。Expected: PASS。
- [ ] **Step 5: 用瀏覽器看 `/` 與 `/courses/sdd`**，確認排版。無法截圖時，明說未做視覺驗證。
- [ ] **Step 6: Commit** `git add -A && git commit -m "Add the SDD course page and home card"`

### Task 4: 後台列表顯示課程

**Files:**
- Modify: `app/Filament/Resources/CourseInquiries/CourseInquiryResource.php`
- Test: `tests/Feature/Filament/CourseInquiryResourceTest.php`

**Interfaces:**
- Consumes: Task 1 的 `Course` 與 `CourseInquiry->course`。

- [ ] **Step 1: 寫失敗的測試**：`列表顯示課程名稱`（兩筆不同課程的詢問，`assertSee` 兩個課程名稱）、`可依課程篩選`（用 `filterTable('course', 'sdd')`，斷言只剩 SDD 那筆）、`檢視視窗顯示課程`（`assertMountedActionModalSee`）。
- [ ] **Step 2: 執行確認失敗**。Run: `php artisan test --compact --filter=CourseInquiryResourceTest`。Expected: FAIL。
- [ ] **Step 3: 實作** 列表加 `course` 欄位，顯示列舉的 `label()`，加 `SelectFilter::make('course')` 選項由 `Course` 提供，infolist 加一筆課程。
- [ ] **Step 4: 執行確認通過**，同一指令。Expected: PASS。
- [ ] **Step 5: 跑 Pint 與完整測試**。Run: `vendor/bin/pint --dirty && php artisan test --compact`。Expected: 全部通過。
- [ ] **Step 6: Commit** `git commit -am "Show the course in the inquiries admin list"`

---

## Self-Review

- **Spec coverage**：首頁卡片、課程頁、`course` 欄位與預設值、路由決定課程、共用 Controller 與限流、信件主旨與內文、後台欄位與篩選，皆有對應 Task。
- **Type consistency**：`Course::label()` 與 `pageRoute()` 在 Task 1 定義，Task 2、3、4 都用同一組名稱。
- **Review Focus**：五項分別落在 Task 2 的偽造欄位、陣列、honeypot、主旨測試，與 Task 1 的預設值測試。
- **Task 2 與 Task 3 的相依**：Task 2 只斷言重新導向網址，不需要 SDD 頁面存在，但路由名稱 `courses.sdd` 在 Task 2 就先建立，Task 3 才補上視圖。
