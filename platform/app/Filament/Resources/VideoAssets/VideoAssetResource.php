<?php

namespace App\Filament\Resources\VideoAssets;

use App\Filament\Support\AdminMenu;
use App\Models\VideoAsset;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use UnitEnum;

/** Every uploaded video, to see how much space they take and to delete the ones no lecture uses. */
class VideoAssetResource extends Resource
{
    protected static ?string $model = VideoAsset::class;

    protected static ?string $slug = 'videos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Teaching;

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('video');
    }

    public static function getPluralModelLabel(): string
    {
        return __('videos');
    }

    public static function getNavigationLabel(): string
    {
        return __('Videos and space');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->description(fn () => __('Videos use :used now. Your hosting plan has 50 GB for everything, including study files.', [
                'used' => Number::fileSize((int) VideoAsset::sum('size_bytes'), 1),
            ]))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lectures.course', 'uploader']))
            ->columns([
                TextColumn::make('title')->label(__('File'))->weight('medium')->wrap()->searchable()->extraAttributes(['dir' => 'auto']),
                TextColumn::make('used_in')->label(__('Lecture'))->wrap()->placeholder(__('Not used'))
                    ->state(fn (VideoAsset $record) => $record->lectures->map(fn ($lecture) => $lecture->course->text('title').': '.$lecture->text('title'))->all()),
                TextColumn::make('size_bytes')->label(__('Size'))->sortable()->formatStateUsing(fn (int $state) => Number::fileSize($state, 1)),
                TextColumn::make('length')->label(__('Length'))->state(fn (VideoAsset $record) => $record->length())->placeholder('-')->visibleFrom('md'),
                TextColumn::make('uploader.name')->label(__('Uploaded by'))->visibleFrom('lg'),
                TextColumn::make('status')->label(__('State'))->badge()->visibleFrom('sm'),
            ])
            ->filters([Filter::make('unused')->label(__('Not used in a lecture'))->query(fn (Builder $query) => $query->unused())])
            ->recordActions([
                DeleteAction::make()->visible(fn (VideoAsset $record) => $record->lectures->isEmpty())
                    ->modalDescription(__('The file is deleted from our server. This cannot be undone.')),
            ])
            ->emptyStateHeading(__('No videos yet'))
            ->emptyStateDescription(__('Upload a video from its lecture, under "Lectures and materials".'));
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListVideoAssets::route('/')];
    }
}
