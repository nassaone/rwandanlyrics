<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SongComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(): View
    {
        $review = SongComment::with('song')->whereIn('status', ['pending', 'hidden'])->latest('id')->limit(100)->get();
        $latest = SongComment::with('song')->where('status', 'visible')->latest('id')->limit(50)->get();

        return view('admin.comments.index', compact('review', 'latest'));
    }

    public function approve(SongComment $comment): RedirectResponse
    {
        $comment->forceFill(['status' => 'visible', 'reports' => 0])->save();

        return back()->with('status', 'Comment is visible.');
    }

    public function destroy(SongComment $comment): RedirectResponse
    {
        SongComment::where('parent_id', $comment->id)->delete();
        $comment->delete();

        return back()->with('status', 'Comment deleted.');
    }
}
