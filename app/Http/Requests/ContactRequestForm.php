<?php

namespace App\Http\Requests;

use App\Enums\ContactRequestType;
use App\Models\Association;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validazione comune ai moduli pubblici. Il tipo di modulo arriva dalla
 * rotta (`defaults('type', ...)`), non dal form inviato.
 */
class ContactRequestForm extends FormRequest
{
    /** Campo trappola: nascosto agli utenti, compilato solo dai bot. */
    public const HONEYPOT = 'sito_web';

    public function authorize(): bool
    {
        return true;
    }

    public function type(): ContactRequestType
    {
        return ContactRequestType::from($this->route('type'));
    }

    public function isSpam(): bool
    {
        return filled($this->input(self::HONEYPOT));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = $this->type();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'phone' => [
                Rule::requiredIf($type !== ContactRequestType::Contact),
                'nullable', 'string', 'max:50', 'regex:/^[0-9 +().\/-]{6,}$/',
            ],
            'association_id' => $type === ContactRequestType::Volunteer
                ? ['nullable', 'integer', Rule::in(Association::query()->acceptingVolunteers()->pluck('id')->all())]
                : ['prohibited'],
            'association_name' => $type === ContactRequestType::AssociationSignup
                ? ['required', 'string', 'max:255']
                : ['prohibited'],
            'subject' => $type === ContactRequestType::Contact
                ? ['nullable', 'string', 'max:255']
                : ['prohibited'],
            'message' => [
                Rule::requiredIf($type === ContactRequestType::Contact),
                'nullable', 'string', 'max:5000',
            ],
            'privacy' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nome e cognome',
            'email' => 'email',
            'phone' => 'telefono',
            'association_id' => 'associazione',
            'association_name' => 'nome dell\'associazione',
            'subject' => 'oggetto',
            'message' => 'messaggio',
            'privacy' => 'consenso al trattamento dei dati',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Il numero di telefono non sembra valido.',
            'association_id.in' => 'Scegli un\'associazione dall\'elenco.',
            'privacy.accepted' => 'Per inviare la richiesta devi acconsentire al trattamento dei dati.',
        ];
    }
}
