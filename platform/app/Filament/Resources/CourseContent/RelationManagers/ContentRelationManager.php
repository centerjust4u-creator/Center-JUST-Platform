<?php

namespace App\Filament\Resources\CourseContent\RelationManagers;

use App\Filament\Support\Fields;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Database\Eloquent\Model;

/** What the three lists on the course page share. */
abstract class ContentRelationManager extends RelationManager
{
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()->can('manageContent', $ownerRecord);
    }

    /** The page only shows the course, but these lists are there to be changed. */
    public function isReadOnly(): bool
    {
        return false;
    }

    /** Asked again at every click, in case the instructor has left the course since opening the page. */
    protected function mayChange(): bool
    {
        return static::canViewForRecord($this->getOwnerRecord(), $this->getPageClass());
    }

    protected function canReorder(): bool
    {
        return $this->mayChange();
    }

    /** @return array{TextInput, TextInput} */
    protected function titles(bool $showSaved = true): array
    {
        return Fields::titles(fn () => $this->getOwnerRecord()->language, $showSaved);
    }

    protected function createAction(): CreateAction
    {
        return CreateAction::make()->authorize(fn () => $this->mayChange())->modalWidth('4xl');
    }
}
