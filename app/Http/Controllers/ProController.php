<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\ArtistClaim;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProController extends Controller
{
    public const MAX_PENDING = 3;

    public function index(): View
    {
        return view('pro.index');
    }

    public function claimForm(Request $request): View
    {
        $claims = ArtistClaim::with('artist')->where('user_id', $request->user()->id)->latest()->get();

        return view('pro.claim', compact('claims'));
    }

    public function claimStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'artist_name' => ['required', 'string', 'max:120'],
            'role' => ['required', Rule::in(['artist', 'manager', 'label'])],
            'proof_url' => ['required', 'url:http,https', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'message' => ['nullable', 'string', 'max:1000'],
            'authority' => ['accepted'],
        ], [
            'authority.accepted' => 'Please confirm that you are this artist or are allowed to represent them.',
            'proof_url.url' => 'Enter a full link starting with https://',
        ]);

        $user = $request->user();

        $pending = ArtistClaim::where('user_id', $user->id)->where('status', 'pending')->count();
        if ($pending >= self::MAX_PENDING) {
            return back()->withInput()->withErrors(['artist_name' => 'You already have '.self::MAX_PENDING.' claims waiting for review. Please wait for them to be reviewed.']);
        }

        $artist = Artist::query()->where('normalized_name', Artist::normalize($data['artist_name']))->first();

        if ($artist && $artist->claimed_by) {
            return back()->withInput()->withErrors(['artist_name' => 'This profile has already been claimed. If that is a mistake, contact us through the corrections page.']);
        }
        if ($artist && ArtistClaim::where('user_id', $user->id)->where('artist_id', $artist->id)->where('status', 'pending')->exists()) {
            return back()->withInput()->withErrors(['artist_name' => 'You already sent a claim for this artist. It is waiting for review.']);
        }

        $claim = new ArtistClaim;
        $claim->forceFill([
            'user_id' => $user->id,
            'artist_id' => $artist?->id,
            'artist_name' => $artist?->name ?? trim($data['artist_name']),
            'role' => $data['role'],
            'proof_url' => $data['proof_url'],
            'phone' => $data['phone'] ?? null,
            'message' => $data['message'] ?? null,
            'status' => 'pending',
        ])->save();

        AuditLogger::record('claim.created', $claim);

        return redirect()->route('pro.claim')->with('status', 'Thank you. We will review your claim and the proof link you sent.');
    }
}
