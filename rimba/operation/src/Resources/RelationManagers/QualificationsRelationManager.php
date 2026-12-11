<?php

namespace Rimba\Operation\Resources\RelationManagers;

use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Rimba\Operation\Models\PersonQualification;

class QualificationsRelationManager extends RelationManager
{
    protected static string $relationship = 'qualifications';

    protected static ?string $title = 'Authorized Personnel & Qualifications';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('user_id')
                ->label('User ID')
                ->required(),
            Forms\Components\Select::make('job_role_id')
                ->relationship('jobRole', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('hierarchy_scope_id')
                ->relationship('hierarchyScope', 'name')
                ->searchable()
                ->preload()
                ->nullable(),
            Forms\Components\DateTimePicker::make('expires_at')
                ->label('Expires At')
                ->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user_id')
                    ->label('User ID')
                    ->searchable(),
                Tables\Columns\TextColumn::make('jobRole.name')
                    ->label('Job Role')
                    ->badge(),
                Tables\Columns\TextColumn::make('hierarchyScope.name')
                    ->label('Scope')
                    ->placeholder('Global'),
                Tables\Columns\TextColumn::make('expires_at')
                    ->dateTime()
                    ->placeholder('No Expiry'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->visible(fn (): bool => Gate::allows('create', PersonQualification::class)),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (Model $record): bool => Gate::allows('update', $record)),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Model $record): bool => Gate::allows('delete', $record)),
            ]);
    }
}
