<?php

namespace App\Filament\Resources\CourseInquiries;

use App\Enums\Course;
use App\Filament\Resources\CourseInquiries\Pages\ListCourseInquiries;
use App\Models\CourseInquiry;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CourseInquiryResource extends Resource
{
    protected static ?string $model = CourseInquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $modelLabel = '課程詢問';

    protected static ?string $pluralModelLabel = '課程詢問';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('course')->label('課程')->formatStateUsing(fn (Course $state): string => $state->label()),
            TextEntry::make('name')->label('姓名'),
            TextEntry::make('email')->label('Email')->copyable(),
            TextEntry::make('message')->label('想學什麼、目前程度')->columnSpanFull(),
            TextEntry::make('created_at')->label('送出時間')->dateTime(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('course')->label('課程')->formatStateUsing(fn (Course $state): string => $state->label()),
                TextColumn::make('name')->label('姓名')->searchable()->copyable(),
                TextColumn::make('email')->label('Email')->searchable()->copyable(),
                TextColumn::make('message')->label('訊息')->limit(50),
                TextColumn::make('created_at')->label('送出時間')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('course')
                    ->label('課程')
                    ->options(collect(Course::cases())->mapWithKeys(fn (Course $course): array => [$course->value => $course->label()])->all()),
            ])
            ->recordActions([
                ViewAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourseInquiries::route('/'),
        ];
    }
}
