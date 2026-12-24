<?php

namespace App\Filament\Resources\Exams\RelationManagers;

use App\Enums\QuestionSelection;
use App\Filament\Resources\Exams\RuleFields;
use App\Models\ExamRule;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** What a drawn exam takes from the question bank. */
class RulesRelationManager extends ExamPartRelationManager
{
    protected const SELECTION = QuestionSelection::Random;

    protected static string $relationship = 'rules';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Questions to draw');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(RuleFields::all($this->getOwnerRecord(), marksRequired: true));
    }

    public function table(Table $table): Table
    {
        $may = fn () => $this->mayChange();
        $changed = fn () => $this->dispatch('exam-changed');

        return $table
            ->modelLabel(__('group of questions'))->pluralModelLabel(__('groups of questions'))->heading(__('Questions to draw'))
            ->description(__('Each group draws a number of questions, for example 10 easy ones of one topic and 5 hard ones of another.'))
            ->defaultSort('position')->reorderable('position')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['exam.course', 'chapter', 'topic']))
            ->columns([
                TextColumn::make('about')->label(__('Which questions'))->weight('medium')->wrap()->state(fn (ExamRule $record) => $record->label()),
                TextColumn::make('count')->label(__('How many questions'))
                    ->description(fn (ExamRule $record) => __('from :count in the bank', ['count' => $record->pool()->count()])),
                TextColumn::make('marks')->label(__('Marks for each question')),
                TextColumn::make('sum')->label(__('Marks together'))->state(fn (ExamRule $record) => $record->count * $record->marks)->visibleFrom('sm'),
            ])
            ->headerActions([CreateAction::make()->authorize($may)->modalWidth('3xl')->after($changed)])
            ->recordActions([EditAction::make()->visible($may)->modalWidth('3xl')->after($changed), DeleteAction::make()->visible($may)->after($changed)])
            ->paginated(false)
            ->emptyStateHeading(__('Nothing to draw yet'))
            ->emptyStateDescription(__('Add the first group of questions.'));
    }
}
