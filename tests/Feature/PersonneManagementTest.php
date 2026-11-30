<?php

namespace Tests\Feature;

use App\Models\Personne;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonneManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_search_and_filter_people(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('personnes.store'), [
            'cin' => 'ee123456',
            'nom' => 'El Alaoui',
            'prenom' => 'Youssef',
            'email' => 'youssef@example.com',
            'telephone' => '0612345678',
            'date_naissance' => now()->subYears(24)->format('Y-m-d'),
            'moyenne_generale' => '16.75',
        ])->assertRedirect();

        $personne = Personne::firstOrFail();
        $this->assertSame('EE123456', $personne->cin);
        $this->assertSame('Très Bien', $personne->mention);

        $this->get(route('personnes.index', ['q' => 'Youssef', 'mention' => 'Très Bien']))
            ->assertOk()
            ->assertSee('Youssef El Alaoui');
    }

    public function test_cv_routes_require_authentication_and_return_private_file(): void
    {
        Storage::fake('local');
        $personne = Personne::factory()->create(['cv_path' => 'cvs/private-cv.pdf']);
        Storage::disk('local')->put($personne->cv_path, '%PDF-1.4 private');

        $this->get(route('personnes.cv', $personne))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('personnes.cv', $personne))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_person_record_can_be_updated_and_deleted(): void
    {
        $this->actingAs(User::factory()->create());
        $personne = Personne::factory()->create();

        $this->put(route('personnes.update', $personne), [
            'cin' => $personne->cin,
            'nom' => 'Bennani',
            'prenom' => 'Sara',
            'email' => $personne->email,
            'telephone' => '0612345678',
            'date_naissance' => now()->subYears(21)->format('Y-m-d'),
            'moyenne_generale' => '9.25',
        ])->assertRedirect(route('personnes.show', $personne));
        $this->assertDatabaseHas('personnes', ['id' => $personne->id, 'mention' => 'Ajourné']);

        $this->delete(route('personnes.destroy', $personne))
            ->assertRedirect(route('personnes.index'));
        $this->assertDatabaseMissing('personnes', ['id' => $personne->id]);
    }

    public function test_csv_export_applies_mention_filter_and_excel_encoding(): void
    {
        $this->actingAs(User::factory()->create());
        Personne::factory()->create(['nom' => 'Chraibi', 'mention' => 'Bien']);
        Personne::factory()->create(['nom' => 'Bennani', 'mention' => 'Passable']);

        $response = $this->get(route('export', ['mention' => 'Bien']));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Chraibi', $response->streamedContent());
        $this->assertStringNotContainsString('Bennani', $response->streamedContent());
    }

    public function test_uploaded_cv_is_stored_privately_and_removed_on_record_deletion(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());

        $this->post(route('personnes.store'), [
            'cin' => 'AB654321',
            'nom' => 'Friouli',
            'prenom' => 'Sara',
            'email' => 'sara@example.com',
            'telephone' => '0612345678',
            'date_naissance' => now()->subYears(24)->format('Y-m-d'),
            'moyenne_generale' => '14.5',
            'cv' => UploadedFile::fake()->create('resume.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        $personne = Personne::firstOrFail();
        $this->assertNotNull($personne->cv_path);
        Storage::disk('local')->assertExists($personne->cv_path);

        $this->delete(route('personnes.destroy', $personne));
        Storage::disk('local')->assertMissing($personne->cv_path);
    }

    public function test_replacing_a_cv_keeps_only_the_new_private_file(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create());
        $personne = Personne::factory()->create(['cv_path' => 'cvs/old.pdf']);
        Storage::disk('local')->put($personne->cv_path, '%PDF-1.4 old');

        $this->put(route('personnes.update', $personne), [
            'cin' => $personne->cin,
            'nom' => $personne->nom,
            'prenom' => $personne->prenom,
            'email' => $personne->email,
            'telephone' => '0612345678',
            'date_naissance' => $personne->date_naissance->format('Y-m-d'),
            'moyenne_generale' => '16',
            'cv' => UploadedFile::fake()->create('new.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        $personne->refresh();
        $this->assertNotSame('cvs/old.pdf', $personne->cv_path);
        Storage::disk('local')->assertMissing('cvs/old.pdf');
        Storage::disk('local')->assertExists($personne->cv_path);
    }

    public function test_invalid_average_is_rejected_with_french_validation(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from(route('personnes.create'))->post(route('personnes.store'), [
            'cin' => 'EE123456',
            'nom' => 'El Alaoui',
            'prenom' => 'Youssef',
            'email' => 'youssef@example.com',
            'telephone' => '0612345678',
            'date_naissance' => now()->subYears(24)->format('Y-m-d'),
            'moyenne_generale' => '21',
        ])->assertRedirect(route('personnes.create'))
            ->assertSessionHasErrors('moyenne_generale');

        $this->assertDatabaseCount('personnes', 0);
    }

    public function test_dashboard_renders_both_laravel_daily_charts(): void
    {
        $this->actingAs(User::factory()->create());
        Personne::factory()->create(['date_naissance' => '2002-05-14', 'mention' => 'Très Bien']);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dossiers par année de naissance')
            ->assertSee('Répartition par mention')
            ->assertSee('new Chart');
    }

    public function test_demo_seeding_is_post_only_and_requires_authentication(): void
    {
        $this->get('/peupler')->assertMethodNotAllowed();
        $this->post(route('seed'), ['nombre' => 1])->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->post(route('seed'), ['nombre' => 1])
            ->assertRedirect(route('personnes.index'));

        $this->assertDatabaseCount('personnes', 1);
    }
}
