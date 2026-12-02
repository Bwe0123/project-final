<?php
/**
 * API of adventures. Everyone can read them; only the admin can add, change or delete (CRUD).
 */

declare(strict_types=1);

final class AdventureController
{
    private const MAX_INCLUDED_ITEMS = 15;
    private const POPULAR_TRIPS_COUNT = 6;
    private const SIMILAR_TRIPS_COUNT = 3;

    private AdventureRepository $adventures;
    private LookupRepository $lookups;
    private AdventureService $adventureService;
    private BookingService $bookingService;

    public function __construct()
    {
        $this->adventures = new AdventureRepository();
        $this->lookups = new LookupRepository();
        $this->adventureService = new AdventureService();
        $this->bookingService = new BookingService();
    }

    /** GET /api/home — everything the home page shows: numbers, categories and the popular trips. */
    public function home(Request $request): array
    {
        return [
            'numbers' => $this->adventures->findCatalogNumbers(),
            'categories' => $this->lookups->findCategoriesWithCounts(),
            'popular' => $this->adventures->findPopular(self::POPULAR_TRIPS_COUNT),
        ];
    }

    /** GET /api/lookups — categories (with the number of trips) and regions for filters and forms. */
    public function lookups(Request $request): array
    {
        return [
            'categories' => $this->lookups->findCategoriesWithCounts(),
            'regions' => $this->lookups->findRegions(),
        ];
    }

    /** GET /api/adventures — all adventures (the quiz scores every one of them in the browser). */
    public function index(Request $request): array
    {
        return $this->adventures->findAll();
    }

    /** GET /api/adventures/search?q=&category=&difficulty=&maxPrice=&month=&sort=&page= — one page of results. */
    public function search(Request $request): array
    {
        $search = AdventureSearch::fromQuery($request->queryParams());
        $result = $this->adventures->search($search);

        return [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $search->page,
            'perPage' => $search->perPage,
            'pages' => (int) ceil($result['total'] / $search->perPage),
        ];
    }

    /** GET /api/adventures/{id} */
    public function show(Request $request, int $id): array
    {
        return $this->adventures->findById($id) ?? throw HttpException::notFound('Adventure not found');
    }

    /** GET /api/adventures/{id}/similar — trips like this one ("You might also like"). */
    public function similar(Request $request, int $id): array
    {
        $adventure = $this->adventures->findById($id) ?? throw HttpException::notFound('Adventure not found');
        return $this->adventures->findSimilar($adventure, self::SIMILAR_TRIPS_COUNT);
    }

    /** GET /api/adventures/{id}/availability?date=2026-12-12 — free places on that date. */
    public function availability(Request $request, int $id): array
    {
        $date = (new Validator($request->queryParams()))->date('date', 'Choose a date');
        return $this->bookingService->findAvailability($id, $date);
    }

    /** POST /api/adventures — admin only. */
    public function store(Request $request): array
    {
        Auth::requireAdmin();
        return $this->adventureService->create($this->readAdventureForm($request));
    }

    /** PUT /api/adventures/{id} — admin only. */
    public function update(Request $request, int $id): array
    {
        Auth::requireAdmin();
        return $this->adventureService->update($id, $this->readAdventureForm($request));
    }

    /** DELETE /api/adventures/{id} — admin only. */
    public function destroy(Request $request, int $id): array
    {
        Auth::requireAdmin();
        $this->adventureService->delete($id);
        return ['ok' => true];
    }

    /** Checks the admin form. The messages are the same as in js/pages/admin/adventures.js. */
    private function readAdventureForm(Request $request): array
    {
        $form = new Validator($request->body());

        return [
            'title' => $form->textBetween('title', 4, 60, 'Enter a title', 'Title is too short'),
            'location' => $form->requiredText('location', 'Enter where it is', 200),
            'regionId' => $this->readRegionId($form),
            'categoryId' => $this->readCategoryId($form),
            'difficulty' => $form->oneOf('difficulty', array_keys(Labels::DIFFICULTY), 'Choose the difficulty'),
            'days' => $form->integer('days', 1, 14, 'Days must be a whole number from 1 to 14'),
            'price' => $form->integer('price', 1000, 1000000, 'Price should be a whole number between 1 000 and 1 000 000 ₸'),
            'groupMax' => $form->integer('groupMax', 1, 40, 'Group size must be from 1 to 40'),
            'months' => $form->listOf('months', range(1, 12), 'Tick at least one month'),
            'groupTypes' => $form->listOf('groupTypes', array_keys(Labels::GROUP_TYPES), 'Tick at least one type of group'),
            'short' => $form->requiredText('short', 'Write a short description for the card', 160),
            'description' => $form->textBetween('description', 40, 3000, 'Write the full description', 'The description should be at least 40 characters'),
            'includes' => $this->readIncludedItems($request),
            'image' => $form->requiredImage('image', 'Add a photo: paste a link or upload a file'),
        ];
    }

    private function readRegionId(Validator $form): int
    {
        $regionId = $form->integer('regionId', 1, PHP_INT_MAX, 'Choose a region');
        if (!$this->lookups->regionExists($regionId)) {
            throw HttpException::badRequest('Choose a region', 'regionId');
        }
        return $regionId;
    }

    private function readCategoryId(Validator $form): int
    {
        $code = $form->requiredText('category', 'Choose a category', 20);
        return $this->lookups->findCategoryIdByCode($code) ?? throw HttpException::badRequest('Choose a category', 'category');
    }

    /** "What's included": a list of short texts; empty lines are dropped. */
    private function readIncludedItems(Request $request): array
    {
        $items = $request->input('includes', []);
        if (!is_array($items)) {
            throw HttpException::badRequest("Write what's included, one item per line", 'includes');
        }

        $items = array_values(array_filter(array_map(
            fn (mixed $item): string => is_string($item) ? trim($item) : '',
            $items
        )));

        foreach ($items as $item) {
            if (mb_strlen($item) > 200) {
                throw HttpException::badRequest('Each line must be 200 characters or less', 'includes');
            }
        }
        if (count($items) > self::MAX_INCLUDED_ITEMS) {
            throw HttpException::badRequest('Please list at most 15 items', 'includes');
        }
        return $items;
    }
}
