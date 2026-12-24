<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Enums\AnnouncementState;
use App\Enums\Audience;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Support\AccessActions;
use App\Models\Announcement;
use App\Models\Notice;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/** Writing an announcement, and the buttons that send it. */
class EditAnnouncement extends EditRecord
{
    protected static string $resource = AnnouncementResource::class;

    public function getTitle(): string
    {
        return $this->getRecord()->text('title');
    }

    public function getSubheading(): string
    {
        $record = $this->getRecord();

        return match ($record->state()) {
            AnnouncementState::Draft => __('Draft. Nobody has received it yet.'),
            AnnouncementState::Scheduled => __('Goes out by itself on :date.', ['date' => $record->publish_at->timezone(config('app.display_timezone'))->translatedFormat('j F Y, g:i a')]),
            AnnouncementState::Sent => AnnouncementResource::progress($record),
            AnnouncementState::Withdrawn => __('Taken back. Students no longer see it.'),
        };
    }

    protected function getHeaderActions(): array
    {
        $waiting = fn (Announcement $record) => $record->sent_at === null;

        return [
            Action::make('send')->label(__('Send now'))->icon(Heroicon::OutlinedPaperAirplane)
                ->authorize('update')->visible($waiting)
                // What was just typed belongs to the announcement too.
                ->mountUsing(fn () => $this->keep())
                ->requiresConfirmation()->modalDescription(fn () => $this->reach())->modalSubmitActionLabel(__('Send now'))
                ->action(function (Action $action) {
                    AccessActions::orExplain($action, fn () => $this->getRecord()->send());
                    $this->reload($action);
                })
                ->successNotificationTitle(__('The announcement has gone out')),
            Action::make('later')->label(__('Send later'))->icon(Heroicon::OutlinedClock)->color('gray')
                ->authorize('update')->visible($waiting)
                ->mountUsing(function ($schema) {
                    $this->keep();
                    $schema->fill(['publish_at' => $this->getRecord()->publish_at]);
                })
                ->modalDescription(fn () => $this->reach())->modalSubmitActionLabel(__('Send it then'))
                ->schema([
                    DateTimePicker::make('publish_at')->label(__('Goes out on'))->seconds(false)->required()
                        ->rule(fn () => function (string $field, string $chosen, Closure $fail) {
                            // Checked as typed, which is Egypt time.
                            if (CarbonImmutable::parse($chosen, config('app.display_timezone'))->isPast()) {
                                $fail(__('Choose a time that has not passed yet.'));
                            }
                        })->helperText(__('Egypt time.')),
                ])
                ->action(function (Action $action, array $data) {
                    $this->getRecord()->schedule(CarbonImmutable::parse($data['publish_at'], 'UTC'));
                    $this->reload($action);
                })
                ->successNotificationTitle(__('It will go out by itself')),
            Action::make('stop')->label(__('Do not send it by itself'))->icon(Heroicon::OutlinedPause)->color('gray')
                ->authorize('update')->visible(fn (Announcement $record) => $record->state() === AnnouncementState::Scheduled)
                ->action(function (Action $action) {
                    $this->getRecord()->schedule(null);
                    $this->reload($action);
                }),
            Action::make('withdraw')->label(__('Take it back'))->icon(Heroicon::OutlinedEyeSlash)->color('danger')
                ->authorize('update')->visible(fn (Announcement $record) => $record->state() === AnnouncementState::Sent)
                ->requiresConfirmation()->modalDescription(__('Students no longer see it in the portal, and emails that have not left yet are not sent. Emails that have left cannot be taken back. This cannot be undone.'))
                ->action(function (Action $action) {
                    $this->getRecord()->withdraw();
                    $this->reload($action);
                }),
            DeleteAction::make()->visible($waiting),
        ];
    }

    /** Saves the form before a window opens, so that the numbers in it are right. */
    private function keep(): void
    {
        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
        $this->getRecord()->refresh();
    }

    /** How many people it reaches, and how long the emails take. */
    private function reach(): string
    {
        $record = $this->getRecord();
        $people = $record->recipients()->count();
        if ($people === 0) {
            return __('Nobody would receive this today. Please check whom you chose.');
        }
        $text = $record->audience === Audience::Instructors
            ? __(':count instructors see it on their first page.', ['count' => $people])
            : __(':count students see it in their learning portal.', ['count' => $people]);
        if (! $record->send_email) {
            return $text.' '.__('No emails are sent.');
        }
        $perDay = max(1, config('mail.bulk_per_day'));
        $emails = $record->recipients()->whereNotNull('email_verified_at')->count();
        $before = Notice::waitingForEmail()->count();
        $days = (int) ceil(($emails + $before) / $perDay);

        return $text.' '.match (true) {
            $days <= 1 => __('The emails leave within a day.'),
            $days <= Notice::EMAIL_DAYS => __('The emails leave over about :days days, because the mailbox can send only about :count a day.', ['days' => $days, 'count' => $perDay]),
            default => __('Only about :reached of them get an email, because the mailbox can send only about :count a day and emails stop after :days days.', ['reached' => max(0, min($emails, $perDay * Notice::EMAIL_DAYS - $before)), 'count' => $perDay, 'days' => Notice::EMAIL_DAYS]),
        };
    }

    /** The page is loaded again, because other fields and buttons apply now. */
    private function reload(Action $action): void
    {
        $action->redirect(AnnouncementResource::getUrl('edit', ['record' => $this->getRecord()]));
    }
}
