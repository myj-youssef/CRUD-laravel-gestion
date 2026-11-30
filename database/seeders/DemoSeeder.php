<?php

namespace Database\Seeders;

use App\Models\Personne;
use Illuminate\Database\Seeder;
use RuntimeException;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Les données de démonstration sont réservées aux environnements local et testing.');
        }

        $fixtures = [
            ['ZZ900001', 'El Amrani', 'Amine', '1998-07-22', 11.15],
            ['ZZ900002', 'Bennani', 'Kenza', '1999-11-20', 12.80],
            ['ZZ900003', 'Lahlou', 'Yassine', '2000-01-15', 16.75],
            ['ZZ900004', 'Chraibi', 'Salma', '2001-03-08', 17.20],
            ['ZZ900005', 'Ouazzani', 'Nour', '2002-05-14', 14.50],
        ];

        foreach ($fixtures as $index => [$cin, $nom, $prenom, $dateNaissance, $moyenne]) {
            Personne::firstOrCreate(['cin' => $cin], [
                'nom' => $nom,
                'prenom' => $prenom,
                'email' => 'demo-'.($index + 1).'@example.test',
                'telephone' => '060000000'.($index + 1),
                'date_naissance' => $dateNaissance,
                'moyenne_generale' => $moyenne,
            ]);
        }
    }
}
