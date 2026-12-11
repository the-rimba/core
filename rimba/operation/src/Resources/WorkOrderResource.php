<?php

namespace Rimba\Operation\Resources;

use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Rimba\Operation\Concerns\AuthorizesOperationsActions;
use Rimba\Operation\Models\WorkOrder;
use Rimba\Operation\Resources\WorkOrderResource\Pages;

class WorkOrderResource extends Resource
{
    use AuthorizesOperationsActions;

    protected static ?string $model = WorkOrder::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|\UnitEnum|null $navigationGroup = 'ISA-95 Operations';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Forms\Components\TextInput::make('order_number')
                ->required()
                ->unique(ignoreRecord: true),
            Forms\Components\Select::make('hierarchy_scope_id')
                ->relationship('hierarchyScope', 'name')
                ->searchable()
                ->preload()
                ->required(),
            Forms\Components\Select::make('equipment_id')
                ->relationship('equipment', 'name')
                ->searchable()
                ->preload()
                ->nullable(),
            Forms\Components\Select::make('process_segment_id')
                ->relationship('processSegment', 'name')
                ->searchable()
                ->preload()
                ->nullable(),
            Forms\Components\Select::make('status')
                ->options([
                    'planned' => 'Planned',
                    'released' => 'Released',
                    'in_progress' => 'In Progress',
                    'verified' => 'Verified',
                    'completed' => 'Completed',
                ])
                ->default('planned')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('hierarchyScope.name')
                    ->label('Scope'),
                Tables\Columns\TextColumn::make('equipment.code')
                    ->label('Station')
                    ->placeholder('Unassigned'),
                Tables\Columns\TextColumn::make('processSegment.name')
                    ->label('Process Step')
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'verified' => 'info',
                        'in_progress' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->actions([
                static::makePolicyAction('execute', 'execute', 'Execute Step', 'heroicon-o-play', 'warning')
                    ->action(function (WorkOrder $record): void {
                        $record->update(['status' => 'in_progress']);
                        Notification::make()->title("Work Order {$record->order_number} started")->success()->send();
                    }),
                static::makePolicyAction('verify', 'verify', 'Line Clearance / Verify', 'heroicon-o-check-badge', 'info')
                    ->action(function (WorkOrder $record): void {
                        $record->update(['status' => 'verified']);
                        Notification::make()->title("Work Order {$record->order_number} verified")->success()->send();
                    }),
                static::makePolicyAction('approve', 'approve', 'Close & Approve', 'heroicon-o-lock-closed', 'success')
                    ->action(function (WorkOrder $record): void {
                        $record->update(['status' => 'completed']);
                        Notification::make()->title("Work Order {$record->order_number} completed")->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWorkOrders::route('/'),
            'create' => Pages\CreateWorkOrder::route('/create'),
            'edit' => Pages\EditWorkOrder::route('/{record}/edit'),
        ];
    }
}
