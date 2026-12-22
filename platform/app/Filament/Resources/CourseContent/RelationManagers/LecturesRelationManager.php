<?php

namespace App\Filament\Resources\CourseContent\RelationManagers;

use App\Enums\CourseStatus;
use App\Filament\Support\Fields;
use App\Models\CourseSection;
use App\Models\Lecture;
use App\Models\VideoAsset;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class LecturesRelationManager extends ContentRelationManager
{
    protected static string $relationship = 'lectures';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Lectures');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('course_section_id')->label(__('Section'))->required()->columnSpanFull()
                ->options(fn () => $this->getOwnerRecord()->sections()->get()->mapWithKeys(fn (CourseSection $section) => [$section->id => $section->text('title')]))
                ->createOptionForm(Fields::names('title', __('English title'), __('Arabic title')))
                ->createOptionUsing(function (array $data) {
                    abort_unless($this->mayChange(), 403);

                    return $this->getOwnerRecord()->sections()->create($data)->getKey();
                })
                ->createOptionModalHeading(__('Add a section'))
                ->helperText(__('Press + to add a section, such as "Week 1".')),
            ...Fields::names('title', __('English title'), __('Arabic title')),
            ...Fields::texts('description', __('English description'), __('Arabic description')),
            Radio::make('status')->label(__('Publication'))->options(CourseStatus::class)->default(CourseStatus::Draft)->required()
                ->descriptions([
                    CourseStatus::Draft->value => __('Students do not see it yet.'),
                    CourseStatus::Published->value => __('Students of this course see it.'),
                    CourseStatus::Archived->value => __('Hidden from students. Its records are kept.'),
                ]),
            DateTimePicker::make('available_from')->label(__('Opens on'))->seconds(false)
                ->helperText(__('Empty means at once. Before this time, students see the title but cannot open the lecture. Egypt time.')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('lecture'))->pluralModelLabel(__('lectures'))->heading(__('Lectures'))
            ->defaultSort('position')->reorderable('position')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['section', 'video', 'course'])->withCount(['materials', 'progress']))
            ->defaultGroup(Group::make('course_section_id')->label(__('Section'))->titlePrefixedWithLabel(false)
                ->getTitleFromRecordUsing(fn (Lecture $record) => $record->section->text('title'))
                ->orderQueryUsing(fn (Builder $query) => $query->orderBy(CourseSection::select('position')->whereColumn('course_sections.id', 'lectures.course_section_id'))))
            ->groupingSettingsHidden()
            ->columns([
                Fields::nameColumn(__('Lecture'), 'title')->sortable(false)
                    ->description(fn (Lecture $record) => $record->available_from?->isFuture()
                        ? __('Opens on :date', ['date' => $record->available_from->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a')]) : null),
                TextColumn::make('video_state')->label(__('Video'))->badge()->color(fn (Lecture $record) => $record->video ? 'success' : 'gray')
                    ->state(fn (Lecture $record) => $record->video ? ($record->video->length() ?? __('Added')) : __('None yet')),
                TextColumn::make('materials_count')->label(__('Study materials'))->visibleFrom('lg'),
                TextColumn::make('status')->label(__('Publication'))->badge()->visibleFrom('sm'),
            ])
            ->headerActions([$this->createAction()])
            ->recordActions([
                $this->videoAction(),
                EditAction::make()->modalWidth('4xl'),
                DeleteAction::make()->iconButton()->tooltip(__('Delete'))
                    ->visible(fn (Lecture $record) => $record->materials_count === 0 && $record->progress_count === 0)
                    ->modalDescription(__('Only a lecture that no student has opened can be deleted. This cannot be undone.')),
            ])
            ->emptyStateHeading(__('No lectures yet'))
            ->emptyStateDescription(__('Add the first lecture, then upload its video.'));
    }

    private function videoAction(): Action
    {
        $mine = fn () => VideoAsset::where('uploaded_by', auth()->id())->where('status', 'ready')->unused();

        return Action::make('video')->label(__('Video'))->icon(Heroicon::OutlinedVideoCamera)
            ->authorize('update')
            ->modalHeading(fn (Lecture $record) => $record->video_asset_id ? __('Replace the video') : __('Add the video'))
            ->modalDescription(fn (Lecture $record) => $record->video ? __('Now: :name', ['name' => $record->video->title]) : null)
            ->modalSubmitActionLabel(__('Use this video'))
            ->closeModalByClickingAway(false)
            ->schema([
                ViewField::make('video_asset_id')->hiddenLabel()->view('admin.video-upload')->required()
                    ->validationMessages(['required' => __('Choose a video and wait until it is fully uploaded.')])
                    ->rule(fn () => Rule::in($mine()->pluck('id'))),
            ])
            ->action(fn (Lecture $record, array $data) => $record->update(['video_asset_id' => $data['video_asset_id']]))
            ->successNotificationTitle(__('The video is in the lecture'));
    }
}
