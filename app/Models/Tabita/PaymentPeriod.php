<?php

namespace App\Models\Tabita;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['tabita_payment_id', 'tabita_membership_id', 'tahun', 'bulan', 'nominal', 'tabita_policy_id'])]
class PaymentPeriod extends Model
{
    protected $table = 'tabita_payment_periods';

    protected function casts(): array
    {
        return [
            'tahun'   => 'integer',
            'bulan'   => 'integer',
            'nominal' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'tabita_payment_id');
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'tabita_membership_id');
    }
}
