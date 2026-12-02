# Запуск и деплой

Tropa — это **две отдельные части** в одном репозитории:

| Часть | Папка | Что нужно | Куда деплоится |
|---|---|---|---|
| **Фронтенд** (сайт) | `frontend/` | ничего: готовые HTML, CSS, JS, сборки нет | **Vercel** |
| **Бэкенд** (API) | `backend/` | PHP 8.1+ с `pdo_pgsql`, PostgreSQL 14+ | **Render** (Docker) |

Как они связаны: браузер открывает сайт на Vercel. Все запросы `/api/...` Vercel сам пересылает на Render (правило в `frontend/vercel.json`). Для браузера это один адрес, поэтому вход и защита CSRF работают без настроек CORS.

```
Браузер ──▶ https://project-final-frontend-omega.vercel.app/…        страницы (Vercel)
Браузер ──▶ https://project-final-frontend-omega.vercel.app/api/…  ─▶ https://project-final-fnlk.onrender.com/api/…  (PHP + PostgreSQL)
```

**Сейчас уже развёрнуто:** сайт https://project-final-frontend-omega.vercel.app, API https://project-final-fnlk.onrender.com. Адрес-заглушка в `frontend/vercel.json` уже заменена на адрес Render.

Пошаговый гайд для деплоя с нуля: [DEPLOY_GUIDE_RU.md](DEPLOY_GUIDE_RU.md).

## A. На своём компьютере

```bash
cp backend/config.example.php backend/config.local.php   # внутри придумайте пароль для tropa_app
php backend/database/setup.php                           # создаст пользователя, базу, таблицы и тестовые данные
php -S localhost:8000 dev-router.php                     # откройте http://localhost:8000
```

`dev-router.php` отдаёт `frontend/` и пересылает `/api/...` в `backend/api/index.php`. Это то же разделение, что в интернете, только на одном адресе.
Запустить только API: `cd backend && php -S localhost:8001 router.php`.

## B. Через Docker (сайт + API + база одной командой)

```bash
docker compose up --build
```

- Сайт: <http://localhost:8080> (nginx отдаёт `frontend/` и пересылает `/api/...` в контейнер бэкенда).
- База: `localhost:5433`, база `tropa`, пользователь `tropa_app`, пароль `tropa_docker_password` (можно добавить в pgAdmin как новый сервер).
- Таблицы и тестовые данные создаются сами при первом запуске (`backend/database/Dockerfile` кладёт `schema.sql` и `seed.sql` в образ PostgreSQL).
- Начать с чистыми данными: `docker compose down -v`, потом снова `docker compose up`.

## C. В интернете: бэкенд на Render, фронтенд на Vercel

**Порядок важен:** сначала бэкенд, потом фронтенд. Фронтенду нужен адрес бэкенда.

### 1. Залейте проект на GitHub

Сделайте `git push`. Файл `backend/config.local.php` с вашим паролем лежит в `.gitignore` и не попадёт в репозиторий.

### 2. Бэкенд → Render

1. Render → *New* → *Blueprint* → выберите репозиторий → *Apply*. Blueprint (`render.yaml`) создаст API и базу.
   Вручную: *New → PostgreSQL*, потом *New → Web Service* (*Runtime: Docker*, *Root Directory:* `backend`).
2. Дождитесь, пока база станет *Available*, а сервис — *Live*. Скопируйте адрес сервиса.
3. **Залейте таблицы.** В карточке базы возьмите **External Database URL** и выполните:

   ```bash
   psql "<External Database URL>" -f backend/database/schema.sql
   psql "<External Database URL>" -f backend/database/seed.sql
   ```

   Или откройте базу в pgAdmin и выполните оба файла в Query Tool.
4. Проверьте: `https://<адрес-сервиса>.onrender.com/api/lookups` должен показать JSON с категориями.

Переменные окружения сервиса (две первые задаёт `render.yaml`):

| Переменная | Пример | Что это |
|---|---|---|
| `DATABASE_URL` | `postgres://user:pass@host:5432/tropa?sslmode=require` | подключение к базе одной строкой (в сервис вставляйте **Internal** адрес) |
| `APP_ENV` | `production` | прячет демо-ссылку сброса пароля и подробности ошибок |
| `APP_URL` | `https://project-final-frontend-omega.vercel.app` | адрес **сайта**, нужен для ссылок сброса пароля. Задайте после шага 3 |

Бесплатный Render засыпает через 15 минут без запросов. Первый запрос после паузы идёт около минуты.

### 3. Фронтенд → Vercel

1. В `frontend/vercel.json` в правиле `/api/:path*` должен стоять адрес вашего сервиса Render (без этого сайт не получит данные). Сейчас там уже `https://project-final-fnlk.onrender.com`.
2. Vercel → *Add New → Project* → ваш репозиторий → **Root Directory: `frontend`** → *Framework Preset: Other* (команду сборки и Output Directory оставьте пустыми) → *Deploy*.
3. Скопируйте адрес сайта, вернитесь в Render и задайте `APP_URL` этим адресом (*Environment* → сохранить, сервис перезапустится).

Дальше каждый `git push` в `main` сам обновляет обе части.

### Любой PHP-хостинг с Apache (cPanel и т. п.): только бэкенд

1. Загрузите содержимое `backend/` (кроме `config.local.php`) в веб-папку.
2. Создайте базу PostgreSQL в панели и выполните `schema.sql` и `seed.sql` (phpPgAdmin или pgAdmin).
3. Создайте `config.local.php` из `config.example.php` с данными базы хостинга и `'env' => 'production'`.
4. `.htaccess` уже пересылает `/api/...` в `api/index.php` и закрывает служебные папки.
5. Впишите адрес хостинга в `frontend/vercel.json` (или загрузите `frontend/` на тот же домен).

## Что проверить после деплоя

- Главная показывает поездки (значит, база подключена); в меню есть «Log in / Sign up».
- Войдите как `admin@tropa.kz` / `admin1234` и **смените пароль админа** в профиле: демо-пароль виден всем в репозитории.
- В DevTools → *Application → Cookies* есть `TROPA_SESSION` для адреса Vercel.
- `https://<ваш-сайт>/api/lookups` отдаёт JSON; `https://<ваш-сайт>/backend/config.local.php` и `/database/seed.sql` отвечают 404.
- Тесты против него: `php backend/tests/run-tests.php https://<ваш-сайт>` (проверкам базы нужны те же переменные окружения на вашем компьютере).
