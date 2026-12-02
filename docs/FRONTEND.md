# Фронтенд: как устроен сайт

Это обычные HTML, CSS и JavaScript. Без сборки, без фреймворков, без `npm`: изменил файл, перезагрузил страницу.
Всё лежит в `frontend/` и работает на **Vercel**. Данные страницы берут из PHP API через `fetch("/api/...")`.
Vercel пересылает такие запросы на Render (`frontend/vercel.json`).

## 1. Из чего состоит страница

Каждая страница — это файл `.html` с одним скелетом:

| Часть | Что это |
|---|---|
| `<head>` | заголовок, описание, шрифты, три общих файла стилей и стили этой страницы |
| `<body data-nav="adventures">` | `data-nav` — какой пункт меню подсветить (`home`, `adventures`, `recommend`, `about`, `profile`, `admin` или пусто) |
| `<header id="site-header">` | пустой; шапку рисует `js/components/layout.js` |
| `<main id="main">` | содержимое. Данные в него кладёт скрипт страницы. На закрытых страницах `<main id="main" hidden>`, его показывает `requirePageUser()` или `requirePageAdmin()` |
| `<footer id="site-footer">` | пустой; подвал рисует `layout.js` |
| теги `<script>` | **сначала общие скрипты, потом скрипт самой страницы** |

Все ссылки пишутся от корня сайта: `/pages/details.html?id=5`, `/css/base.css`, `/images/...`.

## 2. JavaScript

Скрипты — обычные `<script>`, **не модули**. У них одна общая область, поэтому **порядок подключения важен**.

### Общие скрипты (на каждой странице, в таком порядке)

| # | Файл | Что даёт |
|---|---|---|
| 1 | `js/data/constants.js` | списки: `CATEGORIES`, `DIFFICULTY`, `GROUP_TYPES`, `MONTHS` и др., цены допов |
| 2 | `js/core/utils.js` | `formatPrice`, `formatDate`, `formatSeason`, `escapeHtml`, `imageSrc`, `getParam`, `resizePhoto` |
| 3 | `js/core/api.js` | объект `api` (по функции на каждый запрос), `ApiError`, токен CSRF |
| 4 | `js/core/auth.js` | `getCurrentUser()`, `logOut()`, `requirePageUser()`, `requirePageAdmin()`, `redirectIfLoggedIn()` |
| 5 | `js/core/validation.js` | проверка форм: `validateForm`, `enableLiveValidation`, `showServerError` |
| 6–9 | `js/components/` | `avatar.js`, `toast.js`, `loader.js`, `adventure-card.js` |
| 10 | `js/components/layout.js` | шапка, подвал, бургер-меню, кнопка «Log out». Идёт последним, ему нужны все файлы выше |

Ещё есть `js/components/page-error.js` (`showPageError`, блок «не найдено» на всю страницу). Его подключают только страницы, которые открывают одну запись по `?id=` (детали, бронирование, подтверждение).

Общего списка скриптов нет: **каждый HTML-файл перечисляет свои**. Добавили общий файл — добавьте его на все страницы.

### Какие стили и скрипты у какой страницы

| Страница | Файл | Стили (`css/pages/`) | Скрипты после общих |
|---|---|---|---|
| Главная | `index.html` | `home` | `services/recommendation`, `pages/home` |
| Каталог | `pages/adventures.html` | `catalog` | `pages/adventures` |
| Детали | `pages/details.html` | `details` | `components/page-error`, `pages/details` |
| Подбор поездки | `pages/recommend.html` | `recommend` | `services/recommendation`, `pages/recommend` |
| Бронирование | `pages/booking.html` | `booking` | `components/page-error`, `pages/booking` |
| Подтверждение | `pages/confirmation.html` | `booking` | `components/page-error`, `pages/confirmation` |
| Профиль | `profile.html` | `profile` | `pages/profile` |
| Админка | `admin.html` | `admin` | `pages/admin/{dashboard,users,adventures,bookings,messages,reports,admin}` (`admin.js` последним: он запускает разделы) |
| Вход, регистрация, «забыли пароль» | `login.html`, `register.html`, `forgot.html` | `auth` | `pages/login`, `pages/register`, `pages/forgot` |
| Контакты | `pages/contact.html` | `info` | `pages/contact` |
| О проекте, условия | `pages/about.html`, `pages/legal.html` | `info` | нет (просто текст) |
| Не найдено | `404.html` | `info` | нет |

### Правила, которым следует каждый скрипт страницы

- **Порядок в файле:** константы → функции → запуск.
- **Все запросы идут через `api`.** Перед первым запросом, который меняет данные, `api` сам берёт токен CSRF (`GET /api/csrf-token`) и добавляет его в заголовок `X-CSRF-Token`. Ошибки превращаются в `ApiError` с полями `message`, `status`, `field`.
- **Закрытые страницы** начинаются с `const user = await requirePageUser();` (или `requirePageAdmin()`). Гостя отправит на `/login.html?next=…`, обычного пользователя из админки — на `/index.html?denied=1`. Вход и регистрация вызывают `redirectIfLoggedIn()`. Это только удобство, настоящую проверку делает сервер.
- **Страница строится в JS:** данные приходят из API, HTML собирается строкой, каждое значение проходит через `escapeHtml()`. Если заголовок зависит от данных, ставьте `document.title`.
- **Три состояния у каждого блока с данными:** загрузка → пусто → ошибка с кнопкой «Try again» (`showLoading`, `showEmpty`, `showError` из `loader.js`).
- **Формы:** задать правила → `enableLiveValidation(form, rules)` → при отправке `validateForm()` → отправить → при `ApiError` вызвать `showServerError(form, alertBox, error)`. Сервер всё равно проверяет заново, клиентские правила нужны для скорости.
- **Текст пользователя** вставляйте только через `escapeHtml()` или `textContent`. Никогда сырой `innerHTML` (иначе XSS).
- **Каталог:** поиск ждёт 300 мс после ввода; поздний ответ на старый запрос игнорируется; фильтры дублируются в адресе (`?category=water&page=2`), чтобы ссылкой можно было поделиться.
- **Таблицы:** один обработчик кликов на таблицу, кнопки несут атрибуты `data-*`.
- **Фиксированные списки** (категории, сложность, месяцы) есть и в `js/data/constants.js`, и в `backend/app/Core/Labels.php`. Меняйте в обоих местах.

### Где что лежит

| Что | Где |
|---|---|
| Расчёт процента совпадения ([BUSINESS_RULES.md](BUSINESS_RULES.md)) | `js/services/recommendation.js` |
| Цена брони и свободные места «на лету» | `js/pages/booking.js` |
| Разделы админки | `js/pages/admin/*.js`; раздел выбирается по `#` в адресе. Отчёты: `reports.js` ← `GET /api/admin/reports?from=&to=` |
| Шапка, подвал, меню по ролям | `js/components/layout.js` |
| Уменьшение фото перед отправкой | `resizePhoto()` в `js/core/utils.js` |

## 3. CSS

Файлы подключаются в таком порядке:

| Файл | Что в нём |
|---|---|
| `css/base.css` | переменные (цвета, `--radius`, `--shadow`, шрифты), сброс стилей, текст |
| `css/layout.css` | контейнер, шапка и меню (бургер на узких экранах), подвал, сетки |
| `css/components.css` | кнопки, карточки, формы, значки, таблицы, индикатор загрузки, пагинация, уведомления |
| `css/pages/<страница>.css` | стили только одной страницы |

- Цвета, радиус, тень и шрифты берите из переменных `base.css` (`--pine`, `--moss`, `--rust`, `--sand`, `--paper`, `--ink`, `--error`, `--success`, `--radius`, `--font-head`). Свои значения не вписывайте.
- Точки перелома: **1080 px**, **900 px** (меню становится бургером), **640 px** (одна колонка, таблицы прокручиваются в `.table-wrap`).
- Шрифты: Bitter (заголовки) и Source Sans 3 (текст), из Google Fonts.

### Доступность: что проверить на новой странице

- У каждого поля есть `<label>`; ошибки помечены `aria-invalid` и выводятся с `role="alert"`.
- Используйте `header`, `nav`, `main`, `section`, `footer`, заголовки по порядку.
- У картинок есть `alt` и `loading="lazy"`; у переключателей `aria-pressed`; у текущего пункта меню `aria-current`.
- Всё работает с клавиатуры, фокус виден, «Skip to content» остаётся первой ссылкой.

## 4. Как добавить новую страницу (5 шагов)

1. **HTML.** Скопируйте похожую страницу, например `pages/about.html`, в `frontend/pages/news.html`. Поменяйте `<title>`, описание, `data-nav`, стили и скрипты. Для закрытой страницы добавьте `hidden` в `<main id="main">`.
2. **Стили.** Создайте `frontend/css/pages/news.css` (или возьмите готовый `info`).
3. **Скрипт.** Если нужны данные или действия, создайте `frontend/js/pages/news.js`: при необходимости `await requirePageUser()`, потом вызовы `api.*` и состояния загрузки. Нужного запроса нет? Добавьте функцию в `js/core/api.js` и эндпоинт в бэкенд (и тест, см. [TESTING.md](TESTING.md)).
4. **Меню.** Добавьте ссылку в `menuLinksFor()` в `js/components/layout.js` и в подвал.
5. **Деплой.** На Vercel настраивать ничего не нужно: он отдаёт любой файл из `frontend/`.

## 5. Картинки

```
images/adventures/   фото 13 поездок (поле adventures.image)
images/brand/        логотип
images/patterns/     фоновые узоры
images/ui/           placeholder.svg, avatar-empty.svg
images/photos/       фоны главной и других страниц
```

Фото с [Unsplash](https://unsplash.com). Поле `image` у поездки может быть путём (`images/adventures/kolsai.jpg`), ссылкой `https://` или загруженной картинкой `data:image/…`. Все три случая обрабатывает `imageSrc()`.
