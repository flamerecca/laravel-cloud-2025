<?php

use App\Enums\Course;
use App\Filament\Resources\CourseInquiries\CourseInquiryResource;
use App\Filament\Resources\CourseInquiries\Pages\ListCourseInquiries;
use App\Models\CourseInquiry;
use App\Models\User;
use Filament\Actions\Testing\TestAction;

use function Pest\Livewire\livewire;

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
    $inquiry = CourseInquiry::factory()->create(['message' => str_repeat('想學 Laravel。', 10).'結尾標記']);

    livewire(ListCourseInquiries::class)
        ->mountAction(TestAction::make('view')->table($inquiry))
        ->assertMountedActionModalSee($inquiry->message)
        ->unmountAction()
        ->callAction(TestAction::make('delete')->table($inquiry));

    expect(CourseInquiry::count())->toBe(0)
        ->and(CourseInquiryResource::canCreate())->toBeFalse()
        ->and(CourseInquiryResource::getPages())->toHaveKeys(['index'])->toHaveCount(1);
});

test('列表顯示課程名稱', function () {
    $laravel = CourseInquiry::factory()->create(['course' => Course::Laravel]);
    $sdd = CourseInquiry::factory()->create(['course' => Course::Sdd]);

    livewire(ListCourseInquiries::class)
        ->assertCanSeeTableRecords([$laravel, $sdd])
        ->assertTableColumnStateSet('course', Course::Sdd, $sdd)
        ->assertSee('SDD 規格驅動開發');
});

test('可依課程篩選', function () {
    $laravel = CourseInquiry::factory()->create(['course' => Course::Laravel]);
    $sdd = CourseInquiry::factory()->create(['course' => Course::Sdd]);

    livewire(ListCourseInquiries::class)
        ->filterTable('course', 'sdd')
        ->assertCanSeeTableRecords([$sdd])
        ->assertCanNotSeeTableRecords([$laravel]);
});

test('檢視視窗顯示課程', function () {
    $inquiry = CourseInquiry::factory()->create(['course' => Course::Sdd]);

    livewire(ListCourseInquiries::class)
        ->mountAction(TestAction::make('view')->table($inquiry))
        ->assertMountedActionModalSee('SDD 規格驅動開發');
});
