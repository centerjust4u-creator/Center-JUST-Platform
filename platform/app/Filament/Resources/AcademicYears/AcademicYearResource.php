<?php

namespace App\Filament\Resources\AcademicYears;

use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\AcademicYear;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class AcademicYearResource extends Resource
{
    protected static ?string $model = AcademicYear::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Teaching;

    protected static ?int $navigationSort = 1;

    public static function getModelLabel(): string
    {
        return __('academic year');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic years');
    }

    public static function getNavigationLabel(): string
    {
        return __('Academic years');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            ...Fields::names('name', __('English name'), __('Arabic name')),
            TextInput::make('summary_en')->label(__('Short English description'))->maxLength(255)->extraInputAttributes(['dir' => 'ltr']),
            TextInput::make('summary_ar')->label(__('Short Arabic description'))->maxLength(255)->extraInputAttributes(['dir' => 'rtl']),
            Toggle::make('is_active')->label(__('Show on the website'))->default(true)->columnSpanFull()
                ->helperText(__('Turn this off to archive the year. Its courses leave the website too, and nothing is deleted.')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->paginated(false)
            ->modifyQueryUsing(fn ($query) => $query->withCount(['courses', 'students']))
            ->columns([
                Fields::nameColumn(__('Academic year'))->sortable(false),
                TextColumn::make('courses_count')->label(__('Courses'))->numeric(),
                TextColumn::make('students_count')->label(__('Students'))->numeric()->visibleFrom('sm'),
                IconColumn::make('is_active')->label(__('On the website'))->boolean(),
            ])
            ->filters([TernaryFilter::make('is_active')->label(__('On the website'))])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageAcademicYears::route('/')];
    }
}
