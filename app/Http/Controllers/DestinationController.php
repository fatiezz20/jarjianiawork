<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DestinationController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $destinations = Destination::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn ($query) => $query->whereIn('id', $user->destinationIds()))
            ->orderBy('nom')
            ->get();

        return view('destinations.index', compact('destinations'));
    }

    public function create(): View
    {
        return view('destinations.create', ['destination' => new Destination]);
    }

    public function edit(Destination $destination): View
    {
        return view('destinations.edit', compact('destination'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $validated['slug'] = $this->uniqueSlug($validated['nom']);

        Destination::create($validated);

        return redirect()
            ->route('destinations.index')
            ->with('success', 'La destination a été ajoutée.');
    }

    public function update(Request $request, Destination $destination): RedirectResponse
    {
        $validated = $request->validate($this->rules($destination));
        $validated['slug'] = $this->uniqueSlug($validated['nom'], $destination);
        $destination->update($validated);

        return redirect()
            ->route('destinations.index')
            ->with('success', 'La destination a été modifiée.');
    }

    public function destroy(Destination $destination): RedirectResponse
    {
        $destination->delete();

        return redirect()
            ->route('destinations.index')
            ->with('success', 'La destination a été supprimée.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?Destination $destination = null): array
    {
        $nomRule = Rule::unique('destinations', 'nom');

        if ($destination !== null) {
            $nomRule->ignore($destination);
        }

        return [
            'nom' => ['required', 'string', 'max:255', $nomRule],
        ];
    }

    private function uniqueSlug(string $nom, ?Destination $destination = null): string
    {
        $base = Str::slug($nom);
        $slug = $base;
        $suffix = 2;

        while (Destination::query()
            ->where('slug', $slug)
            ->when($destination, fn ($query) => $query->whereKeyNot($destination->id))
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
