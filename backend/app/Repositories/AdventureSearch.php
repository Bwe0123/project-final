<?php
/**
 * The filters of the catalog page, checked and ready for the repository.
 *
 * A small VALUE OBJECT: instead of passing eight loose parameters around,
 * the controller builds one object from the address
 *     /api/adventures/search?q=lake&category=hiking&maxPrice=50000&sort=price-asc&page=2
 * and AdventureRepository::search() reads its fields.
 */

declare(strict_types=1);

final class AdventureSearch
{
    public const SORT_OPTIONS = ['rating', 'price-asc', 'price-desc', 'days', 'popular', 'newest'];
    public const DEFAULT_PER_PAGE = 6;
    public const MAX_PER_PAGE = 24;

    public function __construct(
        public readonly string $text = '',
        public readonly string $category = '',
        public readonly string $difficulty = '',
        public readonly int $maxPrice = 0,     // 0 = any price
        public readonly int $month = 0,        // 0 = any month
        public readonly string $sort = 'rating',
        public readonly int $page = 1,
        public readonly int $perPage = self::DEFAULT_PER_PAGE
    ) {
    }

    /** Builds the object from the query string; wrong values → HttpException 400. */
    public static function fromQuery(array $query): self
    {
        $input = new Validator($query);

        return new self(
            text: $input->optionalText('q', 100, 'The search text is too long'),
            category: $input->optionalText('category', 20),
            difficulty: $input->optionalOneOf('difficulty', array_keys(Labels::DIFFICULTY), '', 'Unknown difficulty'),
            maxPrice: $input->optionalInteger('maxPrice', 0, 1000000, 0, 'Max price must be a whole number'),
            month: $input->optionalInteger('month', 0, 12, 0, 'Month must be from 1 to 12'),
            sort: $input->optionalOneOf('sort', self::SORT_OPTIONS, 'rating', 'Unknown sort order'),
            page: $input->optionalInteger('page', 1, 1000, 1, 'Page must be a positive whole number'),
            perPage: $input->optionalInteger('perPage', 1, self::MAX_PER_PAGE, self::DEFAULT_PER_PAGE, 'Wrong page size'),
        );
    }

    /** How many rows to skip: page 1 → 0, page 2 → 6, page 3 → 12... */
    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
}
