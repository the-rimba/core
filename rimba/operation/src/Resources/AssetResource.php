<?php

namespace Rimba\Operation\Resources;

use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Rimba\Operation\Concerns\AuthorizesOperationsActions;
use Rimba\Operation\Models\Asset;
use Rimba\Operation\Resources\AssetResource\Pages;
use Rimba\Operation\Resources\RelationManagers\QualificationsRelationManager;

class AssetResource extends Resource
{
    use AuthorizesOperationsActions;

    protected static ?string $model = Asset::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static string|\UnitEnum|null $navigationGroup = 'ISA-95 Operations';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\Select::make('asset_model_id')
                ->relationship('assetModel', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('equipment_id')
                ->relationship('equipment', 'name')
                ->searchable()
                ->preload()
                ->nullable(),
            Forms\Components\TextInput::make('serial_number')
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\DateTimePicker::make('next_calibration_at')
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('serial_number')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('assetModel.name')
                    ->label('Asset Model')
                    ->searchable(),
                Tables\Columns\TextColumn::make('equipment.name')
                    ->label('Installed On')
                    ->placeholder('Unassigned'),
                Tables\Columns\TextColumn::make('next_calibration_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Not Required'),
            ])
            ->actions([
                static::makePolicyAction('service', 'execute', 'Log Service / PM', 'heroicon-o-wrench', 'warning')
                    ->action(fn (Asset $record) => Notification::make()
                        ->title("Maintenance recorded for {$record->serial_number}")
                        ->success()
                        ->send()),
                static::makePolicyAction('calibrate', 'verify', 'Verify Calibration', 'heroicon-o-check-badge', 'success')
                    ->action(function (Asset $record): void {
                        $record->update(['next_calibration_at' => now()->addMonths(6)]);
                        Notification::make()
                            ->title("Calibration verified for {$record->serial_number}")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            QualificationsRelationManager::class,
        ];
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
