<?php

namespace App\Enums;

enum Course: string
{
    case Laravel = 'laravel';
    case Sdd = 'sdd';
    case Rust = 'rust';

    public function label(): string
    {
        return match ($this) {
            self::Laravel => 'Laravel 基礎',
            self::Sdd => 'SDD 規格驅動開發',
            self::Rust => 'Laravel Rust 基礎',
        };
    }

    public function pageRoute(): string
    {
        return match ($this) {
            self::Laravel => 'courses.laravel',
            self::Sdd => 'courses.sdd',
            self::Rust => 'courses.rust',
        };
    }
}
