<?php

namespace App\Http\Controllers;

use App\Models\Recu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecuController extends Controller
{
    public function index(): View
    {
        $recus = auth()->user()->recus()->withCount('depenses')->latest()->get();

        return view('recus.index', compact('recus'));
    }

    public function create(): View
    {
        return view('recus.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'texte_source' => 'required|string|min:10|max:5000',
        ]);

        $recu = auth()->user()->recus()->create([
            'texte_source' => $validated['texte_source'],
        ]);

        return redirect()->route('recus.show', $recu)
            ->with('success', 'Reçu en cours de traitement.');
    }

    public function show(Recu $recu): View
    {
        $this->authorize('view', $recu);

        $recu->load('depenses');

        return view('recus.show', compact('recu'));
    }

    public function destroy(Recu $recu): RedirectResponse
    {
        $this->authorize('delete', $recu);

        $recu->delete();

        return redirect()->route('recus.index')
            ->with('success', 'Reçu supprimé.');
    }
}
