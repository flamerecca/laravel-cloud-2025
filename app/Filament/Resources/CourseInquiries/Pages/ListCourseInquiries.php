<?php

namespace App\Filament\Resources\CourseInquiries\Pages;

use App\Filament\Resources\CourseInquiries\CourseInquiryResource;
use Filament\Resources\Pages\ListRecords;

class ListCourseInquiries extends ListRecords
{
    protected static string $resource = CourseInquiryResource::class;
}
