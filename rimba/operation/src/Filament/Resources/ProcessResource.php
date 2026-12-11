<?php

namespace Rimba\Operation\Filament\Resources;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Rimba\Operation\Enums\WorkCategory;
use Rimba\Operation\Filament\Resources\ProcessResource\Pages;
use Rimba\Operation\Models\Process;

class ProcessResource extends Resource
{
    protected static ?string $model = Process::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static string|\UnitEnum|null $navigationGroup = 'Engineering & SKMS';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Process / Service Design Package')->columns(2)->schema([
                Select::make('product_id')->relationship('product', 'name')->searchable()->preload(),
                Select::make('work_category')->options(WorkCategory::class)->required(),
                TextInput::make('code')->required()->unique(ignoreRecord: true),
                TextInput::make('name')->required(),
                TextInput::make('version')->default('1.0')->required(),
                Toggle::make('is_active')->default(true),
            ]),
            Section::make('Routing Steps')->schema([
                Repeater::make('steps')->relationship()->columns(4)->schema([
                    TextInput::make('sequence')->numeric()->default(10)->required(),
                    Select::make('equipment_id')->label('Station')->relationship('equipment', 'name')->searchable()->preload(),
                    TextInput::make('name')->required(),
                    TextInput::make('standard_minutes')->numeric()->default(10)->required(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('code')->searchable()->sortable()->weight('bold'),
            TextColumn::make('name')->searchable(),
            TextColumn::make('work_category')->badge(),
            TextColumn::make('version'),
            IconColumn::make('is_active')->boolean(),
        ])->actions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProcesses::route('/'),
            'create' => Pages\CreateProcess::route('/create'),
            'edit' => Pages\EditProcess::route('/{record}/edit'),
        ];
    }
}
