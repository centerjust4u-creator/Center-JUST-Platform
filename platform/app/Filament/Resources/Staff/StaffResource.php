<?php

namespace App\Filament\Resources\Staff;

use App\Enums\Role;
use App\Filament\Support\AccountActions;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\User;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Everyone who works for the center. Students have their own page. */
class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Control;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('staff member');
    }

    public static function getPluralModelLabel(): string
    {
        return __('staff members');
    }

    public static function getNavigationLabel(): string
    {
        return __('Staff');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('roles')->whereHas('roles', fn (Builder $query) => $query->where('name', '!=', Role::Student));
    }

    /** @return array<string, string> */
    public static function roles(): array
    {
        return collect(Role::staff())->mapWithKeys(fn (Role $role) => [$role->value => $role->label()])->all();
    }

    public static function form(Schema $schema): Schema
    {
        $isSelf = fn (?User $record) => $record !== null && $record->is(auth()->user());

        return $schema->columns(1)->components([
            Section::make(__('Staff member'))->columns(2)
                ->description(fn (string $operation) => $operation === 'create' ? __('This person receives an email with a link to choose a password.') : null)
                ->components([
                    ...Fields::person(),
                    Select::make('locale')->label(__('Language'))->options(['en' => 'English', 'ar' => 'العربية'])->default('en')->required()->visibleOn('create'),
                    CheckboxList::make('roles')->label(__('Roles'))->options(self::roles())->required()->columnSpanFull()
                        ->descriptions(collect(Role::staff())->mapWithKeys(fn (Role $role) => [$role->value => $role->description()])->all())
                        ->disabled($isSelf)
                        ->helperText(fn (?User $record) => $isSelf($record) ? __('You cannot change your own roles, so you never lock yourself out.') : null),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label(__('Full name'))->weight('medium')->wrap()->sortable()->searchable(['name', 'email', 'phone']),
                TextColumn::make('roleNames')->label(__('Roles'))->badge()->color('gray')
                    ->state(fn (User $record) => $record->roles->map(fn ($role) => Role::from($role->name)->label())->all()),
                TextColumn::make('email')->label(__('Email address'))->visibleFrom('lg'),
                TextColumn::make('phone')->label(__('Phone number'))->placeholder('-')->extraAttributes(['dir' => 'ltr', 'class' => 'cj-ltr'])->visibleFrom('lg'),
                IconColumn::make('two_factor_confirmed_at')->label(__('Two-step sign-in'))->boolean()->state(fn (User $record) => $record->hasEnabledTwoFactorAuthentication())->visibleFrom('lg'),
                TextColumn::make('state')->label(__('State'))->badge()->visibleFrom('sm')
                    ->state(fn (User $record) => AccountActions::state($record))->color(fn (User $record) => AccountActions::color($record)),
            ])
            ->filters([
                SelectFilter::make('role')->label(__('Role'))->options(self::roles())
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null,
                        fn (Builder $query, string $role) => $query->whereHas('roles', fn ($query) => $query->where('name', $role)))),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([AccountActions::invitation(), AccountActions::resetTwoStep(), AccountActions::activation()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStaff::route('/'),
            'create' => Pages\CreateStaff::route('/create'),
            'edit' => Pages\EditStaff::route('/{record}/edit'),
        ];
    }
}
