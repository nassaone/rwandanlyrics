<?php

namespace App\Http\Controllers;

use App\Models\CommentReport;
use App\Models\Song;
use App\Models\SongComment;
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

        if (preg_match(self::LINK_PATTERN, $data['body']) || preg_match(self::LINK_PATTERN, (string) ($data['name'] ?? ''))) {
            return $back->withErrors(['body' => 'Links are not allowed in comments.'])->withInput();
        }

        $fingerprint = $this->fingerprint($request);
        $duplicate = SongComment::where('song_id', $song->id)->where('fingerprint', $fingerprint)
            ->where('body', $data['body'])->where('created_at', '>=', now()->subDay())->exists();
        if ($duplicate) {
            return $back->with('comment_status', 'Comment posted.');
        }

        $pending = (bool) config('comments.require_approval');
        (new SongComment)->forceFill([
            'song_id' => $song->id,
            'user_id' => $request->user()?->id,
            'name' => trim((string) ($data['name'] ?? '')) ?: 'Fan',
            'body' => trim($data['body']),
            'status' => $pending ? 'pending' : 'visible',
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

    private function fingerprint(Request $request): string
    {
        return hash('sha256', $request->ip().'|'.substr((string) $request->userAgent(), 0, 200).'|'.config('app.key'));
    }
}
