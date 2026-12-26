<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Filament\Resources\CourseContent\Pages\ManageCourseContent;
use App\Filament\Resources\CourseContent\RelationManagers\GamesRelationManager;
use App\Models\Course;
use App\Models\Game;
use App\Models\Subscription;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Games: adding them, who may play them, and the closed frame they run in. */
class GameTest extends TestCase
{
    private const PAGE = '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Game</title></head><body><script>play()</script></body></html>';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
    }

    private function game(array $details = [], string $html = self::PAGE): Game
    {
        Storage::disk('uploads')->put($path = 'games/'.uniqid().'.html', $html);

        return Game::create(['course_id' => $this->course()->id, 'title_en' => 'Space shooter', 'path' => $path, 'file_name' => 'game.html', ...$details]);
    }

    /** The address of the frame, as the page gives it to this person. */
    private function address(User $user, Game $game): string
    {
        $page = $this->flushSession()->actingAs($user)->get("/learn/games/$game->id")->assertOk()->getContent();
        $this->assertSame(1, preg_match('/data-src="([^"]+)"/', $page, $found));

        return html_entity_decode($found[1]);
    }

    /** What the frame gets. It sends no cookies, so nobody is signed in there. */
    private function frame(string $address, string $destination = 'iframe'): TestResponse
    {
        auth()->forgetGuards();

        return $this->flushSession()->get($address, ['Sec-Fetch-Dest' => $destination]);
    }

    private function games(): Testable
    {
        return Livewire::test(GamesRelationManager::class, ['ownerRecord' => $this->course(), 'pageClass' => ManageCourseContent::class]);
    }

    private function teach(Course ...$courses): void
    {
        $this->flushSession()->actingAs($this->instructor(...$courses));
        Filament::setCurrentPanel('teach');
    }

    public function test_an_instructor_adds_replaces_and_deletes_a_game(): void
    {
        $this->teach($this->course());
        $games = $this->games()->callAction(TestAction::make(CreateAction::class)->table(), [
            'title_en' => 'Space shooter', 'path' => UploadedFile::fake()->createWithContent('ios space shooter.HTML', self::PAGE),
        ])->assertHasNoFormErrors();
        $game = Game::sole();
        $this->assertSame(['ios space shooter.HTML', strlen(self::PAGE), true], [$game->file_name, $game->size_bytes, $game->is_published]);
        $this->assertStringEndsWith('.html', $first = $game->path);
        foreach (['en' => 'Games and activities', 'ar' => 'الألعاب والأنشطة'] as $locale => $text) {
            $this->get("/teach/content/ai-law?lang=$locale")->assertOk()->assertSee($text);
        }

        $games->callAction(TestAction::make(EditAction::class)->table($game), ['title_en' => 'Renamed', 'path' => [UploadedFile::fake()->createWithContent('new.htm', self::PAGE.'<!-- 2 -->')]])->assertHasNoFormErrors();
        $this->assertSame('Renamed', $game->refresh()->title_en);
        $this->assertNotSame($first, $game->path);
        Storage::disk('uploads')->assertMissing($first);

        $games->callAction(TestAction::make(DeleteAction::class)->table($game));
        $this->assertModelMissing($game);
        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }

    public function test_only_a_complete_html_file_is_accepted(): void
    {
        $this->teach($this->course());
        $add = fn (string $name, string $content) => $this->games()->callAction(TestAction::make(CreateAction::class)->table(),
            ['title_en' => 'Game', 'path' => UploadedFile::fake()->createWithContent($name, $content)]);
        foreach ([['a.php', self::PAGE], ['a.svg', self::PAGE], ['a.html', 'only words'], ['a.html', '<html><script src="https://cdn.example/x.js"></script>'],
            ['a.html', '<html><script type=module src=main.js></script>']] as [$name, $content]) {
            $add($name, $content)->assertHasFormErrors(['path']);
        }
        $this->assertDatabaseCount('games', 0);
        $add('a.html', '<html><script src="data:text/javascript,1"></script><script>const page = \'<script src="x.js">\';</script>')->assertHasNoFormErrors();
        $this->assertDatabaseCount('games', 1);
    }

    public function test_another_instructor_cannot_reach_the_games(): void
    {
        $game = $this->game();
        $this->teach($this->course('money-banking'));
        $this->games()->assertForbidden();
        $this->get("/learn/games/$game->id")->assertForbidden();
    }

    public function test_only_people_of_the_course_play(): void
    {
        $game = $this->game(['title_ar' => 'لعبة الفضاء']);
        $this->get("/learn/games/$game->id")->assertRedirect('/login');
        foreach ([$this->enrolled(), $this->instructor($this->course()), $this->staff(Role::AcademicAdministrator), $this->staff(Role::SuperAdministrator)] as $user) {
            $this->frame($this->address($user, $game))->assertOk()->assertSee('play()', false);
        }
        foreach ([$this->student(), $this->enrolled($this->course('money-banking')), $this->enrolled(until: Subscription::today()->subDay()), $this->staff(Role::SupportStaff)] as $user) {
            $this->flushSession()->actingAs($user)->get("/learn/games/$game->id")->assertForbidden();
        }
        $student = $this->enrolled();
        $this->flushSession()->actingAs($student)->get('/learn/courses/ai-law?lang=en')->assertSeeInOrder(['Games and activities', 'Space shooter', 'Play']);
        $this->get('/learn/courses/ai-law?lang=ar')->assertSee('لعبة الفضاء');
        $address = $this->address($student, $game);
        $game->update(['is_published' => false]);
        $this->get('/learn/courses/ai-law')->assertDontSee('لعبة الفضاء');
        $this->get("/learn/games/$game->id")->assertForbidden();
        $this->frame($address)->assertForbidden();
    }

    public function test_the_address_of_the_frame_opens_nothing_it_should_not(): void
    {
        $game = $this->game();
        $student = $this->enrolled();
        $address = $this->address($student, $game);
        $this->frame(str_replace($student->id, $this->staff(Role::SuperAdministrator)->id, $address))->assertForbidden();
        $this->frame("/learn/games/$game->id/file")->assertForbidden();
        $this->frame($address, 'document')->assertRedirect("/learn/games/$game->id");

        $student->setActive(false);
        $this->frame($address)->assertForbidden();
        $student->setActive(true);
        $this->frame($address)->assertOk();
        $student->student->enrollments()->sole()->stop($student);
        $this->frame($address)->assertForbidden();
        $this->travel(13)->hours();
        $this->frame($this->address($this->staff(Role::SuperAdministrator), $game))->assertOk();
        $this->frame($address)->assertForbidden();
    }

    public function test_a_game_is_cut_off_from_the_website(): void
    {
        $response = $this->frame($this->address($this->enrolled(), $this->game()));
        $rules = $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('sandbox allow-scripts', $rules);
        $this->assertStringContainsString("default-src 'none'", $rules);
        $this->assertStringContainsString("frame-ancestors 'self'", $rules);
        $this->assertStringNotContainsString('allow-same-origin', $rules);
        $this->assertStringNotContainsString('http', $rules);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Referrer-Policy', 'no-referrer')->assertCookieMissing(config('session.cookie'));
        $this->assertSame([], $response->headers->getCookies());
        $this->get('/')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_the_script_for_saving_scores_comes_first_in_any_kind_of_file(): void
    {
        foreach (['<!DOCTYPE html>', '<!doctype html><html lang="en">', self::PAGE, '<script>play()</script>'] as $html) {
            $page = $this->game(html: $html)->html();
            $this->assertLessThan(strpos($page.'play()', 'play()'), strpos($page, 'localStorage'));
            $this->assertSame(str_starts_with(strtolower($html), '<!doctype'), str_starts_with(strtolower($page), '<!doctype'));
        }
    }
}
