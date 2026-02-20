<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Invoice;
use Filament\Resources\Pages\CreateRecord;

class CreateInvoice extends CreateRecord
{
    protected static string $resource = InvoiceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Auto-generate invoice number
        $nextId = (Invoice::max('id') ?? 0) + 1;
        $data['invoice_number'] = 'INV-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);

        // Set default values
        $data['status'] = 'Pending';
        $data['total_paid'] = 0;
        $data['outstanding_balance'] = $data['service_amount'] ?? 0;

        return $data;
    }
}
