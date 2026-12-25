<?php

namespace App\Filament\Pages;

use App\Enums\Permission;
use App\Filament\Support\AdminMenu;
use App\Models\Setting;
use App\Rules\PhoneNumber;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** @property-read Schema $form */
class ContactDetails extends Page
{
    private const KEYS = ['contact_email', 'whatsapp', 'slogan_en', 'slogan_ar'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Control;

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()->can(Permission::ManageSettings);
    }

    public static function getNavigationLabel(): string
    {
        return __('Contact details');
    }

    public function getTitle(): string
    {
        return __('Contact details');
    }

    public function mount(): void
    {
        $saved = Setting::whereIn('key', self::KEYS)->pluck('value', 'key');
        $this->form->fill(collect(self::KEYS)->mapWithKeys(fn (string $key) => [$key => $saved->get($key)])->all());
    }

    public function form(Schema $schema): Schema
    {
        $digits = fn (?string $state) => blank($state) ? null : PhoneNumber::latinDigits(trim($state));

        return $schema->statePath('data')->components([
            Section::make(__('Shown on the website'))->columns(2)->components([
                TextInput::make('contact_email')->label(__('Email address'))->required()->maxLength(255)->trim()->rules(['email:rfc,filter'])
                    ->helperText(__('Course requests and messages are sent to this address too.'))->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'email']),
                TextInput::make('whatsapp')->label(__('Phone and WhatsApp number'))->rules([new PhoneNumber, 'starts_with:+'])
                    ->validationMessages(['starts_with' => __('Begin with + and the country code, for example +20.')])
                    ->mutateStateForValidationUsing($digits)->dehydrateStateUsing($digits)
                    ->helperText(__('With the country code, for example +20 100 000 0000. Leave it empty to hide it.'))->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'tel']),
            ]),
            Section::make(__('Slogan under the logo'))->columns(2)
                ->description(__('Keep it short: it has little room on a phone. Leave both empty to hide it.'))
                ->components([
                    TextInput::make('slogan_en')->label(__('In English'))->maxLength(45)->trim()->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('slogan_ar')->label(__('In Arabic'))->maxLength(45)->trim()->extraInputAttributes(['dir' => 'rtl']),
                ]),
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

        foreach ($this->form->getState() as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Notification::make()->success()->title(__('Saved. The website shows the new details now.'))->send();
    }
}
