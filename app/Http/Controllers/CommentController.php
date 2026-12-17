<?php

namespace App\Http\Controllers;

use App\Models\CommentReport;
use App\Models\Song;
use App\Models\SongComment;
use App\Support\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CommentController extends Controller
{
    private const LINK_PATTERN = '~(https?:|www\.|://|\b[a-z0-9-]{2,}\.(com|net|org|io|rw|co|me|ly|xyz|ru|info|biz|app|link|click|shop|site|online)\b)~i';

    public function store(Request $request, string $slug): RedirectResponse
    {
        $song = Song::publiclyVisible()->where('slug', $slug)->firstOrFail();
        $back = redirect()->to(route('songs.show', $song->slug).'#comments');

        $v = Validator::make($request->all(), [
            'name' => ['nullable', 'string', 'max:60'],
            'body' => ['required', 'string', 'min:2', 'max:1000'],
            'company' => ['nullable', 'string'],
            't' => ['nullable', 'integer'],
        ], ['body.required' => 'Write a comment first.', 'body.min' => 'Your comment is too short.', 'body.max' => 'Please keep comments under 1000 characters.']);

        if ($v->fails()) {
            return $back->withErrors($v)->withInput();
        }
        $data = $v->validated();

        // Bots: they fill the hidden field or submit instantly. Real visitors do neither.
        if (filled($data['company'] ?? null) || ! isset($data['t']) || now()->timestamp - (int) $data['t'] < 3) {
            return $back->with('comment_status', 'Comment posted.');
        }

        if (! Staff::is($request->user()) && (preg_match(self::LINK_PATTERN, $data['body']) || preg_match(self::LINK_PATTERN, (string) ($data['name'] ?? '')))) {
            return $back->withErrors(['body' => 'Links are not allowed in comments.'])->withInput();
        }

        $fingerprint = $this->fingerprint($request);
        $duplicate = SongComment::where('song_id', $song->id)->where('fingerprint', $fingerprint)
            ->where('body', $data['body'])->where('created_at', '>=', now()->subDay())->exists();
        if ($duplicate) {
            return $back->with('comment_status', 'Comment posted.');
        }

        $staff = Staff::is($request->user());
        $pending = ! $staff && (bool) config('comments.require_approval');
        (new SongComment)->forceFill([
            'song_id' => $song->id,
            'user_id' => $request->user()?->id,
            'name' => $staff ? ($request->user()->name ?: 'Admin') : (trim((string) ($data['name'] ?? '')) ?: 'Fan'),
            'body' => trim($data['body']),
            'status' => $pending ? 'pending' : 'visible',
            'is_staff' => $staff,
            'fingerprint' => $fingerprint,
        ])->save();

        return $back->with('comment_status', $pending
            ? 'Thank you. Your comment will appear after an editor approves it.'
            : 'Comment posted.');
    }

    public function report(Request $request, SongComment $comment): RedirectResponse
    {
        $fingerprint = $this->fingerprint($request);

        if (! CommentReport::where('comment_id', $comment->id)->where('fingerprint', $fingerprint)->exists()) {
            (new CommentReport)->forceFill(['comment_id' => $comment->id, 'fingerprint' => $fingerprint])->save();
            $comment->increment('reports');
            if ($comment->reports >= (int) config('comments.report_threshold', 3) && $comment->status === 'visible') {
                $comment->forceFill(['status' => 'hidden'])->save();
            }
        }

        return redirect()->to(route('songs.show', $comment->song->slug).'#comments')
            ->with('comment_status', 'Thanks. An editor will review this comment.');
    }

    /** Staff reply. Replies sit under the top-level comment and carry the Verified badge. */
    public function reply(Request $request, SongComment $comment): RedirectResponse
    {
        abort_unless(Staff::is($request->user()), 403);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:1000']]);
        $song = Song::publiclyVisible()->whereKey($comment->song_id)->firstOrFail();

        (new SongComment)->forceFill([
            'song_id' => $song->id,
            'user_id' => $request->user()->id,
            'parent_id' => $comment->parent_id ?: $comment->id,
            'name' => $request->user()->name ?: 'Admin',
            'body' => trim($data['body']),
            'status' => 'visible',
            'is_staff' => true,
            'fingerprint' => $this->fingerprint($request),
        ])->save();

        return redirect()->to(route('songs.show', $song->slug).'#comments')->with('comment_status', 'Reply posted.');
    }

    /** Staff pin or unpin a top-level comment. Pinned comments stay at the top. */
    public function pin(Request $request, SongComment $comment): RedirectResponse
    {
        abort_unless(Staff::is($request->user()), 403);
        abort_if($comment->parent_id !== null, 422);

        $comment->forceFill(['pinned_at' => $comment->pinned_at ? null : now()])->save();

        return redirect()->to(route('songs.show', $comment->song->slug).'#comments')
            ->with('comment_status', $comment->pinned_at ? 'Comment pinned.' : 'Comment unpinned.');
    }

    private function fingerprint(Request $request): string
    {
        return hash('sha256', $request->ip().'|'.substr((string) $request->userAgent(), 0, 200).'|'.config('app.key'));
    }
}
