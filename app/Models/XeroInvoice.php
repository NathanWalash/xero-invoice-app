<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class XeroInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'xero_invoice_id',
        'invoice_number',
        'invoice_date',
        'subtotal',
        'status',
        'currency_code',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'subtotal' => 'decimal:2',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}

