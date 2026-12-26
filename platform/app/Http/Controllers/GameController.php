<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response as AnyResponse;

/** Games and activities. The page is ours; the game inside its frame is a stranger's code and is treated as such. */
class GameController extends Controller
{
    /**
     * What a game may do. "sandbox" without allow-same-origin gives it an origin of its own, even when somebody opens
     * the address by itself: no cookies, nothing of our pages, no downloads, no other windows. The rest keeps it off the internet.
     */
    private const RULES = "sandbox allow-scripts allow-modals allow-pointer-lock; default-src 'none'; script-src 'unsafe-inline' 'unsafe-eval' data: blob:; "
        ."style-src 'unsafe-inline' data: blob:; img-src data: blob:; media-src data: blob:; font-src data: blob:; connect-src data: blob:; worker-src data: blob:; "
        ."form-action 'none'; base-uri 'none'; frame-ancestors 'self'";

    public function show(Request $request, Game $game): View
    {
        Gate::authorize('view', $game);

        return view('learn.game', [
            'game' => $game,
            // The frame sends no cookies when a game starts itself again, so the address says who is playing.
            'address' => URL::temporarySignedRoute('learn.game.file', now()->addHours(12), ['game' => $game->id, 'user' => $request->user()->id], absolute: false),
        ]);
    }

    /** The game itself, for the frame. This route has no session: only the signed address decides, and access is asked again. */
    public function file(Request $request, string $game): AnyResponse
    {
        $game = Game::findOrFail($game);
        $user = User::findOrFail($request->query('user'));
        abort_if($user->deactivated_at !== null || Gate::forUser($user)->denies('view', $game), 403);
        if ($request->headers->get('Sec-Fetch-Dest') === 'document') {
            return redirect()->route('learn.game', $game);
        }
        $html = $game->html();

        return new Response($html, 200, [
            // Older files in another alphabet say so themselves.
            'Content-Type' => 'text/html'.(mb_check_encoding($html, 'UTF-8') ? '; charset=utf-8' : ''),
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => self::RULES,
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
