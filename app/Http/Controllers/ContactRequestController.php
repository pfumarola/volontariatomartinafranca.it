<?php

namespace App\Http\Controllers;

use App\Enums\ContactRequestType;
use App\Http\Requests\ContactRequestForm;
use App\Mail\ContactRequestReceived;
use App\Models\Association;
use App\Models\ContactRequest;
use App\Support\TestiPortale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

/**
 * Moduli pubblici: aspiranti volontari, iscrizione di una nuova
 * associazione, contatti (portale e mini sito).
 *
 * Le viste sono provvisorie: la grafica arriva con il frontend pubblico.
 */
class ContactRequestController extends Controller
{
    public function create(Request $request, ?Association $association = null): View
    {
        $type = ContactRequestType::from($request->route('type'));

        if ($association) {
            abort_unless($association->is_published, 404);
        }

        return view('moduli.'.$type->value, [
            'type' => $type,
            'association' => $association,
            'associations' => $type === ContactRequestType::Volunteer
                ? Association::query()->acceptingVolunteers()->ordered()->get(['id', 'name', 'slug'])
                : collect(),
            // Preselezione da link: /iscriviti-ad-una-associazione?associazione=slug
            'selectedAssociationId' => $type === ContactRequestType::Volunteer && $request->filled('associazione')
                ? Association::query()->acceptingVolunteers()->where('slug', $request->string('associazione'))->value('id')
                : null,
        ]);
    }

    public function store(ContactRequestForm $request, ?Association $association = null): RedirectResponse
    {
        $done = back()->with('status', 'Grazie! Abbiamo ricevuto la tua richiesta: ti risponderemo al più presto.');

        if ($request->isSpam()) {
            Log::info('Modulo pubblico: invio scartato dal campo trappola.', ['ip' => $request->ip()]);

            return $done;
        }

        if ($association) {
            abort_unless($association->is_published, 404);
        }

        $type = $request->type();

        $contactRequest = ContactRequest::create([
            ...$request->safe()->only(['name', 'email', 'phone', 'association_name', 'subject', 'message']),
            'type' => $type,
            'association_id' => $association?->getKey() ?? $request->validated('association_id'),
            'privacy_accepted_at' => now(),
            'ip_address' => $request->ip(),
        ]);

        $this->notify($contactRequest->load('association'));

        return $done;
    }

    /**
     * Avvisa l'associazione destinataria (se c'è e ha un'email) e il CAV.
     */
    protected function notify(ContactRequest $contactRequest): void
    {
        $recipients = array_values(array_unique(array_filter([
            $contactRequest->association?->email,
            TestiPortale::testo('cav.email') ?: config('associations.cav_email'),
        ])));

        if ($recipients === []) {
            Log::warning('Richiesta dal modulo pubblico senza destinatari email.', ['id' => $contactRequest->id]);

            return;
        }

        Mail::to($recipients)->queue(new ContactRequestReceived($contactRequest));
    }
}
