<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'xero_contact_id',
        'name',
        'client_sic',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(XeroInvoice::class);
    }
}

