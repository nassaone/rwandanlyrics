<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SongMeaning;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MeaningController extends Controller
{
    public function index(): View
    {
        $pending = SongMeaning::with('song')->where('status', 'pending')->latest('id')->limit(100)->get();
        $approved = SongMeaning::with('song')->where('status', 'approved')->latest('id')->limit(50)->get();

        return view('admin.meanings.index', compact('pending', 'approved'));
    }

    public function approve(SongMeaning $meaning): RedirectResponse
    {
        $meaning->forceFill(['status' => 'approved'])->save();

        return back()->with('status', 'Meaning published.');
    }

    public function destroy(SongMeaning $meaning): RedirectResponse
    {
        $meaning->delete();

        return back()->with('status', 'Meaning removed.');
    }
}
