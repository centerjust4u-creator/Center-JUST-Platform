<?php

namespace App\Filament\Pages;

use App\Enums\Permission;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\Setting;
use App\Models\VideoAgreement;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/** What students accept before they watch, in the owner's own words. @property-read Schema $form */
class VideoRule extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Control;

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()->can(Permission::ManageSettings);
    }

    public static function getNavigationLabel(): string
    {
        return __('Rule for videos');
    }

    public function getTitle(): string
    {
        return __('Rule for videos');
    }

    public function mount(): void
    {
        $saved = Setting::whereIn('key', VideoAgreement::KEYS)->pluck('value', 'key');
        $this->form->fill(collect(VideoAgreement::KEYS)->mapWithKeys(fn (string $key) => [$key => $saved->get($key)])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('What students accept before they watch'))->columns(2)
                ->description(__('Each student accepts it once. If you change any word, every student is asked again before the next video.'))
                ->components(array_map(
                    fn (Textarea $area) => $area->required()->rows(9),
                    Fields::texts('video_rule', __('In English'), __('In Arabic')),
                )),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])->id('form')->livewireSubmitHandler('save')->footer([
                Actions::make([Action::make('save')->label(__('Save'))->submit('save')->keyBindings(['mod+s'])]),
            ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $values = $this->form->getState();
        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => trim($value)]);
            }
        });
        Notification::make()->success()->title(__('Saved. Students see the new rule before their next video.'))->send();
    }
}
