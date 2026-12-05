<?php

namespace Tests\Feature;

use App\Enums\ContactRequestType;
use App\Mail\ContactRequestReceived;
use App\Models\Association;
use App\Models\ContactRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        config(['associations.cav_email' => 'cav@example.test']);
    }

    public function test_forms_render(): void
    {
        Association::factory()->create(['name' => 'Auser', 'slug' => 'auser']);
        Association::factory()->create(['name' => 'Non cerca', 'accepts_volunteers' => false]);

        $this->get('/iscriviti-ad-una-associazione')->assertOk()->assertSee('Auser')->assertDontSee('Non cerca');
        $this->get('/iscrivi-la-tua-associazione')->assertOk();
        $this->get('/contatti')->assertOk();
        $this->get('/auser/contatti')->assertOk()->assertSee('Contatta Auser');
        $this->get('/inesistente/contatti')->assertNotFound();
    }

    public function test_volunteer_link_can_preselect_an_association(): void
    {
        $association = Association::factory()->create(['slug' => 'unitalsi']);

        $this->get('/iscriviti-ad-una-associazione?associazione=unitalsi')
            ->assertOk()
            ->assertSee('value="'.$association->id.'" selected', escape: false);
    }

    public function test_volunteer_request_is_saved_and_sent_to_association_and_cav(): void
    {
        $association = Association::factory()->create(['email' => 'info@auser.test']);

        $this->post('/iscriviti-ad-una-associazione', [
            'name' => 'Anna Verdi',
            'email' => 'anna@example.test',
            'phone' => '333 1234567',
            'association_id' => $association->id,
            'message' => 'Disponibile il sabato.',
            'privacy' => '1',
        ])->assertRedirect()->assertSessionHas('status');

        $request = ContactRequest::sole();
        $this->assertSame(ContactRequestType::Volunteer, $request->type);
        $this->assertSame($association->id, $request->association_id);
        $this->assertNotNull($request->privacy_accepted_at);

        Mail::assertQueued(ContactRequestReceived::class, function (ContactRequestReceived $mail): bool {
            return $mail->hasTo('info@auser.test') && $mail->hasTo('cav@example.test')
                && $mail->hasReplyTo('anna@example.test');
        });
    }

    public function test_volunteer_without_preference_goes_to_cav_only(): void
    {
        $this->post('/iscriviti-ad-una-associazione', [
            'name' => 'Anna Verdi',
            'email' => 'anna@example.test',
            'phone' => '333 1234567',
            'privacy' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertNull(ContactRequest::sole()->association_id);
        Mail::assertQueued(ContactRequestReceived::class, fn ($mail) => $mail->hasTo('cav@example.test'));
    }

    public function test_volunteer_cannot_pick_an_association_that_is_not_accepting(): void
    {
        $closed = Association::factory()->create(['accepts_volunteers' => false]);
        $hidden = Association::factory()->unpublished()->create();

        foreach ([$closed, $hidden] as $association) {
            $this->post('/iscriviti-ad-una-associazione', [
                'name' => 'Anna Verdi',
                'email' => 'anna@example.test',
                'phone' => '333 1234567',
                'association_id' => $association->id,
                'privacy' => '1',
            ])->assertSessionHasErrors('association_id');
        }

        $this->assertSame(0, ContactRequest::count());
    }

    public function test_association_signup_requires_name_phone_and_privacy(): void
    {
        $this->post('/iscrivi-la-tua-associazione', [
            'name' => 'Paolo',
            'email' => 'paolo@example.test',
        ])->assertSessionHasErrors(['association_name', 'phone', 'privacy']);

        $this->post('/iscrivi-la-tua-associazione', [
            'name' => 'Paolo',
            'email' => 'paolo@example.test',
            'phone' => '080 1234567',
            'association_name' => 'Amici del Parco',
            'privacy' => '1',
        ])->assertSessionHasNoErrors();

        $request = ContactRequest::sole();
        $this->assertSame(ContactRequestType::AssociationSignup, $request->type);
        $this->assertSame('Amici del Parco', $request->association_name);
    }

    public function test_type_cannot_be_forged_from_the_form(): void
    {
        $association = Association::factory()->create();

        $this->post('/iscrivi-la-tua-associazione', [
            'type' => 'volontario',
            'name' => 'Paolo',
            'email' => 'paolo@example.test',
            'phone' => '080 1234567',
            'association_name' => 'Amici del Parco',
            'association_id' => $association->id,
            'privacy' => '1',
        ])->assertSessionHasErrors('association_id');
    }

    public function test_mini_site_contact_goes_to_that_association(): void
    {
        $association = Association::factory()->create(['slug' => 'aida', 'email' => 'aida@example.test']);

        $this->post('/aida/contatti', [
            'name' => 'Luca',
            'email' => 'luca@example.test',
            'message' => 'Vorrei informazioni.',
            'privacy' => '1',
        ])->assertSessionHasNoErrors();

        $request = ContactRequest::sole();
        $this->assertSame(ContactRequestType::Contact, $request->type);
        $this->assertSame($association->id, $request->association_id);
        Mail::assertQueued(ContactRequestReceived::class, fn ($mail) => $mail->hasTo('aida@example.test'));
    }

    public function test_unpublished_association_has_no_contact_form(): void
    {
        Association::factory()->unpublished()->create(['slug' => 'bozza']);

        $this->get('/bozza/contatti')->assertNotFound();
        $this->post('/bozza/contatti', [
            'name' => 'Luca', 'email' => 'luca@example.test', 'message' => 'Ciao', 'privacy' => '1',
        ])->assertNotFound();
    }

    public function test_honeypot_discards_bots_silently(): void
    {
        $this->post('/contatti', [
            'name' => 'Bot',
            'email' => 'bot@example.test',
            'message' => 'Spam',
            'privacy' => '1',
            'sito_web' => 'http://spam.example',
        ])->assertRedirect()->assertSessionHas('status');

        $this->assertSame(0, ContactRequest::count());
        Mail::assertNothingQueued();
    }

    public function test_submissions_are_rate_limited(): void
    {
        $data = ['name' => 'Luca', 'email' => 'luca@example.test', 'message' => 'Ciao', 'privacy' => '1'];

        for ($i = 0; $i < 5; $i++) {
            $this->post('/contatti', $data)->assertRedirect();
        }

        $this->post('/contatti', $data)->assertTooManyRequests();
    }
}
