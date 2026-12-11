<?php

namespace Rimba\Operation\Resources\EquipmentResource\RelationManagers;

use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Rimba\Operation\Models\Asset;

class AssetsRelationManager extends RelationManager
{
    protected static string $relationship = 'assets';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\Select::make('asset_model_id')
                ->relationship('assetModel', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\TextInput::make('serial_number')
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\DateTimePicker::make('next_calibration_at')
                ->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('serial_number')
                    ->searchable(),
                Tables\Columns\TextColumn::make('assetModel.name')
                    ->label('Asset Model'),
                Tables\Columns\TextColumn::make('next_calibration_at')
                    ->dateTime()
                    ->placeholder('N/A'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->visible(fn (): bool => Gate::allows('create', Asset::class)),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (Model $record): bool => Gate::allows('update', $record)),
            ]);
    }
}
