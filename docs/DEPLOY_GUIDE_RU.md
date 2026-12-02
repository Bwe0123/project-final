# Гайд: как задеплоить Tropa (бэк на Render, фронт на Vercel)

Проект лежит в одном репозитории, но состоит из двух независимых частей:

| Часть | Папка | Куда | Что внутри |
|---|---|---|---|
| Бэкенд | `backend/` | **Render** | PHP API + база PostgreSQL |
| Фронтенд | `frontend/` | **Vercel** | статичный сайт (HTML, CSS, JS) |

Как они связаны: пользователь открывает сайт на Vercel. Все запросы `/api/...` Vercel сам пересылает на Render
(это написано в `frontend/vercel.json`). Для браузера всё живёт на одном адресе, поэтому вход и сессии работают без CORS.

> **Порядок важен:** сначала бэкенд (Render), потом фронтенд (Vercel). Фронтенду нужен адрес бэкенда.

Что понадобится: аккаунты на [render.com](https://render.com) и [vercel.com](https://vercel.com) (удобнее входить через GitHub),
репозиторий `Bwe0123/project-final` на GitHub, на компьютере — `psql` или pgAdmin (чтобы залить таблицы).

---

## Часть 1. Бэкенд → Render

### Шаг 1. Создать API и базу одним кликом (Blueprint)

1. Render → **New +** → **Blueprint**.
2. Подключите GitHub и выберите репозиторий `project-final`.
3. Render прочитает файл `render.yaml` и покажет два ресурса: веб-сервис `tropa-api` и базу `tropa-db`.
4. В поле `APP_URL` пока оставьте пустым (или напишите любую заглушку) — заполним в части 3.
5. Нажмите **Apply**. Сборка Docker-образа занимает несколько минут.

<details>
<summary>Если Blueprint не подошёл — то же самое руками</summary>

1. **New + → PostgreSQL**: имя `tropa-db`, база `tropa`, пользователь `tropa_app`, план Free. Создать.
2. **New + → Web Service** → репозиторий `project-final`:
   - Runtime: **Docker**
   - Root Directory: **`backend`**
   - Dockerfile Path: `./Dockerfile`
   - Health Check Path: `/api/lookups`
3. Переменные окружения (*Environment*):
   - `APP_ENV` = `production`
   - `DATABASE_URL` = **Internal Database URL** из карточки базы
</details>

### Шаг 2. Дождаться, пока всё поднимется

- База: статус **Available**.
- Сервис `tropa-api`: статус **Live** (в *Events* / *Logs* видно, как идёт сборка).
- Скопируйте адрес сервиса вверху страницы, например `https://tropa-api.onrender.com`.

### Шаг 3. Залить таблицы и тестовые данные

Render сам таблицы не создаёт. Это нужно сделать один раз:

1. Откройте базу `tropa-db` в Render, вкладка **Connect**, скопируйте **External Database URL**
   (начинается с `postgresql://`).
2. В терминале, в папке проекта:

   ```bash
   psql "ВАШ_EXTERNAL_DATABASE_URL" -f backend/database/schema.sql
   psql "ВАШ_EXTERNAL_DATABASE_URL" -f backend/database/seed.sql
   ```

   Нет `psql`? Откройте pgAdmin → *Register → Server* с данными из External URL (host, port, database, user, password),
   затем в *Query Tool* выполните по очереди `schema.sql` и `seed.sql`.

### Шаг 4. Проверить бэкенд

Откройте в браузере `https://ВАШ-СЕРВИС.onrender.com/api/lookups` — должен показаться JSON с категориями и регионами.
Если вместо JSON ошибка 503 — база не подключена, смотрите *Logs* и переменную `DATABASE_URL`.

> Бесплатный Render усыпляет сервис через 15 минут без запросов. Первый запрос после сна идёт около минуты — это нормально.

---

## Часть 2. Фронтенд → Vercel

### Шаг 1. Прописать адрес бэкенда

Откройте `frontend/vercel.json` и замените `REPLACE-WITH-YOUR-RENDER-SERVICE.onrender.com`
на адрес вашего сервиса Render **без** `https://`:

```json
{ "source": "/api/:path*", "destination": "https://tropa-api.onrender.com/api/:path*" }
```

Закоммитьте и запушьте:

```bash
git add frontend/vercel.json
git commit -m "Point Vercel to the Render backend"
git push origin main
```

### Шаг 2. Создать проект в Vercel

1. Vercel → **Add New… → Project** → выберите репозиторий `project-final` → **Import**.
2. Настройки:
   - **Root Directory:** `frontend` (нажмите *Edit* рядом с полем и выберите папку)
   - **Framework Preset:** `Other`
   - **Build Command:** оставить пустым
   - **Output Directory:** оставить пустым
3. Нажмите **Deploy**. Через минуту появится адрес вида `https://project-final-xxxx.vercel.app`.

---

## Часть 3. Связать части и проверить

1. Вернитесь в Render → сервис `tropa-api` → **Environment** → добавьте/измените:
   `APP_URL` = адрес Vercel, например `https://project-final-xxxx.vercel.app` (без слэша в конце).
   Сохраните — сервис перезапустится. Этот адрес нужен для ссылок «сбросить пароль».
2. Откройте сайт на Vercel и пройдите чек-лист:

   - [ ] Главная показывает цифры и популярные поездки (значит, API и база работают через Vercel).
   - [ ] Каталог `/pages/adventures.html` открывается, фильтры работают.
   - [ ] Вход: `dana@example.com` / `hiking2026` — в шапке появилось имя.
   - [ ] Бронирование доходит до страницы «Booking received».
   - [ ] Вход админа `admin@tropa.kz` / `admin1234` открывает `/admin.html`, отчёты загружаются.
   - [ ] **Смените пароль админа** в профиле: тестовый пароль виден всем в репозитории.
   - [ ] В DevTools → *Application → Cookies* есть `TROPA_SESSION` для адреса Vercel.

---

## Как выкатывать изменения потом

Просто `git push` в `main`:

- изменили что-то в `frontend/` → Vercel пересобирается сам (вкладка **Deployments**, статус *Ready*);
- изменили что-то в `backend/` → Render пересобирается сам (**Events** / **Logs**, статус *Live*).

Если вы меняли таблицы (`schema.sql`), автоматически они **не обновятся**: выполните нужные `ALTER TABLE` в базе вручную
через `psql` или pgAdmin.

## Если что-то не работает

| Симптом | Причина | Что делать |
|---|---|---|
| Сайт открывается, но данных нет, в консоли ошибки `/api/...` | в `vercel.json` остался заглушечный адрес или он неверный | исправьте адрес Render, запушьте, дождитесь нового деплоя |
| `/api/lookups` на Render даёт 503 | нет подключения к базе | проверьте `DATABASE_URL` в *Environment*, статус базы *Available* |
| `/api/lookups` даёт 500 про таблицы | не залили `schema.sql` и `seed.sql` | выполните шаг 3 части 1 |
| Войти не получается: «session has expired» | старый токен после перезапуска или сна сервиса | обновите страницу и попробуйте снова |
| Первая загрузка очень долгая | бесплатный Render спал | подождите минуту, дальше быстро |
| Ссылка сброса пароля ведёт не на тот сайт | не задан `APP_URL` | задайте `APP_URL` = адрес Vercel |
| Бесплатная база Render пропала | у бесплатного плана есть срок жизни | создайте новую базу и повторите шаг 3 части 1; проверьте текущие условия на render.com |
| Нужны логи ошибок PHP | — | Render → `tropa-api` → **Logs** |

Подробнее про все способы запуска (локально, Docker, обычный хостинг): [DEPLOYMENT.md](DEPLOYMENT.md).
