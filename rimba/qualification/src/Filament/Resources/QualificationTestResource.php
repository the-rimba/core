<?php

namespace Rimba\Qualification\Filament\Resources;

use Filament\Forms;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Rimba\Qualification\Filament\Resources\QualificationTestResource\Pages;
use Rimba\Qualification\Models\QualificationTest;

class QualificationTestResource extends Resource
{
    protected static ?string $model = QualificationTest::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|\UnitEnum|null $navigationGroup = 'Operations Qualification';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Assessment Metadata')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('code')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(32)
                        ->placeholder('OQ-SOP-001'),
                    Forms\Components\TextInput::make('title')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Select::make('assessment_type')
                        ->options([
                            'multiple_choice' => 'Multiple Choice',
                            'multi_select' => 'Multi-Select',
                            'practical_check' => 'Practical Verification',
                        ])
                        ->default('multiple_choice')
                        ->required(),
                    Forms\Components\TextInput::make('passing_score')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->default(80)
                        ->required(),
                    Forms\Components\TextInput::make('time_limit_minutes')
                        ->numeric()
                        ->minValue(1)
                        ->suffix('mins')
                        ->nullable(),
                    Forms\Components\TextInput::make('validity_days')
                        ->numeric()
                        ->minValue(1)
                        ->suffix('days')
                        ->helperText('Leave blank for permanent qualification.')
                        ->nullable(),
                    Forms\Components\Toggle::make('is_questions_shuffleable')
                        ->label('Shuffle Questions')
                        ->default(true),
                    Forms\Components\Toggle::make('is_answers_shuffleable')
                        ->label('Shuffle Answer Options')
                        ->default(true),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                    Forms\Components\Textarea::make('description')
                        ->columnSpanFull()
                        ->rows(2),
                ]),

            Section::make('Question Bank')
                ->schema([
                    Forms\Components\Repeater::make('questions')
                        ->label('Questions')
                        ->itemLabel(fn (array $state): ?string => $state['prompt'] ?? 'New Question')
                        ->collapsible()
                        ->schema([
                            Forms\Components\Textarea::make('prompt')
                                ->label('Question Prompt')
                                ->required()
                                ->rows(2),
                            Forms\Components\TextInput::make('media_entry')
                                ->label('Media Entry / Reference URL')
                                ->placeholder('media://diagram-01 or https://...')
                                ->nullable(),
                            Forms\Components\TextInput::make('points')
                                ->numeric()
                                ->default(1)
                                ->minValue(1)
                                ->required(),
                            Forms\Components\Repeater::make('options')
                                ->label('Answer Choices')
                                ->minItems(2)
                                ->columns(4)
                                ->schema([
                                    Forms\Components\TextInput::make('label')
                                        ->label('Choice Text')
                                        ->required()
                                        ->columnSpan(3),
                                    Forms\Components\Toggle::make('is_correct')
                                        ->label('Correct')
                                        ->inline(false)
                                        ->default(false)
                                        ->columnSpan(1),
                                ]),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->badge(),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('passing_score')
                    ->suffix('%')
                    ->sortable(),
                Tables\Columns\TextColumn::make('validity_days')
                    ->formatStateUsing(fn ($state) => $state ? "{$state} days" : 'Permanent')
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQualificationTests::route('/'),
            'create' => Pages\CreateQualificationTest::route('/create'),
            'edit' => Pages\EditQualificationTest::route('/{record}/edit'),
        ];
    }
}
