<?php

namespace App\Models;

use App\Enums\ContactRequestStatus;
use App\Enums\ContactRequestType;
use App\Models\Concerns\BelongsToAssociation;
use Database\Factories\ContactRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Richiesta arrivata da un modulo pubblico: aspirante volontario,
 * associazione che vuole entrare nella rete, messaggio di contatto.
 *
 * Con BelongsToAssociation un editor vede solo le richieste indirizzate
 * alla propria associazione; il CAV le vede tutte.
 */
class ContactRequest extends Model
{
    use BelongsToAssociation;

    /** @use HasFactory<ContactRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'type',
        'association_id',
        'name',
        'email',
        'phone',
        'association_name',
        'subject',
        'message',
        'privacy_accepted_at',
        'status',
        'notes',
        'ip_address',
    ];

    protected $attributes = [
        'status' => 'nuova',
    ];

    protected function casts(): array
    {
        return [
            'type' => ContactRequestType::class,
            'status' => ContactRequestStatus::class,
            'privacy_accepted_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<ContactRequest>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), '!=', ContactRequestStatus::Closed->value);
    }
}
