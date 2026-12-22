<?php

namespace App\Filament\Resources\Roles;

use App\Enums\Permission;
use App\Enums\Role;
use App\Filament\Support\AdminMenu;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role as RoleModel;
use UnitEnum;

/** What each staff role may do. The super administrator may always do everything, and students never work here. */
class RoleResource extends Resource
{
    protected static ?string $model = RoleModel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Control;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('role');
    }

    public static function getPluralModelLabel(): string
    {
        return __('roles');
    }

    public static function getNavigationLabel(): string
    {
        return __('Roles and permissions');
    }

    public static function hasRecordTitle(): bool
    {
        return true;
    }

    public static function getRecordTitle($record): ?string
    {
        return $record ? Role::from($record->name)->label() : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotIn('name', [Role::SuperAdministrator, Role::Student]);
    }

    public static function form(Schema $schema): Schema
    {
        $permissions = array_filter(Permission::cases(), fn (Permission $permission) => $permission->canBeGiven());

        return $schema->columns(1)->components([
            Section::make(__('What this role may do'))
                ->description(fn (RoleModel $record) => $record->name === Role::Instructor->value
                    ? __('Instructors may do these things only in their own courses, except managing all courses.')
                    : null)
                ->components([
                    CheckboxList::make('permissions')->label(__('Permissions'))->hiddenLabel()->columns(['default' => 1, 'lg' => 2])->bulkToggleable()
                        ->options(collect($permissions)->mapWithKeys(fn (Permission $permission) => [$permission->value => $permission->label()])->all())
                        ->descriptions(collect($permissions)->reject(fn (Permission $permission) => in_array($permission, Permission::opensAdministration(), true))
                            ->mapWithKeys(fn (Permission $permission) => [$permission->value => __('Its pages come in a later phase.')])->all()),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['permissions', 'users']))
            ->columns([
                TextColumn::make('name')->label(__('Role'))->weight('medium')->wrap()
                    ->formatStateUsing(fn (string $state) => Role::from($state)->label())
                    ->description(fn (RoleModel $record) => Role::from($record->name)->description()),
                TextColumn::make('permissions_count')->label(__('Permissions'))->numeric(),
                TextColumn::make('users_count')->label(__('People'))->numeric(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
