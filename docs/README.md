# Документация Tropa

Это оглавление. Найдите свою задачу в таблице, и вы увидите, какой файл открыть.

## Я хочу…

| Задача | Что читать |
|---|---|
| **Запустить** проект (на компьютере, в Docker) или **выложить в интернет** | [DEPLOYMENT.md](DEPLOYMENT.md), пошагово: [DEPLOY_GUIDE_RU.md](DEPLOY_GUIDE_RU.md) |
| Понять, **что умеет проект** | [FEATURES_RU.md](FEATURES_RU.md) |
| Исправить ошибку | [TROUBLESHOOTING.md](TROUBLESHOOTING.md) |
| Узнать **правила**: брони, цены, роли, как считается совпадение | [BUSINESS_RULES.md](BUSINESS_RULES.md) |
| Вызвать **API**: адреса, поля, ошибки, примеры | [API.md](API.md) |
| Понять, как устроен код и где что лежит | [ARCHITECTURE.md](ARCHITECTURE.md) |
| Работать со страницами, JavaScript и CSS | [FRONTEND.md](FRONTEND.md) |
| Поменять настройку или переменную окружения | [CONFIGURATION.md](CONFIGURATION.md) |
| Посмотреть таблицы базы и связи | [DATABASE.md](DATABASE.md) |
| Посмотреть 14 сложных SQL-запросов | [SQL_QUERIES.md](SQL_QUERIES.md), готовый файл: [`backend/database/queries.sql`](../backend/database/queries.sql) |
| Узнать про безопасность | [SECURITY.md](SECURITY.md) |
| Запустить тесты и посмотреть тест-кейсы | [TESTING.md](TESTING.md) |
| Проверить требования курса | [REQUIREMENTS.md](REQUIREMENTS.md) |
| Подготовиться к защите | [DEFENSE_GUIDE_RU.md](DEFENSE_GUIDE_RU.md) |

## С чего начать новичку

1. [Главный README](../README.md): что это за проект, как его запустить, тестовые аккаунты.
2. [FEATURES_RU.md](FEATURES_RU.md): что в проекте есть.
3. [BUSINESS_RULES.md](BUSINESS_RULES.md): какие у системы правила.
4. [ARCHITECTURE.md](ARCHITECTURE.md): как запрос проходит через код.
5. [API.md](API.md) и [DATABASE.md](DATABASE.md): какие данные и как они ходят между сайтом и сервером.
6. [FRONTEND.md](FRONTEND.md) и [CONFIGURATION.md](CONFIGURATION.md): когда начнёте что-то менять.

## Вся система на одной картинке

```mermaid
flowchart LR
    U["Браузер"] -->|"открывает страницу"| FE["Сайт на Vercel<br/>html + js + css"]
    U -->|"запросы /api/..."| RW["Vercel пересылает<br/>на Render"]
    RW --> FC["backend/api/index.php"]
    FC --> C["Контроллеры<br/>проверяют права и данные"]
    C --> S["Сервисы<br/>правила и транзакции"]
    S --> R["Репозитории<br/>весь SQL"]
    C -.->|"простое чтение"| R
    R --> DB[("PostgreSQL<br/>13 таблиц")]
```

| | |
|---|---|
| Язык | PHP 8.1+ (`pdo_pgsql`), без фреймворка и Composer |
| База данных | PostgreSQL 14+ |
| Фронтенд | HTML, CSS, чистый JavaScript, без сборки; хостинг — Vercel |
| Бэкенд | PHP, отдаёт JSON; хостинг — Render (Docker) |
| Вход | cookie сессии и защитный токен CSRF; роли `user` и `admin` |
| Тесты | `php backend/tests/run-tests.php` — 25 проверок |
| Запуск | `php -S localhost:8000 dev-router.php`, `docker compose up --build` или Vercel + Render |

## Словарь

| Слово | Что значит |
|---|---|
| **Поездка** (adventure) | то, что продаём: маршрут или занятие с ценой за человека, днями, сезоном и сложностью |
| **Дата отправления** | один день, когда поездка проходит; места (`group_max`) считаются на каждую дату отдельно |
| **Бронь** (booking) | заказ пользователя: дата и число людей; у неё есть статус |
| **Статус** | `Pending` → `Confirmed` → `Completed`, либо `Cancelled` (подробнее в [BUSINESS_RULES.md](BUSINESS_RULES.md)) |
| **Квиз** (Find my trip) | шесть вопросов; по ответам строится список с процентом совпадения |
| **Справочник** | маленькая таблица-список: `regions`, `categories` |
| **Страница** | готовый файл, например `frontend/pages/details.html`; его скрипт сам берёт данные из API |
| **Контроллер / сервис / репозиторий** | три слоя кода: приём запроса / правила / работа с базой ([ARCHITECTURE.md](ARCHITECTURE.md)) |
| **₸** | тенге; все суммы целые |

## Как держать документацию в порядке

Правда всегда в коде. Изменили код — поправьте файл:

| Что изменили | Что обновить |
|---|---|
| `backend/app/routes.php` или поля и лимиты в контроллере | [API.md](API.md) |
| правило брони, отзыва, аккаунта или подсчёт совпадения | [BUSINESS_RULES.md](BUSINESS_RULES.md) |
| `backend/database/schema.sql` | [DATABASE.md](DATABASE.md); если менялся запрос — ещё `queries.sql` и [SQL_QUERIES.md](SQL_QUERIES.md) |
| настройку, переменную окружения или константу | [CONFIGURATION.md](CONFIGURATION.md) |
| порядок скриптов и стилей или файлы страницы в `frontend/` | [FRONTEND.md](FRONTEND.md) |
| тест-кейс | [TESTING.md](TESTING.md) |
