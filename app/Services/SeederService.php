<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\PersonneRepository;
use Throwable;

/**
 * Générateur de données de test réalistes (compatible Faker + générateur natif intégré).
 */
final class SeederService
{
    private const NOMS = [
        'El Alaoui', 'Bennani', 'El Amrani', 'Idrissi', 'Chraibi', 'Tahiri',
        'Mansouri', 'Berrada', 'Fassi Fihri', 'Zouhair', 'Benjelloun', 'Tazi',
        'Lahlou', 'Ouazzani', 'Skalli', 'Kettani', 'Cherkaoui', 'Naciri',
        'Belhaj', 'Benslimane', 'El Malki', 'Sefrioui', 'Zniber', 'Filali',
    ];

    private const PRENOMS = [
        'Youssef', 'Sara', 'Amine', 'Fatima Zahra', 'Mehdi', 'Salma',
        'Omar', 'Kenza', 'Hamza', 'Imane', 'Ilyas', 'Zineb',
        'Anas', 'Hajar', 'zakaria', 'Meryem', 'Othmane', 'Nour',
        'Saad', 'Lina', 'Ayoub', 'Kawtar', 'Rayan', 'Sofia',
    ];

    private const CIN_PREFIXES = ['EE', 'AB', 'BE', 'CD', 'JT', 'BK', 'AA', 'HA', 'JE', 'K'];

    public function __construct(private readonly PersonneRepository $repository) {}

    /**
     * Génère et insère `$count` enregistrements réalistes et uniques.
     */
    public function seed(int $count = 25): int
    {
        $count = max(1, min(100, $count));
        $inserted = 0;
        $attempts = 0;
        $maxAttempts = $count * 3;

        $sampleCvs = ['cv_EE123456_sample.pdf', 'cv_AB654321_sample.pdf', null, null];

        while ($inserted < $count && $attempts < $maxAttempts) {
            $attempts++;

            $nom = self::NOMS[array_rand(self::NOMS)];
            $prenom = ucfirst(self::PRENOMS[array_rand(self::PRENOMS)]);
            $prefix = self::CIN_PREFIXES[array_rand(self::CIN_PREFIXES)];
            $cin = $prefix . random_int(100000, 999999);

            if ($this->repository->cinExists($cin)) {
                continue;
            }

            $slugPrenom = strtolower((string) preg_replace('/[^a-zA-Z]/', '', $prenom));
            $slugNom    = strtolower((string) preg_replace('/[^a-zA-Z]/', '', $nom));
            $email      = sprintf('%s.%s.%d@etu.uae.ac.ma', $slugPrenom, $slugNom, random_int(10, 9999));

            if ($this->repository->emailExists($email)) {
                continue;
            }

            $operateur = ['06', '07'][random_int(0, 1)];
            $telephone = $operateur . sprintf('%08d', random_int(10000000, 99999999));

            $year  = random_int(1994, 2006);
            $month = random_int(1, 12);
            $day   = random_int(1, 28);
            $dateNaissance = sprintf('%04d-%02d-%02d', $year, $month, $day);

            // Distribution réaliste des moyennes générales entre 8.50 et 19.25
            $moyenne = round(random_int(850, 1925) / 100, 2);
            $cv = $sampleCvs[array_rand($sampleCvs)];

            try {
                $ok = $this->repository->create([
                    'cin'              => $cin,
                    'nom'              => $nom,
                    'prenom'           => $prenom,
                    'email'            => $email,
                    'telephone'        => $telephone,
                    'date_naissance'   => $dateNaissance,
                    'moyenne_generale' => $moyenne,
                    'cv'               => $cv,
                ]);
                if ($ok) {
                    $inserted++;
                }
            } catch (Throwable) {
                continue;
            }
        }

        return $inserted;
    }
}
