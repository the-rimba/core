<?php

namespace Rimba\Operation\Resources\WorkInstructionResource\RelationManagers;

use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Rimba\Operation\Models\ProcessSegment;

class ProcessSegmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'processSegments';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('code')
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('name')
                ->required(),
            Forms\Components\Select::make('hierarchy_scope_id')
                ->relationship('hierarchyScope', 'name')
                ->searchable()
                ->preload()
                ->nullable(),
            Forms\Components\TextInput::make('sequence')
                ->numeric()
                ->default(10)
                ->required(),
            Forms\Components\TextInput::make('standard_duration_seconds')
                ->numeric()
                ->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sequence')
                    ->sortable(),
                Tables\Columns\TextColumn::make('code')
                    ->searchable(),
                Tables\Columns\TextColumn::make('name'),
                Tables\Columns\TextColumn::make('standard_duration_seconds')
                    ->label('Std. Duration (s)'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->visible(fn (): bool => Gate::allows('create', ProcessSegment::class)),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (Model $record): bool => Gate::allows('update', $record)),
            ]);
    }
}
