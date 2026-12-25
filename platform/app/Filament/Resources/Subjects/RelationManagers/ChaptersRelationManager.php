<?php

namespace App\Filament\Resources\Subjects\RelationManagers;

use App\Enums\CourseLanguage;
use App\Filament\Support\Fields;
use App\Models\Chapter;
use App\Models\Topic;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ChaptersRelationManager extends RelationManager
{
    protected static string $relationship = 'chapters';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Chapters and topics');
    }

    public function form(Schema $schema): Schema
    {
        $isArabic = fn () => CourseLanguage::Arabic->is($this->getOwnerRecord()->language);

        return $schema->columns(2)->components([
            ...Fields::names('name', __('Chapter name in English'), __('Chapter name in Arabic'), $isArabic),
            Repeater::make('topics')->label(__('Topics in this chapter'))->relationship()->orderColumn('position')
                ->schema(Fields::names('name', __('Topic name in English'), __('Topic name in Arabic'), $isArabic))
                ->itemLabel(fn (array $state) => ($state['name_'.app()->getLocale()] ?? null) ?: ($state['name_en'] ?? null))
                ->columns(2)->columnSpanFull()->defaultItems(0)->addActionLabel(__('Add a topic'))
                ->deleteAction(fn ($action) => $action->requiresConfirmation()),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('chapter'))
            ->pluralModelLabel(__('chapters'))
            ->heading(__('Chapters and topics'))
            ->description(__('Questions and exams are organized by these.'))
            ->reorderable('position')
            ->modifyQueryUsing(fn ($query) => $query->with('topics'))
            ->columns([
                Fields::nameColumn(__('Chapter'))->sortable(false),
                TextColumn::make('topicNames')->label(__('Topics'))->placeholder(__('No topics yet'))->wrap()
                    ->state(fn (Chapter $record) => $record->topics->map(fn (Topic $topic) => $topic->text('name'))->all())
                    ->listWithLineBreaks()->limitList(5)->expandableLimitedList(),
            ])
            ->headerActions([CreateAction::make()->modalWidth('4xl')])
            ->recordActions([
                EditAction::make()->modalWidth('4xl'),
                DeleteAction::make()->modalDescription(__('The chapter and all its topics are deleted. Questions stay in the bank without a chapter. This cannot be undone.')),
            ])
            ->emptyStateHeading(__('No chapters yet'))
            ->emptyStateDescription(__('Add the first chapter of this subject.'));
    }
}
