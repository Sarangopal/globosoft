<?php

namespace App\Filament\Resources\Leads;

use App\Filament\Resources\Leads\Pages\CreateLead;
use App\Filament\Resources\Leads\Pages\EditLead;
use App\Filament\Resources\Leads\Pages\ListLeads;
use App\Filament\Resources\Leads\Schemas\LeadForm;
use App\Filament\Resources\Leads\Tables\LeadsTable;
use App\Models\Lead;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class LeadResource extends Resource
{
    protected static ?string $model = Lead::class;

    protected static ?string $recordTitleAttribute = 'client_name';

    public static function form(Schema $schema): Schema
    {
        return LeadForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LeadsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLeads::route('/'),
            'create' => CreateLead::route('/create'),
            'edit' => EditLead::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if ($user?->hasRole('Staff')) {
            return $query->where('assigned_to', $user->id);
        }

        return $query;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->hasRole('Admin');
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->hasRole('Admin');
    }

    public static function mutateFormDataBeforeCreate(array $data): array
{
    if (auth()->user()->hasRole('Staff')) {
        $data['assigned_to'] = auth()->id();
    }

    return $data;
}

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->hasAnyRole(['Admin', 'Staff']);
    }

    public static function canEdit(Model $record): bool
{
    $user = auth()->user();

    if ($user->hasRole('Admin')) {
        return true;
    }

    if ($user->hasRole('Staff')) {
        return $record->assigned_to === $user->id;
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
        return $record->assigned_to === $user->id;
    }

    return false;
}

}