<?php

namespace App\Enums;

enum Course: string
{
    case Laravel = 'laravel';
    case Sdd = 'sdd';

    public function label(): string
    {
        return match ($this) {
            self::Laravel => 'Laravel 基礎',
            self::Sdd => 'SDD 規格驅動開發',
        };
    }

    public function pageRoute(): string
    {
        return match ($this) {
            self::Laravel => 'courses.laravel',
            self::Sdd => 'courses.sdd',
        };
    }
}
