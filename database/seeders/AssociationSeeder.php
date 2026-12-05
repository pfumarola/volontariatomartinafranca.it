<?php

namespace Database\Seeders;

use App\Models\Association;
use Illuminate\Database\Seeder;

/**
 * Le 23 associazioni del multisito WordPress attuale, con gli stessi slug
 * per mantenere gli URL (/<slug>/). I contenuti arriveranno con la migrazione.
 */
class AssociationSeeder extends Seeder
{
    /** @var array<string, string> slug => nome */
    public const ASSOCIATIONS = [
        'cavmartinafranca' => 'CAV – Coordinamento Associazioni di Volontariato',
        'aida' => 'AIDA',
        'amardown' => 'Amardown',
        'amici-del-soccorso' => 'Amici del soccorso',
        'amici-della-sicurezza-terra-delle-gravine' => 'Amici della Sicurezza – Terra delle Gravine',
        'angeli-dei-randagi' => 'Angeli dei randagi',
        'ato' => 'ATO',
        'auser' => 'Auser',
        'castrummartinae' => 'Castrum Martinae',
        'cittadinanza-attiva' => 'Cittadinanzattiva Martina Franca',
        'emervolmanduriaodv' => 'Emervol Manduria ODV',
        'gruppo-volontariato-vincenziano' => 'Gruppo Volontariato Vincenziano',
        'misericordia' => 'Misericordia Martina Franca',
        'moto-club-san-martino' => 'Moto Club San Martino',
        'movimento-shalom' => 'Movimento Shalom',
        'nostra-signora-di-lourdes' => 'Nostra Signora di Lourdes',
        'pro-loco-martina-franca' => 'Pro Loco Martina Franca',
        'sermartina' => 'Pubblica Assistenza AR27 SerMartina',
        'remakers' => 'Remakers',
        'riuniti-per-caso' => 'Riuniti per caso',
        'unitalsi-martina-franca' => 'UNITALSI Martina Franca',
        'udel' => 'UDEL',
        'unicef-martina-franca' => 'UNICEF Martina Franca',
    ];

    public function run(): void
    {
        $order = 0;

        foreach (self::ASSOCIATIONS as $slug => $name) {
            Association::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_published' => true, 'sort_order' => $order++],
            );
        }
    }
}
