<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Testo del portale modificato dal pannello del CAV (vedi App\Support\TestiPortale).
 */
class PortalSetting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];
}
