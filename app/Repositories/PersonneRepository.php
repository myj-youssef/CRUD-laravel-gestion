<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Personne;
use PDO;

/**
 * Dépôt d'accès aux données (Repository Pattern) pour la table `personne`.
 */
final class PersonneRepository
{
    private const ALLOWED_SORT_COLUMNS = [
        'date_creation'    => 'date_creation',
        'nom'              => 'nom',
        'cin'              => 'cin',
        'date_naissance'   => 'date_naissance',
        'moyenne_generale' => 'moyenne_generale',
        'id'               => 'id',
    ];

    public function __construct(private readonly PDO $pdo) {}

    /**
     * Compte le nombre total d'enregistrements correspondant aux filtres.
     */
    public function countFiltered(string $search = '', string $mentionFilter = ''): int
    {
        [$whereSql, $params] = $this->buildFilterClause($search, $mentionFilter);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `personne` {$whereSql}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Récupère une liste paginée, filtrée et triée d'objets `Personne`.
     *
     * @return array<Personne>
     */
    public function findPaginated(
        string $search = '',
        string $mentionFilter = '',
        string $sortBy = 'date_creation',
        string $sortDir = 'DESC',
        int $limit = 10,
        int $offset = 0
    ): array {
        [$whereSql, $params] = $this->buildFilterClause($search, $mentionFilter);

        $column = self::ALLOWED_SORT_COLUMNS[$sortBy] ?? 'date_creation';
        $direction = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

        $sql = "SELECT * FROM `personne` {$whereSql} ORDER BY `{$column}` {$direction}, `cin` ASC LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);

        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll();
        return array_map(static fn(array $r): Personne => Personne::fromArray($r), $rows);
    }

    /**
     * Récupère tous les enregistrements filtrés (utile pour l'export CSV).
     *
     * @return array<Personne>
     */
    public function findAllFiltered(
        string $search = '',
        string $mentionFilter = '',
        string $sortBy = 'nom',
        string $sortDir = 'ASC'
    ): array {
        [$whereSql, $params] = $this->buildFilterClause($search, $mentionFilter);
        $column = self::ALLOWED_SORT_COLUMNS[$sortBy] ?? 'nom';
        $direction = strtoupper($sortDir) === 'DESC' ? 'DESC' : 'ASC';

        $stmt = $this->pdo->prepare("SELECT * FROM `personne` {$whereSql} ORDER BY `{$column}` {$direction}");
        $stmt->execute($params);

        return array_map(static fn(array $r): Personne => Personne::fromArray($r), $stmt->fetchAll());
    }

    /**
     * Recherche une personne par son CIN ou son ID numérique (compatibilité hybride).
     */
    public function findByIdentifier(string|int $identifier): ?Personne
    {
        $idStr = trim((string) $identifier);
        if ($idStr === '') {
            return null;
        }

        // Recherche prioritaire par CIN
        $stmt = $this->pdo->prepare("SELECT * FROM `personne` WHERE `cin` = :cin LIMIT 1");
        $stmt->execute([':cin' => strtoupper($idStr)]);
        $row = $stmt->fetch();

        // Fallback par ID numérique si l'identifiant est composé uniquement de chiffres
        if (!$row && ctype_digit($idStr)) {
            $stmtId = $this->pdo->prepare("SELECT * FROM `personne` WHERE `id` = :id LIMIT 1");
            $stmtId->execute([':id' => (int) $idStr]);
            $row = $stmtId->fetch();
        }

        return $row ? Personne::fromArray($row) : null;
    }

    /**
     * Vérifie si un CIN existe déjà (en excluant éventuellement le CIN actuel).
     */
    public function cinExists(string $cin, ?string $excludeCin = null): bool
    {
        $cin = strtoupper(trim($cin));
        if ($excludeCin !== null && strtoupper(trim($excludeCin)) === $cin) {
            return false;
        }
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `personne` WHERE `cin` = ?");
        $stmt->execute([$cin]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Vérifie si un email existe déjà pour une autre personne.
     */
    public function emailExists(string $email, ?string $excludeCin = null): bool
    {
        $email = strtolower(trim($email));
        if ($excludeCin !== null) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `personne` WHERE `email` = ? AND `cin` <> ?");
            $stmt->execute([$email, strtoupper(trim($excludeCin))]);
        } else {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM `personne` WHERE `email` = ?");
            $stmt->execute([$email]);
        }
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Insère une nouvelle personne en base de données.
     *
     * @param array<string, mixed> $data
     */
    public function create(array $data): bool
    {
        $moyenne = round((float) $data['moyenne_generale'], 2);
        $mention = calculate_mention($moyenne);

        $sql = "INSERT INTO `personne`
                    (`cin`, `nom`, `prenom`, `email`, `telephone`, `date_naissance`, `moyenne_generale`, `mention`, `cv`)
                VALUES
                    (:cin, :nom, :prenom, :email, :telephone, :date_naissance, :moyenne_generale, :mention, :cv)";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':cin'              => strtoupper(trim((string) $data['cin'])),
            ':nom'              => trim((string) $data['nom']),
            ':prenom'           => trim((string) $data['prenom']),
            ':email'            => strtolower(trim((string) $data['email'])),
            ':telephone'        => trim((string) $data['telephone']),
            ':date_naissance'   => trim((string) $data['date_naissance']),
            ':moyenne_generale' => $moyenne,
            ':mention'          => $mention,
            ':cv'               => $data['cv'] ?? null,
        ]);
    }

    /**
     * Met à jour les informations d'une personne identifiée par son CIN.
     *
     * @param array<string, mixed> $data
     */
    public function update(string $cin, array $data): bool
    {
        $moyenne = round((float) $data['moyenne_generale'], 2);
        $mention = calculate_mention($moyenne);

        $sql = "UPDATE `personne`
                SET `nom` = :nom,
                    `prenom` = :prenom,
                    `email` = :email,
                    `telephone` = :telephone,
                    `date_naissance` = :date_naissance,
                    `moyenne_generale` = :moyenne_generale,
                    `mention` = :mention,
                    `cv` = :cv
                WHERE `cin` = :cin";

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':nom'              => trim((string) $data['nom']),
            ':prenom'           => trim((string) $data['prenom']),
            ':email'            => strtolower(trim((string) $data['email'])),
            ':telephone'        => trim((string) $data['telephone']),
            ':date_naissance'   => trim((string) $data['date_naissance']),
            ':moyenne_generale' => $moyenne,
            ':mention'          => $mention,
            ':cv'               => $data['cv'] ?? null,
            ':cin'              => strtoupper(trim($cin)),
        ]);
    }

    /**
     * Supprime une personne par son CIN.
     */
    public function deleteByCin(string $cin): bool
    {
        $stmt = $this->pdo->prepare("DELETE FROM `personne` WHERE `cin` = :cin");
        $stmt->execute([':cin' => strtoupper(trim($cin))]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Retourne les indicateurs globaux (KPIs) pour le tableau de bord et la page statistiques.
     *
     * @return array{total: int, avg_moyenne: float, max_moyenne: float, min_moyenne: float, with_cv: int, mentions: array<string, int>, by_year: array<int, int>}
     */
    public function getStatistics(): array
    {
        $summaryStmt = $this->pdo->query("
            SELECT
                COUNT(*) AS total,
                COALESCE(ROUND(AVG(`moyenne_generale`), 2), 0) AS avg_moyenne,
                COALESCE(MAX(`moyenne_generale`), 0) AS max_moyenne,
                COALESCE(MIN(`moyenne_generale`), 0) AS min_moyenne,
                SUM(CASE WHEN `cv` IS NOT NULL AND `cv` <> '' THEN 1 ELSE 0 END) AS with_cv
            FROM `personne`
        ");
        $summary = $summaryStmt->fetch() ?: [];

        $mentionsStmt = $this->pdo->query("
            SELECT `mention`, COUNT(*) AS total
            FROM `personne`
            GROUP BY `mention`
        ");
        $mentionsMap = [
            'Très Bien'  => 0,
            'Bien'       => 0,
            'Assez Bien' => 0,
            'Passable'   => 0,
            'Ajourné'    => 0,
        ];
        foreach ($mentionsStmt->fetchAll() as $row) {
            $m = (string) $row['mention'];
            $mentionsMap[$m] = (int) $row['total'];
        }

        $yearsStmt = $this->pdo->query("
            SELECT YEAR(`date_naissance`) AS annee, COUNT(*) AS nombre
            FROM `personne`
            WHERE `date_naissance` IS NOT NULL
            GROUP BY annee
            ORDER BY annee ASC
        ");
        $byYear = [];
        foreach ($yearsStmt->fetchAll() as $row) {
            if ($row['annee'] !== null) {
                $byYear[(int) $row['annee']] = (int) $row['nombre'];
            }
        }

        return [
            'total'       => (int) ($summary['total'] ?? 0),
            'avg_moyenne' => (float) ($summary['avg_moyenne'] ?? 0.0),
            'max_moyenne' => (float) ($summary['max_moyenne'] ?? 0.0),
            'min_moyenne' => (float) ($summary['min_moyenne'] ?? 0.0),
            'with_cv'     => (int) ($summary['with_cv'] ?? 0),
            'mentions'    => $mentionsMap,
            'by_year'     => $byYear,
        ];
    }

    /**
     * Construit dynamiquement la clause WHERE et ses paramètres PDO.
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilterClause(string $search, string $mentionFilter): array
    {
        $conditions = [];
        $params = [];

        $search = trim($search);
        if ($search !== '') {
            $conditions[] = "(`cin` LIKE :q1 OR `nom` LIKE :q2 OR `prenom` LIKE :q3 OR `email` LIKE :q4 OR `telephone` LIKE :q5)";
            $wildcard = '%' . $search . '%';
            $params[':q1'] = $wildcard;
            $params[':q2'] = $wildcard;
            $params[':q3'] = $wildcard;
            $params[':q4'] = $wildcard;
            $params[':q5'] = $wildcard;
        }

        $mentionFilter = trim($mentionFilter);
        if ($mentionFilter !== '') {
            $conditions[] = "`mention` = :mention";
            $params[':mention'] = $mentionFilter;
        }

        $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        return [$whereSql, $params];
    }
}
