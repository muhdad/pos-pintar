<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePayroll extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'employee_id',
        'period_month',
        'daily_rate',
        'days_worked',
        'bonus',
        'deduction',
        'total_salary',
        'status',
        'paid_at',
        'cashflow_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'daily_rate' => 'decimal:2',
            'days_worked' => 'decimal:1',
            'bonus' => 'decimal:2',
            'deduction' => 'decimal:2',
            'total_salary' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Hitung ulang total gaji bersih karyawan: (Hari Masuk * Uang Harian) + Bonus - Potongan.
     */
    public function recalculateTotal(): float
    {
        $base = (float) $this->days_worked * (float) $this->daily_rate;
        $total = max(0, $base + (float) $this->bonus - (float) $this->deduction);
        $this->total_salary = round($total, 2);

        return (float) $this->total_salary;
    }
}
