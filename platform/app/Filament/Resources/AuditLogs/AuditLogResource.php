<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Support\AdminMenu;
use App\Filament\Support\AuditText;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use UnitEnum;

/** Who did what, and when. It can be read here but never changed. */
class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $slug = 'activity';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Control;

    protected static ?int $navigationSort = 4;

    public static function getModelLabel(): string
    {
        return __('activity');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Activity record');
    }

    public static function getNavigationLabel(): string
    {
        return __('Activity record');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('user');
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextEntry::make('what')->label(__('What happened'))->state(fn (AuditLog $record) => AuditText::action($record)),
            TextEntry::make('subject')->label(__('About'))->state(fn (AuditLog $record) => AuditText::subject($record))->placeholder('-'),
            TextEntry::make('user.name')->label(__('By'))->placeholder(__('A visitor or the system')),
            TextEntry::make('created_at')->label(__('When'))->dateTime(),
            ViewEntry::make('changes')->view('admin.changes')->columnSpanFull()->visible(fn (AuditLog $record) => filled($record->changes)),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('When'))->dateTime()->sortable(),
                TextColumn::make('user.name')->label(__('By'))->placeholder(__('A visitor or the system'))->wrap()->searchable(),
                TextColumn::make('action')->label(__('What happened'))->wrap()->state(fn (AuditLog $record) => AuditText::action($record)),
                TextColumn::make('subject')->label(__('About'))->wrap()->placeholder('-')->visibleFrom('md')
                    ->state(fn (AuditLog $record) => AuditText::subject($record)),
            ])
            ->filters([
                SelectFilter::make('action')->label(__('What happened'))->options(AuditText::actions()),
                SelectFilter::make('subject_type')->label(__('About'))->options(AuditText::types()),
                Filter::make('days')->schema([
                    DatePicker::make('from')->label(__('From')),
                    DatePicker::make('until')->label(__('Until')),
                ])->query(function (Builder $query, array $data) {
                    $day = fn (string $date) => Carbon::parse($date, config('app.display_timezone'));
                    $query->when($data['from'] ?? null, fn ($query, $date) => $query->where('created_at', '>=', $day($date)->startOfDay()->utc()))
                        ->when($data['until'] ?? null, fn ($query, $date) => $query->where('created_at', '<=', $day($date)->endOfDay()->utc()));
                }),
            ])
            ->recordActions([ViewAction::make()->modalHeading(__('Activity'))]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAuditLogs::route('/')];
    }
}
