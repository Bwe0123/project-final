# Tropa — подбор и бронирование приключений

Курсовой проект по веб-программированию. **PHP 8 · PostgreSQL · HTML/CSS · чистый JavaScript**, без фреймворков.

**Что это.** Сайт, который подбирает поездки и активный отдых по Казахстану: походы, рафтинг, лыжи, верховую езду, кемпинг.

**Как работает для пользователя:**

1. Он отвечает на шесть вопросов: что любит, насколько подготовлен, бюджет, месяц, на сколько дней, с кем едет.
2. Каждая поездка получает процент совпадения и причины («подходит по бюджету», «не проходит в июле»).
3. Он бронирует дату: цена и свободные места считаются сразу.
4. В профиле он смотрит свои брони, сохраняет поездки и пишет отзывы после поездки.

Администратор управляет поездками, бронями, пользователями и сообщениями и смотрит отчёты.

## Из чего состоит проект

Две независимые части, их можно деплоить отдельно:

| Часть | Папка | Что это | Куда деплоится |
|---|---|---|---|
| Фронтенд (сайт) | [`frontend/`](frontend) | готовые HTML, CSS и JavaScript, сборка не нужна | **Vercel** |
| Бэкенд (API) | [`backend/`](backend) | PHP-программа, которая отдаёт данные в JSON, и база PostgreSQL | **Render** |

Сайт сам вызывает адрес `/api/...`. Файл `frontend/vercel.json` пересылает эти запросы на Render.
Для браузера это один сайт, поэтому вход и сессии работают как обычно.

```
Браузер ──▶ страницы (Vercel)
Браузер ──▶ /api/... ──▶ Vercel пересылает ──▶ backend/api/index.php (Render) ──▶ PostgreSQL
```

## Быстрый старт (на своём компьютере)

Нужны **PHP 8.1+** с расширением `pdo_pgsql` и **PostgreSQL 14+**.

```bash
cp backend/config.example.php backend/config.local.php   # 1. впишите внутрь пароль для пользователя базы "tropa_app"
php backend/database/setup.php                           # 2. спросит пароль "postgres", создаст базу и тестовые данные
php -S localhost:8000 dev-router.php                     # 3. запустит сайт и API на одном адресе
```

Откройте **<http://localhost:8000>**.

Хотите без установки PostgreSQL? Есть Docker: `docker compose up --build`, сайт будет на <http://localhost:8080>.
Остальные способы запуска и деплой на Vercel и Render: [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

### Тестовые аккаунты

| Роль | Email | Пароль | Для чего |
|---|---|---|---|
| Админ | `admin@tropa.kz` | `admin1234` | админ-панель, отчёты, управление поездками |
| Пользователь | `dana@example.com` | `hiking2026` | брони, сохранённые ответы квиза, **может написать отзыв** о звёздном лагере Assy |
| Пользователь | `arman.bekov@example.com` | `snowboard1` | бронь лыжной поездки в статусе Pending |
| Пользователь | `aliya.n@example.com` | `rafting22` | завершённые поездки с отзывами |
| Пользователь | `timur.s@example.com` | `tropa2026` | лучший клиент в отчётах; может оставить отзыв о Kok-Zhailau |

У остальных пользователей `@example.com` пароль `tropa2026`.
Если данные испортились: в админке *Settings* → *Reset demo data* вернёт исходные.

**Сделать свой аккаунт админом.** Сначала зарегистрируйтесь на сайте, потом выполните команду и перезагрузите страницу:

```bash
php backend/database/make-admin.php your@email.com          # → админ
php backend/database/make-admin.php your@email.com user     # → снова обычный пользователь
```

### Тесты

```bash
php backend/tests/run-tests.php   # 25 автоматических проверок; сайт (dev-router.php) должен быть запущен
```

## Документация

Начните с **[docs/README.md](docs/README.md)** — там написано, что читать под вашу задачу.

| Файл | О чём |
|---|---|
| [docs/REQUIREMENTS_CODE_RU.md](docs/REQUIREMENTS_CODE_RU.md) | каждый пункт требований: файл, код и где он используется (для защиты) |
| [docs/FEATURES_RU.md](docs/FEATURES_RU.md) | что умеет проект: фронтенд и бэкенд |
| [docs/DEPLOY_GUIDE_RU.md](docs/DEPLOY_GUIDE_RU.md) | пошаговый деплой: Render + Vercel |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | все способы запуска: локально, Docker, интернет |
| [docs/BUSINESS_RULES.md](docs/BUSINESS_RULES.md) | роли, правила бронирования, цена, статусы, отзывы, как считается совпадение |
| [docs/API.md](docs/API.md) | все адреса API, поля, ошибки, примеры |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | как устроен код и где что лежит |
| [docs/DATABASE.md](docs/DATABASE.md) | таблицы, связи, ограничения |
| [docs/SQL_QUERIES.md](docs/SQL_QUERIES.md) | 14 сложных SQL-запросов; готовый файл: [backend/database/queries.sql](backend/database/queries.sql) |
| [docs/FRONTEND.md](docs/FRONTEND.md) | страницы, скрипты, как добавить новую страницу |
| [docs/CONFIGURATION.md](docs/CONFIGURATION.md) | настройки и переменные окружения |
| [docs/SECURITY.md](docs/SECURITY.md) | какие меры безопасности есть и чем проверены |
| [docs/TESTING.md](docs/TESTING.md) | тест-кейсы и ручной чек-лист |
| [docs/TROUBLESHOOTING.md](docs/TROUBLESHOOTING.md) | частые ошибки и что с ними делать |
| [docs/REQUIREMENTS.md](docs/REQUIREMENTS.md) | требования курса и где они выполнены |
| [docs/DEFENSE_GUIDE_RU.md](docs/DEFENSE_GUIDE_RU.md) | шпаргалка для защиты |

## Страницы (папка `frontend/`)

| Страница | Файл | Что делает |
|---|---|---|
| Главная | `index.html` | цифры из базы, виды активностей, популярные поездки; для вошедшего — приветствие и личные подборки |
| Каталог | `pages/adventures.html` | поиск, 4 фильтра, 6 видов сортировки, страницы — без перезагрузки |
| Поездка | `pages/details.html?id=…` | описание, сезон, что включено, кнопка ♥, отзывы, похожие поездки |
| Подбор поездки | `pages/recommend.html` | квиз и список с процентами совпадения (главная функция) |
| Бронирование | `pages/booking.html?id=…` | дата, люди, допы, цена и свободные места сразу |
| Подтверждение | `pages/confirmation.html?id=…` | данные брони и история статусов |
| Профиль | `profile.html` | свои данные, ответы квиза, сохранённые поездки, брони |
| Админка | `admin.html` | сводка, пользователи, поездки, брони, сообщения, отчёты |
| О нас, Контакты, Условия | `pages/about.html`, `pages/contact.html`, `pages/legal.html` | информация; форма контактов сохраняется в базу |
| Вход, Регистрация, Сброс пароля | `login.html`, `register.html`, `forgot.html` | аккаунты |

## Структура папок

```
frontend/              сайт (Vercel)
  *.html  pages/*.html страницы
  js/  css/  images/   скрипты, стили, картинки
  vercel.json          пересылает /api/... на бэкенд
backend/               API (Render)
  api/index.php        точка входа для всех запросов /api/...
  app/                 код на PHP
  database/            schema.sql, seed.sql, queries.sql, setup.php
  tests/run-tests.php  автоматические тесты
  Dockerfile  .htaccess  router.php
docs/                  документация
docker-compose.yml     весь проект локально в Docker
dev-router.php         сайт и API на одном адресе для `php -S`
render.yaml            настройки Render (API и база)
```

Подробная карта папок: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

## Важно помнить

- Файл `backend/config.local.php` с паролем базы не попадает в git (он в `.gitignore`).
- Правда всегда в коде. Меняете маршрут, правило, настройку или таблицу — поправьте нужный файл в `docs/`
  (подсказка в конце [docs/README.md](docs/README.md)).

## Благодарности

Маршруты и места настоящие, цены, гиды и люди выдуманы. Фото с [Unsplash](https://unsplash.com).
Шрифты: Bitter и Source Sans 3 (Google Fonts).
