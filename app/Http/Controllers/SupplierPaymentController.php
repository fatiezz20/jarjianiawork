<?php

namespace App\Http\Controllers;

use App\Models\FicheActivites;
use App\Models\Groupe;
use App\Models\Intervenant;
use App\Models\SupplierPayment;
use App\Models\Transport;
use App\Models\Voyage;
use App\Models\VoyageHotel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'voyage_id' => ['nullable', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()],
            'groupe_id' => ['nullable', 'uuid', Rule::exists('groupes', 'id')->withoutTrashed()],
            'service_type' => ['nullable', Rule::in(array_keys(SupplierPayment::SERVICE_TYPES))],
            'payment_status' => ['nullable', Rule::in(array_keys(SupplierPayment::PAYMENT_STATUSES))],
        ]);

        $user = auth()->user();
        $isDestinationScoped = $user?->isScopedByDestination() ?? false;
        if ($isDestinationScoped && isset($filters['voyage_id'])
            && ! Voyage::query()->whereKey($filters['voyage_id'])
                ->whereIn('destination_id', $user->destinationIds())
                ->exists()) {
            abort(404);
        }

        $payments = SupplierPayment::query()
            ->with(['voyage', 'groupe'])
            ->when($isDestinationScoped, function ($query) use ($user): void {
                $query->where(function ($query): void {
                    $query->whereNotNull('voyage_id')->orWhereNotNull('groupe_id');
                })
                    ->where(function ($query) use ($user): void {
                        $query->whereNull('voyage_id')
                            ->orWhereHas('voyage',
                                fn ($voyage) => $voyage->whereIn('destination_id', $user->destinationIds()));
                    })
                    ->where(function ($query) use ($user): void {
                        $query->whereNull('groupe_id')
                            ->orWhereHas('groupe.voyage',
                                fn ($voyage) => $voyage->whereIn('destination_id', $user->destinationIds()));
                    });
            })
            ->when($filters['voyage_id'] ?? null, fn ($query, string $id) => $query->where('voyage_id', $id))
            ->when($filters['groupe_id'] ?? null, fn ($query, string $id) => $query->where('groupe_id', $id))
            ->when($filters['service_type'] ?? null, fn ($query, string $type) => $query->where('service_type', $type))
            ->when($filters['payment_status'] ?? null, fn ($query, string $status) => $query->where('payment_status', $status))
            ->latest('due_date')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $voyages = Voyage::query()
            ->when($isDestinationScoped,
                fn ($query) => $query->whereIn('destination_id', $user->destinationIds()))
            ->orderBy('nom')
            ->get(['id', 'nom']);
        $groupes = $filters['voyage_id'] ?? null
            ? Groupe::query()->where('voyage_id', $filters['voyage_id'])->orderBy('nom')->get(['id', 'nom', 'voyage_id'])
            : collect();

        return view('supplier-payments.index', compact('filters', 'groupes', 'payments', 'voyages'));
    }

    public function create(Request $request): View
    {
        $payment = new SupplierPayment([
            'payment_status' => 'en_attente',
            'contract_status' => 'non_signe',
            'currency' => 'MAD',
        ]);

        return view('supplier-payments.create', [
            'payment' => $payment,
            'sources' => $this->sources(),
            'voyages' => Voyage::query()->orderBy('nom')->get(['id', 'nom']),
            'groupes' => Groupe::query()->orderBy('nom')->get(['id', 'nom', 'voyage_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayment($request);
        $this->storeFiles($request, $validated);

        $payment = SupplierPayment::create($validated);

        if ($payment->groupe_id !== null) {
            $groupe = Groupe::query()->find($payment->groupe_id);
            if ($groupe && $payment->voyage_id === null) {
                $payment->update(['voyage_id' => $groupe->voyage_id]);
            }
        }

        return redirect()
            ->route('supplier-payments.index')
            ->with('success', 'Le paiement fournisseur a été ajouté.');
    }

    public function edit(SupplierPayment $supplierPayment): View
    {
        $supplierPayment->load(['voyage', 'groupe']);

        return view('supplier-payments.edit', [
            'payment' => $supplierPayment,
            'sources' => $this->sources(),
            'voyages' => Voyage::query()->orderBy('nom')->get(['id', 'nom']),
            'groupes' => Groupe::query()->orderBy('nom')->get(['id', 'nom', 'voyage_id']),
        ]);
    }

    public function show(SupplierPayment $supplierPayment): View
    {
        $this->ensureDestinationScope($supplierPayment);
        $supplierPayment->load(['voyage', 'groupe']);

        $documents = collect([
            'invoice_path' => ['label' => 'Facture fournisseur', 'icon' => 'receipt_long'],
            'contract_path' => ['label' => 'Contrat', 'icon' => 'description'],
            'receipt_path' => ['label' => 'Reçu / preuve de paiement', 'icon' => 'payments'],
        ])
            ->map(fn (array $meta, string $field): array => [
                ...$meta,
                'path' => $supplierPayment->{$field},
                'url' => $supplierPayment->{$field}
                    ? route('supplier-payments.document', [$supplierPayment, $field])
                    : null,
            ]);

        return view('supplier-payments.show', compact('documents', 'supplierPayment'));
    }

    public function document(Request $request, SupplierPayment $supplierPayment, string $field): StreamedResponse
    {
        $this->ensureDestinationScope($supplierPayment);
        abort_unless(in_array($field, ['invoice_path', 'contract_path', 'receipt_path'], true), 404);

        $path = $supplierPayment->{$field};
        abort_unless(is_string($path) && $path !== '' && Storage::disk('local')->exists($path), 404);

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $labels = [
            'invoice_path' => 'facture',
            'contract_path' => 'contrat',
            'receipt_path' => 'recu',
        ];
        $filename = Str::slug($supplierPayment->supplier_name.'-'.$labels[$field]).'.'.$extension;
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        $mimeType = match ($extension) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => 'application/octet-stream',
        };

        return Storage::disk('local')->response(
            $path,
            $filename,
            [
                'Content-Type' => $mimeType,
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            ],
            $disposition
        );
    }

    public function update(Request $request, SupplierPayment $supplierPayment): RedirectResponse
    {
        $validated = $this->validatePayment($request, $supplierPayment);
        $this->storeFiles($request, $validated);

        foreach (['invoice_path', 'contract_path', 'receipt_path'] as $field) {
            if (! array_key_exists($field, $validated)) {
                continue;
            }

            $oldPath = $supplierPayment->{$field};
            if (is_string($oldPath) && $oldPath !== '') {
                Storage::disk('local')->delete($oldPath);
            }
        }

        $supplierPayment->update($validated);

        if ($supplierPayment->groupe_id !== null) {
            $groupe = Groupe::query()->find($supplierPayment->groupe_id);
            if ($groupe && $supplierPayment->voyage_id !== $groupe->voyage_id) {
                $supplierPayment->update(['voyage_id' => $groupe->voyage_id]);
            }
        }

        return redirect()
            ->route('supplier-payments.index')
            ->with('success', 'Le paiement fournisseur a été modifié.');
    }

    public function destroy(SupplierPayment $supplierPayment): RedirectResponse
    {
        foreach (['invoice_path', 'contract_path', 'receipt_path'] as $field) {
            $path = $supplierPayment->{$field};
            if (is_string($path) && $path !== '') {
                Storage::disk('local')->delete($path);
            }
        }

        $supplierPayment->delete();

        return redirect()
            ->route('supplier-payments.index')
            ->with('success', 'Le paiement fournisseur a été supprimé.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayment(Request $request, ?SupplierPayment $payment = null): array
    {
        $validated = $request->validate([
            'service_type' => ['required', Rule::in(array_keys(SupplierPayment::SERVICE_TYPES))],
            'service_name' => ['nullable', 'string', 'max:255', Rule::requiredIf($request->input('service_type') !== 'autre')],
            'custom_service_name' => ['nullable', 'string', 'max:255', Rule::requiredIf($request->input('service_type') === 'autre')],
            'supplier_name' => ['required', 'string', 'max:255'],
            'source_type' => ['nullable', 'string', 'max:32'],
            'source_id' => ['nullable', 'string', 'max:36'],
            'voyage_id' => ['nullable', 'uuid', Rule::exists('voyages', 'id')->withoutTrashed()],
            'groupe_id' => ['nullable', 'uuid', Rule::exists('groupes', 'id')->withoutTrashed()],
            'group_date' => ['nullable', 'date'],
            'city' => ['nullable', 'string', 'max:150'],
            'payment_type' => ['required', Rule::in(array_keys(SupplierPayment::PAYMENT_TYPES))],
            'amount' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'due_date' => ['nullable', 'date'],
            'paid_date' => ['nullable', 'date'],
            'payment_status' => ['required', Rule::in(array_keys(SupplierPayment::PAYMENT_STATUSES))],
            'contract_status' => ['required', Rule::in(array_keys(SupplierPayment::CONTRACT_STATUSES))],
            'signature_date' => ['nullable', 'date'],
            'invoice' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'contract' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'notes' => ['nullable', 'string', 'max:6000'],
        ]);

        unset($validated['invoice'], $validated['contract'], $validated['receipt']);
        $customServiceName = $validated['custom_service_name'] ?? null;
        unset($validated['custom_service_name']);

        if ($request->input('service_type') === 'autre' && is_string($customServiceName)) {
            $validated['service_name'] = $customServiceName;
        }

        if ($payment === null || $request->hasFile('invoice')) {
            // stored in storeFiles()
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function storeFiles(Request $request, array &$validated): void
    {
        foreach (['invoice' => 'invoice_path', 'contract' => 'contract_path', 'receipt' => 'receipt_path'] as $field => $column) {
            if (! $request->hasFile($field)) {
                continue;
            }

            $path = $request->file($field)->store("supplier-payments/{$column}", 'local');
            if (! is_string($path) || $path === '') {
                throw new RuntimeException("Impossible d’enregistrer le document {$field}.");
            }
            $validated[$column] = $path;
        }
    }

    /**
     * @return array<int, array{key: string, service_type: string, service_name: string, supplier_name: string, source_type: string, source_id: string, voyage_id: ?string, groupe_id: ?string, group_date: ?string, city: ?string, currency: ?string}>
     */
    private function sources(): array
    {
        $sources = [];

        foreach (VoyageHotel::query()->with(['hotel', 'voyage'])->get() as $stay) {
            if (! $stay->hotel || ! $stay->voyage) {
                continue;
            }

            $sources[] = [
                'key' => 'hotel:'.$stay->id,
                'service_type' => 'hotel',
                'service_name' => $stay->hotel->nom,
                'supplier_name' => $stay->hotel->nom,
                'source_type' => 'hotel',
                'source_id' => (string) $stay->id,
                'voyage_id' => $stay->voyage_id,
                'groupe_id' => null,
                'group_date' => null,
                'city' => $stay->hotel->ville,
                'currency' => null,
            ];
        }

        foreach (Transport::query()->with(['transporteur', 'groupe.voyage', 'zones'])->get() as $transport) {
            $group = $transport->groupe;
            $firstZone = $transport->zones->first();

            $sources[] = [
                'key' => 'transport:'.$transport->id,
                'service_type' => 'transport',
                'service_name' => $transport->transporteur?->nom ?? 'Transport',
                'supplier_name' => $transport->transporteur?->nom ?? '',
                'source_type' => 'transport',
                'source_id' => (string) $transport->id,
                'voyage_id' => $group?->voyage_id,
                'groupe_id' => $transport->groupe_id,
                'group_date' => $transport->date_debut?->toDateString(),
                'city' => $firstZone?->ville ?: $firstZone?->pays,
                'currency' => $transport->devise,
            ];
        }

        foreach (Intervenant::query()->with('groupe.voyage')->get() as $intervenant) {
            $sources[] = [
                'key' => 'intervenant:'.$intervenant->id,
                'service_type' => $intervenant->type === 'guide' ? 'guide' : 'accompagnateur',
                'service_name' => $intervenant->nom,
                'supplier_name' => $intervenant->nom,
                'source_type' => 'intervenant',
                'source_id' => (string) $intervenant->id,
                'voyage_id' => $intervenant->groupe?->voyage_id,
                'groupe_id' => $intervenant->groupe_id,
                'group_date' => $intervenant->date_debut?->toDateString(),
                'city' => $intervenant->ville ?: $intervenant->pays,
                'currency' => $intervenant->devise,
            ];
        }

        foreach (FicheActivites::query()->with(['groupe.voyage', 'entrees'])->get() as $fiche) {
            $sources[] = [
                'key' => 'activite:'.$fiche->id,
                'service_type' => 'activite',
                'service_name' => $fiche->categorie ? SupplierPayment::SERVICE_TYPES['activite'] : 'Activité',
                'supplier_name' => '',
                'source_type' => 'activite',
                'source_id' => (string) $fiche->id,
                'voyage_id' => $fiche->groupe?->voyage_id,
                'groupe_id' => $fiche->groupe_id,
                'group_date' => $fiche->groupe?->date_depart?->toDateString(),
                'city' => $fiche->pays,
                'currency' => $fiche->devise,
            ];
        }

        $sources[] = [
            'key' => 'autre',
            'service_type' => 'autre',
            'service_name' => '',
            'supplier_name' => '',
            'source_type' => null,
            'source_id' => null,
            'voyage_id' => null,
            'groupe_id' => null,
            'group_date' => null,
            'city' => null,
            'currency' => null,
        ];

        return $sources;
    }

    private function ensureDestinationScope(SupplierPayment $payment): void
    {
        $user = auth()->user();
        if (! $user?->isScopedByDestination()) {
            return;
        }

        $destinationIds = $user->destinationIds();
        $voyageIsAccessible = $payment->voyage_id === null
            || $payment->voyage()->whereIn('destination_id', $destinationIds)->exists();
        $groupIsAccessible = $payment->groupe_id === null
            || $payment->groupe()->whereHas('voyage',
                fn ($query) => $query->whereIn('destination_id', $destinationIds))->exists();
        $hasAssociatedTravel = $payment->voyage_id !== null || $payment->groupe_id !== null;

        abort_unless($hasAssociatedTravel && $voyageIsAccessible && $groupIsAccessible, 404);
    }
}
