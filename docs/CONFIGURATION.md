# Конфигурация

Все настройки читаются через `Config::get('db.host')` ([`backend/app/Core/Config.php`](../backend/app/Core/Config.php)) из
[`backend/app/config.php`](../backend/app/config.php). Это настройки **бэкенда**; у сайта (`frontend/`) нет секретов — его единственная настройка — адрес бэкенда в `frontend/vercel.json` (§6). Больше нигде в коде файлы и переменные окружения для настроек не читаются.

## 1. Откуда берётся значение

Каждый следующий шаг переопределяет предыдущий:

| # | Источник | Для чего |
|---|---|---|
| 1 | Значения по умолчанию внутри `backend/app/config.php` | работает «из коробки», кроме пароля |
| 2 | `backend/config.local.php` | ваш компьютер; **не в git** (`.gitignore`, `backend/.dockerignore`) |
| 3 | переменная окружения `DATABASE_URL` | хостинги (Render, Neon, Railway…); заменяет весь блок `db` |
| 4 | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SSLMODE` | переопределение блока `db` по частям (Docker, CI) |
| 5 | `APP_ENV`, `APP_URL` | переопределяют `app.env` и `app.url` |

Пустые переменные окружения игнорируются.

## 2. Все настройки

| Ключ | По умолчанию | Переменная окружения | Значение |
|---|---|---|---|
| `app.env` | `development` | `APP_ENV` | `production` скрывает демо-ссылку сброса пароля в ответах API. Подробности ошибок посетителям не показываются ни в одном режиме (они попадают в лог) |
| `app.timezone` | `Asia/Almaty` | — | часовой пояс PHP **и** сессии PostgreSQL, поэтому `CURRENT_DATE` в SQL означает тот же день, что и `new DateTimeImmutable('today')` в PHP |
| `app.url` | не задан | `APP_URL` | Публичный адрес **сайта** (фронтенда), используется в ссылках сброса пароля: `frontend_url('forgot.html?token=…')` → `https://tropa.vercel.app/forgot.html?token=…`. **Задайте его на Render**, потому что API видит только свой адрес на Render. Без него адрес строится из запроса (верно только когда сайт и API на одном адресе, например с `dev-router.php`) |
| `db.host` | `127.0.0.1` | `DB_HOST` | хост PostgreSQL |
| `db.port` | `5432` | `DB_PORT` | |
| `db.name` | `tropa` | `DB_NAME` | имя базы данных (строчные буквы, цифры, `_`) |
| `db.user` | `tropa_app` | `DB_USER` | роль приложения — см. [DATABASE.md](DATABASE.md) |
| `db.password` | пусто | `DB_PASSWORD` | **обязательно задать** |
| `db.sslmode` | `prefer` | `DB_SSLMODE` | облачным базам обычно нужен `require`. С `DATABASE_URL` значение по умолчанию становится `require`, если в адресе нет `?sslmode=…` |

Формат `DATABASE_URL`: `postgres://user:password@host:5432/dbname?sslmode=require`
(имя пользователя и пароль декодируются из URL, поэтому специальные символы нужно закодировать через `%`).

## 3. `config.local.php`

```bash
cp backend/config.example.php backend/config.local.php
```

```php
<?php
return [
    'app' => ['env' => 'development'],
    'db'  => [
        'host' => '127.0.0.1',
        'port' => 5432,
        'name' => 'tropa',
        'user' => 'tropa_app',
        'password' => 'choose-a-password',
    ],
];
```

Переопределяются только перечисленные ключи (`array_replace_recursive`). `backend/database/setup.php` читает тот же файл
и создаёт по нему роль и базу данных, поэтому пароль, который вы здесь напишете, станет настоящим.

## 4. Переменные для скриптов (не для сайта)

| Переменная | Кто использует | Значение |
|---|---|---|
| `DB_ADMIN_USER` | `backend/database/setup.php` | суперпользователь PostgreSQL для разовой настройки (по умолчанию `postgres`) |
| `DB_ADMIN_PASSWORD` | `backend/database/setup.php` | его пароль; если не задан, скрипт спросит в терминале. Нигде не сохраняется |
| `PORT` | `backend/Dockerfile` | порт, который слушает Apache (хостинги задают его сами; по умолчанию `80`) |

Docker Compose задаёт свои значения в [`docker-compose.yml`](../docker-compose.yml)
(`DB_HOST=database`, пользователь/пароль `tropa_app` / `tropa_docker_password`, `APP_ENV=development`, `APP_URL=http://localhost:8080`). На Render те же переменные задаются в [`render.yaml`](../render.yaml) и на вкладке *Environment* сервиса.

## 5. Константы в коде

Значения, которые являются правилами продукта, а не настройками развёртывания, — это именованные константы рядом с кодом, который их использует.

| Константа | Значение | Файл |
|---|---|---|
| `BookingService::GEAR_PRICE_PER_PERSON` | 4 000 ₸ | `backend/app/Services/BookingService.php` |
| `BookingService::PICKUP_PRICE_PER_GROUP` | 6 000 ₸ | там же |
| `BookingService::FREE_CANCELLATION_DAYS` | 2 | там же |
| `BookingService::NOTES_MAX_LENGTH` | 300 | там же |
| `AccountService::MAX_FAILED_LOGINS` | 5 | `backend/app/Services/AccountService.php` |
| `AccountService::LOGIN_LOCK_SECONDS` | 300 | там же |
| `AccountService::RESET_LINK_LIFETIME` | `+1 hour` | там же |
| `Session::IDLE_TIMEOUT_SECONDS` | 7 200 | `backend/app/Core/Session.php` |
| `Request::MAX_BODY_BYTES` | 6 МБ | `backend/app/Core/Request.php` |
| `AdventureSearch::DEFAULT_PER_PAGE` / `MAX_PER_PAGE` | 6 / 24 | `backend/app/Repositories/AdventureSearch.php` |
| `Validator::PASSWORD_MIN_LENGTH`, `MIN_AGE`, `MAX_AGE` | 8, 14, 110 | `backend/app/Core/Validator.php` |
| `MIN_MATCH_TO_SHOW` | 45 % | `frontend/js/services/recommendation.js` |
| `SEARCH_DELAY` | 300 мс | `frontend/js/pages/adventures.js` |

Цены дополнительных услуг есть и в `frontend/js/data/constants.js` (для цены в реальном времени). **Меняйте оба места вместе**;
учитывается значение сервера.

## 6. Правила веб-сервера

| Файл | Для чего | Что делает |
|---|---|---|
| `frontend/vercel.json` | Vercel (сайт) | `rewrites`: `/api/:path*` → `https://<your-service>.onrender.com/api/:path*`, чтобы браузер видел один адрес; `headers`: `nosniff`, `X-Frame-Options`, `Referrer-Policy`. **Замените адрес-заглушку на ваш сервис Render** |
| `dev-router.php` | `php -S localhost:8000 dev-router.php` (корень проекта) | `/api/…` → `backend/api/index.php`; всё остальное отдаётся из `frontend/`; иначе страница 404 |
| `docker/nginx.conf` | `docker compose` | то же разделение, что в `vercel.json`: отдаёт `frontend/`, перенаправляет `/api/` в контейнер бэкенда |
| `backend/router.php` | `cd backend && php -S localhost:8001 router.php` | только API: `/api/…` → `api/index.php`, иначе JSON 404 |
| `backend/.htaccess` | Apache (XAMPP, MAMP, хостинги, образ Docker) | `/api/…` → `api/index.php`; 404 для `app/`, `database/`, `tests/`, `config*.php`, `Dockerfile`, файлов с точки; `Options -Indexes` |
| `backend/app/.htaccess` | Apache | `Require all denied` для PHP-приложения |
| `render.yaml` | Render Blueprint | сервис API (Docker, `rootDir: backend`) и его база данных PostgreSQL |

Сайт использует абсолютные ссылки (`/pages/details.html?id=5`), поэтому его нужно отдавать из корня домена.

## 7. Логирование

`display_errors` всегда выключен; ошибки пишутся в `error_log` PHP с префиксом `[Tropa]`.
Со встроенным сервером это терминал, где запущен `php -S`; в Docker — `docker compose logs backend`; на Render — вкладка *Logs* сервиса.
Ссылки сброса пароля тоже пишутся туда: `[Tropa] Password reset link for <email>: <link>`.
