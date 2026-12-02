# Развёртывание

Tropa — это **два отдельных проекта** в одном репозитории:

| Часть | Папка | Что нужно | Куда деплоится |
|---|---|---|---|
| **Фронтенд** — сайт | `frontend/` | ничего: статичные HTML/CSS/JS, без сборки | **Vercel** |
| **Бэкенд** — JSON API | `backend/` | PHP 8.1+ с `pdo_pgsql`, PostgreSQL 14+ | **Render** (Docker) |

Браузер открывает сайт на Vercel. Каждый запрос `/api/...` **Vercel пересылает на Render**
(`frontend/vercel.json`), поэтому для браузера сайт и API выглядят как один адрес: cookie сессии и
защита от CSRF работают без каких-либо настроек CORS.

```
Браузер ──▶ https://tropa.vercel.app/…        статичные страницы (Vercel)
Браузер ──▶ https://tropa.vercel.app/api/…  ─▶ rewrite ─▶ https://tropa-api.onrender.com/api/…  (PHP + PostgreSQL)
```

## A. На вашем компьютере (встроенный сервер PHP)

```bash
cp backend/config.example.php backend/config.local.php   # задайте внутри пароль для tropa_app
php backend/database/setup.php                           # создаёт пользователя, базу, таблицы и тестовые данные
php -S localhost:8000 dev-router.php                     # затем откройте http://localhost:8000
```

`dev-router.php` отдаёт `frontend/` и перенаправляет `/api/...` в `backend/api/index.php` — то же разделение,
что и в интернете, но на одном адресе. Чтобы запустить только API: `cd backend && php -S localhost:8001 router.php`.

## B. С Docker (сайт + API + база данных одной командой)

```bash
docker compose up --build
```

* Сайт: <http://localhost:8080> (nginx отдаёт `frontend/` и перенаправляет `/api/...` в контейнер бэкенда)
* База данных: `localhost:5433`, база `tropa`, пользователь `tropa_app`, пароль `tropa_docker_password`
  (добавьте её как новый сервер в pgAdmin, чтобы заглянуть внутрь).
* Таблицы и тестовые данные создаются автоматически при первом запуске
  (`backend/database/Dockerfile` копирует `schema.sql` и `seed.sql` в образ PostgreSQL).
* Снова свежие данные: `docker compose down -v`, затем `docker compose up`.

## C. В интернете: бэкенд на Render, фронтенд на Vercel

**Всегда в таком порядке — фронтенду нужен адрес бэкенда.**

### 1. Выложите проект на GitHub

Сделайте `git push` репозитория (файл `backend/config.local.php` с вашим паролем находится в `.gitignore`).

### 2. Бэкенд → Render

В репозитории есть Render Blueprint (`render.yaml`), который создаёт API и его базу данных:

1. Render → *New* → *Blueprint* → выберите репозиторий → *Apply*.
   (Или вручную: *New → PostgreSQL*, затем *New → Web Service*, *Runtime: Docker*, *Root Directory:* `backend`.)
2. Дождитесь, пока база станет *Available*, а веб-сервис — *Live*. Скопируйте адрес сервиса,
   например `https://tropa-api.onrender.com`.
3. **Создайте таблицы:** Render → база данных → скопируйте её **External Database URL**, затем:

   ```bash
   psql "<the External Database URL>" -f backend/database/schema.sql
   psql "<the External Database URL>" -f backend/database/seed.sql
   ```

   (или откройте базу в pgAdmin и выполните оба файла в Query Tool).
4. Проверьте API: откройте `https://tropa-api.onrender.com/api/lookups` — вы должны увидеть JSON с категориями.

Переменные окружения веб-сервиса (`render.yaml` задаёт первые две):

| Переменная | Пример | Значение |
|---|---|---|
| `DATABASE_URL` | `postgres://user:pass@host:5432/tropa?sslmode=require` | всё подключение одной строкой (Render подставляет её сам) |
| `APP_ENV` | `production` | скрывает демо-ссылку сброса пароля и подробности ошибок |
| `APP_URL` | `https://tropa.vercel.app` | адрес **сайта** — используется в ссылках сброса пароля. Задайте после шага 3 |

Бесплатный план Render усыпляет сервис после 15 минут без запросов; первый запрос после этого
занимает около минуты.

### 3. Фронтенд → Vercel

1. Откройте `frontend/vercel.json` и замените `REPLACE-WITH-YOUR-RENDER-SERVICE.onrender.com` на адрес
   вашего сервиса Render (без `https://`). Закоммитьте и запушьте.
2. Vercel → *Add New → Project* → импортируйте репозиторий → **Root Directory: `frontend`** →
   *Framework Preset: Other* (без команды сборки и без output directory) → *Deploy*.
3. Скопируйте адрес, который выдал Vercel (например, `https://tropa.vercel.app`), вернитесь в Render и задайте
   `APP_URL` этим значением (*Environment* → сохранить → сервис перезапустится).

Каждый следующий `git push` в `main` автоматически передеплоивает обе части.

### Любой PHP-хостинг с Apache (cPanel и т. п.) — только бэкенд

1. Загрузите содержимое `backend/`, кроме `config.local.php`, в веб-папку.
2. Создайте базу PostgreSQL в панели и выполните `schema.sql` и `seed.sql` (phpPgAdmin / pgAdmin).
3. Создайте `config.local.php` из `config.example.php` с настройками базы данных хостинга и
   `'env' => 'production'`.
4. `.htaccess` уже перенаправляет `/api/...` в `api/index.php` и скрывает закрытые папки.
5. Укажите в `frontend/vercel.json` этот адрес (или загрузите `frontend/` на тот же хостинг и оставьте
   на том же домене).

## Чек-лист после развёртывания

* Главная показывает поездки (подключение к базе данных работает), а меню показывает «Log in / Sign up».
* Войдите как `admin@tropa.kz` / `admin1234` и **смените пароль администратора** в профиле
  (демо-пароль публично лежит в репозитории).
* В инструментах разработчика браузера → *Application → Cookies*: `TROPA_SESSION` задан для адреса Vercel.
* `https://your-site/api/lookups` отвечает JSON; `https://your-site/backend/config.local.php` и
  `/database/seed.sql` отвечают 404.
* Запустите автоматические тесты на нём: `php backend/tests/run-tests.php https://your-site`
  (проверкам базы данных нужны те же переменные окружения локально).
