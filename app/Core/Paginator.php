<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Calculateur de pagination propre et réutilisable.
 */
final class Paginator
{
    public readonly int $totalItems;
    public readonly int $perPage;
    public readonly int $currentPage;
    public readonly int $totalPages;
    public readonly int $offset;

    public function __construct(int $totalItems, int $perPage = 10, int $currentPage = 1)
    {
        $this->totalItems  = max(0, $totalItems);
        $this->perPage     = max(1, $perPage);
        $this->totalPages  = max(1, (int) ceil($this->totalItems / $this->perPage));
        $this->currentPage = max(1, min($currentPage, $this->totalPages));
        $this->offset      = ($this->currentPage - 1) * $this->perPage;
    }

    public function hasPrevious(): bool
    {
        return $this->currentPage > 1;
    }

    public function hasNext(): bool
    {
        return $this->currentPage < $this->totalPages;
    }

    public function previousPage(): int
    {
        return max(1, $this->currentPage - 1);
    }

    public function nextPage(): int
    {
        return min($this->totalPages, $this->currentPage + 1);
    }

    /**
     * Retourne la liste des numéros de pages à afficher autour de la page courante.
     *
     * @return array<int>
     */
    public function pageRange(int $window = 2): array
    {
        $start = max(1, $this->currentPage - $window);
        $end   = min($this->totalPages, $this->currentPage + $window);
        return range($start, $end);
    }
}
