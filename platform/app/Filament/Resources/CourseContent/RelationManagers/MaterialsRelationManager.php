<?php

namespace App\Filament\Resources\CourseContent\RelationManagers;

use App\Filament\Support\Fields;
use App\Filament\Support\Uploads;
use App\Models\Lecture;
use App\Models\Material;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

class MaterialsRelationManager extends ContentRelationManager
{
    protected static string $relationship = 'materials';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Study materials');
    }

    public function form(Schema $schema): Schema
    {
        $limit = Uploads::materialKilobytes();

        return $schema->columns(2)->components([
            FileUpload::make('path')->label(__('File'))->required()->columnSpanFull()
                ->disk('uploads')->directory('materials')->visibility('private')
                ->acceptedFileTypes(array_values(Material::TYPES))
                ->rules(['mimes:'.implode(',', array_keys(Material::TYPES)), 'extensions:jpeg,'.implode(',', array_keys(Material::TYPES))])
                ->validationMessages([
                    'mimes' => __('This kind of file is not accepted.'), 'mimetypes' => __('This kind of file is not accepted.'),
                    'extensions' => __('This kind of file is not accepted.'),
                ])
                ->maxSize($limit)->storeFileNamesIn('file_name')->preventFilePathTampering()->previewable(false)
                ->helperText(__('PDF, Word, PowerPoint, Excel or a picture, up to :size.', ['size' => Number::fileSize($limit * 1024)])),
            ...Fields::names('title', __('English title'), __('Arabic title')),
            Select::make('lecture_id')->label(__('Lecture'))->placeholder(__('The whole course'))->columnSpanFull()
                ->options(fn () => $this->getOwnerRecord()->lectures()->orderBy('position')->get()->mapWithKeys(fn (Lecture $lecture) => [$lecture->id => $lecture->text('title')])),
            Toggle::make('is_published')->label(__('Show to students'))->default(true),
            Toggle::make('can_download')->label(__('Students may download it'))->default(true)
                ->helperText(__('Turned off, a PDF or picture can only be read online. Word, PowerPoint and Excel files always need a download.')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('study material'))->pluralModelLabel(__('study materials'))->heading(__('Study materials'))
            ->defaultSort('position')->reorderable('position')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['lecture', 'course']))
            ->columns([
                Fields::nameColumn(__('Study material'), 'title')->sortable(false)
                    ->description(fn (Material $record) => $record->lecture?->text('title') ?? __('The whole course')),
                TextColumn::make('type')->label(__('File'))->badge()->color('gray')->state(fn (Material $record) => strtoupper($record->type()).' · '.Number::fileSize($record->size_bytes)),
                IconColumn::make('can_download')->label(__('Download'))->boolean()->visibleFrom('md'),
                IconColumn::make('is_published')->label(__('Shown to students'))->boolean()->visibleFrom('sm'),
            ])
            ->headerActions([$this->createAction()])
            ->recordActions([
                Action::make('open')->label(__('Open the file'))->iconButton()->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Material $record) => route($record->canBeViewed() ? 'learn.material' : 'learn.material.download', $record), shouldOpenInNewTab: true),
                EditAction::make()->modalWidth('4xl'),
                DeleteAction::make()->iconButton()->tooltip(__('Delete'))->modalDescription(__('The file is deleted from our server. This cannot be undone.')),
            ])
            ->emptyStateHeading(__('No study materials yet'))
            ->emptyStateDescription(__('Add a PDF, a Word file or a presentation.'));
    }
}
