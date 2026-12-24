<?php

namespace App\Filament\Pages;

use App\Enums\Permission;
use App\Filament\Support\AdminMenu;
use App\Filament\Support\Fields;
use App\Models\Setting;
use App\Payments\Instapay;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use UnitEnum;

/** Where students send the money, in the owner's own words. @property-read Schema $form */
class PaymentInstructions extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|UnitEnum|null $navigationGroup = AdminMenu::Payments;

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()->can(Permission::ManagePaymentInstructions);
    }

    public static function getNavigationLabel(): string
    {
        return __('Payment instructions');
    }

    public function getTitle(): string
    {
        return __('Payment instructions');
    }

    public function getSubheading(): string
    {
        return Instapay::isReady()
            ? __('Students can pay for every course that has a price and open registration.')
            : __('Students cannot pay on the website yet. Fill in the account name and one way to send the money.');
    }

    public function mount(): void
    {
        $saved = Setting::whereIn('key', Instapay::KEYS)->pluck('value', 'key');
        $this->form->fill(collect(Instapay::KEYS)->mapWithKeys(fn (string $key) => [$key => $saved->get($key)])->all());
    }

    public function form(Schema $schema): Schema
    {
        $digits = fn (?string $state) => blank($state) ? null : PhoneNumber::latinDigits(trim($state));
        $ways = ['instapay_address', 'instapay_phone', 'instapay_link'];

        return $schema->statePath('data')->components([
            Section::make(__('Your InstaPay account'))->columns(2)
                ->description(__('Check every letter: students send their money to what you write here. Only the name and one of the other three are needed.'))
                ->components([
                    TextInput::make('instapay_name')->label(__('Account name'))->maxLength(255)->trim()->requiredWith(implode(',', $ways))
                        ->validationMessages(['required_with' => __('Write the name too, so that students can check it.')])
                        ->helperText(__('As InstaPay shows it before a transfer, so that students know it is you.'))->extraInputAttributes(['dir' => 'auto']),
                    TextInput::make('instapay_address')->label(__('InstaPay address'))->maxLength(255)->trim()->regex('/^[^\s@]+@[A-Za-z0-9.-]+$/')
                        ->validationMessages(['regex' => __('Write it with the @ sign, for example name@instapay.')])
                        ->helperText(__('For example name@instapay.'))->extraInputAttributes(['dir' => 'ltr']),
                    TextInput::make('instapay_phone')->label(__('Mobile number for InstaPay'))->rules([new PhoneNumber])
                        ->mutateStateForValidationUsing($digits)->dehydrateStateUsing($digits)
                        ->extraInputAttributes(['dir' => 'ltr', 'inputmode' => 'tel']),
                    TextInput::make('instapay_link')->label(__('InstaPay payment link'))->url()->startsWith(['https://'])->maxLength(500)->trim()
                        ->validationMessages(['starts_with' => __('The link must begin with https://')])
                        ->helperText(__('In the InstaPay app you can share a link to your account. Students on a phone only have to press it.'))->extraInputAttributes(['dir' => 'ltr']),
                ]),
            Section::make(__('Anything else students should know'))->columns(2)
                ->description(__('For example how long checking takes. You can leave it empty.'))
                ->components(Fields::texts('payment_note', __('In English'), __('In Arabic'), 2000)),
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
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });
        Once::flush(); // Settings are remembered while a page is made; this page must show the new ones.
        Notification::make()->success()->title(__('Saved. Students see the new instructions now.'))->send();
    }
}
