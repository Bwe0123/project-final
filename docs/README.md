# Документация Tropa

Начните отсюда. Выберите строку, которая соответствует вашей цели.

## Я хочу…

| Цель | Что читать |
|---|---|
| **Запустить проект** на своём компьютере, в Docker или задеплоить его (фронтенд → Vercel, бэкенд → Render) | [DEPLOYMENT.md](DEPLOYMENT.md) (и «Быстрый старт» в [главном README](../README.md)) |
| Исправить сообщение об ошибке или проблему с настройкой | [TROUBLESHOOTING.md](TROUBLESHOOTING.md) |
| Понять, как устроен код, найти файл, добавить функцию | [ARCHITECTURE.md](ARCHITECTURE.md) |
| Узнать, **что делает продукт**, и его правила (брони, цены, роли, оценка совпадения) | [BUSINESS_RULES.md](BUSINESS_RULES.md) |
| Вызвать **API** (все эндпоинты, поля, ошибки, примеры) | [API.md](API.md) |
| Работать со страницами, JavaScript или CSS | [FRONTEND.md](FRONTEND.md) |
| Изменить настройку, переменную окружения или лимит | [CONFIGURATION.md](CONFIGURATION.md) |
| Посмотреть таблицы, связи, ограничения, транзакции | [DATABASE.md](DATABASE.md) |
| Посмотреть 14 сложных SQL-запросов и где они используются | [SQL_QUERIES.md](SQL_QUERIES.md) · запускаемый файл: [`backend/database/queries.sql`](../backend/database/queries.sql) |
| Узнать, какие меры безопасности есть и какой тест доказывает каждую | [SECURITY.md](SECURITY.md) |
| Посмотреть тест-кейсы и запустить тесты | [TESTING.md](TESTING.md) |
| Проверить каждое требование курса → где оно реализовано | [REQUIREMENTS.md](REQUIREMENTS.md) |
| Подготовиться к защите (на русском) | [DEFENSE_GUIDE_RU.md](DEFENSE_GUIDE_RU.md) |

## Рекомендуемый порядок чтения для нового разработчика

1. [Главный README](../README.md) — что такое Tropa, как её запустить и войти под тестовым аккаунтом.
2. [BUSINESS_RULES.md](BUSINESS_RULES.md) — что система должна делать.
3. [ARCHITECTURE.md](ARCHITECTURE.md) — слои и путь одного запроса (§4 — лучшая отдельная страница).
4. [DATABASE.md](DATABASE.md) и [API.md](API.md) — данные и контракт между браузером и сервером.
5. [FRONTEND.md](FRONTEND.md), [CONFIGURATION.md](CONFIGURATION.md) — когда начнёте что-то менять.

## Система на одной странице

```mermaid
flowchart LR
    U["Browser"] -->|"GET page"| FE["Frontend (Vercel)<br/>static *.html + js + css"]
    FE --> U
    U -->|"fetch /api/…<br/>JSON + CSRF header"| RW["vercel.json rewrite<br/>/api/* → Render"]
    RW --> FC["backend/api/index.php<br/>Router"]
    FC --> C["Controllers<br/>guard · validate"]
    C --> S["Services<br/>business rules · transactions"]
    S --> R["Repositories<br/>all SQL (PDO)"]
    C -.->|"simple reads"| R
    R --> DB[("PostgreSQL<br/>13 tables")]
```

| | |
|---|---|
| Язык / среда выполнения | PHP 8.1+ (`pdo_pgsql`), без фреймворка, без Composer |
| База данных | PostgreSQL 14+ (только подготовленные запросы) |
| Фронтенд | статичные HTML, CSS, чистый JavaScript (без этапа сборки), деплой на Vercel |
| Бэкенд | PHP JSON API, деплой на Render (Docker) |
| Аутентификация | cookie PHP-сессии + токен CSRF; роли `user` / `admin` |
| Тесты | `php backend/tests/run-tests.php` — 25 HTTP-тест-кейсов против работающего API |
| Запускается через | `php -S localhost:8000 dev-router.php` · `docker compose up --build` · Vercel + Render |

## Глоссарий

| Термин | Значение |
|---|---|
| **Adventure / поездка** | продукт: маршрут или активность с ценой за человека, днями, сезоном, сложностью |
| **Departure / дата отправления** | один день, когда поездка проходит; места (`group_max`) считаются на каждое отправление |
| **Booking / бронь** | резервирование пользователем отправления на N человек; имеет статус |
| **Status / статус** | `Pending` → `Confirmed` → `Completed` или `Cancelled` ([BUSINESS_RULES.md §3.3](BUSINESS_RULES.md)) |
| **Quiz / Find my trip** | шесть вопросов, по которым строится ранжированный список с процентом совпадения |
| **Lookup / справочник** | небольшая справочная таблица: `regions`, `categories` |
| **Page / страница** | статичный файл, например `frontend/pages/details.html`; его скрипт загружает данные из API и строит страницу |
| **Controller / Service / Repository** | HTTP-слой / бизнес-правила / SQL ([ARCHITECTURE.md §2](ARCHITECTURE.md)) |
| **₸** | тенге, валюта; все суммы — целые числа |

## Как поддерживать документацию актуальной

Источник истины — код. Когда вы его меняете, обновляйте соответствующий файл:

| Что вы изменили… | Что обновить |
|---|---|
| `backend/app/routes.php` или поля/лимиты контроллера | [API.md](API.md) |
| правило брони/отзыва/аккаунта или подсчёт совпадения | [BUSINESS_RULES.md](BUSINESS_RULES.md) |
| `backend/database/schema.sql` | [DATABASE.md](DATABASE.md), а также `queries.sql` / [SQL_QUERIES.md](SQL_QUERIES.md), если изменился запрос |
| настройку, переменную окружения или константу | [CONFIGURATION.md](CONFIGURATION.md) |
| порядок загрузки скриптов/CSS в `frontend/` или файлы страницы | [FRONTEND.md](FRONTEND.md) |
| тест-кейс | [TESTING.md](TESTING.md) |
