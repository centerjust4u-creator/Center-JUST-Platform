<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Filament\Support\AdminMenu;
use App\Models\BackupLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Number;
use UnitEnum;

/** The copies of the database. Putting one back is the command backup:restore, because it replaces everything. */
class Backups extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Control;

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        return auth()->user()->hasRole(Role::SuperAdministrator);
    }

    public static function getNavigationLabel(): string
    {
        return __('Backups');
    }

    public function getTitle(): string
    {
        return __('Backups');
    }

    public function getSubheading(): string
    {
        return __('Every night the platform makes a copy of its database: students, courses, questions, exams, results and payments.');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(BackupLog::query())->defaultSort('created_at', 'desc')
            ->modelLabel(__('copy'))->pluralModelLabel(__('copies'))
            ->description(__('Copies are kept for two weeks, and one of each month for half a year. Once a month, download one to your own computer too. It holds personal details, so keep it private. Videos, study files and receipts are not in it; your hosting plan copies those.'))
            ->columns([
                TextColumn::make('created_at')->label(__('Made on'))->dateTime()->sortable(),
                TextColumn::make('state')->label(__('State'))->badge()
                    ->state(fn (BackupLog $record) => $record->error === null ? __('Complete') : __('Failed'))
                    ->color(fn (BackupLog $record) => $record->error === null ? 'success' : 'danger')
                    ->description(fn (BackupLog $record) => $record->error),
                TextColumn::make('size_bytes')->label(__('Size'))->formatStateUsing(fn (int $state) => Number::fileSize($state, 1))->placeholder('-')->visibleFrom('sm'),
                TextColumn::make('rows')->label(__('Entries'))->numeric()->placeholder('-')->visibleFrom('md'),
            ])
            ->recordActions([
                Action::make('download')->label(__('Download'))->icon(Heroicon::OutlinedArrowDownTray)
                    ->visible(fn (BackupLog $record) => $record->exists())->url(fn (BackupLog $record) => route('backup.download', $record)),
            ])
            ->emptyStateHeading(__('No copies yet'))
            ->emptyStateDescription(__('The first one is made tonight. You can also press "Make a copy now".'));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('make')->label(__('Make a copy now'))->icon(Heroicon::OutlinedPlus)
                ->authorize(fn () => static::canAccess())
                ->action(function () {
                    BackupLog::make()->error === null
                        ? Notification::make()->success()->title(__('The copy is ready'))->send()
                        : Notification::make()->danger()->persistent()->title(__('The copy was not made'))->body(__('The reason is in the list below. Please ask for technical help if it happens again.'))->send();
                }),
        ];
    }
}
