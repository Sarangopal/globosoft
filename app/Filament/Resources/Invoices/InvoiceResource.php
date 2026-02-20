<?php

namespace App\Filament\Resources\Invoices;

use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\EditInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Schemas\InvoiceForm;
use App\Filament\Resources\Invoices\Tables\InvoicesTable;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $recordTitleAttribute = 'invoice_number';

    public static function form(Schema $schema): Schema
    {
        return InvoiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InvoicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'create' => CreateInvoice::route('/create'),
            'edit' => EditInvoice::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        // Staff can only see invoices for their assigned leads
        if ($user?->hasRole('Staff')) {
            return $query->whereHas('lead', function (Builder $q) use ($user) {
                $q->where('assigned_to', $user->id);
            });
        }

        return $query; // Admin sees all
    }

    public static function canEdit(Model $record): bool
    {
        $user = auth()->user();

        if ($user->hasRole('Admin')) {
            return true;
        }

        if ($user->hasRole('Staff')) {
            // Staff can only edit invoices for their assigned leads
            return $record->lead->assigned_to === $user->id;
        }

        return false;
    }

    public static function canView(Model $record): bool
    {
        $user = auth()->user();

        if ($user->hasRole('Admin')) {
            return true;
        }

        if ($user->hasRole('Staff')) {
            // Staff can only view invoices for their assigned leads
            return $record->lead->assigned_to === $user->id;
        }

        return false;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasAnyRole(['Admin', 'Staff']);
    }
}