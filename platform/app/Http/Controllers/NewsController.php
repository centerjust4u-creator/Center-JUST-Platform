<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Notice;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** What the center tells a student: announcements, and notices about their own courses, payments and results. */
class NewsController extends Controller
{
    public function announcements(Request $request): View
    {
        $student = $this->student($request);

        return view('learn.announcements', [
            'announcements' => Announcement::visibleTo($student)->with(['notices' => fn ($query) => $query->where('user_id', $student->user_id)])->latest('sent_at')->paginate(20),
        ]);
    }

    public function announcement(Request $request, Announcement $announcement): View
    {
        $student = $this->student($request);
        abort_unless(Announcement::visibleTo($student)->whereKey($announcement->getKey())->exists(), 404);
        $student->user->notices()->where('announcement_id', $announcement->getKey())->first()?->markRead();

        return view('learn.announcement', ['announcement' => $announcement]);
    }

    public function notices(Request $request): View
    {
        return view('learn.notifications', [
            'notices' => $this->student($request)->user->notices()->shown()->with('announcement')->latest()->latest('id')->paginate(30),
        ]);
    }

    /** Opens what the notice is about. */
    public function open(Request $request, Notice $notice): RedirectResponse
    {
        abort_unless($notice->user_id === $request->user()->getKey(), 404);
        $notice->markRead();

        return redirect()->to($notice->link ?? route('learn.notifications'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->notices()->unread()->update(['read_at' => now()]);

        return redirect()->route('learn.notifications');
    }

    private function student(Request $request): Student
    {
        return $request->user()->student ?? abort(403);
    }
}
