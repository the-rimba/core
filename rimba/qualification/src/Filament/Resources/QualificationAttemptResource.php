<?php

namespace Rimba\Qualification\Filament\Resources;

use Filament\Forms;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Rimba\Qualification\Filament\Resources\QualificationAttemptResource\Pages;
use Rimba\Qualification\Models\QualificationAttempt;

class QualificationAttemptResource extends Resource
{
    protected static ?string $model = QualificationAttempt::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-magnifying-glass';

    protected static string|\UnitEnum|null $navigationGroup = 'Operations Qualification';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('attempt_code')->disabled(),
            Forms\Components\Select::make('qualification_test_id')
                ->relationship('test', 'title')
                ->disabled(),
            Forms\Components\TextInput::make('status')->disabled(),
            Forms\Components\TextInput::make('score')->suffix('%')->disabled(),
            Forms\Components\Toggle::make('is_passed')->disabled(),
            Forms\Components\DateTimePicker::make('started_at')->disabled(),
            Forms\Components\DateTimePicker::make('submitted_at')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('attempt_code')
                    ->searchable()
                    ->badge(),
                Tables\Columns\TextColumn::make('test.code')
                    ->label('Test Code')
                    ->searchable(),
                Tables\Columns\TextColumn::make('person.name')
                    ->label('Operator')
                    ->searchable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'passed' => 'success',
                        'failed' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('score')
                    ->suffix('%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQualificationAttempts::route('/'),
        ];
    }
}
