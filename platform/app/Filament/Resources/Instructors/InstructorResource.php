<?php

namespace App\Filament\Resources\Instructors;

use App\Enums\Role;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Filament\Support\Uploads;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class InstructorResource extends Resource
{
    protected static ?string $model = Instructor::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Teaching;

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('instructor');
    }

    public static function getPluralModelLabel(): string
    {
        return __('instructors');
    }

    public static function getNavigationLabel(): string
    {
        return __('Instructors');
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
            Section::make(__('Profile on the website'))->columns(2)->components([
                ...Fields::names('name', __('English name'), __('Arabic name'), arabicRequired: false),
                ...Fields::texts('bio', __('About the instructor, in English'), __('About the instructor, in Arabic')),
                FileUpload::make('photo_path')->label(__('Photo'))->columnSpanFull()
                    ->disk('uploads')->directory('instructors')->visibility('private')
                    ->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(min(10 * 1024, Uploads::materialKilobytes()))
                    ->imageEditor()->imageEditorAspectRatioOptions(['1:1'])
                    ->automaticallyCropImagesToAspectRatio()->imageAspectRatio('1:1')
                    ->automaticallyResizeImagesMode('cover')->automaticallyResizeImagesToWidth('600')->automaticallyResizeImagesToHeight('600')
                    ->preventFilePathTampering()
                    ->getUploadedFileUsing(fn (?Instructor $record, string $file) => $record?->photo_path === $file
                        ? ['name' => basename($file), 'size' => 0, 'type' => null, 'url' => $record->photoUrl()] : null)
                    ->helperText(__('A clear picture of the face. It is cut to a square.')),
                Toggle::make('is_published')->label(__('Show on the website'))->default(false)->columnSpanFull(),
            ]),
            Section::make(__('Courses and sign-in'))->columns(2)->components([
                Select::make('courses')->label(__('Courses'))->multiple()->preload()
                    ->relationship('courses', 'title_en', fn ($query) => $query->with('academicYear')->orderBy('position'))
                    ->getOptionLabelFromRecordUsing(fn (Course $record) => $record->titleAndYear()),
                Select::make('user_id')->label(__('Sign-in account'))->placeholder(__('No sign-in yet'))->searchable()
                    ->options(fn (?Instructor $record) => User::role(Role::Instructor)
                        ->where(fn ($query) => $query->doesntHave('instructor')->orWhere('id', $record?->user_id))
                        ->orderBy('name')->get()->mapWithKeys(fn (User $user) => [$user->id => "$user->name ($user->email)"]))
                    ->helperText(__('To make one, add a person with the role Instructor under "Staff", then choose them here.')),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('position')
            ->reorderable('position')
            ->modifyQueryUsing(fn ($query) => $query->with(['courses', 'user']))
            ->columns([
                Fields::nameColumn(__('Instructor')),
                TextColumn::make('courseNames')->label(__('Courses'))->placeholder(__('No courses yet'))->wrap()
                    ->state(fn (Instructor $record) => $record->courses->map->text('title')->all()),
                TextColumn::make('user.email')->label(__('Sign-in account'))->placeholder(__('No sign-in yet'))->visibleFrom('lg'),
                IconColumn::make('is_published')->label(__('On the website'))->boolean(),
            ])
            ->filters([TernaryFilter::make('is_published')->label(__('On the website'))])
            ->recordActions([EditAction::make()])
            ->emptyStateHeading(__('No instructors yet'))
            ->emptyStateDescription(__('Add the first profile. It appears on the website when you choose to show it.'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInstructors::route('/'),
            'create' => Pages\CreateInstructor::route('/create'),
            'edit' => Pages\EditInstructor::route('/{record}/edit'),
        ];
    }
}
