<?php

namespace App\Filament\Resources\Leads\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use App\Models\User;

class LeadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            TextInput::make('client_name')
                ->required(),

            TextInput::make('contact')
                ->required(),

            TextInput::make('service_type')
                ->required(),

            TextInput::make('estimated_amount')
                ->label('Estimated Amount')
                ->numeric()
                ->required()
                ->prefix('₹')
                ->step(0.01),

            // ✅ Only ONE assigned_to field
            Select::make('assigned_to')
                ->label('Assign To')
                ->options(User::role('Staff')->pluck('name', 'id'))
                ->visible(fn () => auth()->user()?->hasRole('Admin'))
                ->searchable(),

            Select::make('status')
                ->options([
                    'new' => 'New',
                    'in_progress' => 'In Progress',
                    'closed' => 'Closed',
                ])
                ->default('new')
                ->required(),
        ]);
    }
}