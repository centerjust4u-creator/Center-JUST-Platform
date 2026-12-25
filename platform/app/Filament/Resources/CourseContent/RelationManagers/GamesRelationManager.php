<?php

namespace App\Filament\Resources\CourseContent\RelationManagers;

use App\Filament\Support\Fields;
use App\Filament\Support\Uploads;
use App\Models\Game;
use App\Rules\GameFile;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

class GamesRelationManager extends ContentRelationManager
{
    protected static string $relationship = 'games';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Games and activities');
    }

    public function form(Schema $schema): Schema
    {
        $limit = min(Game::MAX_KILOBYTES, Uploads::materialKilobytes());

        return $schema->columns(2)->components([
            FileUpload::make('path')->label(__('HTML file'))->required()->columnSpanFull()
                ->disk('uploads')->directory('games')->visibility('private')
                ->rules([new GameFile])->maxSize($limit)
                ->getUploadedFileNameForStorageUsing(fn () => Str::ulid().'.html')
                ->storeFileNamesIn('file_name')->preventFilePathTampering()->previewable(false)
                ->helperText(__('One HTML file with its pictures and sounds inside it, up to :size. Use only games you made or have permission to use.', ['size' => Number::fileSize($limit * 1024)])),
            ...$this->titles(),
            Toggle::make('is_published')->label(__('Show to students'))->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('game'))->pluralModelLabel(__('games'))->heading(__('Games and activities'))
            ->description(__('Students play on the page of the course. Scores are not saved in the reports; for marks, use a quiz.'))
            ->defaultSort('position')->reorderable('position')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('course'))
            ->columns([
                Fields::nameColumn(__('Game'), 'title')->sortable(false),
                TextColumn::make('size_bytes')->label(__('Size'))->formatStateUsing(fn (int $state) => Number::fileSize($state))->visibleFrom('sm'),
                IconColumn::make('is_published')->label(__('Shown to students'))->boolean()->visibleFrom('sm'),
            ])
            ->headerActions([$this->createAction()])
            ->recordActions([
                Action::make('play')->label(__('Play'))->icon(Heroicon::OutlinedPlay)->url(fn (Game $record) => route('learn.game', $record), shouldOpenInNewTab: true),
                EditAction::make()->modalWidth('4xl'),
                DeleteAction::make()->iconButton()->tooltip(__('Delete'))->modalDescription(__('The file is deleted from our server. This cannot be undone.')),
            ])
            ->emptyStateHeading(__('No games yet'))
            ->emptyStateDescription(__('Add an HTML file, then press "Play" to try it.'));
    }
}
