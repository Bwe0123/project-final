# Архитектура — как устроен Tropa

Tropa написана на **чистом PHP 8 + PostgreSQL + нативном JavaScript**, без фреймворков.
Это **два отдельных проекта в одном репозитории**: `frontend/` (статичный сайт, деплоится на Vercel) и
`backend/` (PHP JSON API, деплоится на Render). Код разбит на небольшие слои. У каждого слоя одна задача, поэтому каждый файл короткий
и его легко объяснить.

## 1. Общая картина

```mermaid
flowchart LR
    B["Браузер"]

    subgraph FE["Фронтенд — Vercel (статичные файлы)"]
        H["Страницы<br/>*.html"]
        J["Скрипты<br/>js/ — строят страницу,<br/>вызывают API"]
    end

    subgraph BE["Бэкенд — Render (PHP-сервер)"]
        F["Front controller<br/>api/index.php + Router"]
        C["Контроллеры<br/>app/Controllers"]
        S["Сервисы<br/>app/Services"]
        R["Репозитории<br/>app/Repositories"]
    end

    DB[("PostgreSQL<br/>13 таблиц")]

    B -- "GET страницы" --> H
    H --> J
    J -- "fetch /api/… (Vercel пересылает на Render)" --> F
    F --> C
    C --> S
    C -. "простые чтения" .-> R
    S --> R
    R -- "SQL (PDO, подготовленные запросы)" --> DB
    C -- "JSON" --> J
```

Бэкенд **говорит только на JSON**, HTML он не отдаёт. Сайт — это обычные статичные файлы: скрипт
каждой страницы загружает данные через `fetch()` и строит страницу в браузере.

В `frontend/vercel.json` одно правило rewrite: `/api/:path*` → `https://<service>.onrender.com/api/:path*`.
Для браузера сайт и API поэтому живут на **одном адресе**: cookie сессии получается «родной»,
и настройки CORS не нужны. Локально то же самое делает `dev-router.php` (или nginx в Docker).

| | Запрос страницы | Запрос API (AJAX) |
|---|---|---|
| Пример | `GET /pages/details.html?id=5` | `fetch("/api/adventures/5")` |
| Отвечает | Vercel — статичный файл `frontend/pages/details.html` | Render — всегда `backend/api/index.php` |
| Ответ | HTML-файл (одинаковый для всех) | JSON |
| Для чего | каркас страницы: разметка, стили, скрипты | все данные и любые изменения: поиск, страницы, отзывы, брони, таблицы админки |

## 2. Слои — кто что делает

| Слой | Где | Его задача | Чего он никогда не делает |
|---|---|---|---|
| **Страницы** | `frontend/*.html`, `frontend/pages/*.html` | статичный каркас страницы: `<head>`, контейнеры, теги `<script>` | не содержат пользовательских данных и решений |
| **Скрипты фронтенда** | `frontend/js/` | DOM, события, `fetch`, проверка форм на лету, состояния loading / empty / error, клиентская защита страниц, шапка и подвал (`layout.js`) | не считаются доверенными проверками — сервер повторяет каждую проверку |
| **Front controller + роутер** | `backend/api/index.php`, `app/Core/Router.php`, `app/routes.php` | единая точка входа в API; находит метод контроллера для `METHOD /path` | не содержат бизнес-правил |
| **Контроллеры** | `backend/app/Controllers/*Controller.php` | 1) защита (кто может вызвать), 2) проверка входных данных, 3) вызов сервиса / репозитория и возврат данных | не пишут SQL |
| **Сервисы** | `backend/app/Services/*Service.php` | бизнес-правила и транзакции (цена, свободные места, смена статусов, отзывы только после поездки) | не знают про HTTP и SQL |
| **Репозитории** | `backend/app/Repositories/*Repository.php` | **весь SQL проекта**, подготовленные запросы, строки → массивы для сайта | не принимают бизнес-решений |
| **Core** | `backend/app/Core` | инфраструктура: подключение к БД, запрос/ответ, сессия, авторизация, CSRF, валидация, ошибки | — |

**Практическое правило:** простое чтение идёт по пути *Контроллер → Репозиторий*; всё, где есть правила, идёт
*Контроллер → Сервис → Репозиторий*.

## 3. Используемые паттерны проектирования

### 3.1 Front Controller — `api/index.php`
Все запросы к API попадают в **один** файл. Он загружает приложение, проверяет токен CSRF, просит роутер
найти контроллер и превращает любую ошибку в JSON. Ничего не повторяется в каждом эндпоинте.

```php
try {
    $request = Request::fromGlobals();
    Csrf::verify($request);
    $router = require APP_PATH . '/routes.php';
    Response::json($router->dispatch($request));
} catch (Throwable $error) {
    ErrorHandler::sendApiError($error);
}
```

### 3.2 Router — `app/Core/Router.php` + `app/routes.php`
Таблица «метод + путь → метод контроллера». `{id}` совпадает только с цифрами, поэтому `/adventures/abc`
автоматически даёт 404, а путь, который существует с другим методом, отвечает **405**.

```php
$router->get('/adventures/{id}', [AdventureController::class, 'show']);
// GET /api/adventures/5  →  (new AdventureController())->show($request, 5)
```

### 3.3 Статичные страницы + API (сайт — клиент API) — `frontend/`
Каждая страница — это HTML-каркас и один скрипт. Скрипт запрашивает данные у API и строит страницу;
общие шапку и подвал строит `js/components/layout.js`. Бэкенд никогда не печатает HTML, поэтому
слоя шаблонов и контроллеров страниц нет.

```js
// frontend/js/pages/details.js — скрипт страницы
const [adventure, similar] = await Promise.all([api.getAdventure(id), api.getSimilar(id)]);
document.title = `${adventure.title} — Tropa`;
main.innerHTML = adventureHtml(adventure, similar);   // каждое значение проходит через escapeHtml()
```

Страницы, которым нужен вход, сначала вызывают `requirePageUser()` / `requirePageAdmin()` (`js/core/auth.js`); они отправляют
гостей на `login.html?next=…`. Это только для удобства — API снова проверяет пользователя при каждом запросе.

### 3.4 Repository — `app/Repositories`
Весь SQL живёт здесь. Остальной код вызывает методы с понятными именами:
`$bookings->findByUser($userId)`, `$reports->findMonthlyRevenue($period)`.
Базовый класс `Repository` выполняет каждый запрос как **подготовленный** и привязывает каждое значение
с его типом (`PDO::PARAM_INT`, `PARAM_BOOL`…), поэтому SQL-инъекция невозможна.

### 3.5 Service Layer — `app/Services`
Бизнес-правила собраны в одном месте и не зависят от HTTP. Пример из `BookingService`:

```php
private const ALLOWED_STATUS_CHANGES = [
    'Pending' => ['Confirmed', 'Cancelled'],
    'Confirmed' => ['Completed', 'Cancelled'],
    'Completed' => [],
    'Cancelled' => [],
];
```

### 3.6 Singleton — `Database::connection()`
Весь запрос использует **одно** PDO-подключение; первый вызов подключается, следующие используют его повторно.

### 3.7 Unit of work с транзакциями — `Database::transaction(callable)`
`BEGIN → работа → COMMIT`, либо `ROLLBACK`, если что-то выбросило исключение. Сервисы используют его везде, где несколько
таблиц должны меняться вместе (см. [DATABASE.md](DATABASE.md)).

### 3.8 Value Object — `AdventureSearch`, `ReportPeriod`
Вместо передачи 8 отдельных параметров контроллер строит один проверенный объект из
строки запроса: `AdventureSearch::fromQuery($request->queryParams())`.

### 3.9 Именованные конструкторы — `HttpException::notFound()`, `::forbidden()`…
Код читается как предложение: `throw HttpException::conflict('Only 3 places are left', 'people');`

### 3.10 Guard clauses (защитные условия) — `Auth::requireUser()`, `Auth::requireAdmin()`
Первая строка каждого защищённого метода контроллера. Если проверка не пройдена, исключение останавливает
запрос — остальная часть метода не выполняется.

### 3.11 Паттерны фронтенда
* **Один скрипт на страницу** + общие модули (`frontend/js/core`, `js/components`), подключаемые в фиксированном порядке.
* **Делегирование событий** — один обработчик на таблице обслуживает каждую кнопку «Edit / Delete» внутри неё.
* **Debounce** — поиск ждёт 300 мс после последнего нажатия клавиши, прежде чем обратиться к серверу.
* **Игнорирование запоздалых ответов** — каталог нумерует свои запросы и показывает только самый новый ответ.
* **Три состояния для каждого AJAX-блока** — loading / empty / error с «Try again» (`frontend/js/components/loader.js`).

## 4. Один запрос от начала до конца — бронирование поездки

1. `pages/booking.html` — пустой каркас. `js/pages/booking.js` вызывает `requirePageUser()` (гостей отправляют на
   страницу входа), загружает поездку через `GET /api/adventures/4` и строит форму.
2. Скрипт считает цену на лету и спрашивает
   `GET /api/adventures/4/availability?date=2027-01-09`, сколько мест осталось (AJAX).
3. При отправке браузер проверяет форму (`js/core/validation.js`) и вызывает `api.createBooking()`
   (`js/core/api.js`). Для первого запроса, который меняет данные, `api.js` получает токен через
   `GET /api/csrf-token`, затем отправляет JSON с заголовком `X-CSRF-Token`.
4. Vercel пересылает `/api/bookings` на Render: `api/index.php` → `Csrf::verify()` → `Router` → `BookingController::store()`.
5. Контроллер: `Auth::requireUser()` (401 для гостей) → `Validator` проверяет каждое поле
   (400 с именем поля) → `BookingService::createBooking()`.
6. Сервис открывает **транзакцию**, блокирует строку поездки (`SELECT … FOR UPDATE`), проверяет дату
   и свободные места, **сам считает итог**, вставляет бронь и её первый статус.
7. `BookingRepository` выполняет SQL с плейсхолдерами; PostgreSQL ещё раз проверяет ограничения.
8. JSON-ответ возвращается; скрипт открывает `pages/confirmation.html?id=…&new=1`, которая загружает
   `GET /api/bookings/…` — API показывает бронь только её владельцу (или админу).

## 5. Карта папок

```
tropa-adventures/
├── frontend/                               сайт — деплоится на Vercel (статика, без сборки)
│   ├── index.html, login.html, register.html,
│   │   forgot.html, profile.html, admin.html, 404.html
│   ├── pages/                              каталог, поездка, бронь, подтверждение, квиз, инфо-страницы
│   ├── js/                                 data/ → core/ → components/ → services/ → pages/
│   ├── css/                                base → layout → components → pages/<page>.css
│   ├── images/                             brand, photos, adventures, ui
│   └── vercel.json                         пересылает /api/... на бэкенд Render
├── backend/                                API — деплоится на Render (Docker)
│   ├── api/index.php                       front controller API
│   ├── app/                                PHP-приложение (никогда не отдаётся браузеру)
│   │   ├── bootstrap.php                   первый файл каждого запроса: пути, автозагрузчик, сессия
│   │   ├── config.php                      настройки (+ config.local.php, + переменные окружения)
│   │   ├── helpers.php                     frontend_url() — ссылка на страницу сайта
│   │   ├── routes.php                      все маршруты API одним списком
│   │   ├── Core/                           Database, Request, Response, Router, Session, Auth,
│   │   │                                   Csrf, Validator, ErrorHandler, Labels, HttpException
│   │   ├── Controllers/                    Account, Adventure, Booking, Review, Favorite, Admin, Message
│   │   ├── Services/                       Account, Booking, Adventure, Review (бизнес-правила)
│   │   └── Repositories/                   весь SQL: User, Adventure, Booking, Review, Favorite,
│   │                                       Message, PasswordReset, Lookup, Report + value objects
│   ├── database/
│   │   ├── schema.sql                      13 таблиц со всеми ограничениями
│   │   ├── seed.sql                        реалистичные тестовые данные
│   │   ├── queries.sql                     все важные запросы, готовые для pgAdmin
│   │   ├── setup.php                       создаёт пользователя, базу, таблицы и данные
│   │   ├── make-admin.php                  выдаёт аккаунту роль админа (или забирает её)
│   │   └── Dockerfile                      образ PostgreSQL с таблицами (для docker compose)
│   ├── tests/run-tests.php                 25 автоматических тест-кейсов (тестируют API)
│   ├── Dockerfile                          образ API на PHP 8.3 + Apache
│   ├── router.php, .htaccess               правила для встроенного сервера PHP / Apache (только API)
│   └── config.example.php
├── docs/                                   эта документация
├── docker/nginx.conf, docker-compose.yml   весь проект локально: сайт + API + база
├── dev-router.php                          сайт + API на одном адресе для `php -S`
└── render.yaml                             Render Blueprint (API + база)
```

## 6. Соблюдаемые правила Clean Code

Проект следует правилам *Clean Code* (Роберт К. Мартин):

| Правило | Пример в проекте |
|---|---|
| Имена говорят, что делают вещи | `findAdventuresWithoutBookings()`, `assertEnoughPlaces()`, `isEmailTaken()` |
| Маленькие функции, которые делают одно дело | `BookingService::createBooking()` вызывает `assertValidTripDate()`, `assertEnoughPlaces()`, `calculateTotal()` |
| Один уровень абстракции на функцию | контроллеры читаются как рецепт: защита → проверка → вызов сервиса |
| Никаких магических чисел | `FREE_CANCELLATION_DAYS = 2`, `MAX_FAILED_LOGINS = 5`, `SEARCH_DELAY = 300` |
| Ошибки — это исключения, а не коды | `throw HttpException::notFound(...)`; одно место превращает их в ответы (`ErrorHandler`) |
| Не повторяйся | один скрипт разметки для всех страниц, один `request()` для всех вызовов API, один `Validator` для всех форм |
| Комментарии объясняют *почему*, а не *что* | `// чужая бронь выглядит как несуществующая (404), чтобы нельзя было подбирать id` |
| Одинаковая структура везде | каждый метод контроллера: защита → ввод → действие; каждый скрипт страницы: константы → функции → запуск |

## 7. Как добавить новую функцию — рецепт

Пример: «показать, сколько людей сохранили поездку».

1. **SQL** — добавьте `countForAdventure(int $adventureId): int` в `FavoriteRepository`.
2. **API** — добавьте маршрут в `backend/app/routes.php` и метод в `FavoriteController`
   (защита → проверка → вызов репозитория).
3. **Страница** — добавьте `getFavoriteCount()` в `frontend/js/core/api.js` и покажите число из скрипта страницы.
4. **Тест** — добавьте блок `test('TC-26', …)` в `backend/tests/run-tests.php` и строку в `docs/TESTING.md`.
