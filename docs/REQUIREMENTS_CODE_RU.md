# Требования итогового задания: где они в коде и как работают

Этот файл идёт по **каждому пункту** требований и показывает **настоящий код** из проекта (путь и номера строк стоят над каждым куском), а потом объясняет простыми словами, что он делает. Короткая таблица «требование → файл» лежит в [REQUIREMENTS.md](REQUIREMENTS.md), а здесь разбор с кодом.

Как читать: проект состоит из двух частей. **`frontend/`** — сайт (HTML, CSS, JavaScript, живёт на Vercel). **`backend/`** — PHP-сервер с базой PostgreSQL, который отдаёт данные в формате JSON (живёт на Render). Сайт спрашивает данные у сервера через адрес `/api/...`.

## Содержание

- [1. Структура и функции сайта](#1-структура-и-функции-сайта)
  - [1.1 Полный сайт: все страницы](#11-полный-сайт-все-страницы)
  - [1.2 Одинаковые меню, шапка, содержимое и подвал](#12-одинаковые-меню-шапка-содержимое-и-подвал)
  - [1.3 Единый дизайн и адаптивная вёрстка](#13-единый-дизайн-и-адаптивная-вёрстка)
  - [1.4 Поиск, фильтры, сортировка и страницы](#14-поиск-фильтры-сортировка-и-страницы)
  - [1.5 Интерфейсы пользователя и администратора с разными правами](#15-интерфейсы-пользователя-и-администратора-с-разными-правами)
- [2. HTML и CSS](#2-html-и-css)
  - [2.1 Правильная семантическая разметка](#21-правильная-семантическая-разметка)
  - [2.2 Единый CSS с повторно используемыми правилами](#22-единый-css-с-повторно-используемыми-правилами)
  - [2.3 Адаптивность для компьютера и телефона](#23-адаптивность-для-компьютера-и-телефона)
  - [2.4 Доступные формы, подписи, кнопки и навигация](#24-доступные-формы-подписи-кнопки-и-навигация)
  - [2.5 Картинки, таблицы, списки](#25-картинки-таблицы-списки)
- [3. PHP (бэкенд)](#3-php-бэкенд)
  - [3.1 Регистрация, вход, выход, управление профилем](#31-регистрация-вход-выход-управление-профилем)
  - [3.2 Проверка данных на сервере и обработка ошибок](#32-проверка-данных-на-сервере-и-обработка-ошибок)
  - [3.3 Динамическое содержимое из базы данных](#33-динамическое-содержимое-из-базы-данных)
  - [3.4 Полный CRUD для основных сущностей](#34-полный-crud-для-основных-сущностей)
  - [3.5 Сессии и доступ по ролям](#35-сессии-и-доступ-по-ролям)
  - [3.6 Бизнес-логика проекта](#36-бизнес-логика-проекта)
  - [3.7 Неверные запросы и ошибки базы данных](#37-неверные-запросы-и-ошибки-базы-данных)
- [4. База данных и продвинутый SQL](#4-база-данных-и-продвинутый-sql)
  - [4.1 Не меньше 8 связанных таблиц](#41-не-меньше-8-связанных-таблиц)
  - [4.2 Первичные и внешние ключи, связи, ограничения](#42-первичные-и-внешние-ключи-связи-ограничения)
  - [4.3 Реалистичные тестовые данные](#43-реалистичные-тестовые-данные)
  - [4.4 INSERT, SELECT, UPDATE и DELETE](#44-insert-select-update-и-delete)
  - [4.5 Не меньше 8 сложных запросов](#45-не-меньше-8-сложных-запросов)
  - [4.6 Транзакция или механизм согласованности](#46-транзакция-или-механизм-согласованности)
  - [4.7 Результаты запросов видны в приложении](#47-результаты-запросов-видны-в-приложении)
- [5. JavaScript, DOM и события](#5-javascript-dom-и-события)
  - [5.1 Не меньше трёх рабочих функций JavaScript](#51-не-меньше-трёх-рабочих-функций-javascript)
  - [5.2 Работа с DOM: создание и изменение элементов](#52-работа-с-dom-создание-и-изменение-элементов)
  - [5.3 Обработка событий](#53-обработка-событий)
  - [5.4 Проверка форм на стороне клиента](#54-проверка-форм-на-стороне-клиента)
  - [5.5 Поиск, фильтры и сортировка без перезагрузки](#55-поиск-фильтры-и-сортировка-без-перезагрузки)
  - [5.6 Сообщения об успехе и ошибках, диалоги подтверждения](#56-сообщения-об-успехе-и-ошибках-диалоги-подтверждения)
  - [5.7 JavaScript работает с настоящими данными](#57-javascript-работает-с-настоящими-данными)
- [6. AJAX, JSON и веб-сервисы](#6-ajax-json-и-веб-сервисы)
  - [6.1 Не меньше двух асинхронных операций через Fetch API](#61-не-меньше-двух-асинхронных-операций-через-fetch-api)
  - [6.2 Обмен данными между PHP и JavaScript в формате JSON](#62-обмен-данными-между-php-и-javascript-в-формате-json)
  - [6.3 Не меньше одного PHP-эндпоинта со структурированным JSON](#63-не-меньше-одного-php-эндпоинта-со-структурированным-json)
  - [6.4 Индикаторы загрузки, успешные ответы, пустые результаты и ошибки](#64-индикаторы-загрузки-успешные-ответы-пустые-результаты-и-ошибки)
  - [6.5 Часть страницы обновляется без перезагрузки](#65-часть-страницы-обновляется-без-перезагрузки)
- [7. Безопасность](#7-безопасность)
  - [7.1 Подготовленные запросы](#71-подготовленные-запросы)
  - [7.2 Безопасное хранение паролей](#72-безопасное-хранение-паролей)
  - [7.3 Проверка и очистка данных, защита от SQL-инъекций и XSS](#73-проверка-и-очистка-данных-защита-от-sql-инъекций-и-xss)
  - [7.4 Проверка прав на сервере и защита чужих данных](#74-проверка-прав-на-сервере-и-защита-чужих-данных)
  - [7.5 CSRF: защита от запросов с чужих сайтов](#75-csrf-защита-от-запросов-с-чужих-сайтов)
  - [7.6 Сессия и выход](#76-сессия-и-выход)
  - [7.7 Проверка неверного ввода и неавторизованных запросов (тесты)](#77-проверка-неверного-ввода-и-неавторизованных-запросов-тесты)
- [8. Тестирование и обработка ошибок](#8-тестирование-и-обработка-ошибок)
  - [8.1 Не меньше 10 тестов: неверные данные, пропуски и границы](#81-не-меньше-10-тестов-неверные-данные-пропуски-и-границы)
  - [8.2 Три разобранных ошибки или граничных случая](#82-три-разобранных-ошибки-или-граничных-случая)
  - [8.3 Исправление критических ошибок](#83-исправление-критических-ошибок)
- [9. Развёртывание и сдача проекта](#9-развёртывание-и-сдача-проекта)
  - [9.1 Исходный код: PHP, HTML, CSS, JavaScript](#91-исходный-код-php-html-css-javascript)
  - [9.2 Схема базы и тестовые данные](#92-схема-базы-и-тестовые-данные)
  - [9.3 Картинки, ресурсы и библиотеки](#93-картинки-ресурсы-и-библиотеки)
  - [9.4 Работающий сайт и доступная база данных](#94-работающий-сайт-и-доступная-база-данных)
  - [9.5 Инструкции по запуску и тестовые аккаунты](#95-инструкции-по-запуску-и-тестовые-аккаунты)
  - [9.6 История разработки](#96-история-разработки)
- [Если спросят: короткие ответы](#если-спросят-короткие-ответы)

## 1. Структура и функции сайта

### 1.1 Полный сайт: все страницы

**Файл:** `frontend/index.html`, `login.html`, `register.html`, `forgot.html`, `profile.html`, `admin.html`, `404.html` и 8 файлов в `frontend/pages/`

**Где используется:** ссылки на страницы строит `menuLinksFor()` (`frontend/js/components/layout.js:14-24`) и подвал (`layout.js:55`); файлы раздаёт Vercel, а `404.html` он показывает при неверном адресе (локально это делает `dev-router.php`)

На сайте 15 HTML-файлов: 7 в папке `frontend/` и 8 в `frontend/pages/`. В админке есть ещё 7 разделов внутри одного файла.

```text
frontend/
  index.html        главная
  login.html        вход
  register.html     регистрация
  forgot.html       сброс пароля
  profile.html      профиль
  admin.html        админка (7 разделов)
  404.html          страница «не найдено»
  pages/
    adventures.html   каталог
    details.html      страница поездки
    booking.html      бронирование
    confirmation.html подтверждение брони
    recommend.html    подбор поездки (квиз)
    about.html
    contact.html
    legal.html
```

**Что делает.** Каждая страница это обычный HTML-файл. Данные в него подставляет JavaScript из ответов сервера.

**Как показать на защите.** откройте сайт и пройдите по меню: Home → Adventures → Find my trip → About → Log in.

### 1.2 Одинаковые меню, шапка, содержимое и подвал

**Файл:** `frontend/js/components/layout.js:14-24,42-52,127-131`, `frontend/login.html:20,22,61` (так же во всех 15 страницах)

**Где используется:** каждая из 15 страниц подключает `/js/components/layout.js` (проверено) → `renderHeader(null)` (`layout.js:127`) рисует шапку для гостя → `getCurrentUser()` (`frontend/js/core/auth.js:11`) → `api.getMe()` (`api.js:85`) → `GET /api/me` (`backend/app/routes.php:15`) → `AccountController::me()` (`AccountController.php:25`) → `Auth::user()` (`Auth.php:25`) → `UserRepository::findById()` (`UserRepository.php:15`) → таблица `users` → `layout.js:129-131` перерисовывает шапку с именем

На каждой странице есть пустые места под шапку и подвал:

`frontend/login.html:20, 22, 61`

```html
  <header class="site-header" id="site-header"></header>
<!-- … -->
  <main id="main">
<!-- … -->
  <footer class="site-footer" id="site-footer"></footer>
```

Их заполняет один общий скрипт. Меню зависит от того, кто вошёл:

`frontend/js/components/layout.js:14-24, 42-52, 127-131`

```javascript
function menuLinksFor(user) {
  const links = [
    { key: "home", label: "Home", href: "index.html" },
    { key: "adventures", label: "Adventures", href: "pages/adventures.html" },
    { key: "recommend", label: "Find my trip", href: "pages/recommend.html" },
    { key: "about", label: "About", href: "pages/about.html" }
  ];
  if (user) links.push({ key: "profile", label: "My profile", href: "profile.html" });
  if (user?.role === "admin") links.push({ key: "admin", label: "Admin", href: "admin.html" });
  return links;
}
// …
  return `
    <div class="container header-inner">
      <a href="${ROOT}index.html" class="logo"><img src="${ROOT}images/brand/logo.svg" alt="" width="34" height="34">Tropa</a>
      <button class="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav">
        <span></span><span></span><span></span>
      </button>
      <nav class="main-nav" id="main-nav" aria-label="Main">
        <ul>${items.join("")}</ul>
        <div class="nav-actions">${actions}</div>
      </nav>
    </div>`;
// …
renderHeader(null);
document.getElementById("site-footer").innerHTML = footerHtml();
getCurrentUser().then((user) => {
  if (user) renderHeader(user);
});
```

**Что делает.** `menuLinksFor` решает, какие пункты показать: гостю четыре обычных, вошедшему добавляется «My profile», админу ещё «Admin». Шапка и подвал рисуются сразу, а после ответа сервера `/api/me` шапка перерисовывается уже с именем пользователя.

**Как показать на защите.** зайдите под `admin@tropa.kz` и под `dana@example.com`: у админа в меню есть «Admin», у Dana нет.

### 1.3 Единый дизайн и адаптивная вёрстка

**Файл:** `frontend/css/base.css:5-28`, `frontend/css/layout.css:227-254`, `frontend/js/components/layout.js:100-123`

**Где используется:** `base.css`, `layout.css` и `components.css` подключены в каждой странице (пример: `login.html:12-14`); переменные вроде `var(--rust)` берутся из `base.css:9`; бургер `.nav-toggle` создаёт `headerHtml()` (`layout.js:45`) → клик ловит `layout.js:109-111` → `setMenuOpen()` (`layout.js:100`) ставит класс `open` → правило `.main-nav.open` (`layout.css:244`) показывает меню

Цвета и шрифты записаны один раз в переменные, и все файлы стилей берут их оттуда:

`frontend/css/base.css:5-28`

```css
:root {
  --pine: #2f4a3a;
  --pine-dark: #22382b;
  --moss: #5f7a57;
  --rust: #b95a28;
  --rust-dark: #9b4a1f;
  --sand: #f1e8d6;
  --paper: #f7f3ec;
  --white: #fffdf9;
  --ink: #1e2521;
  --muted: #646b64;
  --line: #e3dbcc;
  --error: #b42318;
  --error-bg: #fdecea;
  --success: #2e6b3f;
  --success-bg: #e8f3e9;
  --warn: #8a5a00;
  --warn-bg: #fdf3dc;

  --radius: 8px;
  --shadow: 0 10px 30px -12px rgba(30, 37, 33, 0.25);
  --font-head: "Bitter", Georgia, serif;
  --font-body: "Source Sans 3", "Segoe UI", Arial, sans-serif;
}
```

Для телефона на ширине до 900 пикселей меню превращается в бургер:

`frontend/css/layout.css:227-231, 241-246`

```css
@media (max-width: 900px) {
  .nav-toggle { display: flex; }

  .main-nav {
    position: absolute;
/* … */
    display: none;
    box-shadow: 0 16px 24px -16px rgba(0, 0, 0, 0.25);
  }
  .main-nav.open { display: flex; }
  .main-nav ul { flex-direction: column; }
  .main-nav ul a { padding: 12px 10px; }
```

А кнопка бургера открывает и закрывает меню так:

`frontend/js/components/layout.js:109-123`

```javascript
document.addEventListener("click", (event) => {
  if (event.target.closest(".nav-toggle")) {
    setMenuOpen(!document.querySelector(".main-nav").classList.contains("open"));
  } else if (event.target.closest("[data-logout]")) {
    logOut();
  }
});

// close the menu with Escape, and when the window becomes wide again
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") setMenuOpen(false);
});
window.addEventListener("resize", () => {
  if (window.innerWidth > MOBILE_MENU_BREAKPOINT) setMenuOpen(false);
});
```

**Что делает.** Один набор переменных даёт одинаковый вид на всех страницах. `@media (max-width: 900px)` включает мобильное меню, бургер открывает его, клавиша Esc и расширение окна закрывают.

**Как показать на защите.** в DevTools включите режим телефона (иконка устройства) и нажмите бургер.

### 1.4 Поиск, фильтры, сортировка и страницы

**Файл:** `frontend/pages/adventures.html:33-45`, `frontend/js/pages/adventures.js:10-12,51-68,99-114,150-153`, `backend/app/Repositories/AdventureSearch.php:36-45,49-52`, `backend/app/Repositories/AdventureRepository.php:43-50,75-96,230-258`

**Где используется:** `adventures.html:121` подключает `adventures.js` → старт `pages/adventures.js:183-185` (`fillCategoryOptions()` → `api.getLookups()` `pages/adventures.js:173`; `setUpEvents()`) → событие `input`/`change`/`submit` (`pages/adventures.js:148-165`) → `handleFilterChange()` (`:138`) → `loadAdventures()` (`:51`) → `api.searchAdventures()` (`:61`) → `api.js:95` → `request()` (`api.js:33`) → `GET /api/adventures/search` (`routes.php:29`) → `AdventureController::search()` (`AdventureController.php:53`) → `AdventureSearch::fromQuery()` (`AdventureSearch.php:32`) → `AdventureRepository::search()` (`AdventureRepository.php:75`) → `buildSearchConditions()` (`:230`) → таблицы `adventures`, `regions`, `categories`, `reviews`, `adventure_months` → ответ JSON → `showResults()` (`pages/adventures.js:70`) → `renderCards()` (`pages/adventures.js:83`, `adventure-card.js:49`) и `renderPagination()` (`pages/adventures.js:84`)

**Форма** на странице каталога (поле поиска и списки фильтров):

`frontend/pages/adventures.html:33-45`

```html
        <form class="filters" id="filter-form" role="search" novalidate>
          <div class="search-row">
            <label for="q" class="visually-hidden">Search</label>
            <input type="search" id="q" name="q" maxlength="100" placeholder="Search: lake, canyon, Charyn, horse...">
            <button type="submit" class="btn btn-dark">Search</button>
          </div>
          <div class="filter-row">
            <div>
              <label for="category">Activity</label>
              <select id="category" name="category">
                <option value="">All</option>
                <!-- the activities come from GET /api/lookups (js/pages/adventures.js) -->
              </select>
```

**Скрипт** страницы отправляет фильтры на сервер и рисует ответ без перезагрузки. Поиск запускается через 0,3 секунды после последней нажатой клавиши:

`frontend/js/pages/adventures.js:10-12, 51-68, 150-153`

```javascript
const SEARCH_DELAY = 300; // ms to wait after the last key press before searching
const FILTER_NAMES = ["q", "category", "difficulty", "maxPrice", "month", "sort"];
const DEFAULT_SORT = "rating";
// …
async function loadAdventures() {
  const filters = readFilters();
  const requestNumber = ++latestRequestNumber;

  writeFiltersToAddress(filters);
  showLoading(grid, "Looking for adventures…");
  resultCount.textContent = "Searching…";
  pagination.innerHTML = "";

  try {
    const result = await api.searchAdventures({ ...filters, page: currentPage });
    if (requestNumber === latestRequestNumber) showResults(result);
  } catch (error) {
    if (requestNumber !== latestRequestNumber) return;
    resultCount.textContent = "";
    showError(grid, error.message, loadAdventures);
  }
}
// …
  form.elements.q.addEventListener("input", () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(handleFilterChange, SEARCH_DELAY);
  });
```

**Кнопки страниц** строятся из ответа сервера:

`frontend/js/pages/adventures.js:99-114`

```javascript
function renderPagination(page, pageCount) {
  if (pageCount <= 1) {
    pagination.innerHTML = "";
    return;
  }

  const buttons = [pageButtonHtml(page - 1, "← Previous", page === 1)];
  for (let number = 1; number <= pageCount; number++) {
    buttons.push(number === page
      ? `<span class="page-current" aria-current="page">${number}</span>`
      : pageButtonHtml(number, String(number)));
  }
  buttons.push(pageButtonHtml(page + 1, "Next →", page === pageCount));

  pagination.innerHTML = buttons.join("");
}
```

**Сервер** сначала проверяет фильтры из адреса и собирает их в один объект:

`backend/app/Repositories/AdventureSearch.php:36-45, 49-52`

```php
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
// …
    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }
```

Потом репозиторий превращает их в SQL: условия, шесть вариантов сортировки и `LIMIT/OFFSET` для страниц:

`backend/app/Repositories/AdventureRepository.php:43-50, 75-96, 230-258`

```php
    private const SORT_ORDERS = [
        'rating' => 'rating DESC NULLS LAST, reviews_count DESC, a.id',
        'price-asc' => 'a.price ASC, a.id',
        'price-desc' => 'a.price DESC, a.id',
        'days' => 'a.days ASC, a.price ASC',
        'popular' => 'bookings_count DESC, a.id',
        'newest' => 'a.created_at DESC, a.id DESC',
    ];
// …
    public function search(AdventureSearch $search): array
    {
        [$where, $params] = $this->buildSearchConditions($search);

        $total = (int) $this->fetchValue(
            "SELECT COUNT(*)
             FROM adventures a
             JOIN regions r    ON r.id = a.region_id
             JOIN categories c ON c.id = a.category_id
             $where",
            $params
        );

        $rows = $this->fetchAll(
            self::SELECT_ADVENTURES . " $where " . self::GROUP_BY
            . ' ORDER BY ' . self::SORT_ORDERS[$search->sort]
            . ' LIMIT :limit OFFSET :offset',
            $params + ['limit' => $search->perPage, 'offset' => $search->offset()]
        );

        return ['items' => array_map(self::toAdventure(...), $rows), 'total' => $total];
    }
// …
    private function buildSearchConditions(AdventureSearch $search): array
    {
        $conditions = [];
        $params = [];

        if ($search->text !== '') {
            $conditions[] = "concat_ws(' ', a.title, a.location, r.name, c.name, a.short_description) ILIKE :text";
            $params['text'] = self::containsPattern($search->text);
        }
        if ($search->category !== '') {
            $conditions[] = 'c.code = :category';
            $params['category'] = $search->category;
        }
        if ($search->difficulty !== '') {
            $conditions[] = 'a.difficulty = :difficulty';
            $params['difficulty'] = $search->difficulty;
        }
        if ($search->maxPrice > 0) {
            $conditions[] = 'a.price <= :maxPrice';
            $params['maxPrice'] = $search->maxPrice;
        }
        if ($search->month > 0) {
            $conditions[] = 'EXISTS (SELECT 1 FROM adventure_months m WHERE m.adventure_id = a.id AND m.month = :month)';
            $params['month'] = $search->month;
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        return [$where, $params];
    }
```

**Что делает.** Браузер шлёт `GET /api/adventures/search?q=lake&category=hiking&sort=price-asc&page=2`. Сервер строит запрос с условиями `WHERE … AND …`, сортирует по одному из шести готовых вариантов, берёт 6 поездок (`LIMIT 6 OFFSET 6` для 2-й страницы) и отдельно считает, сколько всего подходит. Текст пользователя никогда не склеивается с SQL, он передаётся параметром `:text`.

**Как показать на защите.** откройте `/pages/adventures.html`, напишите в поиске `lake`, смените сортировку, нажмите «2». Страница не перезагружается, а адрес меняется.

### 1.5 Интерфейсы пользователя и администратора с разными правами

**Файл:** `frontend/js/core/auth.js:34-52`, `frontend/js/pages/profile.js:305`, `frontend/js/pages/admin/admin.js:62`, `backend/app/Core/Auth.php:54-66`, `backend/app/Controllers/AdventureController.php:87-92,101-107`

**Где используется:** меню: `menuLinksFor()` (`layout.js:21-22`) ← `headerHtml()` (`layout.js:26`) ← `renderHeader()` (`layout.js:127,130`); защита страниц: `requirePageUser()` (`auth.js:34`) вызывают `profile.js:305`, `booking.js:259`, `confirmation.js:62`, а `requirePageAdmin()` (`auth.js:45`) вызывает `admin/admin.js:62`; сервер: кнопки в `admin.html` → `admin/adventures.js:193-195,223` → `api.createAdventure/updateAdventure/deleteAdventure` (`api.js:99-101`) → `routes.php:33-35` → `AdventureController::store/update/destroy` (`AdventureController.php:88,95,102`) → `Auth::requireAdmin()` (`Auth.php:59`); всего в контроллерах 27 вызовов `requireUser()`/`requireAdmin()`

**Сайт (удобство).** Страница профиля и админка проверяют вход ещё до загрузки данных:

`frontend/js/core/auth.js:34-52`

```javascript
async function requirePageUser() {
  const user = await getCurrentUser();
  if (!user) {
    window.location.replace(`${ROOT}login.html?next=${encodeURIComponent(currentPagePath())}`);
    return new Promise(() => {});   // the page is going away: never continue the script
  }
  document.getElementById("main").hidden = false;
  return user;
}

// For the admin panel: normal users go to the home page with a message.
async function requirePageAdmin() {
  const user = await requirePageUser();
  if (user.role !== "admin") {
    window.location.replace(`${ROOT}index.html?denied=1`);
    return new Promise(() => {});
  }
  return user;
}
```

Эти проверки вызываются в начале скриптов страниц:

`frontend/js/pages/profile.js:305`

```javascript
  currentUser = await requirePageUser();
```

`frontend/js/pages/admin/admin.js:62`

```javascript
  await requirePageAdmin();   // nothing is loaded for anyone else
```

**Сервер (настоящая защита).** Роль берётся из базы на каждый запрос:

`backend/app/Core/Auth.php:54-66`

```php
    public static function requireUser(): array
    {
        return self::user() ?? throw HttpException::unauthorized();
    }

    public static function requireAdmin(): array
    {
        $user = self::requireUser();
        if ($user['role'] !== 'admin') {
            throw HttpException::forbidden('Only administrators can do this');
        }
        return $user;
    }
```

И каждый защищённый метод контроллера начинается с проверки:

`backend/app/Controllers/AdventureController.php:87-92, 101-107`

```php
    /** POST /api/adventures — admin only. */
    public function store(Request $request): array
    {
        Auth::requireAdmin();
        return $this->adventureService->create($this->readAdventureForm($request));
    }
// …
    /** DELETE /api/adventures/{id} — admin only. */
    public function destroy(Request $request, int $id): array
    {
        Auth::requireAdmin();
        $this->adventureService->delete($id);
        return ['ok' => true];
    }
```

**Что делает.** JavaScript только уводит гостя на страницу входа, чтобы не показывать пустую страницу. Но обмануть его легко, поэтому каждый метод API сам проверяет права: гость получает ответ 401, обычный пользователь на админском запросе 403.

**Как показать на защите.** войдите как Dana и откройте `/admin.html`: вас вернёт на главную с сообщением. Тест TC-16 проверяет то же на уровне API.

## 2. HTML и CSS

### 2.1 Правильная семантическая разметка

**Файл:** `frontend/admin.html:22-26,185-190`, `frontend/pages/adventures.html:22-25,99,104`

**Где используется:** `admin.html` открывается пунктом меню Admin (`layout.js:22`); `<dialog id="adventure-dialog">` открывает `adventureDialog.showModal()` (`admin/adventures.js:149`); `aria-live` у `result-count` обновляет `pages/adventures.js:57,72`

Страницы используют смысловые теги, а не только `<div>`: `main`, `nav`, `aside`, `section`, `article`, `dialog`, `fieldset`, `dl`, `table`.

`frontend/admin.html:22-26, 185-190`

```html
  <main id="main" hidden>
    <div class="admin-layout">
      <aside class="admin-side">
        <h2>Admin panel</h2>
        <nav aria-label="Admin">
<!-- … -->
    <dialog id="adventure-dialog" aria-labelledby="dialog-title">
      <form id="adventure-form" novalidate>
        <div class="dialog-head">
          <h2 id="dialog-title">Add adventure</h2>
          <button type="button" class="close-btn" data-close-dialog aria-label="Close">&times;</button>
        </div>
```

`frontend/pages/adventures.html:22-25, 99, 104`

```html
  <main id="main">
    <section class="page-head">
      <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="/index.html">Home</a> / Adventures</nav>
<!-- … -->
          <strong id="result-count" aria-live="polite"></strong>
<!-- … -->
        <nav class="pagination" id="pagination" aria-label="Pages of results"></nav>
```

**Что делает.** `<main>` это главная часть страницы, `<aside>` боковое меню, `<nav aria-label=…>` навигация с подписью для экранных читалок, `<dialog>` окно добавления поездки. Заголовки идут по порядку `h1 → h2 → h3`.

### 2.2 Единый CSS с повторно используемыми правилами

**Файл:** `frontend/css/components.css:7-24,64-73,238-246`, `frontend/css/base.css:5-28`

**Где используется:** `components.css` подключён во всех 15 страницах (проверено); `.btn` используют `layout.js:38-40` и `adventure-card.js:25`; `.card` создаёт `adventureCard()` (`adventure-card.js:9`); `.alert alert-error` ставит `showAlert()` (`validation.js:187-191`)

Один раз описанный класс `.btn` используется на всех страницах, а цвета кнопок берутся из переменных:

`frontend/css/components.css:7-24`

```css
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 22px;
  border: 2px solid transparent;
  border-radius: 6px;
  font: inherit;
  font-weight: 600;
  font-size: 0.98rem;
  text-decoration: none;
  cursor: pointer;
  transition: background-color 0.2s, color 0.2s, border-color 0.2s, transform 0.15s;
}
.btn:active { transform: translateY(1px); }
.btn-primary { background: var(--rust); color: #fff; }
.btn-primary:hover { background: var(--rust-dark); color: #fff; }
```

Так же устроены карточки и сообщения об ошибках:

`frontend/css/components.css:64-73, 238-246`

```css
.card {
  background: var(--white);
  border: 1px solid var(--line);
  border-radius: var(--radius);
  overflow: hidden;
  display: flex;
  flex-direction: column;
  transition: transform 0.25s, box-shadow 0.25s;
}
.card:hover { transform: translateY(-4px); box-shadow: var(--shadow); }
/* … */
.alert {
  padding: 13px 16px;
  border-radius: 6px;
  margin-bottom: 20px;
  font-size: 0.95rem;
  border-left: 4px solid;
}
.alert-error { background: var(--error-bg); color: var(--error); border-color: var(--error); }
.alert-success { background: var(--success-bg); color: var(--success); border-color: var(--success); }
```

**Что делает.** Файлы идут по цепочке: `base.css` (цвета, шрифты) → `layout.css` (шапка, подвал, сетка) → `components.css` (кнопки, карточки, формы, таблицы) → `css/pages/*.css` (особенности страницы). Менять вид кнопок нужно в одном месте.

### 2.3 Адаптивность для компьютера и телефона

**Файл:** `frontend/css/layout.css:227-254` (ещё `@media` в `components.css:447,451` и в файлах `frontend/css/pages/*.css`)

**Где используется:** `@media` есть во всех 12 CSS-файлах (проверено); `layout.css` подключён в каждой странице (`login.html:13`); правило `.nav-toggle { display: flex; }` (`layout.css:228`) включает бургер, который рисует `layout.js:45`

Правила `@media` есть почти в каждом файле стилей: 900 и 640 пикселей в `layout.css`, 1080 и 640 в `components.css`, плюс отдельные в файлах страниц. Фрагмент с мобильным меню показан в разделе 1.3.

`frontend/css/layout.css:227-231, 252-253`

```css
@media (max-width: 900px) {
  .nav-toggle { display: flex; }

  .main-nav {
    position: absolute;
/* … */
  .footer-grid { grid-template-columns: 1fr 1fr; }
  .footer-about { grid-column: 1 / -1; }
```

**Как показать на защите.** DevTools → режим устройства → iPhone: сетки карточек становятся в один столбец, меню в бургер, таблицы админки прокручиваются.

### 2.4 Доступные формы, подписи, кнопки и навигация

**Файл:** `frontend/login.html:18,35-48`, `frontend/js/core/validation.js:164-180`, `frontend/js/pages/details.js:163-175`

**Где используется:** форму `login-form` (`login.html:37`) проверяет `login.js:32` (`validateForm`) → `validateField()` (`validation.js:109`) → при ошибке `showFieldError()` (`validation.js:164`) ставит `aria-invalid`; радиокнопки оценки рисует `reviewFormHtml()` (`details.js:162`) ← `renderReviewForm()` (`details.js:130`)

В форме входа у каждого поля есть `<label for=…>`, а ссылка «Skip to content» позволяет клавиатурой перейти сразу к содержимому:

`frontend/login.html:18, 35-48`

```html
  <a class="skip-link" href="#main">Skip to content</a>
<!-- … -->
          <div class="alert alert-error" id="form-alert" role="alert" hidden></div>

          <form id="login-form" novalidate>
            <div class="field">
              <label for="email">Email</label>
              <input type="email" id="email" name="email" autocomplete="email" placeholder="name@mail.com">
              <p class="field-error"></p>
            </div>
            <div class="field">
              <label for="password">Password</label>
              <input type="password" id="password" name="password" autocomplete="current-password">
              <p class="field-error"></p>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log in</button>
```

Когда поле заполнено неверно, скрипт добавляет `aria-invalid`, и экранная читалка сообщает об ошибке:

`frontend/js/core/validation.js:164-180`

```javascript
function showFieldError(input, message) {
  const box = getFieldBox(input);
  let errorText = box.querySelector(".field-error");
  if (!errorText) {
    errorText = document.createElement("p");
    errorText.className = "field-error";
    box.append(errorText);
  }
  errorText.textContent = message;
  box.classList.add("has-error");
  input.setAttribute("aria-invalid", "true");
}

function clearFieldError(input) {
  getFieldBox(input).classList.remove("has-error");
  input.removeAttribute("aria-invalid");
}
```

Оценка отзыва это группа переключателей в `<fieldset>` с `<legend>`:

`frontend/js/pages/details.js:163-175`

```javascript
  const stars = [5, 4, 3, 2, 1].map((value) => `
    <input type="radio" id="stars-${value}" name="rating" value="${value}" ${review?.rating === value ? "checked" : ""}>
    <label for="stars-${value}" title="${value} of 5">★<span class="visually-hidden">${value} of 5 stars</span></label>`);

  return `
    <form class="review-form" id="review-form" novalidate>
      <h3>${review ? "Edit your review" : "How was the trip?"}</h3>
      <div class="alert alert-error" id="review-alert" role="alert" hidden></div>
      <fieldset class="field">
        <legend class="field-label">Your rating</legend>
        <div class="star-picker">${stars.join("")}</div>
        <p class="field-error"></p>
      </fieldset>
```

**Что делает.** Подписи привязаны к полям, сообщения об ошибках видны и озвучиваются (`role="alert"`, `aria-live`), меню отмечает текущую страницу через `aria-current="page"`, а фокус клавиатуры виден.

### 2.5 Картинки, таблицы, списки

**Файл:** `frontend/js/components/adventure-card.js:5-14`, `frontend/admin.html:62`

**Где используется:** `adventureCard()` вызывают `renderCards()` (`adventure-card.js:49`) ← `pages/adventures.js:83`, `home.js:59`; `renderMatchCards()` (`adventure-card.js:53`) ← `recommend.js:99`, `home.js:71`; похожие поездки `details.js:295`; таблицу `admin.html:62` (`upcoming-body`) заполняет `admin/dashboard.js` из `api.getStats()` (`dashboard.js:77`)

У каждой картинки есть описание `alt` и отложенная загрузка `loading="lazy"`:

`frontend/js/components/adventure-card.js:5-14`

```javascript
function adventureCard(adventure, match = null) {
  const link = `${ROOT}pages/details.html?id=${adventure.id}`;

  return `
    <article class="card">
      <a class="card-media" href="${link}">
        <img src="${escapeHtml(imageSrc(adventure.image))}" alt="${escapeHtml(adventure.title)}" loading="lazy">
        <span class="card-tag">${escapeHtml(adventure.categoryName)}</span>
        ${match ? `<span class="card-match">${match.percent}% match</span>` : ""}
      </a>
```

Таблицы используются в админке, в профиле (мои брони) и на дашборде, например:

`frontend/admin.html:62`

```html
              <table class="table-nowrap">
```

**Что делает.** `alt` нужен слабовидящим и если картинка не загрузилась, `loading="lazy"` ускоряет страницу, а таблицы данных (брони, пользователи, отчёты) выводятся настоящими `<table>`.

## 3. PHP (бэкенд)

PHP в проекте отдаёт данные в формате JSON. Путь запроса: `api/index.php` → проверка CSRF → маршрутизатор → контроллер → сервис → репозиторий → база.

`backend/api/index.php:13-23`

```php
require __DIR__ . '/../app/bootstrap.php';

try {
    $request = Request::fromGlobals();
    Csrf::verify($request);

    $router = require APP_PATH . '/routes.php';
    Response::json($router->dispatch($request));
} catch (Throwable $error) {
    ErrorHandler::sendApiError($error);
}
```

### 3.1 Регистрация, вход, выход, управление профилем

**Файл:** `backend/app/Controllers/AccountController.php:36-50,53-58,65-77`, `backend/app/Services/AccountService.php:28-55`

**Где используется:** **вход:** форма `login.html:37` → `login.js:40` `api.logIn()` → `api.js:83` → `POST /api/login` (`routes.php:18`) → `AccountController::logIn()` (`:47`) → `AccountService::logIn()` (`AccountService.php:42`) → `UserRepository::findByEmailWithPasswordHash()` (`UserRepository.php:29`) → таблица `users` → `Auth::logIn()` (`Auth.php:40`, вызов `AccountService.php:53`); **регистрация:** `register.js:65` → `api.js:82` → `routes.php:17` → `AccountController::register()` (`:37`) → `AccountService::register()` (`:29`) → `UserRepository::create()` (`UserRepository.php:47`); **выход:** `layout.js:112-113` → `logOut()` (`auth.js:21`) → `api.logOut()` (`api.js:84`) → `routes.php:19` → `AccountController::logOut()` (`:54`) → `Auth::logOut()` (`Auth.php:47`); **профиль:** `profile.js:288` `api.updateMe()` → `PATCH /api/me` (`routes.php:20`) → `AccountController::updateProfile()` (`:65`) → `AccountService::updateProfile()` (`:61`)

`backend/app/Controllers/AccountController.php:36-50, 53-58, 65-77`

```php
    /** POST /api/register */
    public function register(Request $request): array
    {
        $form = new Validator($request->body());
        $profile = $this->readProfileForm($form);
        $password = $form->password();

        return $this->accounts->register($profile, $password);
    }

    /** POST /api/login */
    public function logIn(Request $request): array
    {
        $form = new Validator($request->body());
        return $this->accounts->logIn($form->email(), $form->enteredPassword());
// …
    /** POST /api/logout */
    public function logOut(Request $request): array
    {
        Auth::logOut();
        return ['ok' => true];
    }
// …
    public function updateProfile(Request $request): array
    {
        $user = Auth::requireUser();
        $form = new Validator($request->body());

        $profile = $this->readProfileForm($form);
        if ($request->input('photo') === null) {
            $profile['photo'] = null;
        }
        $newPassword = $request->input('password', '') === '' ? '' : $form->password();

        return $this->accounts->updateProfile($user, $profile, $newPassword);
    }
```

А вот что происходит внутри сервиса:

`backend/app/Services/AccountService.php:28-55`

```php
    /** Creates the account. password_hash() makes a bcrypt hash with a random salt. */
    public function register(array $profile, string $password): array
    {
        $this->assertEmailIsFree($profile['email']);

        $userId = $this->users->create($profile + ['passwordHash' => password_hash($password, PASSWORD_DEFAULT)]);
        return $this->users->findById($userId);
    }

    /**
     * Checks email + password and starts the session.
     * The same message for "no such email" and "wrong password", so nobody can
     * find out which emails are registered. After 5 failed tries — a 5 minute pause.
     */
    public function logIn(string $email, string $password): array
    {
        $this->assertNotLockedOut();

        $user = $this->users->findByEmailWithPasswordHash($email);
        if ($user === null || !password_verify($password, $user['passwordHash'])) {
            $this->rememberFailedLogin();
            throw HttpException::unauthorized('The email or the password is wrong', 'password');
        }

        $this->forgetFailedLogins();
        Auth::logIn($user['id']);
        return $this->users->findById($user['id']);
    }
```

**Что делает.** **Регистрация:** проверить поля → проверить, что почта свободна → сохранить пароль как хэш bcrypt (`password_hash`). **Вход:** найти пользователя, сравнить пароль через `password_verify`, начать сессию. При неверном пароле ответ один и тот же и для «нет такой почты», и для «неверный пароль». **Выход:** уничтожить сессию. **Профиль:** изменить имя, почту, телефон, фото и пароль.

**Как показать на защите.** зарегистрируйтесь на `/register.html`, выйдите кнопкой Log out, войдите снова, потом измените телефон в `/profile.html`.

### 3.2 Проверка данных на сервере и обработка ошибок

**Файл:** `backend/app/Core/Validator.php:32-40,60-67,134-140`, `backend/app/Controllers/AdventureController.php:110-125`, `backend/app/Core/ErrorHandler.php:39-44`

**Где используется:** `Validator` создают контроллеры: `AccountController.php:39`, `BookingController.php:24`, `AdventureController.php:112`; цепочка ошибки: контроллер → `HttpException::badRequest()` (`HttpException.php:28`) → `catch` в `api/index.php:21-22` → `ErrorHandler::sendApiError()` (`ErrorHandler.php:40`) → `Response::json()` → `api.js:59-60` создаёт `ApiError` → `showServerError()` (`validation.js:199`, используется на 9 страницах); форма админа: `readAdventureForm()` (`AdventureController.php:110`) ← `store()` (`:88`) и `update()` (`:95`)

Каждое поле проверяет класс `Validator`. Если поле неверное, ошибка называет его:

`backend/app/Core/Validator.php:32-40, 60-67, 134-140`

```php
    public function requiredText(string $field, string $emptyMessage, int $maxLength = 200): string
    {
        $value = $this->text($field);
        if ($value === '') {
            throw HttpException::badRequest($emptyMessage, $field);
        }
        $this->checkMaxLength($field, $value, $maxLength);
        return $value;
    }
// …
    public function email(string $field = 'email'): string
    {
        $email = mb_strtolower($this->requiredText($field, 'Enter your email', 254));
        if (!preg_match(self::EMAIL_PATTERN, $email)) {
            throw HttpException::badRequest('Please enter a valid email, like name@mail.com', $field);
        }
        return $email;
    }
// …
    public function integer(string $field, int $min, int $max, string $message): int
    {
        $number = filter_var($this->data[$field] ?? null, FILTER_VALIDATE_INT);
        if ($number === false || $number < $min || $number > $max) {
            throw HttpException::badRequest($message, $field);
        }
        return $number;
```

Пример проверки целой формы админа (здесь же видны границы значений):

`backend/app/Controllers/AdventureController.php:110-125`

```php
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
```

Любая ошибка превращается в JSON с понятным текстом и именем поля:

`backend/app/Core/ErrorHandler.php:39-44`

```php
    /** API: any exception → JSON { "error": "...", "field": ... } with its status code. */
    public static function sendApiError(Throwable $error): never
    {
        $httpError = self::toHttpException($error);
        Response::json(['error' => $httpError->getMessage(), 'field' => $httpError->field], $httpError->status);
    }
```

**Что делает.** Сервер **не доверяет браузеру** и заново проверяет всё. Ответ выглядит так: `{"error": "Price should be a whole number…", "field": "price"}`, поэтому сайт показывает сообщение под нужным полем.

**Как показать на защите.** в админке попробуйте создать поездку с ценой 500: сервер ответит 400 с полем `price`. Тест TC-19.

### 3.3 Динамическое содержимое из базы данных

**Файл:** `backend/app/Controllers/AdventureController.php:27-35`, `backend/app/Repositories/AdventureRepository.php:99-106,120-129`

**Где используется:** `index.html:139` подключает `home.js` → `startHomePage()` (`home.js:96`) → `api.getHome()` (`home.js:55`) → `api.js:92` → `GET /api/home` (`routes.php:26`) → `AdventureController::home()` (`:28`) → `findCatalogNumbers()` (`AdventureRepository.php:121`), `findCategoriesWithCounts()` (`LookupRepository.php:15`), `findPopular()` (`AdventureRepository.php:99`) → таблицы `adventures`, `categories`, `regions`, `reviews` → `home.js:59` рисует `renderCards()`

Главная страница получает всё одним запросом:

`backend/app/Controllers/AdventureController.php:27-35`

```php
    /** GET /api/home — everything the home page shows: numbers, categories and the popular trips. */
    public function home(Request $request): array
    {
        return [
            'numbers' => $this->adventures->findCatalogNumbers(),
            'categories' => $this->lookups->findCategoriesWithCounts(),
            'popular' => $this->adventures->findPopular(self::POPULAR_TRIPS_COUNT),
        ];
    }
```

`backend/app/Repositories/AdventureRepository.php:99-106, 120-129`

```php
    public function findPopular(int $limit): array
    {
        $rows = $this->fetchAll(
            self::SELECT_ADVENTURES . ' ' . self::GROUP_BY . ' ORDER BY ' . self::SORT_ORDERS['rating'] . ' LIMIT :limit',
            ['limit' => $limit]
        );
        return array_map(self::toAdventure(...), $rows);
    }
// …
    /** Numbers for the home page: how many trips, the cheapest price. */
    public function findCatalogNumbers(): array
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS trips, MIN(price) AS cheapest, MAX(days) AS longest FROM adventures');
        return [
            'trips' => (int) $row['trips'],
            'cheapest' => (int) ($row['cheapest'] ?? 0),
            'longest' => (int) ($row['longest'] ?? 0),
        ];
    }
```

**Что делает.** Цифры («13 routes», самая дешёвая поездка), список активностей со счётчиками и популярные поездки не написаны в HTML, а берутся из PostgreSQL при каждой загрузке.

**Как показать на защите.** в админке измените цену поездки или добавьте новую и обновите главную: цифры изменятся.

### 3.4 Полный CRUD для основных сущностей

**Файл:** `backend/app/Controllers/AdventureController.php:87-107`, `backend/app/Services/AdventureService.php:22-50`, `backend/app/Repositories/AdventureRepository.php:158-188`

**Где используется:** раздел Adventures в `admin.html` → `admin/adventures.js:193-195` (создать и изменить) и `:223` (удалить) → `api.js:99-101` → `routes.php:33-35` → `AdventureController::store/update/destroy` (`:88,95,102`) → `readAdventureForm()` (`:110`) → `AdventureService::create/update/delete` (`AdventureService.php:23,33,45`) → `AdventureRepository::create/update/delete` (`AdventureRepository.php:158,171,186`) + `replaceMonths/replaceGroupTypes/replaceIncludes` → таблицы `adventures`, `adventure_months`, `adventure_group_types`, `adventure_includes`

**Create / Update / Delete поездок** (только админ):

`backend/app/Controllers/AdventureController.php:87-107`

```php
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
```

Сервис оборачивает запись в транзакцию (поездка и её списки сохраняются вместе):

`backend/app/Services/AdventureService.php:22-50`

```php
    /** $adventure is the checked form (see AdventureController::readAdventureForm). */
    public function create(array $adventure): array
    {
        $id = Database::transaction(function () use ($adventure): int {
            $id = $this->adventures->create($adventure);
            $this->saveLists($id, $adventure);
            return $id;
        });
        return $this->adventures->findById($id);
    }

    public function update(int $id, array $adventure): array
    {
        Database::transaction(function () use ($id, $adventure): void {
            if (!$this->adventures->update($id, $adventure)) {
                throw HttpException::notFound('Adventure not found');
            }
            $this->saveLists($id, $adventure);
        });
        return $this->adventures->findById($id);
    }

    /** Bookings of a deleted trip stay in the history: their adventure_id becomes NULL. */
    public function delete(int $id): void
    {
        if (!$this->adventures->delete($id)) {
            throw HttpException::notFound('Adventure not found');
        }
    }
```

А репозиторий выполняет SQL:

`backend/app/Repositories/AdventureRepository.php:158-188`

```php
    public function create(array $adventure): int
    {
        return $this->insertAndReturnId(
            'INSERT INTO adventures (title, location, region_id, category_id, difficulty, days, price,
                                     group_max, image, short_description, description)
             VALUES (:title, :location, :regionId, :categoryId, :difficulty, :days, :price,
                     :groupMax, :image, :short, :description)
             RETURNING id',
            self::columnValues($adventure)
        );
    }

    /** Returns false if there is no adventure with this id. */
    public function update(int $id, array $adventure): bool
    {
        $changedRows = $this->execute(
            'UPDATE adventures
             SET title = :title, location = :location, region_id = :regionId, category_id = :categoryId,
                 difficulty = :difficulty, days = :days, price = :price, group_max = :groupMax,
                 image = :image, short_description = :short, description = :description,
                 updated_at = now()
             WHERE id = :id',
            self::columnValues($adventure) + ['id' => $id]
        );
        return $changedRows > 0;
    }

    /** Months, group types and "what's included" are deleted with it (ON DELETE CASCADE). */
    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM adventures WHERE id = :id', ['id' => $id]) > 0;
```

**Что делает.** **C**reate = `POST /api/adventures`, **R**ead = `GET /api/adventures` и `/adventures/{id}`, **U**pdate = `PUT /api/adventures/{id}`, **D**elete = `DELETE /api/adventures/{id}`. Такой же полный набор есть у броней (создать, прочитать, отменить, сменить статус), отзывов, избранного, пользователей и сообщений.

**Как показать на защите.** админка → раздел Adventures: кнопки Add, Edit, Delete.

### 3.5 Сессии и доступ по ролям

**Файл:** `backend/app/Core/Session.php:16-35,58-71`, `backend/app/Core/Auth.php:40-52`

**Где используется:** каждый запрос: `api/index.php:13` подключает `bootstrap.php` → `Session::start()` (`bootstrap.php:36`); вход: `AccountService.php:53` → `Auth::logIn()` (`Auth.php:40`) → `Session::regenerateId()` (`Auth.php:42`); выход: `AccountController::logOut()` (`:54`) → `Auth::logOut()` (`Auth.php:47`) → `Session::destroy()` (`Auth.php:49`); роль: `Auth::user()` (`Auth.php:25`) читает номер из сессии и грузит строку из `users`

`backend/app/Core/Session.php:16-35, 58-71`

```php
    public static function start(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');    // ignore session ids the server didn't create
        ini_set('session.use_only_cookies', '1');   // never take the session id from the URL
        session_name(self::COOKIE_NAME);
        session_set_cookie_params([
            'lifetime' => 0,               // until the browser is closed
            'path' => '/',
            'secure' => self::isHttps(),   // on HTTPS the cookie is never sent over plain HTTP
            'httponly' => true,            // page scripts can't read it, so XSS can't steal it
            'samesite' => 'Lax',           // other sites can't send it with their forms
        ]);
        session_start();

        self::clearIfIdle();
    }
// …
    /** Logout: deletes the session data on the server and the cookie in the browser. */
    public static function destroy(): void
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
        session_destroy();
    }
```

`backend/app/Core/Auth.php:40-52`

```php
    public static function logIn(int $userId): void
    {
        Session::regenerateId();
        Session::set(self::SESSION_KEY, $userId);
        self::$isUserLoaded = false;
    }

    public static function logOut(): void
    {
        Session::destroy();
        self::$user = null;
        self::$isUserLoaded = true;
    }
```

**Что делает.** Сессия хранит только номер пользователя. Cookie защищена: `HttpOnly` (скрипт её не прочитает), `SameSite=Lax` (чужой сайт не отправит), `Secure` на HTTPS. После входа выдаётся новый номер сессии, после 2 часов без действий сессия забывается. При выходе данные стираются и на сервере, и в браузере.

### 3.6 Бизнес-логика проекта

**Файл:** `backend/app/Services/BookingService.php:43-53,65-93,155-180`, `backend/app/Services/ReviewService.php:30-41`

**Где используется:** **бронь:** `booking.js:299` (submit) → `handleSubmit()` (`:155`) → `api.createBooking()` (`:166`) → `api.js:115` → `POST /api/bookings` (`routes.php:49`) → `BookingController::store()` (`BookingController.php:21`, вызов сервиса `:39`) → `BookingService::createBooking()` (`:65`) → `lockForBooking()` (`:68`), `assertValidTripDate()` (`:71`), `assertEnoughPlaces()` (`:73`), `calculateTotal()` (`:86`), `BookingRepository::create()` (`:75`) → таблицы `bookings`, `booking_status_history`, `users`; **отзыв:** `details.js:145` → `handleReviewSubmit()` (`:192`) → `api.addReview()` (`:213`) → `api.js:105` → `POST /api/adventures/{id}/reviews` (`routes.php:39`) → `ReviewController::store()` (`ReviewController.php:37`) → `ReviewService::add()` (`ReviewService.php:30`, вызов `ReviewController.php:43`) → `ReviewRepository::create()` → таблица `reviews`

**Цена брони** считается только на сервере:

`backend/app/Services/BookingService.php:43-53`

```php
    public static function calculateTotal(int $pricePerPerson, int $people, bool $withGear, bool $withPickup): int
    {
        $total = $pricePerPerson * $people;
        if ($withGear) {
            $total += self::GEAR_PRICE_PER_PERSON * $people;
        }
        if ($withPickup) {
            $total += self::PICKUP_PRICE_PER_GROUP;
        }
        return $total;
    }
```

**Создание брони** это одна транзакция с проверкой даты и мест:

`backend/app/Services/BookingService.php:65-93`

```php
    public function createBooking(array $user, array $request): array
    {
        return Database::transaction(function () use ($user, $request): array {
            $adventure = $this->adventures->lockForBooking($request['adventureId'])
                ?? throw HttpException::notFound("This trip doesn't exist any more");

            $this->assertValidTripDate($request['date'], $adventure['months']);
            $tripDate = $request['date']->format('Y-m-d');
            $this->assertEnoughPlaces($adventure, $tripDate, $request['people']);

            $bookingId = $this->bookings->create([
                'userId' => $user['id'],
                'adventureId' => $adventure['id'],
                'title' => $adventure['title'],
                'date' => $tripDate,
                'people' => $request['people'],
                'gear' => $request['gear'],
                'pickup' => $request['pickup'],
                'phone' => $request['phone'],
                'notes' => $request['notes'],
                'pricePerPerson' => $adventure['price'],
                'total' => self::calculateTotal($adventure['price'], $request['people'], $request['gear'], $request['pickup']),
            ]);
            $this->bookings->addStatusHistory($bookingId, null, 'Pending', $user['id']);
            $this->users->savePhoneIfEmpty($user['id'], $request['phone']);

            return $this->bookings->findById($bookingId);
        });
    }
```

**Правила даты и мест:**

`backend/app/Services/BookingService.php:155-180`

```php
    private function assertValidTripDate(DateTimeImmutable $date, array $seasonMonths): void
    {
        $today = new DateTimeImmutable('today');

        if ($date <= $today) {
            throw HttpException::badRequest('The date has to be in the future — the earliest is tomorrow', 'date');
        }
        if ($date > $today->modify('+1 year')) {
            throw HttpException::badRequest('We only take bookings up to one year ahead', 'date');
        }
        if (!in_array((int) $date->format('n'), $seasonMonths, true)) {
            throw HttpException::badRequest("This trip doesn't run in " . $date->format('F'), 'date');
        }
    }

    private function assertEnoughPlaces(array $adventure, string $tripDate, int $people): void
    {
        $placesLeft = $adventure['groupMax'] - $this->bookings->countBookedPeople($adventure['id'], $tripDate);

        if ($placesLeft <= 0) {
            throw HttpException::conflict('This date is fully booked. Please choose another day.', 'date');
        }
        if ($people > $placesLeft) {
            throw HttpException::conflict("Only $placesLeft " . ($placesLeft === 1 ? 'place is' : 'places are') . ' left on this date', 'people');
        }
    }
```

**Отзыв** разрешён только после завершённой поездки, один на поездку:

`backend/app/Services/ReviewService.php:30-41`

```php
    public function add(array $user, int $adventureId, int $rating, string $comment): array
    {
        if (!$this->bookings->hasCompletedTrip($user['id'], $adventureId)) {
            throw HttpException::forbidden('You can review a trip only after you have been on it');
        }
        if ($this->reviews->findByUserAndAdventure($user['id'], $adventureId) !== null) {
            throw HttpException::conflict('You have already reviewed this trip — edit your review instead');
        }

        $reviewId = $this->reviews->create($user['id'], $adventureId, $rating, $comment);
        return $this->reviews->findById($reviewId);
    }
```

**Что делает.** Цену из браузера сервер игнорирует. Бронь возможна только на будущую дату (до года), в сезон поездки и если хватает мест. Отзыв можно написать только после статуса `Completed`.

### 3.7 Неверные запросы и ошибки базы данных

**Файл:** `backend/app/Core/Request.php:72-88`, `backend/app/Core/ErrorHandler.php:46-76`

**Где используется:** `Request::fromGlobals()` (`api/index.php:16`) вызывает `readJsonBody()` (`Request.php:32,72`); любая ошибка → `catch` (`api/index.php:21`) → `sendApiError()` (`ErrorHandler.php:40`) → `toHttpException()` (`:42,46`) → для ошибок PostgreSQL `fromDatabaseError()` (`:52,58`)

`backend/app/Core/Request.php:72-88`

```php
    private static function readJsonBody(): array
    {
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > self::MAX_BODY_BYTES) {
            throw new HttpException(413, 'The data is too big — try a smaller photo');
        }

        $text = file_get_contents('php://input');
        if ($text === '' || $text === false) {
            return [];
        }

        $data = json_decode($text, true);
        if (!is_array($data)) {
            throw HttpException::badRequest('The request is not valid JSON');
        }
        return $data;
    }
```

`backend/app/Core/ErrorHandler.php:46-76`

```php
    private static function toHttpException(Throwable $error): HttpException
    {
        if ($error instanceof HttpException) {
            return $error;
        }
        if ($error instanceof PDOException) {
            return self::fromDatabaseError($error);
        }
        self::log($error);
        return new HttpException(500, 'Something went wrong on the server. Please try again later.');
    }

    private static function fromDatabaseError(PDOException $error): HttpException
    {
        $sqlState = (string) ($error->errorInfo[0] ?? $error->getCode());

        if (str_starts_with($sqlState, self::CONNECTION_ERROR_PREFIX) || str_contains($error->getMessage(), 'SQLSTATE[08')) {
            self::log($error);
            return new HttpException(503, 'The database is not available right now. Please try again in a minute.');
        }

        return match ($sqlState) {
            self::UNIQUE_VIOLATION => HttpException::conflict('This record already exists.'),
            self::FOREIGN_KEY_VIOLATION => HttpException::conflict('This record is linked to other data, so it can\'t be changed like this.'),
            self::CHECK_VIOLATION,
            self::NOT_NULL_VIOLATION,
            self::VALUE_TOO_LONG,
            self::NUMBER_OUT_OF_RANGE => HttpException::badRequest('Some values are not allowed. Please check the form.'),
            default => self::unexpectedDatabaseError($error),
        };
    }
```

**Что делает.** Сломанный JSON даёт 400, слишком большой запрос 413. Ошибки PostgreSQL превращаются в понятные ответы: повтор уникального значения дает 409, нарушение ограничения 400, база недоступна 503. Подробности ошибки пишутся только в лог сервера, посетитель их не видит.

## 4. База данных и продвинутый SQL

### 4.1 Не меньше 8 связанных таблиц

**Файл:** `backend/database/schema.sql:8-19` (вся схема в файле `schema.sql`)

**Где используется:** `schema.sql` выполняет `backend/database/setup.php:53` (локально), команда `psql … -f backend/database/schema.sql` (так залита база на Render) и образ `backend/database/Dockerfile` при `docker compose`; таблицы читают и пишут все файлы в `backend/app/Repositories/`

В базе **13 таблиц**. Схема со всеми связями нарисована в начале `schema.sql`:

`backend/database/schema.sql:8-19`

```sql
--  13 related tables:
--
--    regions ─┐                 ┌─ adventure_months
--             ├─< adventures >──┼─ adventure_group_types
--  categories ┘      │  │  │    └─ adventure_includes
--                    │  │  └──────< favorites >──┐
--                    │  └─────────< reviews  >───┤
--                    └──< bookings >─────────────┤
--                           │                    │
--             booking_status_history >───────── users ──< password_resets
--                                                 └─────< messages
-- =====================================================================
```

**Что делает.** `regions` и `categories` → `adventures` → месяцы, группы, «что включено», брони, отзывы, избранное; `users` связан с бронями, отзывами, избранным, сообщениями и ссылками сброса пароля.

### 4.2 Первичные и внешние ключи, связи, ограничения

**Файл:** `backend/database/schema.sql:29-43,110-131,148-157`

**Где используется:** ограничения срабатывают при каждом `INSERT`/`UPDATE` из репозиториев; нарушение превращает `ErrorHandler::fromDatabaseError()` (`ErrorHandler.php:67-73`) в ответ 409 или 400; уникальную почту проверяет `UserRepository::isEmailTaken()` (`UserRepository.php:39`) ← `AccountService::assertEmailIsFree()` (`AccountService.php:108`, вызов `:31`)

`backend/database/schema.sql:29-43`

```sql
CREATE TABLE users (
  id            INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
  first_name    VARCHAR(40)  NOT NULL CHECK (btrim(first_name) <> ''),
  last_name     VARCHAR(40)  NOT NULL CHECK (btrim(last_name) <> ''),
  email         VARCHAR(254) NOT NULL CHECK (email LIKE '%_@_%._%'),
  password_hash VARCHAR(255) NOT NULL,                 -- bcrypt from password_hash(), never the real password
  phone         VARCHAR(20)  NOT NULL DEFAULT '',
  birth_date    DATE         CHECK (birth_date > DATE '1900-01-01'),
  photo         TEXT         NOT NULL DEFAULT '',      -- small picture as a data: URL
  role          VARCHAR(10)  NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
  preferences   JSONB,                                 -- answers of the "Find my trip" quiz
  created_at    TIMESTAMPTZ  NOT NULL DEFAULT now()
);
-- the same email can't be registered twice, in any letter case
CREATE UNIQUE INDEX users_email_unique ON users (lower(email));
```

`backend/database/schema.sql:110-131`

```sql
CREATE TABLE bookings (
  id               INTEGER GENERATED BY DEFAULT AS IDENTITY (START WITH 10001) PRIMARY KEY,
  user_id          INTEGER      NOT NULL REFERENCES users (id) ON DELETE CASCADE,
  adventure_id     INTEGER      REFERENCES adventures (id) ON DELETE SET NULL,  -- trip deleted → booking stays
  title            VARCHAR(60)  NOT NULL,          -- copy of the title, so an old booking still makes sense
  trip_date        DATE         NOT NULL,
  people           SMALLINT     NOT NULL CHECK (people BETWEEN 1 AND 40),
  gear             BOOLEAN      NOT NULL DEFAULT FALSE,
  pickup           BOOLEAN      NOT NULL DEFAULT FALSE,
  phone            VARCHAR(20)  NOT NULL,
  notes            VARCHAR(300) NOT NULL DEFAULT '',
  price_per_person INTEGER      NOT NULL CHECK (price_per_person > 0),  -- price at the moment of booking
  total            INTEGER      NOT NULL CHECK (total >= price_per_person * people),
  status           VARCHAR(10)  NOT NULL DEFAULT 'Pending'
                   CHECK (status IN ('Pending', 'Confirmed', 'Completed', 'Cancelled')),
  created_at       TIMESTAMPTZ  NOT NULL DEFAULT now(),
  updated_at       TIMESTAMPTZ
);
CREATE INDEX bookings_user_idx      ON bookings (user_id);
CREATE INDEX bookings_adventure_idx ON bookings (adventure_id, trip_date);
CREATE INDEX bookings_status_idx    ON bookings (status);
CREATE INDEX bookings_date_idx      ON bookings (trip_date);
```

`backend/database/schema.sql:148-157`

```sql
CREATE TABLE reviews (
  id           INTEGER GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY,
  user_id      INTEGER       NOT NULL REFERENCES users (id) ON DELETE CASCADE,
  adventure_id INTEGER       NOT NULL REFERENCES adventures (id) ON DELETE CASCADE,
  rating       SMALLINT      NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment      VARCHAR(1000) NOT NULL CHECK (char_length(btrim(comment)) >= 10),
  created_at   TIMESTAMPTZ   NOT NULL DEFAULT now(),
  updated_at   TIMESTAMPTZ,
  UNIQUE (user_id, adventure_id)
);
```

**Что делает.** `PRIMARY KEY` даёт каждой строке свой номер. `REFERENCES … ON DELETE CASCADE` говорит: удалили пользователя, удалились и его брони. `ON DELETE SET NULL` у брони означает: удалили поездку, бронь осталась в истории. `CHECK` не даёт сохранить неверные данные (оценка 1-5, статус только из четырёх значений, людей 1-40). `UNIQUE INDEX … lower(email)` запрещает повторную почту в любом регистре.

### 4.3 Реалистичные тестовые данные

**Файл:** `backend/database/seed.sql:36-40`

**Где используется:** `seed.sql` выполняет `setup.php:55` (локально) и `psql` (Render); кнопка «Reset demo data» в `admin.html` → `admin/admin.js:50` `api.resetDemoData()` → `api.js:131` → `POST /api/admin/reset` (`routes.php:65`) → `AdminController::resetDemoData()` (`AdminController.php:129`) → `DemoDataRepository::restore()` (`DemoDataRepository.php:14`)

`backend/database/seed.sql:36-40`

```sql
INSERT INTO users (id, first_name, last_name, email, password_hash, phone, birth_date, role, preferences, created_at) VALUES
  (1,  'Admin',     'Tropa',       'admin@tropa.kz',          '$2y$10$nK9EUGOge864KmT9xaPN6udIilCQxCLb8b9t35nrbnEsEXnC/bAcO', '',                 NULL,         'admin', NULL, '2026-01-10 09:00+05'),
  (2,  'Dana',      'Akhmetova',   'dana@example.com',        '$2y$10$gAeEFl/iCtZpUudAlLG6TuOBD4zfrNwughCyWVpd/LCP3XlsAY5rq', '+7 701 555 12 34', '2003-04-17', 'user',
       '{"interests": ["hiking", "camping"], "level": "moderate", "budget": 50000, "length": "weekend", "month": 6, "company": "friends"}',
       '2026-02-03 18:24+05'),
```

**Что делает.** В `seed.sql`: 12 пользователей, 13 настоящих маршрутов Казахстана, 41 бронь, отзывы, сообщения. Пароли записаны как хэши bcrypt.

### 4.4 INSERT, SELECT, UPDATE и DELETE

**Файл:** `backend/app/Repositories/BookingRepository.php:62-73,125-132,149-152`, `backend/app/Repositories/AdventureRepository.php:186-189`

**Где используется:** `countBookedPeople()` (`BookingRepository.php:63`) ← `BookingService.php:100` (ответ `GET /api/adventures/{id}/availability`, `routes.php:32`, вызывает форма брони `booking.js:101`) и `BookingService.php:172`; `create()` (`:125`) ← `BookingService.php:75`; `updateStatus()` (`:149`) ← `saveStatusChange()` (`BookingService.php:209`); `AdventureRepository::delete()` (`:186`) ← `AdventureService.php:47` ← `AdventureController::destroy()` (`:105`)

**SELECT** (чтение с условием):

`backend/app/Repositories/BookingRepository.php:62-73`

```php
    /** How many places of this trip on this date are already taken (active bookings only). */
    public function countBookedPeople(int $adventureId, string $tripDate): int
    {
        return (int) $this->fetchValue(
            "SELECT COALESCE(SUM(people), 0)
             FROM bookings
             WHERE adventure_id = :adventureId
               AND trip_date = CAST(:tripDate AS date)
               AND status IN ('Pending', 'Confirmed')",
            ['adventureId' => $adventureId, 'tripDate' => $tripDate]
        );
    }
```

**INSERT** (создание и возврат номера новой строки):

`backend/app/Repositories/BookingRepository.php:125-132`

```php
    public function create(array $booking): int
    {
        return $this->insertAndReturnId(
            'INSERT INTO bookings (user_id, adventure_id, title, trip_date, people, gear, pickup,
                                   phone, notes, price_per_person, total)
             VALUES (:userId, :adventureId, :title, :tripDate, :people, :gear, :pickup,
                     :phone, :notes, :pricePerPerson, :total)
             RETURNING id',
```

**UPDATE** (смена статуса) и **DELETE** (удаление):

`backend/app/Repositories/BookingRepository.php:149-152`

```php
    public function updateStatus(int $id, string $status): void
    {
        $this->execute('UPDATE bookings SET status = :status, updated_at = now() WHERE id = :id', ['id' => $id, 'status' => $status]);
    }
```

`backend/app/Repositories/AdventureRepository.php:186-189`

```php
    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM adventures WHERE id = :id', ['id' => $id]) > 0;
    }
```

**Что делает.** Все запросы лежат в папке `backend/app/Repositories`, контроллеры и сервисы SQL не пишут. Значения подставляются параметрами (`:id`, `:status`), а не склеиваются в текст запроса.

### 4.5 Не меньше 8 сложных запросов

В проекте **14 сложных запросов (Q1-Q14)**. Они лежат в репозиториях, а те же запросы с примерами значений собраны в [`backend/database/queries.sql`](../backend/database/queries.sql) и готовы к запуску в pgAdmin. Разберём по приёмам.

#### JOIN нескольких таблиц и условия с сортировкой (Q1, каталог)

**Файл:** `backend/database/queries.sql:41-57` (то же в коде: `AdventureRepository::search()`, `AdventureRepository.php:75`)

**Где используется:** страница каталога: `pages/adventures.js:61` → `GET /api/adventures/search` (`routes.php:29`) → `AdventureController::search()` (`:53`) → `AdventureRepository::search()` (`:75`); подробная цепочка в разделе 1.4

`backend/database/queries.sql:41-57`

```sql
-- Q1. Catalog search: filters + sorting + one page of results          (AdventureRepository::search)
--     JOIN regions, categories · LEFT JOIN reviews · AVG, COUNT · subqueries · several conditions · LIMIT/OFFSET
SELECT a.id, a.title, r.name AS region, c.name AS category, a.difficulty, a.price,
       ROUND(AVG(rv.rating), 1) AS rating,
       COUNT(rv.id)             AS reviews_count,
       (SELECT json_agg(m.month ORDER BY m.month)
          FROM adventure_months m WHERE m.adventure_id = a.id) AS months
FROM adventures a
JOIN regions r       ON r.id = a.region_id
JOIN categories c    ON c.id = a.category_id
LEFT JOIN reviews rv ON rv.adventure_id = a.id
WHERE concat_ws(' ', a.title, a.location, r.name, c.name, a.short_description) ILIKE '%lake%'   -- ← search text
  AND a.price <= 60000                                                                          -- ← max price
  AND EXISTS (SELECT 1 FROM adventure_months m WHERE m.adventure_id = a.id AND m.month = 7)     -- ← month
GROUP BY a.id, r.id, c.id
ORDER BY rating DESC NULLS LAST, reviews_count DESC
LIMIT 6 OFFSET 0;                                                                               -- ← page 1
```

**Что делает.** Склеивает поездки с регионами и активностями (`JOIN`), подмешивает отзывы (`LEFT JOIN`), считает среднюю оценку (`AVG`) и число отзывов (`COUNT`), фильтрует по тексту, цене и месяцу, сортирует и берёт одну страницу (`LIMIT/OFFSET`). Виден в каталоге.

#### LEFT JOIN (Q3 и Q13)

**Файл:** `backend/database/queries.sql:67-73,196-206` (код: `LookupRepository.php:15`, `ReportRepository.php:241`)

**Где используется:** Q3: `findCategoriesWithCounts()` вызывают `AdventureController::home()` (`:32`, главная, `home.js:55`) и `lookups()` (`:41`, `pages/adventures.js:173`, `admin/adventures.js:91`); Q13: `AdminController::reports()` (`AdminController.php:59`) ← `GET /api/admin/reports` (`routes.php:58`) ← `api.getReports()` (`api.js:123`) ← `admin/reports.js:191` ← раздел Reports в `admin.html`

`backend/database/queries.sql:67-73`

```sql
-- Q3. Every activity with the number of its trips — also the ones with 0     (LookupRepository::findCategoriesWithCounts)
--     LEFT JOIN · COUNT · GROUP BY
SELECT c.code, c.name, COUNT(a.id) AS adventures_count
FROM categories c
LEFT JOIN adventures a ON a.category_id = c.id
GROUP BY c.id
ORDER BY c.id;
```

`backend/database/queries.sql:196-206`

```sql
-- Q13. Report: every region, also the ones without trips                  (ReportRepository::findRegionSummary)
--      LEFT JOIN of 3 tables · COUNT DISTINCT · MIN
SELECT r.name AS region,
       COUNT(DISTINCT a.id) AS adventures,
       MIN(a.price)         AS cheapest,
       COUNT(b.id)          AS bookings
FROM regions r
LEFT JOIN adventures a ON a.region_id = r.id
LEFT JOIN bookings b   ON b.adventure_id = a.id AND b.status <> 'Cancelled'
GROUP BY r.id, r.name
ORDER BY adventures DESC, r.name;
```

**Что делает.** `LEFT JOIN` оставляет **все** строки слева, даже если справа пусто. Поэтому видны активности и регионы с нулём поездок (например, Mangystau region — 0 trips). Q3 виден в фильтре каталога и на главной, Q13 в отчётах админки.

#### Подзапросы и HAVING (Q11)

**Файл:** `backend/database/queries.sql:166-183` (код: `ReportRepository::findTopCustomers()`, `ReportRepository.php:177`)

**Где используется:** `AdminController::reports()` (`AdminController.php:57`) ← `GET /api/admin/reports` (`routes.php:58`) ← `api.getReports()` (`api.js:123`) ← `admin/reports.js:191` → таблица «Top customers» в Reports

`backend/database/queries.sql:166-183`

```sql
-- Q11. Report: customers who spent more than an average customer          (ReportRepository::findTopCustomers)
--      GROUP BY · HAVING with a subquery inside a subquery
SELECT u.first_name || ' ' || u.last_name AS customer,
       COUNT(b.id)      AS trips,
       SUM(b.total)     AS spent,
       MAX(b.trip_date) AS last_trip
FROM users u
JOIN bookings b ON b.user_id = u.id
WHERE b.status IN ('Confirmed', 'Completed')
GROUP BY u.id
HAVING SUM(b.total) > (
    SELECT AVG(customer_total)
    FROM (SELECT SUM(total) AS customer_total
          FROM bookings
          WHERE status IN ('Confirmed', 'Completed')
          GROUP BY user_id) AS totals_per_customer
)
ORDER BY spent DESC;
```

**Что делает.** Внутренний запрос считает среднюю сумму трат клиента, внешний оставляет тех, кто потратил **больше среднего**. `HAVING` отбирает группы после `GROUP BY` (на `WHERE` это нельзя, суммы ещё нет). Виден в админке: Reports → Top customers.

#### Агрегаты COUNT, SUM, AVG, MAX и GROUP BY (Q9)

**Файл:** `backend/database/queries.sql:135-149` (код: `ReportRepository::findTopAdventures()`, `ReportRepository.php:110`)

**Где используется:** `AdminController::reports()` (`AdminController.php:55`) ← `GET /api/admin/reports` (`routes.php:58`) ← `api.getReports()` (`api.js:123`) ← `admin/reports.js:191` → таблица «Top adventures»

`backend/database/queries.sql:135-149`

```sql
-- Q9. Report: top adventures by revenue                                  (ReportRepository::findTopAdventures)
--     3 tables · COUNT, SUM · subquery for the rating
SELECT a.title, c.name AS category,
       COUNT(b.id)   AS bookings,
       SUM(b.people) AS travellers,
       SUM(b.total)  AS revenue,
       (SELECT ROUND(AVG(rv.rating), 1) FROM reviews rv WHERE rv.adventure_id = a.id) AS rating
FROM adventures a
JOIN categories c ON c.id = a.category_id
JOIN bookings b   ON b.adventure_id = a.id
WHERE b.status IN ('Confirmed', 'Completed')
  AND b.trip_date BETWEEN DATE '2026-01-01' AND DATE '2026-12-31'      -- ← period
GROUP BY a.id, c.name
ORDER BY revenue DESC
LIMIT 5;
```

**Что делает.** Q9 использует три таблицы, считает брони (`COUNT`), людей и деньги (`SUM`) по каждой поездке (`GROUP BY`) и подзапросом вытаскивает рейтинг. Показывает топ-5 поездок по выручке. Виден в админке: Reports → Top adventures.

#### Запросы по датам и отчёты (Q7 и Q8)

**Файл:** `backend/database/queries.sql:109-120,122-133` (код: `ReportRepository.php:48` и `:80`)

**Где используется:** Q7: `AdminController::stats()` (`AdminController.php:38`) ← `GET /api/admin/stats` (`routes.php:57`) ← `api.getStats()` (`api.js:124`) ← `admin/dashboard.js:77` → таблица Upcoming departures; Q8: `AdminController::reports()` (`AdminController.php:54`) ← `routes.php:58` ← `admin/reports.js:191` → таблица по месяцам

`backend/database/queries.sql:109-120`

```sql
-- Q7. Dashboard: departures in the next 60 days                           (ReportRepository::findUpcomingDepartures)
--     date-based · JOIN · GROUP BY two columns · SUM
SELECT b.trip_date, a.title, a.group_max,
       COUNT(b.id)                 AS bookings,
       SUM(b.people)               AS people,
       a.group_max - SUM(b.people) AS places_left
FROM bookings b
JOIN adventures a ON a.id = b.adventure_id
WHERE b.status IN ('Pending', 'Confirmed')
  AND b.trip_date BETWEEN CURRENT_DATE AND CURRENT_DATE + 60            -- ← days
GROUP BY b.trip_date, a.id
ORDER BY b.trip_date;
```

`backend/database/queries.sql:122-133`

```sql
-- Q8. Report: bookings and revenue per month                             (ReportRepository::findMonthlyRevenue)
--     date_trunc · GROUP BY · COUNT, SUM, AVG with FILTER · BETWEEN dates
SELECT to_char(date_trunc('month', trip_date), 'YYYY-MM')                          AS month,
       COUNT(*)                                                                    AS bookings,
       COUNT(*) FILTER (WHERE status = 'Cancelled')                                AS cancelled,
       COALESCE(SUM(people) FILTER (WHERE status <> 'Cancelled'), 0)               AS travellers,
       COALESCE(SUM(total) FILTER (WHERE status IN ('Confirmed', 'Completed')), 0) AS revenue,
       ROUND(AVG(total) FILTER (WHERE status <> 'Cancelled'))                      AS average_booking
FROM bookings
WHERE trip_date BETWEEN DATE '2026-01-01' AND DATE '2026-12-31'        -- ← period
GROUP BY date_trunc('month', trip_date)
ORDER BY date_trunc('month', trip_date);
```

**Что делает.** Q7 показывает отправления в ближайшие 60 дней (`CURRENT_DATE + 60`) и оставшиеся места, это дашборд админки. Q8 собирает брони и выручку **по месяцам** (`date_trunc('month', …)`) за выбранный период (`BETWEEN`). Условие `FILTER (WHERE …)` считает отмены и деньги в одном проходе.

#### Не меньше 3 запросов с несколькими таблицами и агрегатами

**Файл:** Q9 (`queries.sql:135-149`), Q10 (`queries.sql:151-164`), Q13 (`queries.sql:196-206`); код: `ReportRepository.php:110,144,241`

**Где используется:** все три вызывает `AdminController::reports()` (`AdminController.php:55,56,59`) ← `GET /api/admin/reports` (`routes.php:58`) ← `api.getReports()` (`api.js:123`) ← `admin/reports.js:191`

Это Q9 (3 таблицы, выше), **Q10** (3 таблицы, проценты отмен) и Q13 (3 таблицы, выше):

`backend/database/queries.sql:151-164`

```sql
-- Q10. Report: every activity — trips, bookings, revenue, % cancelled     (ReportRepository::findCategoryPerformance)
--      LEFT JOIN of 3 tables · COUNT DISTINCT · percentage with NULLIF · correlated subquery
SELECT c.name AS category,
       COUNT(DISTINCT a.id)                                                                   AS adventures,
       COUNT(b.id)                                                                            AS bookings,
       COALESCE(SUM(b.total) FILTER (WHERE b.status IN ('Confirmed', 'Completed')), 0)        AS revenue,
       ROUND(100.0 * COUNT(b.id) FILTER (WHERE b.status = 'Cancelled') / NULLIF(COUNT(b.id), 0), 1) AS cancel_rate,
       (SELECT ROUND(AVG(price)) FROM adventures WHERE category_id = c.id)                    AS average_price
FROM categories c
LEFT JOIN adventures a ON a.category_id = c.id
LEFT JOIN bookings b   ON b.adventure_id = a.id
                      AND b.trip_date BETWEEN DATE '2026-01-01' AND DATE '2026-12-31'  -- ← period
GROUP BY c.id, c.name
ORDER BY revenue DESC;
```

**Что делает.** Q10 по каждой активности считает поездки, брони, выручку и процент отмен. `NULLIF(COUNT(b.id), 0)` защищает от деления на ноль, а подзапрос считает среднюю цену. Виден в админке: Reports → Performance by activity.

### 4.6 Транзакция или механизм согласованности

**Файл:** `backend/app/Core/Database.php:29-41`, `backend/app/Repositories/AdventureRepository.php:131-137`, `backend/database/queries.sql:225-242`

**Где используется:** `Database::transaction()` вызывают `BookingService.php:67` (создание брони), `:114` (отмена), `:129` (смена статуса), `AdventureService.php:25,35` (создание и правка поездки), `AccountService.php:98` (сброс пароля); блокировки: `lockForBooking()` вызывает `BookingService.php:68`, `lockById()` — `:115` и `:130`

`backend/app/Core/Database.php:29-41`

```php
    public static function transaction(callable $work): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
```

`backend/app/Repositories/AdventureRepository.php:131-137`

```php
    /**
     * Reads the trip AND locks its row until the transaction ends (SELECT ... FOR UPDATE).
     * Two people booking the last places at the same moment are handled one after another.
     */
    public function lockForBooking(int $id): ?array
    {
        $row = $this->fetchOne('SELECT id, title, price, group_max FROM adventures WHERE id = :id FOR UPDATE', ['id' => $id]);
```

`backend/database/queries.sql:225-242`

```sql
BEGIN;

-- 1. lock the trip row: a second booking of the same trip waits here until we finish
SELECT id, title, price, group_max FROM adventures WHERE id = 13 FOR UPDATE;

-- 2. count the places that are already taken on that date
SELECT COALESCE(SUM(people), 0) FROM bookings
WHERE adventure_id = 13 AND trip_date = DATE '2027-03-13' AND status IN ('Pending', 'Confirmed');

-- 3. save the booking (the PHP code counts the total: 9 000 × 2) and its first status
INSERT INTO bookings (user_id, adventure_id, title, trip_date, people, phone, price_per_person, total)
VALUES (2, 13, 'Kok-Zhailau meadow walk', DATE '2027-03-13', 2, '+7 701 555 12 34', 9000, 18000);

INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by)
VALUES (currval(pg_get_serial_sequence('bookings', 'id')), NULL, 'Pending', 2);

-- ROLLBACK = "undo everything" (the demo data stays clean); the application runs COMMIT here
ROLLBACK;
```

**Что делает.** `BEGIN → работа → COMMIT`, а если что-то упало, то `ROLLBACK`: в базе никогда не остаётся половина изменений. `SELECT … FOR UPDATE` блокирует строку поездки, чтобы двое не заняли последние места одновременно. Так работают бронирование, смена статуса, отмена, правка поездки и сброс пароля.

**Как показать на защите.** тест TC-12: после отказа в брони число строк в `bookings` и `booking_status_history` не изменилось.

### 4.7 Результаты запросов видны в приложении

**Файл:** см. таблицу соответствий в `docs/SQL_QUERIES.md`

**Где используется:** Q1/Q2: `pages/adventures.js:61`; Q3: `home.js:55`; Q4: `ReviewController.php:28` ← `details.js:54`; Q5: `AdminController.php:68` ← `admin/users.js:47`; Q6: `BookingService.php:100` ← `booking.js:101`; Q7: `admin/dashboard.js:77`; Q8–Q13: `admin/reports.js:191`; Q14: `AdventureController.php:77` ← `GET /api/adventures/{id}/similar` ← `api.getSimilar()` ← `details.js:385`

Q1, Q2, Q14 в каталоге и «похожих поездках»; Q3 на главной и в фильтрах; Q4 в блоке отзывов; Q5 в Admin → Users; Q6 в форме брони («N of M places left»); Q7 на дашборде; Q8-Q13 в Admin → Reports. Таблица соответствий есть в [SQL_QUERIES.md](SQL_QUERIES.md).

## 5. JavaScript, DOM и события

### 5.1 Не меньше трёх рабочих функций JavaScript

**Файл:** `frontend/js/pages/booking.js:23-28,117-133`, `frontend/js/services/recommendation.js:56-66,81-88,97-124`, `frontend/js/pages/details.js:192-222`

**Где используется:** цена: `updatePriceSummary()` (`booking.js:117`) вызывается на `input` и `change` формы (`booking.js:295-296`) и использует `calculateTotal()` (`booking.js:23`); квиз: `getRecommendations()` (`recommendation.js:120`) вызывают `recommend.js:83` (страница Find my trip) и `home.js:70` (личные подборки), внутри `scoreAdventure()` (`:103`) прогоняет `CHECKS` (`:97`); отзывы: форма (`details.js:145`) → `handleReviewSubmit()` (`:192`) → `loadReviews()` (`:217`)

**Функция 1: живая цена и свободные места в форме брони.** Цена пересчитывается при каждом изменении:

`frontend/js/pages/booking.js:23-28, 117-133`

```javascript
function calculateTotal(people, withGear, withPickup) {
  let total = trip.price * people;
  if (withGear) total += GEAR_PRICE_PER_PERSON * people;
  if (withPickup) total += PICKUP_PRICE_PER_GROUP;
  return total;
}
// …
function updatePriceSummary() {
  const people = Number(form.elements.people.value);
  const isValidPeople = Number.isInteger(people) && people >= 1 && people <= trip.groupMax;
  const count = isValidPeople ? people : 0;
  const withGear = form.elements.gear.checked;
  const withPickup = form.elements.pickup.checked;

  const rows = [[`${formatPrice(trip.price)} × ${count || "–"}`, trip.price * count]];
  if (withGear) rows.push([`Gear rental × ${count || "–"}`, GEAR_PRICE_PER_PERSON * count]);
  if (withPickup) rows.push(["Pickup from your hotel", PICKUP_PRICE_PER_GROUP]);

  const total = count ? calculateTotal(count, withGear, withPickup) : 0;

  document.getElementById("summary-rows").innerHTML = `
    ${rows.map(([label, amount]) => `<li><span>${label}</span><span>${formatPrice(amount)}</span></li>`).join("")}
    <li class="total"><span>Total</span><span>${formatPrice(total)}</span></li>`;
}
```

**Функция 2: подбор поездок по квизу.** Каждая поездка получает баллы за совпадение:

`frontend/js/services/recommendation.js:56-66, 81-88, 97-124`

```javascript
function checkBudget(adventure, answers) {
  const overBudget = adventure.price - answers.budget;

  if (overBudget <= 0) {
    return { points: 20, reason: goodReason("Fits your budget") };
  }
  if (overBudget <= answers.budget * 0.15) {
    return { points: 8, reason: okReason(`${formatPrice(overBudget)} over your budget`) };
  }
  return { points: 0, reason: badReason(`Over budget by ${formatPrice(overBudget)}`) };
}
// …
function checkSeason(adventure, answers) {
  const month = MONTHS_FULL[answers.month - 1];

  if (adventure.months.includes(answers.month)) {
    return { points: 10, reason: goodReason(`Runs in ${month}`) };
  }
  return { points: -30, reason: badReason(`Doesn't run in ${month} (${formatSeason(adventure.months)})`) };
}
// …
const CHECKS = [checkActivity, checkDifficulty, checkBudget, checkTripLength, checkSeason, checkGroup];
const REASON_ORDER = { good: 0, ok: 1, bad: 2 };

/* ---------- result ---------- */

// answers = { interests, level, budget, length, month, company } from the quiz
function scoreAdventure(adventure, answers) {
  const results = CHECKS.map((check) => check(adventure, answers));

  const points = results.reduce((sum, result) => sum + result.points, 0);
  const reasons = results
    .map((result) => result.reason)
    .filter((reason) => reason !== null)
    .sort((a, b) => REASON_ORDER[a.type] - REASON_ORDER[b.type]);

  return {
    adventure,
    percent: Math.max(0, Math.min(100, points)),
    reasons
  };
}

// all adventures scored, best match first (same score → higher rating first)
function getRecommendations(adventures, answers) {
  return adventures
    .map((adventure) => scoreAdventure(adventure, answers))
    .sort((a, b) => b.percent - a.percent || b.adventure.rating - a.adventure.rating);
}
```

**Функция 3: отзывы без перезагрузки страницы:**

`frontend/js/pages/details.js:192-222`

```javascript
async function handleReviewSubmit(event, form) {
  event.preventDefault();
  const alertBox = document.getElementById("review-alert");
  hideAlert(alertBox);

  if (!validateForm(form, reviewRules)) {
    showAlert(alertBox, "Please choose the stars and write a few words.");
    return;
  }

  const review = {
    rating: Number(form.elements.rating.value),
    comment: form.elements.comment.value.trim()
  };

  setFormBusy(form, true);
  try {
    if (editingReviewId !== null) {
      await api.updateReview(editingReviewId, review);
      showToast("Your review was updated");
    } else {
      await api.addReview(adventureId, review);
      showToast("Thank you! Your review is published");
    }
    editingReviewId = null;
    await loadReviews(); // the list and the average change without reloading the page
  } catch (error) {
    showServerError(form, alertBox, error);
    setFormBusy(form, false);
  }
}
```

**Что делает.** Это три основные функции. Ещё есть поиск и фильтры каталога (раздел 1.4), избранное ♥, админские таблицы. Баллы квиза: активность 35, сложность 20, бюджет 20, длительность 10, сезон 10 (или −30, если поездки нет в этом месяце), компания 5, всего 100.

**Как показать на защите.** Find my trip → ответьте на вопросы → видны проценты и причины («Fits your budget»). Потом откройте поездку и форму брони, меняйте число людей.

### 5.2 Работа с DOM: создание и изменение элементов

**Файл:** `frontend/js/components/adventure-card.js:5-14`

**Где используется:** `adventureCard()` вызывают `renderCards()` (`adventure-card.js:49`) ← `pages/adventures.js:83`, `home.js:59`; `renderMatchCards()` (`adventure-card.js:53`) ← `recommend.js:99`, `home.js:71`; `details.js:295`

`frontend/js/components/adventure-card.js:5-14`

```javascript
function adventureCard(adventure, match = null) {
  const link = `${ROOT}pages/details.html?id=${adventure.id}`;

  return `
    <article class="card">
      <a class="card-media" href="${link}">
        <img src="${escapeHtml(imageSrc(adventure.image))}" alt="${escapeHtml(adventure.title)}" loading="lazy">
        <span class="card-tag">${escapeHtml(adventure.categoryName)}</span>
        ${match ? `<span class="card-match">${match.percent}% match</span>` : ""}
      </a>
```

**Что делает.** Карточка поездки собирается из данных (`adventure`) как HTML-текст и вставляется в страницу (`grid.innerHTML = …`). Так же строятся таблицы, отзывы, страница поездки и админка. Названия и тексты проходят через `escapeHtml()`.

### 5.3 Обработка событий

**Файл:** `frontend/js/pages/adventures.js:148-165`

**Где используется:** `setUpEvents()` запускает старт страницы `pages/adventures.js:185` (после `fillCategoryOptions()`, `:183`); обработчики вызывают `handleFilterChange()` (`:138`) → `loadAdventures()` (`:51`); клик по номеру страницы ловит `handlePaginationClick()` (`:127`); другие события: `layout.js:109,118,121` (click, keydown, resize), `booking.js:295-299`

`frontend/js/pages/adventures.js:148-165`

```javascript
function setUpEvents() {
  let searchTimer = null;
  form.elements.q.addEventListener("input", () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(handleFilterChange, SEARCH_DELAY);
  });

  form.querySelectorAll("select").forEach((select) => select.addEventListener("change", handleFilterChange));

  form.addEventListener("submit", (event) => {
    event.preventDefault();
    clearTimeout(searchTimer);
    handleFilterChange();
  });

  document.getElementById("reset-filters").addEventListener("click", clearFilters);
  pagination.addEventListener("click", handlePaginationClick);
}
```

**Что делает.** `input` (набор текста в поиске с паузой 0,3 секунды), `change` (выбор в списке), `submit` (форма), `click` (кнопки страниц и сброса). В других местах есть `keydown` (Esc закрывает меню) и `hashchange` (разделы админки).

### 5.4 Проверка форм на стороне клиента

**Файл:** `frontend/js/core/validation.js:13-27,109-122,125-134`, `frontend/js/pages/booking.js:73-85`

**Где используется:** `validateForm()` вызывают формы: `login.js:32`, `register.js:55`, `booking.js:159`, `profile.js:281`, `details.js:197`, `forgot.js:26,51`, `contact.js:29`, `recommend.js:109`, `admin/adventures.js:177`; правила брони строит `buildRules()` (`booking.js:73`)

`frontend/js/core/validation.js:13-27, 109-122, 125-134`

```javascript
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i;
const PHONE_PATTERN = /^(\+7|8)7\d{9}$/; // Kazakhstan mobile: +7 7xx xxx xx xx

/* ---------- checks ---------- */

function required(message = "This field is required") {
  return (value) => (value.trim() === "" ? message : "");
}

function isEmail() {
  return (value) => {
    if (value.trim() === "") return "";
    return EMAIL_PATTERN.test(value.trim()) ? "" : "Please enter a valid email, like name@mail.com";
  };
}
// …
function validateField(form, fieldName, checks) {
  const value = form.elements[fieldName].value ?? "";
  const element = getFieldElement(form, fieldName);

  for (const check of checks) {
    const error = check(value, form, fieldName);
    if (error) {
      showFieldError(element, error);
      return false;
    }
  }
  clearFieldError(element);
  return true;
}
// …
function validateForm(form, rules) {
  const wrongFields = Object.keys(rules).filter(
    (fieldName) => !validateField(form, fieldName, rules[fieldName])
  );

  if (wrongFields.length > 0) {
    getFieldElement(form, wrongFields[0]).focus();
  }
  return wrongFields.length === 0;
}
```

Правила описываются списком у каждой формы. Например, в форме брони:

`frontend/js/pages/booking.js:73-85`

```javascript
function buildRules() {
  return {
    date: [required("Choose a date"), isValidTripDate()],
    people: [
      required("How many people are going?"),
      isWholeNumber(1, trip.groupMax, `Number of people must be from 1 to ${trip.groupMax}`),
      fitsInFreePlaces()
    ],
    phone: [required("We need a phone number to contact you before the trip"), isPhone()],
    notes: [maxLength(NOTES_MAX_LENGTH, `Please keep notes under ${NOTES_MAX_LENGTH} characters`)],
    agree: [isChecked("Please accept the cancellation rules")]
  };
}
```

**Что делает.** Каждое поле получает список проверок. Первая провалившаяся показывается под полем, а курсор встаёт в первое неверное поле. Те же правила повторяет сервер (раздел 3.2), так что обойти проверку нельзя.

**Как показать на защите.** в `/register.html` оставьте поля пустыми и нажмите «Create account».

### 5.5 Поиск, фильтры и сортировка без перезагрузки

**Файл:** `frontend/js/pages/adventures.js:40-47,70-85`

**Где используется:** `loadAdventures()` (`pages/adventures.js:51`) → `showResults()` (`:70`); адрес меняет `writeFiltersToAddress()` (`:40`, вызов `:55`) через `history.replaceState` (`:46`); цепочка запроса в разделе 1.4

Код этой функции показан в разделе 1.4: `loadAdventures()` отправляет запрос через `fetch`, а `showResults()` заменяет карточки на странице. Адрес браузера меняется через `history.replaceState`, поэтому ссылку на отфильтрованный список можно скопировать.

`frontend/js/pages/adventures.js:40-47, 70-85`

```javascript
function writeFiltersToAddress(filters) {
  const query = toQueryString({
    ...filters,
    sort: filters.sort === DEFAULT_SORT ? "" : filters.sort,
    page: currentPage > 1 ? currentPage : ""
  });
  history.replaceState(null, "", window.location.pathname + query);
}
// …
function showResults(result) {
  doneLoading(grid);
  resultCount.textContent = result.total === 1 ? "1 adventure" : `${result.total} adventures`;

  if (result.total === 0) {
    showNoResults();
    return;
  }
  if (result.items.length === 0) { // e.g. ?page=99 in the address → show the last page
    goToPage(result.pages);
    return;
  }

  renderCards(grid, result.items);
  renderPagination(result.page, result.pages);
}
```

### 5.6 Сообщения об успехе и ошибках, диалоги подтверждения

**Файл:** `frontend/js/components/toast.js:6-20`, `frontend/js/pages/profile.js:198-211`

**Где используется:** `showToast()` вызывается 27 раз по страницам (например `profile.js:207`, `details.js:211,214`); `confirm()` перед необратимым: `profile.js:202` (отмена брони), `details.js:236` (удаление отзыва), `admin/admin.js:45` (сброс данных), `admin/adventures.js:220` (удаление поездки), `admin/users.js:66,86`, `admin/messages.js:55`, `admin/bookings.js:70`

**Короткое сообщение внизу экрана:**

`frontend/js/components/toast.js:6-20`

```javascript
function showToast(message) {
  let toast = document.querySelector(".toast");
  if (!toast) {
    toast = document.createElement("div");
    toast.className = "toast";
    toast.setAttribute("role", "status");
    document.body.append(toast);
  }

  toast.textContent = message;
  toast.classList.add("show");

  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toast.classList.remove("show"), TOAST_DURATION);
}
```

**Подтверждение перед необратимым действием:**

`frontend/js/pages/profile.js:198-211`

```javascript
  const button = event.target.closest("[data-cancel]");
  if (!button) return;

  const bookingId = Number(button.dataset.cancel);
  if (!confirm(`Cancel booking #${bookingId}? This can't be undone.`)) return;

  try {
    await api.cancelBooking(bookingId);
    await showBookings();
    showToast(`Booking #${bookingId} was cancelled`);
  } catch (error) {
    showToast(error.message);
  }
}
```

**Что делает.** `showToast('Booking #… was cancelled')` показывает успех, а `confirm(…)` спрашивает подтверждение перед отменой брони, удалением отзыва, поездки, пользователя, сообщения и сбросом демо-данных.

### 5.7 JavaScript работает с настоящими данными

**Файл:** `frontend/js/core/api.js:33-63`

**Где используется:** все вызовы `api.*` идут в `request()` (`api.js:33`) → `fetch` (`api.js:40`) → Vercel → Render → база; примеры: `home.js:55`, `pages/adventures.js:61`, `booking.js:101,166`

Все примеры выше берут данные из базы через API: карточки, цены, места, отзывы, брони. Заглушек и вымышленных массивов в коде нет.

## 6. AJAX, JSON и веб-сервисы

### 6.1 Не меньше двух асинхронных операций через Fetch API

**Файл:** `frontend/js/core/api.js:33-63`

**Где используется:** `request()` вызывает каждый метод объекта `api` (`api.js:82-131`); токен CSRF получает `getCsrfToken()` (`api.js:12`, вызов `:39`); `fetch` на `api.js:40`; повтор при 403 — `api.js:54-57`

`frontend/js/core/api.js:33-63`

```javascript
async function request(method, path, data, isRetry = false) {
  const headers = { Accept: "application/json" };
  if (data !== undefined) headers["Content-Type"] = "application/json";

  let response;
  try {
    if (method !== "GET") headers["X-CSRF-Token"] = await getCsrfToken();
    response = await fetch(`${ROOT}api${path}`, {
      method,
      headers,
      body: data !== undefined ? JSON.stringify(data) : undefined,
      credentials: "same-origin"
    });
  } catch {
    throw new ApiError("Can't reach the server. Check your internet connection and try again.", 0);
  }

  const result = await readJson(response);

  // The token belongs to the session. After "Log out" or when the session has expired the
  // saved token is old: ask for a new one and send the request once more.
  if (response.status === 403 && method !== "GET" && !isRetry && result?.error?.includes("session has expired")) {
    csrfTokenRequest = null;
    return request(method, path, data, true);
  }

  if (!response.ok) {
    throw new ApiError(result?.error ?? "Something went wrong on the server", response.status, result?.field);
  }
  return result;
}
```

**Что делает.** Все запросы сайта к серверу идут через одну функцию `request()`: она вызывает `fetch`, при необходимости добавляет токен CSRF и превращает ответ в JSON. В файле описаны 40+ операций: `api.searchAdventures`, `api.createBooking`, `api.addReview` и др. Одна из них, `getAvailability`, проверяет места, пока вы выбираете дату.

### 6.2 Обмен данными между PHP и JavaScript в формате JSON

**Файл:** `backend/app/Core/Response.php:11-19`, `backend/app/Core/Request.php:72-88`

**Где используется:** `Response::json()` вызывают `api/index.php:20` (успех) и `ErrorHandler::sendApiError()` (`ErrorHandler.php:43`, ошибка); `readJsonBody()` вызывает `Request::fromGlobals()` (`Request.php:32`) ← `api/index.php:16`; браузер отправляет JSON в `api.js:35,43` и читает ответ в `readJson()` (`api.js:66`)

**Сервер отправляет JSON:**

`backend/app/Core/Response.php:11-19`

```php
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');          // personal data must not stay in caches
        header('X-Content-Type-Options: nosniff');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        exit;
    }
```

**Сервер читает JSON от браузера:**

`backend/app/Core/Request.php:72-88`

```php
    private static function readJsonBody(): array
    {
        if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > self::MAX_BODY_BYTES) {
            throw new HttpException(413, 'The data is too big — try a smaller photo');
        }

        $text = file_get_contents('php://input');
        if ($text === '' || $text === false) {
            return [];
        }

        $data = json_decode($text, true);
        if (!is_array($data)) {
            throw HttpException::badRequest('The request is not valid JSON');
        }
        return $data;
    }
```

**Что делает.** Заголовок `Content-Type: application/json` и `JSON_UNESCAPED_UNICODE` позволяют передавать русский текст. Заголовок `nosniff` запрещает браузеру считать JSON страницей.

### 6.3 Не меньше одного PHP-эндпоинта со структурированным JSON

**Файл:** `backend/app/routes.php:25-35`, `backend/app/Controllers/AdventureController.php:52-65`

**Где используется:** `api/index.php:19` загружает `routes.php`, `Router::dispatch()` (`Router.php:51`, вызов `api/index.php:20`) запускает метод контроллера; `search()` вызывает каталог `pages/adventures.js:61`

`backend/app/routes.php:25-35`

```php
// adventures
$router->get('/home', [AdventureController::class, 'home']);                                  // anyone
$router->get('/lookups', [AdventureController::class, 'lookups']);                            // anyone
$router->get('/adventures', [AdventureController::class, 'index']);                           // anyone
$router->get('/adventures/search', [AdventureController::class, 'search']);                   // anyone
$router->get('/adventures/{id}', [AdventureController::class, 'show']);                       // anyone
$router->get('/adventures/{id}/similar', [AdventureController::class, 'similar']);                // anyone
$router->get('/adventures/{id}/availability', [AdventureController::class, 'availability']);  // anyone
$router->post('/adventures', [AdventureController::class, 'store']);                          // admin
$router->put('/adventures/{id}', [AdventureController::class, 'update']);                     // admin
$router->delete('/adventures/{id}', [AdventureController::class, 'destroy']);                 // admin
```

`backend/app/Controllers/AdventureController.php:52-65`

```php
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
```

**Что делает.** Таблица маршрутов `routes.php` связывает адрес с методом контроллера. Например, `GET /api/adventures/search` отвечает `{items, total, page, perPage, pages}`. Всего в проекте больше 40 эндпоинтов.

**Как показать на защите.** откройте в браузере `https://project-final-fnlk.onrender.com/api/home`: виден живой JSON.

### 6.4 Индикаторы загрузки, успешные ответы, пустые результаты и ошибки

**Файл:** `frontend/js/components/loader.js:7-25`

**Где используется:** `showLoading()` вызывает, например, `pages/adventures.js:56`, `showError()` — `pages/adventures.js:66`, пустой результат — `showNoResults()` (`pages/adventures.js:75`); всего 21 вызов `showLoading/showEmpty/showError` по страницам

`frontend/js/components/loader.js:7-25`

```javascript
function showLoading(container, text = "Loading…") {
  container.setAttribute("aria-busy", "true");
  container.innerHTML = loaderHtml(text);
}

function showEmpty(container, text) {
  container.removeAttribute("aria-busy");
  container.innerHTML = `<p class="empty-note">${escapeHtml(text)}</p>`;
}

function showError(container, text, retry) {
  container.removeAttribute("aria-busy");
  container.innerHTML = errorHtml(text);
  container.querySelector("[data-retry]").addEventListener("click", retry);
}

function doneLoading(container) {
  container.removeAttribute("aria-busy");
}
```

**Что делает.** Каждый блок с данными проходит четыре состояния: **загрузка** (спиннер с текстом), **успех** (данные), **пусто** («No trips match these filters») и **ошибка** (сообщение и кнопка «Try again»). Всё видно в каталоге, отзывах, избранном и таблицах админки.

### 6.5 Часть страницы обновляется без перезагрузки

**Файл:** `frontend/js/pages/details.js:51-62`

**Где используется:** `loadReviews()` вызывается после отправки отзыва (`details.js:217`), после удаления (`:242`) и при открытии страницы (`:407`); запрос: `api.getReviews()` (`:54`) → `GET /api/adventures/{id}/reviews` (`routes.php:38`) → `ReviewController::index()` (`ReviewController.php:22`) → `ReviewRepository::findSummary()` (`:28`)

Новый отзыв сохраняется запросом, потом список отзывов и средняя оценка загружаются заново, а страница остаётся на месте (код в разделе 5.1):

`frontend/js/pages/details.js:51-61`

```javascript
async function loadReviews() {
  showLoading(reviewsList, "Loading reviews…");
  try {
    reviewsData = await api.getReviews(adventureId);
    renderSummary();
    renderReviewForm();
    renderReviewList();
  } catch {
    showError(reviewsList, "Couldn't load the reviews.", loadReviews);
  }
}
```

**Как показать на защите.** войдите как `dana@example.com` на страницу Assy (Assy plateau star camp) и опубликуйте отзыв. Список и средняя оценка обновятся сразу.

## 7. Безопасность

### 7.1 Подготовленные запросы

**Файл:** `backend/app/Repositories/Repository.php:69-77`, `backend/app/Core/Database.php:54-58`

**Где используется:** `run()` (`Repository.php:69`) вызывают `fetchAll`, `fetchOne`, `fetchValue`, `execute` (`Repository.php:21-43`), а их вызывают все репозитории `backend/app/Repositories/*.php`; соединение открывает `Database::connect()` (`Database.php:43`)

`backend/app/Repositories/Repository.php:69-77`

```php
    private function run(string $sql, array $params): PDOStatement
    {
        $statement = Database::connection()->prepare($sql);
        foreach ($params as $name => $value) {
            $statement->bindValue(':' . $name, $value, self::pdoType($value));
        }
        $statement->execute();
        return $statement;
    }
```

`backend/app/Core/Database.php:54-58`

```php
        $pdo = new PDO($dsn, $settings['user'], $settings['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,       // every SQL error becomes a PDOException
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,  // rows come as ['column' => value]
            PDO::ATTR_EMULATE_PREPARES => false,               // real prepared statements on the server
        ]);
```

**Что делает.** SQL-текст с «дырками» (`:id`) отправляется на сервер отдельно от значений. Значение не может стать частью кода, поэтому SQL-инъекция невозможна. `ATTR_EMULATE_PREPARES => false` означает настоящие подготовленные запросы. Тест TC-07 отправляет в поиск `' OR 1=1; DROP TABLE adventures; --`: таблица на месте, ошибки нет.

### 7.2 Безопасное хранение паролей

**Файл:** `backend/app/Services/AccountService.php:33,42-55`

**Где используется:** `password_hash` в `register()` (`AccountService.php:33`) ← `AccountController::register()` (`:37`) ← `POST /api/register` (`routes.php:17`) ← `api.register()` (`api.js:82`) ← `register.js:65`; ещё при смене пароля (`AccountService.php:69`) и сбросе (`:102`); `password_verify` (`:47`) ← `logIn()` (`:42`)

`backend/app/Services/AccountService.php:33, 42-55`

```php
        $userId = $this->users->create($profile + ['passwordHash' => password_hash($password, PASSWORD_DEFAULT)]);
// …
    public function logIn(string $email, string $password): array
    {
        $this->assertNotLockedOut();

        $user = $this->users->findByEmailWithPasswordHash($email);
        if ($user === null || !password_verify($password, $user['passwordHash'])) {
            $this->rememberFailedLogin();
            throw HttpException::unauthorized('The email or the password is wrong', 'password');
        }

        $this->forgetFailedLogins();
        Auth::logIn($user['id']);
        return $this->users->findById($user['id']);
    }
```

**Что делает.** Пароль хранится как хэш bcrypt со случайной «солью» (`password_hash`), а проверка идёт через `password_verify`. Открытого пароля нет нигде, в том числе в `seed.sql`.

### 7.3 Проверка и очистка данных, защита от SQL-инъекций и XSS

**Файл:** `frontend/js/core/utils.js:74-80`, `frontend/js/components/adventure-card.js:11-12`

**Где используется:** `escapeHtml()` вызывается 87 раз по скриптам `frontend/js` (например `adventure-card.js:11-12`, `layout.js:30,36`); данные приходят из `GET /api/...`; проверку полей на сервере делает `Validator` (раздел 3.2)

**XSS:** любой пользовательский текст перед вставкой в страницу проходит через `escapeHtml`:

`frontend/js/core/utils.js:74-80`

```javascript
function escapeHtml(text) {
  return String(text ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");
}
```

`frontend/js/components/adventure-card.js:11-12`

```javascript
        <img src="${escapeHtml(imageSrc(adventure.image))}" alt="${escapeHtml(adventure.title)}" loading="lazy">
        <span class="card-tag">${escapeHtml(adventure.categoryName)}</span>
```

Сервер отдаёт только JSON (раздел 6.2), поэтому чужой скрипт не выполнится. Проверку полей делает `Validator` (раздел 3.2).

**Что делает.** Название поездки `<script>alert(1)</script>` превратится в безвредный текст `&lt;script&gt;…`, а не запустится.

### 7.4 Проверка прав на сервере и защита чужих данных

**Файл:** `backend/app/Core/Auth.php:54-66`, `backend/app/Services/BookingService.php:142-151`

**Где используется:** `requireUser()`/`requireAdmin()` вызываются 27 раз в контроллерах (например `AdventureController.php:90`, `BookingController.php:23`); `findVisibleBooking()` вызывает `BookingController::show()` (`BookingController.php:50-53`) ← `GET /api/bookings/{id}` (`routes.php:51`) ← `api.getBooking()` ← `confirmation.js:72`

`backend/app/Core/Auth.php:54-66`

```php
    public static function requireUser(): array
    {
        return self::user() ?? throw HttpException::unauthorized();
    }

    public static function requireAdmin(): array
    {
        $user = self::requireUser();
        if ($user['role'] !== 'admin') {
            throw HttpException::forbidden('Only administrators can do this');
        }
        return $user;
    }
```

`backend/app/Services/BookingService.php:142-151`

```php
    public function findVisibleBooking(array $user, int $bookingId): array
    {
        $booking = $this->bookings->findById($bookingId);
        $isAllowed = $booking !== null && ($booking['userId'] === $user['id'] || $user['role'] === 'admin');

        if (!$isAllowed) {
            throw HttpException::notFound('Booking not found');
        }
        return $booking + ['history' => $this->bookings->findStatusHistory($bookingId)];
    }
```

**Что делает.** `requireUser()` даёт 401 гостю, `requireAdmin()` даёт 403 не-админу. Чужая бронь отвечает **404, как несуществующая**, поэтому по номерам нельзя узнать, какие брони есть. Так же защищены отзывы (`ReviewService::findOwnReview`).

### 7.5 CSRF: защита от запросов с чужих сайтов

**Файл:** `backend/app/Core/Csrf.php:34-44`, `backend/api/index.php:15-19`

**Где используется:** `Csrf::verify()` вызывается на каждый запрос (`api/index.php:17`); токен выдаёт `Csrf::token()` ← `AccountController::csrfToken()` (`AccountController.php:31-33`) ← `GET /api/csrf-token` (`routes.php:16`) ← `getCsrfToken()` (`api.js:12`) ← `request()` для запросов не-GET (`api.js:39`)

`backend/app/Core/Csrf.php:34-44`

```php
            return;
        }

        $expectedToken = Session::get(self::SESSION_KEY);
        $sentToken = $request->header('X-CSRF-Token');

        // hash_equals compares in constant time, so timing doesn't reveal the token
        if ($expectedToken === null || !hash_equals($expectedToken, $sentToken)) {
            throw HttpException::forbidden('Your session has expired. Please reload the page and try again.');
        }
    }
```

`backend/api/index.php:15-19`

```php
try {
    $request = Request::fromGlobals();
    Csrf::verify($request);

    $router = require APP_PATH . '/routes.php';
```

**Что делает.** У каждой сессии есть случайный токен. Запрос, меняющий данные, обязан прислать его в заголовке `X-CSRF-Token`, иначе 403. Чужой сайт токен прочитать не может.

### 7.6 Сессия и выход

**Файл:** `backend/app/Core/Session.php:58-71`

**Где используется:** `Session::destroy()` вызывает `Auth::logOut()` (`Auth.php:49`) ← `AccountController::logOut()` (`:54-56`) ← `POST /api/logout` (`routes.php:19`) ← `api.logOut()` (`api.js:84`) ← `logOut()` (`auth.js:22`) ← кнопка Log out (`layout.js:112-113`)

`backend/app/Core/Session.php:58-71`

```php
    /** Logout: deletes the session data on the server and the cookie in the browser. */
    public static function destroy(): void
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
        session_destroy();
    }
```

**Что делает.** `Session::destroy()` стирает данные сессии на сервере и cookie в браузере. Кнопка Log out вызывает `POST /api/logout`.

### 7.7 Проверка неверного ввода и неавторизованных запросов (тесты)

**Файл:** `backend/tests/run-tests.php:252-257,339-344,346-354,360-362`

**Где используется:** запуск: `php backend/tests/run-tests.php`; тест оборачивает `test()` (`run-tests.php:109`), запросы шлёт `Browser::api()` (`run-tests.php:44`) в настоящий `api/index.php`

`backend/tests/run-tests.php:252-257, 339-344, 346-354, 360-362`

```php
test('TC-07', 'SQL injection in the search is harmless', function () use ($guest) {
    $before = countRows('adventures');
    $response = $guest->api('GET', '/adventures/search?q=' . urlencode("' OR 1=1; DROP TABLE adventures; --"));
    check($response['status'] === 200 && $response['body']['total'] === 0, 'no results and no SQL error');
    check(countRows('adventures') === $before, 'the adventures table to be untouched');
});
// …
test('TC-15', "A user can't see or change other people's data", function () use ($customer, $someoneElsesBooking) {
    checkError($customer->api('GET', "/bookings/{$someoneElsesBooking['id']}"), 404);
    checkError($customer->api('POST', "/bookings/{$someoneElsesBooking['id']}/cancel"), 404);
    checkError($customer->api('PUT', '/reviews/1', ['rating' => 1, 'comment' => 'Changing a review of someone else']), 404);
    checkError($customer->api('DELETE', '/reviews/1'), 404);
});
// …
test('TC-16', 'Only administrators can use the admin API', function () use ($customer, $guest) {
    checkError($customer->api('GET', '/admin/stats'), 403);
    checkError($customer->api('DELETE', '/adventures/1'), 403);
    checkError($customer->api('PATCH', '/bookings/10001/status', ['status' => 'Confirmed']), 403);
    checkError($guest->api('GET', '/admin/stats'), 401);
    checkError($customer->api('GET', '/admin/reports'), 403);
    checkError($guest->api('GET', '/admin/reports'), 401);
    checkError($guest->api('GET', '/favorites'), 401);
});
// …
test('TC-18', 'Requests without the CSRF token are refused', function () use ($customer) {
    checkError($customer->api('PATCH', '/me', ['firstName' => 'Hacker'], withCsrf: false), 403);
});
```

**Что делает.** Автоматические тесты проверяют: SQL-инъекцию в поиске (TC-07), чужие данные (TC-15), права админа (TC-16), запрос без CSRF-токена (TC-18).

## 8. Тестирование и обработка ошибок

### 8.1 Не меньше 10 тестов: неверные данные, пропуски и границы

**Файл:** `backend/tests/run-tests.php:109-140,288-295`

**Где используется:** каждый из 25 тестов (`run-tests.php:191-447`) вызывает `$browser->api(...)` (`:44`), а `check()` (`:126`) и `checkError()` (`:134`) сверяют ответ; TC-11 → `POST /api/bookings` → `BookingController::store()` (`BookingController.php:21`) → `Validator::integer()` (`BookingController.php:29`)

В проекте **25 автоматических тестов** (TC-01…TC-25). Вот как они устроены:

`backend/tests/run-tests.php:109-140`

```php
function test(string $id, string $title, callable $body): void
{
    global $results, $currentTest;
    $currentTest = "$id $title";
    $failuresBefore = count($results['failures']);

    try {
        $body();
    } catch (Throwable $error) {
        $results['failures'][] = "$currentTest: crashed — " . $error->getMessage();
    }

    $passed = count($results['failures']) === $failuresBefore;
    $results[$passed ? 'passed' : 'failed']++;
    printf("  %s  %-6s %s\n", $passed ? '✓' : '✕', $id, $title);
}

function check(bool $condition, string $whatShouldBeTrue): void
{
    global $results, $currentTest;
    if (!$condition) {
        $results['failures'][] = "$currentTest: expected $whatShouldBeTrue";
    }
}

function checkError(array $response, int $status, ?string $field = null): void
{
    check($response['status'] === $status, "status $status, got {$response['status']} " . json_encode($response['body']));
    if ($field !== null) {
        check(($response['body']['field'] ?? null) === $field, "the error to name the field \"$field\"");
    }
}
```

**Граничные значения (TC-11):** 0 человек, 2,5 человека, пустой телефон, нет согласия, заметка 301 символ:

`backend/tests/run-tests.php:288-295`

```php
test('TC-11', 'Booking: people boundaries, phone and terms', function () use ($customer, $charyn) {
    $booking = ['adventureId' => $charyn['id'], 'date' => dateInSeason($charyn, 30), 'phone' => '+7 701 000 00 00', 'agree' => true];
    checkError($customer->api('POST', '/bookings', ['people' => 0] + $booking), 400, 'people');
    checkError($customer->api('POST', '/bookings', ['people' => 2.5] + $booking), 400, 'people');
    checkError($customer->api('POST', '/bookings', ['people' => 1, 'phone' => ''] + $booking), 400, 'phone');
    checkError($customer->api('POST', '/bookings', ['people' => 1, 'agree' => false] + $booking), 400, 'agree');
    checkError($customer->api('POST', '/bookings', ['people' => 1, 'notes' => str_repeat('a', 301)] + $booking), 400, 'notes');
});
```

**Что делает.** Каждый тест это функция `test('TC-xx', 'название', …)`, которая шлёт настоящие HTTP-запросы и проверяет статус ответа и имя поля с ошибкой. Тесты охватывают верные данные (TC-01, TC-13), неверные (TC-02, TC-10), пропуски (TC-02, TC-11), границы (TC-06, TC-11), бизнес-логику (TC-12…TC-14, TC-20), работу с базой (TC-12, TC-19) и права (TC-09, TC-15, TC-16).

**Как показать на защите.** в корне проекта запустите `php -S localhost:8000 dev-router.php`, а в другом окне `php backend/tests/run-tests.php`. Внизу будет `Passed: 25, failed: 0`.

### 8.2 Три разобранных ошибки или граничных случая

#### Случай 1. Двое бронируют последние места (TC-12)

**Файл:** `backend/app/Repositories/AdventureRepository.php:131-137`, `backend/tests/run-tests.php:297-310`

**Где используется:** TC-12 (`run-tests.php:297`) → `POST /api/bookings` (`routes.php:49`) → `BookingController::store()` (`:21`) → `BookingService::createBooking()` (`:65`) → `lockForBooking()` (`:68`) → `assertEnoughPlaces()` (`:73`, тело `:170`) → `HttpException::conflict` (`:178`) → ответ 409

`backend/app/Repositories/AdventureRepository.php:131-137`

```php
    /**
     * Reads the trip AND locks its row until the transaction ends (SELECT ... FOR UPDATE).
     * Two people booking the last places at the same moment are handled one after another.
     */
    public function lockForBooking(int $id): ?array
    {
        $row = $this->fetchOne('SELECT id, title, price, group_max FROM adventures WHERE id = :id FOR UPDATE', ['id' => $id]);
```

`backend/tests/run-tests.php:297-310`

```php
test('TC-12', 'No more people than free places; nothing is saved on failure', function () use ($customer, $charyn) {
    $date = dateInSeason($charyn, 40);
    $placesLeft = $customer->api('GET', "/adventures/{$charyn['id']}/availability?date=$date")['body']['placesLeft'];
    $bookingsBefore = countRows('bookings');
    $historyBefore = countRows('booking_status_history');

    $response = $customer->api('POST', '/bookings', [
        'adventureId' => $charyn['id'], 'date' => $date, 'people' => $placesLeft + 1,
        'phone' => '+7 701 000 00 00', 'agree' => true,
    ]);
    checkError($response, $placesLeft + 1 > 40 ? 400 : 409, 'people');
    check(countRows('bookings') === $bookingsBefore && countRows('booking_status_history') === $historyBefore,
        'the transaction to save nothing');
});
```

**Что делает.** **Проблема:** два человека одновременно бронируют последние 2 места. **Решение:** `SELECT … FOR UPDATE` блокирует поездку, второй запрос ждёт, потом пересчитывает места и получает отказ (409 с полем `people`). **Проверка:** тест просит на одно место больше, чем есть, и проверяет, что ничего не сохранилось (транзакция откатилась).

#### Случай 2. Прошедшая, слишком далёкая дата и дата вне сезона (TC-10)

**Файл:** `backend/app/Services/BookingService.php:155-168`, `backend/tests/run-tests.php:276-286`

**Где используется:** TC-10 (`run-tests.php:276`) → `POST /api/bookings` → `BookingController::store()` → `createBooking()` → `assertValidTripDate()` (`BookingService.php:71`, тело `:155`); в браузере то же проверяет `tripDateError()` (`booking.js:42`) ← `isValidTripDate()` (`:56`) ← `buildRules()` (`:75`)

`backend/app/Services/BookingService.php:155-168`

```php
    private function assertValidTripDate(DateTimeImmutable $date, array $seasonMonths): void
    {
        $today = new DateTimeImmutable('today');

        if ($date <= $today) {
            throw HttpException::badRequest('The date has to be in the future — the earliest is tomorrow', 'date');
        }
        if ($date > $today->modify('+1 year')) {
            throw HttpException::badRequest('We only take bookings up to one year ahead', 'date');
        }
        if (!in_array((int) $date->format('n'), $seasonMonths, true)) {
            throw HttpException::badRequest("This trip doesn't run in " . $date->format('F'), 'date');
        }
    }
```

`backend/tests/run-tests.php:276-286`

```php
test('TC-10', 'Booking dates: past, too far, out of season', function () use ($customer, $charyn) {
    $booking = ['adventureId' => $charyn['id'], 'people' => 1, 'phone' => '+7 701 000 00 00', 'agree' => true];

    checkError($customer->api('POST', '/bookings', ['date' => date('Y-m-d')] + $booking), 400, 'date');           // today
    checkError($customer->api('POST', '/bookings', ['date' => date('Y-m-d', strtotime('+1 year +2 days'))] + $booking), 400, 'date');
    checkError($customer->api('POST', '/bookings', ['date' => 'not-a-date'] + $booking), 400, 'date');

    $outOfSeason = $customer->api('POST', '/bookings', ['date' => dateOutOfSeason($charyn)] + $booking);
    checkError($outOfSeason, 400, 'date');
    check(str_contains($outOfSeason['body']['error'] ?? '', "doesn't run"), 'the message to explain that the trip does not run then');
});
```

**Что делает.** **Проблема:** бронь на сегодня, на дату через год и два дня или в месяц, когда поездки нет. **Решение:** три проверки даты, каждая даёт 400 с полем `date` и понятным текстом («This trip doesn't run in …»). Те же правила повторены в браузере (`tripDateError` в `booking.js`), чтобы подсказать пользователю сразу.

#### Случай 3. Чужая бронь отвечает 404 (TC-15)

**Файл:** `backend/app/Services/BookingService.php:142-151`, `backend/tests/run-tests.php:339-344`

**Где используется:** `GET /api/bookings/{id}` (`routes.php:51`) → `BookingController::show()` (`:50`) → `findVisibleBooking()` (`BookingService.php:142`); отмену чужой брони отклоняет `cancelByCustomer()` (`BookingService.php:112-118`); страница подтверждения: `confirmation.js:72` `api.getBooking()`

`backend/app/Services/BookingService.php:142-151`

```php
    public function findVisibleBooking(array $user, int $bookingId): array
    {
        $booking = $this->bookings->findById($bookingId);
        $isAllowed = $booking !== null && ($booking['userId'] === $user['id'] || $user['role'] === 'admin');

        if (!$isAllowed) {
            throw HttpException::notFound('Booking not found');
        }
        return $booking + ['history' => $this->bookings->findStatusHistory($bookingId)];
    }
```

`backend/tests/run-tests.php:339-344`

```php
test('TC-15', "A user can't see or change other people's data", function () use ($customer, $someoneElsesBooking) {
    checkError($customer->api('GET', "/bookings/{$someoneElsesBooking['id']}"), 404);
    checkError($customer->api('POST', "/bookings/{$someoneElsesBooking['id']}/cancel"), 404);
    checkError($customer->api('PUT', '/reviews/1', ['rating' => 1, 'comment' => 'Changing a review of someone else']), 404);
    checkError($customer->api('DELETE', '/reviews/1'), 404);
});
```

**Что делает.** **Проблема:** пользователь подставляет в адрес чужой номер брони. **Решение:** если бронь не его (и он не админ), сервер отвечает 404, как будто её нет. Так нельзя узнать, какие номера существуют. То же для чужих отзывов.

### 8.3 Исправление критических ошибок

**Файл:** `frontend/js/core/api.js:52-57`

**Где используется:** срабатывает в `request()` (`api.js:33`), когда сервер отвечает 403 «session has expired» из `Csrf::verify()` (`Csrf.php:42`), например при входе сразу после выхода (`auth.js:21-23`)

Найденные при проверке ошибки правились сразу. Например, при проверке сайта на Vercel нашли, что после выхода старый токен CSRF вызывал ошибку 403 при следующем входе. Теперь `api.js` сам запрашивает новый токен и повторяет запрос:

`frontend/js/core/api.js:52-57`

```javascript
  // The token belongs to the session. After "Log out" or when the session has expired the
  // saved token is old: ask for a new one and send the request once more.
  if (response.status === 403 && method !== "GET" && !isRetry && result?.error?.includes("session has expired")) {
    csrfTokenRequest = null;
    return request(method, path, data, true);
  }
```

## 9. Развёртывание и сдача проекта

### 9.1 Исходный код: PHP, HTML, CSS, JavaScript

**Файл:** `backend/` (PHP, SQL) и `frontend/` (HTML, CSS, JavaScript) в репозитории `project-final`

**Где используется:** GitHub хранит весь код; Vercel собирает папку `frontend/` (`frontend/vercel.json`), Render собирает папку `backend/` (`render.yaml:9`)

Весь код лежит в одном репозитории: [github.com/Bwe0123/project-final](https://github.com/Bwe0123/project-final). `backend/` содержит PHP и SQL, `frontend/` содержит HTML, CSS и JavaScript.

### 9.2 Схема базы и тестовые данные

**Файл:** `backend/database/schema.sql`, `backend/database/seed.sql`, `backend/database/queries.sql`, `backend/database/setup.php`

**Где используется:** `setup.php:53,55` выполняет `schema.sql` и `seed.sql` на своём компьютере; на Render их залили командой `psql`; «Reset demo data» запускает `seed.sql` через `DemoDataRepository::restore()` (`DemoDataRepository.php:14`)

`backend/database/schema.sql` (таблицы), `backend/database/seed.sql` (тестовые данные), `backend/database/queries.sql` (14 запросов), `backend/database/setup.php` (создание базы и пользователя на своём компьютере).

### 9.3 Картинки, ресурсы и библиотеки

**Файл:** `frontend/images/` (папки `adventures`, `brand`, `patterns`, `photos`, `ui`)

**Где используется:** путь к картинке поездки превращает `imageSrc()` (`utils.js:82`) ← `adventure-card.js:11`; логотип подключает `layout.js:44`; шрифты Google Fonts подключены в каждой странице (`login.html:9-11`)

```text
adventures
brand
patterns
photos
ui
```

**Что делает.** Все картинки лежат в `frontend/images/` (поездки, логотип, узоры, фото, значки). Шрифты Bitter и Source Sans 3 подключаются из Google Fonts. Сторонних библиотек нет.

### 9.4 Работающий сайт и доступная база данных

**Файл:** `frontend/vercel.json:5-7`, `render.yaml:5-27`, `backend/Dockerfile:4-15`

**Где используется:** запрос `/api/...` приходит на Vercel → правило `vercel.json:6` пересылает на Render → сервис `tropa-api` (`render.yaml:7`) собирается из `Dockerfile:4` (`php:8.3-apache`) → Apache отдаёт его `api/index.php` по правилам `backend/.htaccess` → адрес базы `DATABASE_URL` (`render.yaml:16-19`) читает `backend/app/config.php:38` → `Database::connect()` (`Database.php:43`)

Сайт: https://project-final-frontend-omega.vercel.app

API: https://project-final-fnlk.onrender.com (проверка: `/api/home`).

**Фронтенд на Vercel.** Правило пересылает запросы `/api/...` на Render, так браузер видит один сайт:

`frontend/vercel.json:5-7`

```json
  "rewrites": [
    { "source": "/api/:path*", "destination": "https://project-final-fnlk.onrender.com/api/:path*" }
  ],
```

**Бэкенд и база на Render:**

`render.yaml:5-27`

```yaml
services:
  - type: web
    name: tropa-api
    runtime: docker
    rootDir: backend
    dockerfilePath: ./Dockerfile
    plan: free
    healthCheckPath: /api/lookups
    envVars:
      - key: APP_ENV
        value: production
      - key: DATABASE_URL
        fromDatabase:
          name: tropa-db
          property: connectionString
      - key: APP_URL
        sync: false        # the Vercel address of the website, e.g. https://tropa.vercel.app

databases:
  - name: tropa-db
    plan: free
    databaseName: tropa
    user: tropa_app
```

**Контейнер с PHP и Apache:**

`backend/Dockerfile:4-15`

```dockerfile
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev \
 && docker-php-ext-install pdo_pgsql \
 && a2enmod rewrite \
 && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && sed -i 's/Listen 80/Listen ${PORT}/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
 && rm -rf /var/lib/apt/lists/*

COPY . /var/www/html/
```

**Что делает.** Vercel раздаёт готовые страницы, а запросы `/api/...` пересылает на Render, где работает PHP и база PostgreSQL. База доступна из pgAdmin по внешнему адресу из Render (шаги в [DEPLOY_GUIDE_RU.md](DEPLOY_GUIDE_RU.md)).

### 9.5 Инструкции по запуску и тестовые аккаунты

**Файл:** `README.md:48-58`

**Где используется:** эти аккаунты хранятся в `backend/database/seed.sql:36-` (пароли в виде хэшей); вход под ними: `login.js:40` → `POST /api/login` (`routes.php:18`) → `AccountService::logIn()` (`AccountService.php:42`)

`README.md:48-58`

```markdown
### Тестовые аккаунты

| Роль | Email | Пароль | Для чего |
|---|---|---|---|
| Админ | `admin@tropa.kz` | `admin1234` | админ-панель, отчёты, управление поездками |
| Пользователь | `dana@example.com` | `hiking2026` | брони, сохранённые ответы квиза, **может написать отзыв** о звёздном лагере Assy |
| Пользователь | `arman.bekov@example.com` | `snowboard1` | бронь лыжной поездки в статусе Pending |
| Пользователь | `aliya.n@example.com` | `rafting22` | завершённые поездки с отзывами |
| Пользователь | `timur.s@example.com` | `tropa2026` | лучший клиент в отчётах; может оставить отзыв о Kok-Zhailau |

У остальных пользователей `@example.com` пароль `tropa2026`.
```

Запуск на своём компьютере описан в [README.md](../README.md), деплой пошагово в [DEPLOY_GUIDE_RU.md](DEPLOY_GUIDE_RU.md).

### 9.6 История разработки

**Файл:** команда `git log --oneline` (папка `.git`)

**Где используется:** история видна в GitHub: https://github.com/Bwe0123/project-final/commits/main; каждое изменение кода, документации и деплоя записано отдельным коммитом

```text
be0b767 Reset password: keep only the first 64 characters of the token from the link
3b5be36 Rewrite documentation in simple Russian
44d2fe3 Translate all documentation to Russian
f712e5f Add feature overview (frontend and backend) in Russian
7951cc5 Point Vercel rewrite to the Render backend; add Russian deploy guide
24a3c46 Split into frontend (static, Vercel) and backend (PHP API, Render)
490b46f Initial commit: Tropa adventure recommendation and booking system
```

**Что делает.** Команда `git log --oneline` показывает историю коммитов. Репозиторий: https://github.com/Bwe0123/project-final.

## Если спросят: короткие ответы

| Вопрос | Ответ и где посмотреть |
|---|---|
| Где у вас SQL-запросы? | Все в `backend/app/Repositories/*.php`. Те же 14 сложных запросов собраны в `backend/database/queries.sql` |
| Где защита от SQL-инъекций? | Подготовленные запросы: `Repository.php:69-77`, `Database.php:54-58`. Тест TC-07 |
| Где XSS? | `escapeHtml` в `frontend/js/core/utils.js:74` и ответы сервера только JSON |
| Где CSRF? | `backend/app/Core/Csrf.php`, проверка в `backend/api/index.php:17`, токен в `frontend/js/core/api.js` |
| Где пароли? | `AccountService.php:33` (`password_hash`) и `:47` (`password_verify`) |
| Где права доступа? | `Auth.php:54-66` (сервер) и `auth.js:34-52` (удобство на сайте) |
| Где транзакция? | `Database.php:29-41`, использует `BookingService.php:67` |
| Где LEFT JOIN? | Q3, Q13, Q5, Q10 в `queries.sql` |
| Где HAVING с подзапросом? | Q11, `queries.sql:166-183` |
| Где AJAX? | `frontend/js/core/api.js`, функция `request()` |
| Как отличить фронт от бэка? | `frontend/` это Vercel (HTML, CSS, JS), `backend/` это Render (PHP, база) |
| Почему PHP не рисует страницы? | PHP стал API: отдаёт только JSON. Страницы статичные, динамику строит JavaScript. Так фронт и бэк деплоятся отдельно |
| Сколько таблиц и тестов? | 13 таблиц, 14 сложных запросов, 25 тестов |
