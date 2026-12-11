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
use Rimba\Operation\Models\AssetModel;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Models\PersonQualification;
use Rimba\Operation\Models\ProcessSegment;
use Rimba\Operation\Models\WorkInstruction;
use Rimba\Operation\Resources\PersonQualificationResource\Pages;

class PersonQualificationResource extends Resource
{
    use AuthorizesOperationsActions;

    protected static ?string $model = PersonQualification::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|\UnitEnum|null $navigationGroup = 'Governance & Quality';

    public static function form(Schema $schema): Schema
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
            Forms\Components\MorphToSelect::make('qualifiable')
                ->label('Qualified Target (Optional)')
                ->types([
                    Forms\Components\MorphToSelect\Type::make(Equipment::class)->titleAttribute('name'),
                    Forms\Components\MorphToSelect\Type::make(AssetModel::class)->titleAttribute('name'),
                    Forms\Components\MorphToSelect\Type::make(Asset::class)->titleAttribute('serial_number'),
                    Forms\Components\MorphToSelect\Type::make(WorkInstruction::class)->titleAttribute('title'),
                    Forms\Components\MorphToSelect\Type::make(ProcessSegment::class)->titleAttribute('name'),
                ])
                ->searchable()
                ->preload(),
            Forms\Components\DateTimePicker::make('expires_at')
                ->label('Expiration Date')
                ->nullable(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user_id')
                    ->label('User ID')
                    ->searchable(),
                Tables\Columns\TextColumn::make('jobRole.name')
                    ->label('Job Role')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('hierarchyScope.name')
                    ->label('Scope')
                    ->placeholder('Global'),
                Tables\Columns\TextColumn::make('qualifiable_type')
                    ->label('Target Type')
                    ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : 'All Targets'),
                Tables\Columns\TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('No Expiry')
                    ->color(fn (PersonQualification $record): string => $record->isActive() ? 'success' : 'danger'),
            ])
            ->actions([
                static::makePolicyAction('verify', 'verify', 'Verify Competency', 'heroicon-o-check-badge', 'info')
                    ->action(fn (PersonQualification $record) => Notification::make()
                        ->title("Competency verified for User {$record->user_id}")
                        ->success()
                        ->send()),
                static::makePolicyAction('approve', 'approve', 'Renew (+1 Year)', 'heroicon-o-arrow-path', 'success')
                    ->action(function (PersonQualification $record): void {
                        $record->update(['expires_at' => now()->addYear()]);
                        Notification::make()
                            ->title('Qualification renewed for 1 year')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPersonQualifications::route('/'),
            'create' => Pages\CreatePersonQualification::route('/create'),
            'edit' => Pages\EditPersonQualification::route('/{record}/edit'),
        ];
    }
}
