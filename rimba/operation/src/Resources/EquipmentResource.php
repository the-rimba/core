<?php

namespace Rimba\Operation\Resources;

use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Rimba\Operation\Concerns\AuthorizesOperationsActions;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Resources\EquipmentResource\Pages;
use Rimba\Operation\Resources\EquipmentResource\RelationManagers\AssetsRelationManager;
use Rimba\Operation\Resources\RelationManagers\QualificationsRelationManager;

class EquipmentResource extends Resource
{
    use AuthorizesOperationsActions;

    protected static ?string $model = Equipment::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cpu-chip';

    protected static string|\UnitEnum|null $navigationGroup = 'ISA-95 Operations';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\Select::make('hierarchy_scope_id')
                ->relationship('hierarchyScope', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\TextInput::make('code')
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('name')
                ->required(),
            Forms\Components\Select::make('status')
                ->options([
                    'operational' => 'Operational',
                    'maintenance' => 'Maintenance',
                    'offline' => 'Offline',
                ])
                ->default('operational')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('hierarchyScope.name')
                    ->label('Hierarchy Scope')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'operational' => 'success',
                        'maintenance' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->actions([
                static::makePolicyAction('operate', 'operate', 'Operate Station', 'heroicon-o-play', 'success')
                    ->action(fn (Equipment $record) => Notification::make()
                        ->title("Station {$record->code} operation logged")
                        ->success()
                        ->send()),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AssetsRelationManager::class,
            QualificationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEquipment::route('/'),
            'create' => Pages\CreateEquipment::route('/create'),
            'edit' => Pages\EditEquipment::route('/{record}/edit'),
        ];
    }
}
