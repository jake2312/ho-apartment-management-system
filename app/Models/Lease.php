<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Lease extends Model
{
    use HasFactory;

    protected $fillable = [
        'tenant_id',
        'unit_id',
        'rent_amount',
        'due_day',
        'contract_months',
        'move_in_date',
        'start_date',
        'end_date',
        'deposit',
        'status',
        'alert_days_before',
        'alert_on_due',
        'alert_days_overdue',
        'ended_at',
        'ended_by',
        'notes',
    ];

    protected $casts = [
        'rent_amount' => 'decimal:2',
        'deposit' => 'decimal:2',
        'move_in_date' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'ended_at' => 'date',
        'alert_on_due' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function alertLogs(): HasMany
    {
        return $this->hasMany(AlertLog::class);
    }

    public function outstandingBalance(): float
    {
        return (float) $this->invoices()->sum('amount') - (float) $this->payments()->sum('amount');
    }

    public function dueDateForMonth(Carbon $month): Carbon
    {
        $day = min($this->due_day, $month->daysInMonth);

        return $month->copy()->startOfMonth()->day($day);
    }
}
