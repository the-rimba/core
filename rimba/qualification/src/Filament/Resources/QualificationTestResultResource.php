<?php

namespace Rimba\Qualification\Filament\Resources;

use Filament\Forms;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Rimba\Qualification\Filament\Resources\QualificationTestResultResource\Pages;
use Rimba\Qualification\Models\QualificationTestResult;

class QualificationTestResultResource extends Resource
{
    protected static ?string $model = QualificationTestResult::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Operations Qualification';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('certificate_code')->disabled(),
            Forms\Components\Select::make('qualification_test_id')
                ->relationship('test', 'title')
                ->required(),
            Forms\Components\Select::make('person_id')
                ->relationship('person', 'name')
                ->required(),
            Forms\Components\Select::make('status')
                ->options([
                    'qualified' => 'Qualified',
                    'revoked' => 'Revoked',
                ])
                ->required(),
            Forms\Components\TextInput::make('score')
                ->numeric()
                ->suffix('%')
                ->required(),
            Forms\Components\DateTimePicker::make('qualified_at')->required(),
            Forms\Components\DateTimePicker::make('expires_at')->nullable(),
            Forms\Components\Textarea::make('remarks')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('certificate_code')
                    ->searchable()
                    ->badge(),
                Tables\Columns\TextColumn::make('person.name')
                    ->label('Personnel')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('test.code')
                    ->label('Qualification')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('score')
                    ->suffix('%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('computed_status')
                    ->label('Status')
                    ->getStateUsing(fn (QualificationTestResult $record) => $record->computedStatus())
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'valid' => 'success',
                        'expiring_soon' => 'warning',
                        'expired', 'revoked' => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('expires_at')
                    ->date()
                    ->placeholder('Never')
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQualificationTestResults::route('/'),
        ];
    }
}
