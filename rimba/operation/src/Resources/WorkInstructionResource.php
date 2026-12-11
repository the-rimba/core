<?php

namespace Rimba\Operation\Resources;

use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Rimba\Operation\Concerns\AuthorizesOperationsActions;
use Rimba\Operation\Models\WorkInstruction;
use Rimba\Operation\Resources\RelationManagers\QualificationsRelationManager;
use Rimba\Operation\Resources\WorkInstructionResource\Pages;
use Rimba\Operation\Resources\WorkInstructionResource\RelationManagers\ProcessSegmentsRelationManager;

class WorkInstructionResource extends Resource
{
    use AuthorizesOperationsActions;

    protected static ?string $model = WorkInstruction::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Governance & Quality';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('document_number')
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('title')
                ->required(),
            Forms\Components\TextInput::make('revision')
                ->default('1.0')
                ->required(),
            Forms\Components\Select::make('status')
                ->options([
                    'draft' => 'Draft',
                    'review' => 'In Review',
                    'approved' => 'Approved',
                    'obsolete' => 'Obsolete',
                ])
                ->default('draft')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('document_number')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->searchable(),
                Tables\Columns\TextColumn::make('revision')
                    ->badge(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'review' => 'warning',
                        'draft' => 'gray',
                        default => 'danger',
                    }),
            ])
            ->actions([
                static::makePolicyAction('verify', 'verify', 'Verify SOP', 'heroicon-o-shield-check', 'info')
                    ->visible(fn (WorkInstruction $record): bool => $record->status === 'draft' && auth()->user()?->can('verify', $record))
                    ->action(function (WorkInstruction $record): void {
                        $record->update(['status' => 'review']);
                        Notification::make()->title('Work Instruction moved to review')->success()->send();
                    }),
                static::makePolicyAction('approve', 'approve', 'Approve & Release', 'heroicon-o-check-circle', 'success')
                    ->visible(fn (WorkInstruction $record): bool => $record->status !== 'approved' && auth()->user()?->can('approve', $record))
                    ->action(function (WorkInstruction $record): void {
                        $record->update(['status' => 'approved']);
                        Notification::make()->title('Work Instruction approved & released')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ProcessSegmentsRelationManager::class,
            QualificationsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWorkInstructions::route('/'),
            'create' => Pages\CreateWorkInstruction::route('/create'),
            'edit' => Pages\EditWorkInstruction::route('/{record}/edit'),
        ];
    }
}
