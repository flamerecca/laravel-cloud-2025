<?php

namespace Database\Factories;

use App\Enums\Course;
use App\Models\CourseInquiry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseInquiry>
 */
class CourseInquiryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'message' => fake()->sentence(),
            'course' => Course::Laravel,
        ];
    }
}
