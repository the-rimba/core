<?php

namespace Rimba\Operation\Filament\Resources;

use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Rimba\Operation\Filament\Resources\TaskAssignmentResource\Pages;
use Rimba\Operation\Models\TaskAssignment;

class TaskAssignmentResource extends Resource
{
    protected static ?string $model = TaskAssignment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected static string|\UnitEnum|null $navigationGroup = 'Workforce & Dispatch';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Dispatched Task Summary')->columns(2)->schema([
                TextInput::make('task_number')->disabled(),
                TextInput::make('status')->disabled(),
                Select::make('person_id')->relationship('person', 'name')->disabled(),
                Select::make('equipment_id')->relationship('equipment', 'name')->disabled(),
                Select::make('asset_id')->relationship('asset', 'name')->disabled(),
                KeyValue::make('dispatch_payload')->columnSpanFull()->disabled(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('task_number')->searchable()->sortable()->weight('bold'),
            TextColumn::make('person.name')->label('Assigned To')->searchable(),
            TextColumn::make('equipment.name')->label('Station')->placeholder('—'),
            TextColumn::make('asset.asset_tag')->label('Asset')->placeholder('—'),
            TextColumn::make('status')->badge(),
            TextColumn::make('dispatched_at')->dateTime()->sortable(),
        ])->actions([ViewAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTaskAssignments::route('/'),
        ];
    }
}
