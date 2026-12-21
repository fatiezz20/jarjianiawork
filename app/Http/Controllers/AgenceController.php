<?php

namespace App\Http\Controllers;

use App\Models\Agence;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AgenceController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $agences = Agence::query()
            ->when(app()->environment(['local', 'testing']) === false && $user?->isScopedByDestination(),
                fn (Builder $query) => $query->whereHas('voyages',
                    fn (Builder $voyage) => $voyage->whereIn('destination_id', $user->destinationIds())))
            ->orderBy('nom')
            ->get();

        return view('agences.index', compact('agences'));
    }

    public function create(): View
    {
        return view('agences.create', ['agence' => new Agence]);
    }

    public function edit(Agence $agence): View
    {
        return view('agences.edit', compact('agence'));
    }

    public function store(Request $request): RedirectResponse
    {
        Agence::create($request->validate($this->rules()));

        return redirect()
            ->route('agences.index')
            ->with('success', 'L’agence a été ajoutée.');
    }

    public function update(Request $request, Agence $agence): RedirectResponse
    {
        $agence->update($request->validate($this->rules()));

        return redirect()
            ->route('agences.index')
            ->with('success', 'L’agence a été modifiée.');
    }

    public function destroy(Agence $agence): RedirectResponse
    {
        $agence->delete();

        return redirect()
            ->route('agences.index')
            ->with('success', 'L’agence a été supprimée.');
    }

    /**
     * @return array<string, array<int, string|Rule>>
     */
    private function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:255'],
            'responsable' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'telephone' => ['nullable', 'string', 'max:255'],
            'ville' => ['nullable', 'string', 'max:255'],
            'pays' => ['nullable', 'string', 'max:255'],
            'adresse' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'statut' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }
}
