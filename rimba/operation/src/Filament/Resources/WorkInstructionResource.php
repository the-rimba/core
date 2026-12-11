<?php

namespace Rimba\Operation\Filament\Resources;

use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Rimba\Operation\Enums\WorkCategory;
use Rimba\Operation\Filament\Resources\WorkInstructionResource\Pages;
use Rimba\Operation\Models\AssetModel;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Models\WorkInstruction;

class WorkInstructionResource extends Resource
{
    protected static ?string $model = WorkInstruction::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Engineering & SKMS';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Controlled Document (SKMS)')->columns(3)->schema([
                TextInput::make('doc_number')->required()->unique(ignoreRecord: true),
                TextInput::make('title')->required(),
                TextInput::make('revision')->default('1.0')->required(),
                Textarea::make('summary')->columnSpanFull(),
            ]),
            Section::make('Applicability Scope (Station vs. Asset Model)')->schema([
                Repeater::make('scopes')->relationship()->schema([
                    Select::make('role_type')->options([
                        'operator' => 'Operator',
                        'technician' => 'Technician',
                        'qa' => 'QA Inspector',
                    ])->required(),
                    Select::make('work_category')->options(WorkCategory::class)->required(),
                    MorphToSelect::make('scopable')
                        ->label('Target Station or Asset Model')
                        ->types([
                            MorphToSelect\Type::make(Equipment::class)->titleAttribute('name'),
                            MorphToSelect\Type::make(AssetModel::class)->titleAttribute('name'),
                        ])
                        ->required(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('doc_number')->searchable()->sortable()->weight('bold'),
            TextColumn::make('title')->searchable(),
            TextColumn::make('revision')->badge(),
            TextColumn::make('status')->badge(),
        ])->actions([EditAction::make()]);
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
