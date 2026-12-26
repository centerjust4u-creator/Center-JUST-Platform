<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Widgets\VisitorChart;
use App\Filament\Widgets\VisitorNumbers;
use App\Models\Visit;
use Livewire\Livewire;
use Tests\TestCase;

class VisitorTest extends TestCase
{
    private const PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 19_0 like Mac OS X) Safari/604.1';

    /** One browser reports a visit, and keeps its cookie. */
    private function visit(?string $cookie = null, string $browser = self::PHONE): ?string
    {
        $this->defaultCookies = [];
        if ($cookie !== null) {
            $this->withCookie(Visit::COOKIE, $cookie);
        }

        return $this->withHeader('User-Agent', $browser)->post('/visit')->assertNoContent()->getCookie(Visit::COOKIE)?->getValue();
    }

    public function test_a_browser_counts_once_a_day_and_once_in_all(): void
    {
        $this->travelTo('2027-02-01 10:00');
        $first = $this->visit();
        $this->assertSame($first, $this->visit($first));
        $this->assertNotSame($first, $this->visit());
        $this->assertSame(2, Visit::visitors());

        $this->travelTo('2027-02-01 22:30'); // Already the next day in Cairo.
        $this->visit($first);
        $this->assertSame('2027-02-02', Visit::today()->toDateString());
        $this->assertSame(1, Visit::visitors(Visit::today()));
        $this->assertSame(2, Visit::visitors(Visit::today()->subDay(), Visit::today()->subDay()));
        $this->assertSame(2, Visit::visitors());
        $this->assertSame(3, Visit::count());
    }

    public function test_robots_and_made_up_cookies_do_not_count(): void
    {
        $this->visit(browser: 'Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)');
        $this->assertSame(0, Visit::count());

        $this->assertNotSame('nonsense', $this->visit('nonsense'));
        $this->assertSame(1, Visit::count());
    }

    public function test_staff_are_not_visitors_but_students_are(): void
    {
        $this->actingAs($this->student());
        $this->visit();
        $this->assertSame(1, Visit::count());

        // The owner looked at the website first and signed in later.
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $browser = $this->visit();
        $this->assertSame(2, Visit::count());
        $owner = $this->staff(Role::SuperAdministrator);
        $this->withCookie(Visit::COOKIE, $browser);
        $mark = $this->post('/login', ['email' => $owner->email, 'password' => 'correct-password'])->getCookie(Visit::COOKIE)->getValue();
        $this->assertSame(1, Visit::count());

        // Signed out again, the browser is still the owner's.
        $this->post('/logout');
        $this->visit($mark);
        $this->assertSame(1, Visit::count());
    }

    public function test_staff_who_were_already_signed_in_are_not_counted(): void
    {
        $this->actingAs($this->staff(Role::SupportStaff));
        $this->assertSame('staff', $this->visit());
        $this->assertSame(0, Visit::count());
    }

    public function test_the_owner_sees_the_numbers(): void
    {
        $this->travelTo('2027-02-01 10:00');
        $first = $this->visit();
        $this->travelTo('2027-03-10 10:00');
        $this->visit($first);
        $this->visit();

        $this->actingAs($this->staff(Role::SuperAdministrator));
        $this->get('/admin')->assertOk()->assertSeeInOrder(['Website visitors today', '2', '2 in the last 30 days']);
        $this->get('/admin/visitors')->assertOk()->assertSee('Counted since 1 February 2027.');
        Livewire::test(VisitorNumbers::class)->assertSeeInOrder(['Today', '2', 'Yesterday: 0', 'Since counting began', '2']);
        Livewire::test(VisitorChart::class)->assertSee('9 Mar: 0. 10 Mar: 2')
            ->set('filter', 'months')->assertSee('Visitors each month')->assertSee('Feb 2027: 1. Mar 2027: 2')->assertDontSee('Jan 2027: 0');
    }
}
