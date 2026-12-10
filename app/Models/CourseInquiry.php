<?php

namespace App\Models;

use Database\Factories\CourseInquiryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourseInquiry extends Model
{
    /** @use HasFactory<CourseInquiryFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = ['name', 'email', 'message'];
}
