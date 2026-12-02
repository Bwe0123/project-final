# Руководство по фронтенду

Обычные HTML, CSS и JavaScript — без сборки, без фреймворков, без `npm`. Открыли файл, изменили, перезагрузили.
Всё лежит в `frontend/` и деплоится на **Vercel** как статические файлы; все данные приходят из PHP API
(`backend/`) через `fetch("/api/...")`, который Vercel пересылает на Render (`frontend/vercel.json`).

## 1. Как собирается страница

Каждая страница — статический файл `.html` с одним и тем же скелетом:

1. `<head>`: заголовок, описание, шрифты, три общих файла стилей и собственный файл стилей страницы.
2. `<body data-nav="adventures">` — `data-nav` называет активный пункт меню (`home`, `adventures`, `recommend`,
   `about`, `profile`, `admin` или пусто).
3. `<header class="site-header" id="site-header"></header>` — заполняется в `js/components/layout.js`: сначала меню для
   гостя (чтобы страница не прыгала), затем, когда `GET /api/me` ответит, — меню для пользователя или администратора.
4. `<main id="main">…</main>` — содержимое страницы. У страниц с данными пустые контейнеры, которые заполняет скрипт страницы.
   У страниц только для вошедших пользователей `<main id="main" hidden>`; `requirePageUser()` / `requirePageAdmin()` показывают его.
5. `<footer class="site-footer" id="site-footer"></footer>` — заполняется в `layout.js`.
6. Теги `<script>`: **сначала общие скрипты, потом скрипты самой страницы**.

Все ссылки абсолютные от корня сайта (`/pages/details.html?id=5`, `/css/base.css`, `/images/…`), поэтому сайт
нужно отдавать из корня его домена.

## 2. JavaScript

Скрипты — обычные файлы `<script>`, **не ES-модули**, поэтому у них одна общая глобальная область видимости и **порядок загрузки важен**.

### Порядок загрузки (общие, на каждой странице)

| # | Файл | Что даёт |
|---|---|---|
| 1 | `js/data/constants.js` | `CATEGORIES`, `DIFFICULTY`, `GROUP_TYPES`, `TRIP_LENGTHS`, `MONTHS`, `BOOKING_STATUSES`, цены дополнительных услуг |
| 2 | `js/core/utils.js` | `ROOT` (`"/"`), `formatPrice`, `formatDate`, `formatSeason`, `escapeHtml`, `imageSrc`, `getParam`, `resizePhoto` |
| 3 | `js/core/api.js` | `api.*` (одна функция на эндпоинт), `ApiError`, `getCsrfToken()` |
| 4 | `js/core/auth.js` | `getCurrentUser()`, `logOut()`, `getPageAfterLogin()`, `requirePageUser()`, `requirePageAdmin()`, `redirectIfLoggedIn()` |
| 5 | `js/core/validation.js` | конструкторы правил (`required()`, `isEmail()`, …), `validateForm`, `enableLiveValidation`, `showServerError` |
| 6–9 | `js/components/` | `avatar.js`, `toast.js`, `loader.js`, `adventure-card.js` |
| 10 | `js/components/layout.js` | строит шапку и подвал, бургер-меню, кнопки «Log out» (последний из общих файлов: ему нужны `api`, `avatarHtml`, `getCurrentUser`) |

`js/components/page-error.js` (`showPageError(status, message)`, блок «не найдено» на всю страницу) подключается только на страницах,
которые загружают одну запись по `?id=` (детали, бронирование, подтверждение). Единого общего списка нет: **каждый HTML-файл
перечисляет свои скрипты**, поэтому при добавлении общего файла добавьте его на каждую страницу.

### Скрипты страниц

| Страница | Файл | Стили (`css/pages/`) | Скрипты (после общих) |
|---|---|---|---|
| Главная | `index.html` | `home` | `services/recommendation`, `pages/home` |
| Каталог | `pages/adventures.html` | `catalog` | `pages/adventures` |
| Детали | `pages/details.html` | `details` | `components/page-error`, `pages/details` |
| Подбор поездки | `pages/recommend.html` | `recommend` | `services/recommendation`, `pages/recommend` |
| Бронирование | `pages/booking.html` | `booking` | `components/page-error`, `pages/booking` |
| Подтверждение | `pages/confirmation.html` | `booking` | `components/page-error`, `pages/confirmation` |
| Профиль | `profile.html` | `profile` | `pages/profile` |
| Админка | `admin.html` | `admin` | `pages/admin/{dashboard,users,adventures,bookings,messages,reports,admin}` (`admin.js` последним: он запускает все разделы) |
| Вход / Регистрация / Забыли пароль | `login.html`, `register.html`, `forgot.html` | `auth` | `pages/login`, `pages/register`, `pages/forgot` |
| Контакты | `pages/contact.html` | `info` | `pages/contact` |
| О проекте, Конфиденциальность и условия | `pages/about.html`, `pages/legal.html` | `info` | — (статичный текст) |
| Не найдено | `404.html` | `info` | — |

### Правила, которым следует каждый скрипт страницы

* **Структура:** константы → функции → запуск (`DOMContentLoaded` или сразу).
* **Все запросы идут через `api`** (`js/core/api.js`). Перед первым запросом не-GET он получает токен CSRF через
  `GET /api/csrf-token` и дальше добавляет его в заголовок `X-CSRF-Token`; сетевые сбои и неверные ответы он превращает в
  `ApiError { message, status, field }` и использует `credentials: "same-origin"` (API работает на том же адресе, что и сайт).
* **Страницы, требующие входа,** начинаются с `const user = await requirePageUser();` (или `requirePageAdmin()`): гость отправляется на
  `/login.html?next=…`, а обычный пользователь, открывший админку, — на `/index.html?denied=1`. Вход и регистрация вызывают
  `redirectIfLoggedIn()`. Сервер проверяет заново при каждом вызове API, так что это лишь экономит клик.
* **Страницы строятся в JavaScript:** данные приходят из API, HTML собирается как шаблонная строка, и каждое значение проходит
  через `escapeHtml()`. Если заголовок зависит от данных, задавайте `document.title`.
* **Три состояния для каждого блока, загружающего данные:** загрузка → пусто → ошибка с «Try again» (`js/components/loader.js`:
  `showLoading`, `showEmpty`, `showError` и парные `showTable*`).
* **Формы:** задать правила → `enableLiveValidation(form, rules)` → при отправке `validateForm()` → отправить →
  при `ApiError` вызвать `showServerError(form, alertBox, error)`, который показывает сообщение под полем, названным сервером.
  Сервер повторяет каждую проверку, так что эти правила нужны только для скорости.
* **Текст пользователя в HTML** проходит через `escapeHtml()` или `textContent`, никогда не сырой `innerHTML` (XSS).
* **Дополнения каталога:** задержка 300 мс (debounce) в поле поиска; нумерация запросов, чтобы поздний ответ на старый поиск игнорировался;
  фильтры дублируются в адресной строке (`?category=water&page=2`), чтобы отфильтрованным списком можно было поделиться.
* **Делегирование событий** в таблицах: один обработчик на таблицу, кнопки несут атрибуты `data-*`.
* **Фиксированные списки** (категории, сложность, месяцы) дублируются в `js/data/constants.js` и
  `backend/app/Core/Labels.php`. Держите их синхронными; проверяет копия сервера.

### Где живёт логика

| Функция | Файл |
|---|---|
| Подсчёт совпадения ([BUSINESS_RULES.md](BUSINESS_RULES.md)) | `js/services/recommendation.js` |
| Цена бронирования и свободные места в реальном времени | `js/pages/booking.js` |
| Разделы админки (`#dashboard`, `#users`, `#adventures`, `#bookings`, `#messages`, `#reports`, `#settings`) | `js/pages/admin/*.js`; переключатель — хеш в URL. Отчёты: `js/pages/admin/reports.js` ← `GET /api/admin/reports?from=&to=` |
| Шапка, подвал, меню для гостя / пользователя / администратора | `js/components/layout.js` |
| Загрузка фото (уменьшение в браузере перед отправкой) | `resizePhoto()` в `js/core/utils.js` |

## 3. CSS

Порядок загрузки = порядок каскада:

| Файл | Что содержит |
|---|---|
| `css/base.css` | CSS-переменные (цвета, `--radius`, `--shadow`, шрифты), сброс, типографика |
| `css/layout.css` | контейнер, шапка и меню (бургер ниже 900 px), подвал, сетки |
| `css/components.css` | кнопки, карточки, формы, значки, таблицы, панели, индикатор загрузки, пагинация, уведомления |
| `css/pages/<page>.css` | стили только одной страницы |

Соглашения: цвета, радиус, тень и шрифты берутся из переменных в `base.css` (`--pine`, `--moss`, `--rust`, `--sand`, `--paper`, `--ink`, `--error`, `--success`, `--radius`, `--font-head`, …); используйте их вместо жёстко заданных значений.
Точки адаптивности: **1080 px**, **900 px** (меню становится бургером; боковое меню админки становится прокручиваемой полосой),
**640 px** (сетки сворачиваются в одну колонку; таблицы прокручиваются внутри `.table-wrap`).
Шрифты: Bitter (заголовки) и Source Sans 3 (текст) из Google Fonts.

### Чек-лист доступности для новых страниц

* У каждого поля есть `<label>`; ошибки связаны через `aria-invalid` и выводятся с `role="alert"`.
* Используйте семантические элементы (`header`, `nav`, `main`, `section`, `footer`) и сохраняйте порядок заголовков.
* У изображений есть `alt` и `loading="lazy"`; переключатели используют `aria-pressed`; у текущего пункта меню есть `aria-current`.
* Всё работает с клавиатуры; контур фокуса остаётся видимым; ссылка «Skip to content» остаётся первой.

## 4. Добавление новой страницы — рецепт

1. `frontend/pages/news.html` — скопируйте похожую страницу (например, `pages/about.html`) как скелет: задайте `<title>`, описание,
   `data-nav`, стили страницы и скрипты. Для страницы только для вошедших добавьте `hidden` в `<main id="main">`.
2. `frontend/css/pages/news.css` — стили страницы (или используйте `info`).
3. `frontend/js/pages/news.js` — если странице нужны данные или интерактивность: при необходимости `await requirePageUser()`, затем вызовы `api.*` и
   состояния загрузчика. Добавьте функцию в `js/core/api.js` (и эндпоинт в бэкенд), если таких данных ещё нет.
4. Добавьте ссылку в меню в `js/components/layout.js` (`menuLinksFor()`) и в подвал.
5. На Vercel настраивать ничего не нужно: каждый файл в `frontend/` отдаётся как есть.
6. Добавьте тест-кейс для API, если странице нужен новый эндпоинт (см. [TESTING.md](TESTING.md)).

## 5. Изображения

```
images/adventures/   фото 13 поездок (на них ссылается adventures.image)
images/brand/        логотип
images/patterns/     фоновые узоры
images/ui/           placeholder.svg, avatar-empty.svg
images/photos/       фоны героя и страниц
```

Фото с [Unsplash](https://unsplash.com). Поле `image` поездки может быть путём (`images/adventures/kolsai.jpg`),
ссылкой `https://` или загруженным значением `data:image/…`; `imageSrc()` обрабатывает все три варианта.
