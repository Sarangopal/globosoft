<?php

namespace App\Filament\Widgets;

use App\Models\Invoice;
use App\Models\Lead;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $user = auth()->user();
        
        // Get leads count based on role
        $leadsQuery = Lead::query();
        if ($user->hasRole('Staff')) {
            $leadsQuery->where('assigned_to', $user->id);
        }
        $leadsCount = $leadsQuery->count();
        
        // Get invoices count based on role
        $invoicesQuery = Invoice::query();
        if ($user->hasRole('Staff')) {
            $invoicesQuery->whereHas('lead', function ($q) use ($user) {
                $q->where('assigned_to', $user->id);
            });
        }
        $invoicesCount = $invoicesQuery->count();
        
        // Get pending invoices
        $pendingInvoices = $invoicesQuery->clone()->where('status', 'Pending')->count();
        
        // Get overdue invoices
        $overdueInvoices = $invoicesQuery->clone()->where('status', 'Overdue')->count();
        
        return [
            Stat::make('Total Leads', $leadsCount)
                ->description('All leads')
                ->descriptionIcon('heroicon-o-user-group')
                ->color('success'),
            
            Stat::make('Total Invoices', $invoicesCount)
                ->description('All invoices')
                ->descriptionIcon('heroicon-o-document-text')
                ->color('info'),
            
            Stat::make('Pending Invoices', $pendingInvoices)
                ->description('Awaiting payment')
                ->descriptionIcon('heroicon-o-clock')
                ->color('warning'),
            
            Stat::make('Overdue Invoices', $overdueInvoices)
                ->description('Past due date')
                ->descriptionIcon('heroicon-o-exclamation-triangle')
                ->color('danger'),
        ];
    }
}
