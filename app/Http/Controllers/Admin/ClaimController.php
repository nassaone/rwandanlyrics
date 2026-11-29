<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PublicationStatus;
use App\Http\Controllers\Controller;
use App\Models\Artist;
use App\Models\ArtistClaim;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClaimController extends Controller
{
    public function index(): View
    {
        $claims = ArtistClaim::with(['user', 'artist'])
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest()->paginate(30);

        return view('admin.claims.index', compact('claims'));
    }

    public function approve(Request $request, ArtistClaim $claim): RedirectResponse
    {
        if (! $claim->isPending()) {
            return back()->withErrors(['claim' => 'This claim was already reviewed.']);
        }

        $error = null;
        DB::transaction(function () use ($request, $claim, &$error) {
            $artist = $claim->artist
                ?? Artist::query()->where('normalized_name', Artist::normalize($claim->artist_name))->first()
                ?? Artist::create(['name' => $claim->artist_name, 'status' => PublicationStatus::Draft, 'verification_status' => 'unverified']);

            if ($artist->claimed_by && (int) $artist->claimed_by !== (int) $claim->user_id) {
                $error = 'This artist is already claimed by another account.';

                return;
            }

            $artist->forceFill(['claimed_by' => $claim->user_id, 'claimed_at' => now(), 'status' => PublicationStatus::Published]);
            if ($artist->published_at === null || $artist->published_at->isFuture()) {
                $artist->published_at = now();
            }
            $artist->save();

            $claim->forceFill([
                'status' => 'approved', 'artist_id' => $artist->id,
                'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
            ])->save();

            $owner = $claim->user;
            if ($owner && ! $owner->atLeast(\App\Enums\Role::Contributor)) {
                $owner->forceFill(['role' => \App\Enums\Role::Contributor])->save();
            }

            AuditLogger::record('claim.approved', $claim);
        });

        return $error
            ? back()->withErrors(['claim' => $error])
            : back()->with('status', 'Claim approved. The artist profile now belongs to that account.');
    }

    public function reject(Request $request, ArtistClaim $claim): RedirectResponse
    {
        $data = $request->validate(['review_note' => ['nullable', 'string', 'max:500']]);

        if (! $claim->isPending()) {
            return back()->withErrors(['claim' => 'This claim was already reviewed.']);
        }

        $claim->forceFill([
            'status' => 'rejected', 'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => $request->user()->id, 'reviewed_at' => now(),
        ])->save();
        AuditLogger::record('claim.rejected', $claim);

        return back()->with('status', 'Claim rejected.');
    }
}
