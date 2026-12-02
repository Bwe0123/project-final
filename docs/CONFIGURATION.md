# Настройки проекта

Настройки есть только у **бэкенда** (`backend/`). У сайта (`frontend/`) секретов нет. Его единственная настройка — адрес бэкенда в `frontend/vercel.json`.

Настройки читает [`backend/app/config.php`](../backend/app/config.php), в коде они берутся так: `Config::get('db.host')`.

## 1. Откуда берётся значение

Каждый следующий пункт перебивает предыдущий. Пустые переменные окружения игнорируются.

| # | Источник | Когда нужен |
|---|---|---|
| 1 | Значения по умолчанию в `backend/app/config.php` | всегда; работает «из коробки», кроме пароля БД |
| 2 | Файл `backend/config.local.php` | на вашем компьютере; **не попадает в git** |
| 3 | `DATABASE_URL` | на хостинге (Render и др.): вся база одной строкой |
| 4 | `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `DB_SSLMODE` | Docker, CI: база по частям |
| 5 | `APP_ENV`, `APP_URL` | перебивают `app.env` и `app.url` |

## 2. Все настройки

| Настройка | По умолчанию | Переменная | Что это |
|---|---|---|---|
| `app.env` | `development` | `APP_ENV` | `production` прячет демо-ссылку сброса пароля. Подробности ошибок посетителям не показываются никогда (они идут в лог) |
| `app.timezone` | `Asia/Almaty` | — | часовой пояс PHP и PostgreSQL (чтобы «сегодня» везде было одним и тем же днём) |
| `app.url` | не задана | `APP_URL` | адрес **сайта** (Vercel). Нужен для ссылок сброса пароля. **Задайте на Render**, иначе ссылка поведёт на адрес Render |
| `db.host` | `127.0.0.1` | `DB_HOST` | где живёт PostgreSQL |
| `db.port` | `5432` | `DB_PORT` | порт |
| `db.name` | `tropa` | `DB_NAME` | имя базы |
| `db.user` | `tropa_app` | `DB_USER` | пользователь приложения ([DATABASE.md](DATABASE.md)) |
| `db.password` | пусто | `DB_PASSWORD` | пароль. **Обязательно задать** |
| `db.sslmode` | `prefer` | `DB_SSLMODE` | облачным базам обычно нужен `require`. С `DATABASE_URL` по умолчанию тоже `require` |

Как выглядит `DATABASE_URL`:

```
postgres://user:password@host:5432/dbname?sslmode=require
```

Если в пароле есть спецсимволы, закодируйте их через `%`.

## 3. Файл `config.local.php` (на своём компьютере)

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
        'password' => 'придумайте-пароль',
    ],
];
```

Пишите только то, что хотите поменять. Скрипт `backend/database/setup.php` читает этот же файл и создаёт пользователя и базу с вашим паролем.

## 4. Переменные для скриптов

| Переменная | Кто читает | Что это |
|---|---|---|
| `DB_ADMIN_USER` | `backend/database/setup.php` | суперпользователь PostgreSQL для первой настройки (по умолчанию `postgres`) |
| `DB_ADMIN_PASSWORD` | `backend/database/setup.php` | его пароль. Если не задан, скрипт спросит в терминале и нигде не сохранит |
| `PORT` | `backend/Dockerfile` | порт Apache (хостинг задаёт сам; по умолчанию `80`) |

Docker Compose берёт значения из [`docker-compose.yml`](../docker-compose.yml): `DB_HOST=database`, пользователь `tropa_app`, пароль `tropa_docker_password`, `APP_ENV=development`, `APP_URL=http://localhost:8080`. На Render те же переменные заданы в [`render.yaml`](../render.yaml) и на вкладке *Environment* сервиса.

## 5. Константы в коде

Правила продукта (цены допов, лимиты) записаны константами рядом с кодом, а не в настройках.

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

Цены допов продублированы в `frontend/js/data/constants.js` (для расчёта на лету). **Меняйте в двух местах.** Настоящую цену всё равно считает сервер.

## 6. Правила веб-сервера

| Файл | Где работает | Что делает |
|---|---|---|
| `frontend/vercel.json` | Vercel (сайт) | пересылает `/api/:path*` на `https://<сервис>.onrender.com/api/:path*`; добавляет защитные заголовки (`nosniff`, `X-Frame-Options`, `Referrer-Policy`). **Адрес-заглушка уже заменена** на `project-final-fnlk.onrender.com` |
| `dev-router.php` | `php -S localhost:8000 dev-router.php` (из корня проекта) | `/api/…` отдаёт бэкенду, остальное берёт из `frontend/`, иначе 404 |
| `docker/nginx.conf` | `docker compose` | то же, что `vercel.json`: отдаёт `frontend/` и пересылает `/api/` в контейнер бэкенда |
| `backend/router.php` | `cd backend && php -S localhost:8001 router.php` | только API: `/api/…` → `api/index.php`, иначе JSON 404 |
| `backend/.htaccess` | Apache (XAMPP, MAMP, хостинг, образ Docker) | `/api/…` → `api/index.php`; закрывает `app/`, `database/`, `tests/`, `config*.php`, `Dockerfile`, файлы с точки |
| `backend/app/.htaccess` | Apache | `Require all denied` для кода приложения |
| `render.yaml` | Render | описывает API (Docker, `rootDir: backend`) и базу PostgreSQL |

Сайт использует ссылки от корня (`/pages/details.html?id=5`), поэтому его нужно открывать с корня домена.

## 7. Логи

Ошибки не показываются на странице, а пишутся в лог PHP с пометкой `[Tropa]`. Где смотреть:

| Где запущено | Где лог |
|---|---|
| `php -S` | в терминале, где запущен сервер |
| Docker | `docker compose logs backend` |
| Render | вкладка *Logs* сервиса |

Ссылки сброса пароля тоже пишутся в лог: `[Tropa] Password reset link for <email>: <link>`.
