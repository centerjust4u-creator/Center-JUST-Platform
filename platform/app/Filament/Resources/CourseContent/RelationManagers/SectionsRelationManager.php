<?php

namespace App\Filament\Resources\CourseContent\RelationManagers;

use App\Filament\Support\Fields;
use App\Models\CourseSection;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SectionsRelationManager extends ContentRelationManager
{
    protected static string $relationship = 'sections';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Sections');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(Fields::names('title', __('English title'), __('Arabic title')));
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('section'))->pluralModelLabel(__('sections'))->heading(__('Sections'))
            ->description(__('Drag them into the order students should follow.'))
            ->defaultSort('position')->reorderable('position')
            ->modifyQueryUsing(fn ($query) => $query->withCount('lectures'))
            ->columns([
                Fields::nameColumn(__('Section'), 'title')->sortable(false),
                TextColumn::make('lectures_count')->label(__('Lectures')),
            ])
            ->headerActions([$this->createAction()])
            ->recordActions([
                EditAction::make()->modalWidth('4xl'),
                DeleteAction::make()->visible(fn (CourseSection $record) => $record->lectures_count === 0),
            ])
            ->emptyStateHeading(__('No sections yet'))
            ->emptyStateDescription(__('Add the first section, such as "Week 1".'));
    }
}
