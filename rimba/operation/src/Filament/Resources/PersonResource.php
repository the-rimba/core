<?php

namespace Rimba\Operation\Filament\Resources;

use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Rimba\Operation\Filament\Resources\PersonResource\Pages;
use Rimba\Operation\Models\AssetModel;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Models\Person;

class PersonResource extends Resource
{
    protected static ?string $model = Person::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'Workforce & Dispatch';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Staff Profile')->columns(2)->schema([
                TextInput::make('employee_code')->required()->unique(ignoreRecord: true),
                TextInput::make('name')->required(),
                Select::make('user_id')
                    ->label('User account')
                    ->relationship('user', 'email')
                    ->searchable()
                    ->preload()
                    ->unique(ignoreRecord: true),
                Select::make('role_type')->options([
                    'operator' => 'Operator',
                    'technician' => 'Technician',
                    'qa' => 'QA Inspector',
                    'engineer' => 'Engineer',
                    'supervisor' => 'Supervisor',
                    'manager' => 'Manager',
                ])->required(),
                TextInput::make('shift')->default('Day')->required(),
            ]),
            Section::make('Active Qualifications & Certifications')->schema([
                Repeater::make('qualifications')->relationship()->defaultItems(0)->schema([
                    MorphToSelect::make('qualifiable')
                        ->label('Qualified Station or Asset Model')
                        ->types([
                            MorphToSelect\Type::make(Equipment::class)->titleAttribute('name'),
                            MorphToSelect\Type::make(AssetModel::class)->titleAttribute('name'),
                        ])
                        ->required(),
                    DatePicker::make('valid_until'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('employee_code')->searchable()->sortable()->weight('bold'),
            TextColumn::make('name')->searchable(),
            TextColumn::make('role_type')->badge(),
            TextColumn::make('shift'),
        ])->actions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPeople::route('/'),
            'create' => Pages\CreatePerson::route('/create'),
            'edit' => Pages\EditPerson::route('/{record}/edit'),
        ];
    }
}
