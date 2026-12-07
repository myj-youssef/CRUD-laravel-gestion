<?php

namespace Tests\Feature;

use App\Ai\Agents\RechercherPersonne;
use App\Jobs\EnvoyerEmailAnniversaire;
use App\Models\Personne;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Laravel\Ai\AnonymousAgent;
use Laravel\Ai\StructuredAnonymousAgent;
use Laravel\Ai\Transcription;
use Tests\TestCase;

class PersonnesAiTest extends TestCase
{
    use RefreshDatabase;

    public function test_assistant_requires_authentication_and_search_uses_real_records(): void
    {
        $this->get(route('personnes.ai.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('personnes.ai.index'))->assertOk();
        Personne::factory()->create(['prenom' => 'Sara', 'nom' => 'Alami', 'date_naissance' => '1995-08-12']);
        Personne::factory()->create(['prenom' => 'Omar', 'nom' => 'Alami', 'date_naissance' => '1998-08-12']);

        RechercherPersonne::fake([
            ['comprise' => true, 'nom' => 'Alami', 'naissance_debut' => '1995-01-01', 'naissance_fin' => '1995-12-31'],
            ['comprise' => true, 'nom' => '%'],
        ])->preventStrayPrompts();

        $this->post(route('personnes.ai.search'), ['question' => 'Alami nés en 1995'])
            ->assertOk()->assertSee('Sara Alami')->assertDontSee('Omar Alami');
        $this->postJson(route('personnes.ai.search'), ['question' => 'montre tout'])
            ->assertUnprocessable()->assertJsonValidationErrors('question');
    }

    public function test_card_upload_prefills_the_normal_form_without_creating_a_person(): void
    {
        $this->actingAs(User::factory()->create());
        StructuredAnonymousAgent::fake([[
            'cin' => 'ee123456', 'nom' => 'ALAMI', 'prenom' => 'Sara', 'date_naissance' => '1995-08-12',
        ]])->preventStrayPrompts();

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMB/6X8Xt0AAAAASUVORK5CYII=');
        $this->post(route('personnes.ai.card'), [
            'verso' => UploadedFile::fake()->createWithContent('cin.png', $png),
        ])->assertRedirect(route('personnes.create'))->assertSessionHasInput('cin', 'EE123456');
        $this->assertDatabaseCount('personnes', 0);

        $this->get(route('personnes.create'))->assertOk()->assertSee('value="EE123456"', false);
    }

    public function test_text_command_saves_only_when_the_user_submits_the_crud_form(): void
    {
        $this->actingAs(User::factory()->create());
        $identity = [
            'cin' => 'B789456', 'nom' => 'Mansouri', 'prenom' => 'Youssef', 'date_naissance' => '1988-03-03',
            'email' => 'youssef@example.com',
        ];
        StructuredAnonymousAgent::fake([['action' => 'creer', ...$identity]])->preventStrayPrompts();

        $this->post(route('personnes.ai.command'), ['commande' => 'Ajoute Youssef Mansouri'])
            ->assertRedirect(route('personnes.create'))->assertSessionHasInput('date_naissance', '1988-03-03');
        $this->assertDatabaseCount('personnes', 0);

        $this->post(route('personnes.store'), [...$identity, 'telephone' => '0612345678', 'moyenne_generale' => '15'])
            ->assertRedirect();
        $this->assertDatabaseHas('personnes', ['cin' => 'B789456', 'mention' => 'Bien']);
    }

    public function test_voice_command_keeps_the_existing_record_until_confirmed(): void
    {
        $this->actingAs(User::factory()->create());
        $personne = Personne::factory()->create(['cin' => 'EE123456', 'telephone' => '0611111111']);
        Transcription::fake(['Modifie le dossier EE123456 et utilise 0622222222.']);
        StructuredAnonymousAgent::fake([[
            'action' => 'modifier', 'cin_cible' => 'EE123456', 'cin' => 'BB654321', 'telephone' => '0622222222',
        ]])->preventStrayPrompts();

        $this->post(route('personnes.ai.command'), [
            'audio' => UploadedFile::fake()->createWithContent('note.wav', 'RIFF'.pack('V', 36).'WAVEfmt '.pack('VvvVVvv', 16, 1, 1, 8000, 16000, 2, 16).'data'.pack('V', 0)),
        ])->assertRedirect(route('personnes.edit', $personne))
            ->assertSessionHasInput('telephone', '0622222222');
        $this->assertDatabaseHas('personnes', ['id' => $personne->id, 'telephone' => '0611111111']);
        $this->get(route('personnes.edit', $personne))->assertSee('value="EE123456"', false);

        $input = $personne->only('cin', 'nom', 'prenom', 'email', 'telephone', 'moyenne_generale');
        $this->put(route('personnes.update', $personne), [
            ...$input, 'date_naissance' => $personne->date_naissance->toDateString(), 'telephone' => '0622222222',
        ])->assertRedirect(route('personnes.show', $personne));
        $this->assertDatabaseHas('personnes', ['id' => $personne->id, 'telephone' => '0622222222', 'cin' => 'EE123456']);
    }

    public function test_review_reports_anomalies_and_scheduled_audit_never_edits_records(): void
    {
        $this->actingAs(User::factory()->create());
        $personne = Personne::factory()->create(['prenom' => 'Test', 'nom' => 'Test']);
        StructuredAnonymousAgent::fake([
            ['avertissements' => ['Nom probablement fictif.']],
            ['avertissements' => ['Nom probablement fictif.']],
        ])->preventStrayPrompts();

        $this->postJson(route('personnes.ai.review', $personne), [
            'nom' => 'Test', 'prenom' => 'Test', 'cin' => 'abc', 'date_naissance' => '2020-01-01',
        ])->assertOk()->assertJsonCount(3, 'warnings');

        config(['personnes-ai.audit_enabled' => true]);
        $this->artisan('personnes:auditer')->assertSuccessful();
        $this->artisan('personnes:auditer')->assertSuccessful();
        $this->get(route('personnes.ai.index'))->assertSee('Nom probablement fictif.');
        $this->assertDatabaseCount('personne_ai_reviews', 1);
        $this->assertSame('Test', $personne->refresh()->nom);
    }

    public function test_birthday_job_uses_the_exact_day_and_sends_at_most_once(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 7)->setTime(10, 0));
        config(['personnes-ai.birthdays_enabled' => true]);
        Event::fake([MessageSent::class]);
        $birthday = Personne::factory()->create(['date_naissance' => '1995-12-07']);
        Personne::factory()->create(['date_naissance' => '1995-12-08']);
        AnonymousAgent::fake(['Joyeux anniversaire ! Nous vous souhaitons une excellente journée.'])->preventStrayPrompts();

        $this->artisan('personnes:anniversaires')->assertSuccessful();
        EnvoyerEmailAnniversaire::dispatchSync($birthday->id, '2026-12-07');
        $this->artisan('personnes:anniversaires')->assertSuccessful();

        Event::assertDispatchedTimes(MessageSent::class, 1);
        Event::assertDispatched(MessageSent::class, fn (MessageSent $event) => $event->message->getTo()[0]->getAddress() === $birthday->email);
        $this->assertDatabaseCount('personne_birthday_emails', 1);
        $this->assertNotNull(DB::table('personne_birthday_emails')->value('sent_at'));
    }
}
