<?php
/**
 * Rendering HTML pages from templates (pattern: TEMPLATE VIEW).
 *
 * A page file (e.g. pages/details.php) is the PAGE CONTROLLER: it checks access,
 * loads data from repositories and calls View::page(). The HTML lives in
 * app/Views:
 *
 *   app/Views/layout/header.php   <head>, logo and menu        (same on every page)
 *   app/Views/pages/<name>.php    the content of one page
 *   app/Views/layout/footer.php   footer and <script> tags     (same on every page)
 *   app/Views/partials/*.php      small pieces used in several places (card, avatar)
 *
 * Templates print values only through e(), which escapes HTML (protection against XSS).
 */

declare(strict_types=1);

final class View
{
    private const PAGE_DEFAULTS = [
        'title' => 'Tropa',
        'description' => 'Trips and outdoor activities around Kazakhstan, matched to how you like to travel.',
        'css' => null,       // css/pages/<css>.css
        'nav' => '',         // active menu item: home, adventures, recommend, about, profile, admin
        'scripts' => [],     // page scripts, loaded after the shared ones
    ];

    /**
     * Renders a whole page: header → page template → footer.
     *
     *   View::page('details', ['title' => 'Kolsai — Tropa', 'css' => 'details'], ['adventure' => $adventure]);
     */
    public static function page(string $template, array $page, array $data = []): void
    {
        $data['page'] = $page + self::PAGE_DEFAULTS;
        $data['currentUser'] = self::currentUserOrNull();

        ob_start();   // collect the HTML first, so an error never shows half a page
        try {
            self::render('layout/header', $data);
            self::render("pages/$template", $data);
            self::render('layout/footer', $data);
        } catch (Throwable $error) {
            ob_end_clean();
            throw $error;
        }
        ob_end_flush();
    }

    /** Renders one template file; ['adventure' => ...] becomes $adventure inside it. */
    public static function render(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require APP_PATH . "/Views/$template.php";
    }

    public static function errorPage(int $status, string $message): void
    {
        self::page('error', ['title' => "Error $status — Tropa"], ['status' => $status, 'message' => $message]);
    }

    /** If the database is down, the page still renders (as for a guest) to show the error. */
    private static function currentUserOrNull(): ?array
    {
        try {
            return Auth::user();
        } catch (PDOException) {
            return null;
        }
    }
}
