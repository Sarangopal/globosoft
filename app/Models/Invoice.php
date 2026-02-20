<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

use App\Models\Lead;
use App\Models\Payment;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'invoice_number',
        'service_amount',
        'due_date',
        'status',
        'total_paid',
        'outstanding_balance',
    ];

    protected $casts = [
        'service_amount' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'outstanding_balance' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function recalculateTotals(): void
    {
        $totalPaid = $this->payments()->sum('amount');

        $this->total_paid = $totalPaid;
        $this->outstanding_balance = $this->service_amount - $totalPaid;

        if ($this->outstanding_balance <= 0) {
            $this->status = 'Paid';
        } elseif (now()->gt($this->due_date)) {
            $this->status = 'Overdue';
        } else {
            $this->status = 'Pending';
        }

        $this->save();
    }
}