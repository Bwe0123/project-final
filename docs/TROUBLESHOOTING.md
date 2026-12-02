# Решение проблем

Найдите сообщение, которое видите, прочитайте причину и сделайте исправление. Технические детали любой серверной ошибки лежат в
логе PHP (`[Tropa] …`): в терминале, где запущен `php -S`, в `docker compose logs backend` или на вкладке *Logs* сервиса на Render.

## Установка и база данных

| Что вы видите | Причина | Что делать |
|---|---|---|
| `could not find driver` (PDOException) | в PHP нет драйвера PostgreSQL | Включите `pdo_pgsql`. Проверка: `php -m \| grep pdo_pgsql`. В Linux `apt install php-pgsql`; XAMPP/MAMP: раскомментируйте `extension=pdo_pgsql` в `php.ini`; в Docker-образе он уже есть |
| Сайт показывает **«The database is not available right now»** (503) | PostgreSQL не запущен, либо host/port в `backend/config.local.php` (или `DATABASE_URL` на Render) указаны неверно | Запустите PostgreSQL; проверьте `db.host` / `db.port`; для Docker с вашего компьютера используйте `localhost:5433` |
| `password authentication failed for user "tropa_app"` | пароль в `backend/config.local.php` отличается от пароля роли | Впишите нужный пароль в `backend/config.local.php` и снова запустите `php backend/database/setup.php` (он обновит пароль роли) |
| `Set a password for "tropa_app" in config.local.php` | `setup.php` нашёл пустой пароль | Скопируйте `backend/config.example.php` в `backend/config.local.php` и задайте `db.password` |
| `Can't connect as "postgres"` | неверный пароль суперпользователя | Введите правильный, либо задайте переменные окружения `DB_ADMIN_USER` / `DB_ADMIN_PASSWORD` для другого суперпользователя |
| `"my-db" is not a valid name` | в имени базы или пользователя есть заглавные буквы или спецсимволы | Используйте строчные буквы, цифры и `_` |
| `must be owner of table …` | вы пытались сделать `DROP`/`ALTER` от имени `tropa_app` — так задумано | Выполняйте изменения схемы от имени `postgres` (или заново запустите `setup.php`) |
| Данные в беспорядке после экспериментов | — | Admin → *Settings* → *Reset demo data*, либо `php backend/database/setup.php` (пересоздаёт всё), либо `docker compose down -v` |
| Docker: порт уже занят | заняты 8080 или 5433 | Измените левое число в `ports:` в `docker-compose.yml` |
| Docker: таблицы пустые | том был создан до изменения SQL-файлов | `docker compose down -v && docker compose up --build` |

`setup.php` **удаляет и заново создаёт все таблицы** (`schema.sql` начинается с `DROP TABLE IF EXISTS …`). Никогда не запускайте его на базе с данными, которые хотите сохранить.

## Запуск сайта

| Что вы видите | Причина | Что делать |
|---|---|---|
| `Address already in use` | порт 8000 занят | `php -S localhost:8001 dev-router.php` |
| Каждая страница — собственный 404 от PHP, вызовы API не работают | сервер запущен без роутера | Запускайте в **корне проекта**: `php -S localhost:8000 dev-router.php` (важно, чтобы в конце было `dev-router.php`) |
| `/api/...` возвращает HTML-страницу, или сайт пишет *«Can't reach the server»* | веб-сервер не отправляет `/api` в `backend/api/index.php` | Локально: используйте `dev-router.php`. Apache: включите `mod_rewrite` и `AllowOverride All`. На Vercel: проверьте `destination` в `frontend/vercel.json` — там должен быть ваш адрес Render без опечаток |
| Сайт на Vercel: каждый `/api/...` отвечает 404 или страницей ошибки Vercel | в `vercel.json` всё ещё `REPLACE-WITH-YOUR-RENDER-SERVICE`, либо сервис Render спит (бесплатный план) | Впишите настоящий адрес Render в `frontend/vercel.json`, сделайте push; один раз откройте `https://<render>/api/lookups` и подождите до минуты |
| Сайт на Vercel: вы входите, но на следующей странице вас разлогинивает | `/api` вызывается по другому адресу (не через rewrite Vercel), поэтому cookie не отправляется | Оставьте все запросы в виде `/api/...` (относительные), их пересылает `vercel.json` |
| `403 Your session has expired. Please reload the page and try again.` | токен CSRF отсутствует или неверный: страница долго была открыта, cookie заблокированы или скрипт забыл `X-CSRF-Token` (сайт получает его через `GET /api/csrf-token`) | Перезагрузите страницу. Для скриптов см. [API.md §2](API.md) |
| Вас неожиданно разлогинило | 2 часа без активности | Войдите снова (`Session::IDLE_TIMEOUT_SECONDS`) |
| `429 Too many failed attempts` | 5 неверных паролей | Подождите 5 минут, либо очистите cookie сайта (счётчик живёт в сессии), либо воспользуйтесь *Forgot password* |
| Загрузка фото падает с *«The data is too big»* (413) / *«The photo is too big»* | фото профиля > 500 000 символов, фото поездки > 2 000 000, запрос > 6 МБ | Выберите картинку поменьше (браузер сам уменьшает фото профиля) |
| *Forgot password* не показывает ссылку | `APP_ENV=production` (почтового сервера нет) | Возьмите ссылку из лога сервера: `[Tropa] Password reset link for …` |
| Ссылка сброса ведёт не на тот хост (на адрес Render) | API видит только хост Render, а не адрес сайта | Задайте переменную окружения `APP_URL` (адрес сайта, например `https://tropa.vercel.app`) на Render или `'app' => ['url' => …]` в `backend/config.local.php` |
| `/config.local.php` или `/database/seed.sql` показывают 404 | **правильно** — приватные файлы никогда не отдаются | — |
| Страница открывается, но остаётся пустой или показывает только шапку | её скрипт упал (откройте DevTools → *Console*), либо защищённая страница (profile, admin, booking) ждёт проверки входа | Прочитайте ошибку в консоли; войдите снова |

## Аккаунты и права

| Что вы видите | Причина | Что делать |
|---|---|---|
| В меню нет «Admin» | ваш аккаунт — обычный пользователь | Зарегистрируйтесь, затем `php backend/database/make-admin.php your@email.com`, перезагрузите страницу |
| `There is no account with the email …` | опечатка или ещё не зарегистрированы | Сначала зарегистрируйтесь на сайте |
| Нельзя написать отзыв | для отзыва нужна бронь этой поездки в статусе **Completed** | Войдите как `dana@example.com` (Assy star camp) или `timur.s@example.com` (Kok-Zhailau), либо пусть админ переведёт прошедшую бронь в *Completed* |
| Бронь: *«This trip doesn't run in …»* | месяц даты вне сезона поездки | Выберите месяц, отмеченный на полосе сезона поездки |
| Бронь: *«Only N places are left on this date»* / *fully booked* | места общие для всех броней этой даты | Выберите другую дату или меньше людей |
| Нельзя отменить бронь | она не в статусе Pending/Confirmed, либо до поездки меньше 48 часов | Свяжитесь с гидом (так сказано в сообщении) |
| Админ: *«You can't change your own role»* | правило безопасности | Попросите другого админа или используйте `backend/database/make-admin.php` |

## Тесты

| Что вы видите | Причина | Что делать |
|---|---|---|
| `Call to undefined function curl_init()` | в PHP нет расширения `curl` | Включите `extension=curl` |
| Сразу много ошибок / connection refused | сайт не запущен | В другом терминале запустите `php -S localhost:8000 dev-router.php` в корне проекта; для другого адреса: `php backend/tests/run-tests.php http://localhost:8080` |
| Данные изменились после тестов | тесты создают и удаляют своего пользователя, бронь и поездку; аварийно завершённый запуск может их оставить | Сбросьте демо-данные (Admin → Settings) |

Ожидаемая последняя строка: `Passed: 25, failed: 0`.

## Всё ещё не получается?

1. Откройте лог PHP (Render: *Logs*) и найдите последнюю строку `[Tropa]` — в ней указаны исключение, файл и строка.
2. Откройте DevTools браузера → *Network* → упавший запрос `/api/…` → *Response*: там лежит `{"error": …, "field": …}`.
3. Загляните в [CONFIGURATION.md](CONFIGURATION.md) — какой из пяти источников задал значение, которого вы ждёте?
