<?php

namespace App\Filament\Resources\Subjects;

use App\Enums\CourseLanguage;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\AcademicYear;
use App\Models\Subject;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Teaching;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('subject');
    }

    public static function getPluralModelLabel(): string
    {
        return __('subjects');
    }

    public static function getNavigationLabel(): string
    {
        return __('Subjects and chapters');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record?->text('name');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('Subject details'))->columns(2)->components([
                ...Fields::names('name', __('English name'), __('Arabic name'), fn (Get $get) => CourseLanguage::Arabic->is($get('language'))),
                CheckboxList::make('academicYears')->label(__('Academic years that study it'))->required()
                    ->relationship('academicYears', 'name_en', fn ($query) => $query->orderBy('position'))
                    ->getOptionLabelFromRecordUsing(fn (AcademicYear $record) => $record->text('name'))
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])->columnSpanFull(),
                Select::make('language')->label(__('Language'))->options(CourseLanguage::class)->default(CourseLanguage::English)->required()->selectablePlaceholder(false)->live()
                    ->helperText(__('A subject taught in Arabic shows its Arabic name on the English pages too. When you add a course, its subject follows the language of its courses.')),
                ...Fields::texts('description', __('English description'), __('Arabic description')),
                Toggle::make('is_active')->label(__('In use'))->default(true)->columnSpanFull()
                    ->helperText(__('Turn this off to archive the subject. It can no longer be chosen for a new course, and nothing is deleted.')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn ($query) => $query->byName())
            ->modifyQueryUsing(fn ($query) => $query->with('academicYears')->withCount(['chapters', 'topics', 'courses']))
            ->columns([
                Fields::nameColumn(__('Subject')),
                TextColumn::make('years')->label(__('Academic years'))->badge()->color('gray')
                    ->state(fn (Subject $record) => $record->academicYears->sortBy('position')->map->text('name')->all()),
                TextColumn::make('chapters_count')->label(__('Chapters'))->numeric()->visibleFrom('md'),
                TextColumn::make('topics_count')->label(__('Topics'))->numeric()->visibleFrom('md'),
                TextColumn::make('courses_count')->label(__('Courses'))->numeric()->visibleFrom('md'),
                IconColumn::make('is_active')->label(__('In use'))->boolean()->visibleFrom('sm'),
            ])
            ->filters([
                SelectFilter::make('academicYears')->label(__('Academic year'))
                    ->relationship('academicYears', 'name_en', fn ($query) => $query->orderBy('position'))
                    ->getOptionLabelFromRecordUsing(fn (AcademicYear $record) => $record->text('name'))->preload(),
                SelectFilter::make('language')->label(__('Language'))->options(CourseLanguage::class),
                TernaryFilter::make('is_active')->label(__('In use')),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\ChaptersRelationManager::class, RelationManagers\CoursesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSubjects::route('/'),
            'create' => Pages\CreateSubject::route('/create'),
            'edit' => Pages\EditSubject::route('/{record}/edit'),
        ];
    }
}
