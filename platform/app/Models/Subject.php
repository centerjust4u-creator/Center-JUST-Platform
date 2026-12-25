<?php

namespace App\Models;

use App\Enums\CourseLanguage;
use App\Models\Concerns\Bilingual;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\RecordsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Subject extends Model
{
    use Bilingual {
        text as private bilingualText;
    }
    use HasSlug, HasUuids, RecordsChanges;

    protected $guarded = [];

    protected $attributes = ['language' => 'english'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'language' => CourseLanguage::class];
    }

    /** A subject taught in Arabic keeps its Arabic name on the English pages too, like its courses. */
    public function text(string $field): ?string
    {
        return $field === 'name' && $this->language === CourseLanguage::Arabic && $this->name_ar ? $this->name_ar : $this->bilingualText($field);
    }

    /** The subjects taught in English first, each group in the order of the names it shows. */
    public function scopeByName(Builder $query): void
    {
        $query->orderByDesc('subjects.language')->orderByRaw("case when subjects.language = 'arabic' then coalesce(subjects.name_ar, subjects.name_en) else subjects.name_en end");
    }

    /** Called when a course gets this subject or changes its language: the subject is Arabic while all its courses are. */
    public function followCourses(): void
    {
        $this->update(['language' => $this->courses()->where('language', CourseLanguage::English)->exists() ? CourseLanguage::English : CourseLanguage::Arabic]);
    }

    public function academicYears(): BelongsToMany
    {
        return $this->belongsToMany(AcademicYear::class, 'academic_year_subjects');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('position');
    }

    public function topics(): HasManyThrough
    {
        return $this->hasManyThrough(Topic::class, Chapter::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
