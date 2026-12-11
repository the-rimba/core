<?php

namespace Rimba\Operation\Filament\Resources;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Rimba\Operation\Enums\AssetStatus;
use Rimba\Operation\Filament\Resources\AssetResource\Pages;
use Rimba\Operation\Models\Asset;

class AssetResource extends Resource
{
    protected static ?string $model = Asset::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static string|\UnitEnum|null $navigationGroup = 'CMDB & Assets';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Serialized Asset Details')->columns(2)->schema([
                Select::make('asset_model_id')->relationship('model', 'name')->searchable()->preload()->required(),
                Select::make('equipment_id')->label('Installed At Station')->relationship('equipment', 'name')->searchable()->preload(),
                TextInput::make('asset_tag')->required()->unique(ignoreRecord: true),
                TextInput::make('serial_number')->unique(ignoreRecord: true),
                TextInput::make('name')->required(),
                Select::make('status')->options(AssetStatus::class)->default(AssetStatus::Operational)->required(),
                DatePicker::make('next_calibration_at'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('asset_tag')->searchable()->sortable()->weight('bold'),
            TextColumn::make('name')->searchable(),
            TextColumn::make('model.name')->label('Asset Model'),
            TextColumn::make('equipment.name')->label('Station')->placeholder('Unassigned'),
            TextColumn::make('status')->badge(),
            TextColumn::make('next_calibration_at')->date(),
        ])->actions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAssets::route('/'),
            'create' => Pages\CreateAsset::route('/create'),
            'edit' => Pages\EditAsset::route('/{record}/edit'),
        ];
    }
}
