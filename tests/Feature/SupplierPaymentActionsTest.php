<?php

namespace Tests\Feature;

use App\Models\SupplierPayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupplierPaymentActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_pages_and_custom_service_are_available(): void
    {
        $this->get(route('supplier-payments.index'))
            ->assertOk()
            ->assertSeeText('Paiements fournisseurs')
            ->assertSeeText('Ajouter un paiement');

        $this->get(route('supplier-payments.create'))
            ->assertOk()
            ->assertSeeText('Nom du service')
            ->assertSeeText('Facture fournisseur')
            ->assertSeeText('Contrat')
            ->assertSeeText('Reçu / preuve de paiement')
            ->assertSee('id="service_type"', false)
            ->assertSee('id="source_key"', false)
            ->assertSee('id="custom_service_name"', false);
    }

    public function test_store_creates_a_custom_supplier_payment_with_documents(): void
    {
        Storage::fake('local');

        $response = $this->post(route('supplier-payments.store'), [
            'service_type' => 'autre',
            'custom_service_name' => 'Restaurant des Jardins',
            'supplier_name' => 'Restaurant Atlas',
            'city' => 'Marrakech',
            'payment_type' => 'acompte',
            'amount' => '1250.50',
            'currency' => 'MAD',
            'due_date' => '2026-12-30',
            'paid_date' => '2026-12-29',
            'payment_status' => 'programme',
            'paid_date' => '2026-12-29',
            'contract_status' => 'en_attente_signature',
            'invoice' => UploadedFile::fake()->create('facture.pdf', 10, 'application/pdf'),
            'contract' => UploadedFile::fake()->create('contrat.pdf', 10, 'application/pdf'),
            'receipt' => UploadedFile::fake()->create('recu.pdf', 10, 'application/pdf'),
            'notes' => 'Paiement du dîner de groupe.',
        ]);

        $response->assertRedirect(route('supplier-payments.index'))
            ->assertSessionHas('success', 'Le paiement fournisseur a été ajouté.');

        $this->assertDatabaseHas('supplier_payments', [
            'service_type' => 'autre',
            'service_name' => 'Restaurant des Jardins',
            'supplier_name' => 'Restaurant Atlas',
            'city' => 'Marrakech',
            'payment_type' => 'acompte',
            'amount' => '1250.50',
            'currency' => 'MAD',
            'payment_status' => 'programme',
        ]);

        $payment = SupplierPayment::query()->firstOrFail();
        Storage::disk('local')->assertExists($payment->invoice_path);
        Storage::disk('local')->assertExists($payment->contract_path);
        Storage::disk('local')->assertExists($payment->receipt_path);
    }

    public function test_store_rejects_missing_required_payment_fields(): void
    {
        $this->from(route('supplier-payments.create'))
            ->post(route('supplier-payments.store'), [])
            ->assertRedirect(route('supplier-payments.create'))
            ->assertSessionHasErrors([
                'service_type',
                'service_name',
                'supplier_name',
                'payment_type',
                'amount',
                'currency',
                'payment_status',
                'contract_status',
            ]);

        $this->assertDatabaseCount('supplier_payments', 0);
    }

    public function test_show_and_document_routes_expose_invoice_contract_and_receipt(): void
    {
        Storage::fake('local');

        $paths = [
            'invoice_path' => 'supplier-payments/invoice/facture.pdf',
            'contract_path' => 'supplier-payments/contract/contrat.pdf',
            'receipt_path' => 'supplier-payments/receipt/recu.pdf',
        ];

        $payment = SupplierPayment::create([
            'service_type' => 'hotel',
            'service_name' => 'Hotel Atlas',
            'supplier_name' => 'Atlas Hotel',
            'payment_type' => 'solde',
            'amount' => '2500',
            'currency' => 'MAD',
            'payment_status' => 'paye',
            'contract_status' => 'signe_cachete',
            ...$paths,
        ]);

        foreach ($paths as $path) {
            Storage::disk('local')->put($path, '%PDF-1.4 test');
        }

        $this->get(route('supplier-payments.show', $payment))
            ->assertOk()
            ->assertSeeText('Documents du paiement')
            ->assertSeeText('Facture fournisseur')
            ->assertSeeText('Contrat')
            ->assertSeeText('Reçu / preuve de paiement');

        foreach (array_keys($paths) as $field) {
            $this->get(route('supplier-payments.document', [$payment, $field]))
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');

            $this->get(route('supplier-payments.document', [
                'supplier_payment' => $payment,
                'field' => $field,
                'download' => 1,
            ]))
                ->assertOk()
                ->assertHeader('Content-Disposition');
        }
    }
}
