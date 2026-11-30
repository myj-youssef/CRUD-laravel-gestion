<?php

namespace Tests\Feature;

use App\Models\Personne;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class AnnuaireTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_can_sign_in_and_out_and_guests_cannot_read_records(): void
    {
        $personne = Personne::create($this->record());
        foreach (['personnes.index', 'personnes.show', 'personnes.cv', 'personnes.export', 'statistiques'] as $route) {
            $this->get(route($route, in_array($route, ['personnes.show', 'personnes.cv'], true) ? [$personne] : []))
                ->assertRedirect(route('login'));
        }
        $this->operator();
        $this->post(route('login'), ['email' => 'OPERATOR@example.test', 'password' => 'a-long-test-password'])
            ->assertRedirect();
        $this->assertAuthenticated();
        $this->get(route('personnes.show', $personne))->assertOk()->assertSee('Amine');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_operator_can_manage_records_and_mention_is_calculated(): void
    {
        $this->actingAs($this->operator());
        $this->get(route('personnes.create'))->assertOk();
        $this->post(route('personnes.store'), array_replace($this->record(), ['cin' => ' ab123456 ', 'moyenne_generale' => '14,50']))
            ->assertRedirect();
        $personne = Personne::sole();
        $this->assertSame('AB123456', $personne->cin);
        $this->assertSame('Bien', $personne->mention);

        $this->get(route('personnes.edit', $personne))->assertOk();
        $update = $this->record();
        unset($update['cin']);
        foreach (['0' => 'Ajourné', '10' => 'Passable', '12' => 'Assez Bien', '14' => 'Bien', '16' => 'Très Bien', '20' => 'Très Bien'] as $grade => $mention) {
            $update['moyenne_generale'] = (string) $grade;
            $this->patch(route('personnes.update', $personne), $update)->assertRedirect(route('personnes.show', $personne));
            $this->assertSame($mention, $personne->fresh()->mention);
        }
        $this->patch(route('personnes.update', $personne), $update + ['cin' => 'AB777777'])
            ->assertSessionHasErrors('cin');
        $this->post(route('personnes.store'), $this->record())->assertSessionHasErrors(['cin', 'email']);
        $this->post(route('personnes.store'), array_replace($this->record(), [
            'cin' => 'AA999999', 'email' => 'other@example.test', 'date_naissance' => today()->toDateString(),
            'moyenne_generale' => 20.01,
        ]))->assertSessionHasErrors(['date_naissance', 'moyenne_generale']);
        $this->delete(route('personnes.destroy', $personne))->assertRedirect(route('personnes.index'));
        $this->assertModelMissing($personne);
    }

    public function test_pdf_is_private_and_replaced_only_after_a_successful_update(): void
    {
        Storage::fake('local');
        $this->actingAs($this->operator());
        $invalidContents = UploadedFile::fake()->createWithContent('cv.pdf', 'not a PDF');
        $invalid = new UploadedFile($invalidContents->getPathname(), 'cv.pdf', null, null, true);
        $this->post(route('personnes.store'), $this->record() + ['cv' => $invalid])->assertSessionHasErrors('cv');
        $this->post(route('personnes.store'), $this->record() + ['cv' => $this->pdf()])->assertRedirect();
        $personne = Personne::sole();
        $original = $personne->cv_path;
        Storage::disk('local')->assertExists($original);
        $this->get(route('personnes.cv', $personne))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('personnes.cv', [$personne, 'download' => 1]))->assertDownload('cv.pdf');

        $update = $this->record();
        unset($update['cin']);
        $this->patch(route('personnes.update', $personne), $update)->assertRedirect();
        $this->assertSame($original, $personne->fresh()->cv_path);

        Personne::updating(function (): void {
            throw new RuntimeException('Simulated persistence failure');
        });
        try {
            $this->patch(route('personnes.update', $personne), $update + ['cv' => $this->pdf()])->assertStatus(500);
        } finally {
            Personne::flushEventListeners();
        }
        $this->assertSame($original, $personne->fresh()->cv_path);
        $this->assertSame([$original], Storage::disk('local')->allFiles('cv'));
        $this->assertDatabaseCount('pending_cv_deletions', 0);

        $this->patch(route('personnes.update', $personne), $update + ['cv' => $this->pdf()])->assertRedirect();
        $replacement = $personne->fresh()->cv_path;
        $this->assertNotSame($original, $replacement);
        Storage::disk('local')->assertMissing($original);
        Storage::disk('local')->assertExists($replacement);
        $this->delete(route('personnes.destroy', $personne))->assertRedirect();
        Storage::disk('local')->assertMissing($replacement);
        $this->assertDatabaseCount('pending_cv_deletions', 0);
    }

    public function test_directory_filters_paginates_and_exports_in_the_selected_order(): void
    {
        $this->actingAs($this->operator());
        for ($i = 1; $i <= 12; $i++) {
            Personne::create(array_replace($this->record(), [
                'cin' => 'AB'.sprintf('%06d', $i), 'email' => "amine-$i@example.test",
            ]));
        }
        $this->get(route('personnes.index', ['q' => 'AMINE', 'sort' => 'cin', 'dir' => 'asc']))
            ->assertOk()->assertViewHas('personnes', fn ($list) => $list->total() === 12 && $list->count() === 10);
        $this->get(route('personnes.index', ['page' => 2, 'sort' => 'cin', 'dir' => 'asc']))
            ->assertOk()->assertSee('AB000011')->assertDontSee('AB000001');
        $this->get(route('personnes.index', ['q' => '%']))->assertOk()->assertSee('Aucun dossier');

        $export = $this->get(route('personnes.export', ['mention' => 'Bien', 'sort' => 'cin', 'dir' => 'desc']));
        $export->assertOk();
        $csv = $export->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF".'ID;CIN;', $csv);
        $this->assertStringContainsString("'+212612345678", $csv);
        $this->assertStringContainsString('AB000012', $csv);
        $this->assertStringContainsString('AB000001', $csv);
        $this->assertLessThan(strpos($csv, 'AB000001'), strpos($csv, 'AB000012'));
    }

    public function test_statistics_render_the_laravel_daily_charts_and_empty_state(): void
    {
        $this->actingAs($this->operator());
        $this->get(route('statistiques'))->assertOk()->assertSee('Aucun dossier à analyser')->assertDontSee('<canvas', false);
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('personnes', 5);
        $this->get(route('statistiques'))->assertOk()
            ->assertViewHas('yearCounts', fn ($counts) => $counts->all() === [1998 => 1, 1999 => 1, 2000 => 1, 2001 => 1, 2002 => 1])
            ->assertViewHas('mentionCounts', ['Très Bien' => 2, 'Bien' => 1, 'Assez Bien' => 1, 'Passable' => 1, 'Ajourné' => 0])
            ->assertSee('14,48')->assertSee('<canvas', false)->assertSee('new Chart', false);
        Personne::where('cin', 'ZZ900005')->firstOrFail()->update(['moyenne_generale' => 9, 'date_naissance' => '2001-06-01']);
        $this->get(route('statistiques'))->assertOk()
            ->assertViewHas('yearCounts', fn ($counts) => $counts->all() === [1998 => 1, 1999 => 1, 2000 => 1, 2001 => 2])
            ->assertViewHas('mentionCounts', ['Très Bien' => 2, 'Bien' => 0, 'Assez Bien' => 1, 'Passable' => 1, 'Ajourné' => 1]);
    }

    private function operator(): User
    {
        return User::create(['name' => 'Operator', 'email' => 'operator@example.test', 'password' => 'a-long-test-password']);
    }

    private function record(): array
    {
        return [
            'cin' => 'AB123456', 'nom' => 'El Amrani', 'prenom' => 'Amine', 'email' => 'amine@example.test',
            'telephone' => '+212612345678', 'date_naissance' => '2001-08-14', 'moyenne_generale' => '14.50',
        ];
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('cv.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n");
    }
}
