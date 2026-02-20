<?php

namespace App\Filament\Resources\Invoices\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        $user = auth()->user();

        return $schema
            ->components([
                Select::make('lead_id')
                    ->relationship(
                        'lead',
                        'client_name',
                        modifyQueryUsing: function (Builder $query) use ($user) {
                            // Staff can only see their assigned leads
                            if ($user?->hasRole('Staff')) {
                                $query->where('assigned_to', $user->id);
                            }
                        }
                    )
                    ->required()
                    ->searchable()
                    ->preload(),

                TextInput::make('service_amount')
                    ->label('Service Amount')
                    ->required()
                    ->numeric()
                    ->prefix('₹')
                    ->step(0.01),

                DatePicker::make('due_date')
                    ->label('Due Date')
                    ->required()
                    ->default(now()->addDays(30))
                    ->displayFormat('d/m/Y'),

                // Hidden fields - will be auto-generated/calculated
                TextInput::make('invoice_number')
                    ->disabled()
                    ->dehydrated()
                    ->visible(fn ($record) => $record !== null),

                TextInput::make('status')
                    ->disabled()
                    ->dehydrated()
                    ->visible(fn ($record) => $record !== null),

                TextInput::make('total_paid')
                    ->disabled()
                    ->dehydrated()
                    ->visible(fn ($record) => $record !== null),

                TextInput::make('outstanding_balance')
                    ->disabled()
                    ->dehydrated()
                    ->visible(fn ($record) => $record !== null),
            ]);
    }
}
