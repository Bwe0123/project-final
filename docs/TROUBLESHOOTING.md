# Если что-то сломалось

Найдите сообщение, которое видите, в таблицах ниже. Там написано, почему так вышло и что делать.
Подробности любой серверной ошибки лежат в логе PHP (строки `[Tropa] …`):

- в терминале, где запущен `php -S`;
- командой `docker compose logs backend`;
- на вкладке *Logs* вашего сервиса на Render.

## Установка и база данных

| Что видите | Почему | Что делать |
|---|---|---|
| `could not find driver` | в PHP нет драйвера PostgreSQL | Включите `pdo_pgsql`. Проверка: `php -m \| grep pdo_pgsql`. Linux: `apt install php-pgsql`. XAMPP/MAMP: уберите `;` перед `extension=pdo_pgsql` в `php.ini`. В Docker он уже есть |
| На сайте **«The database is not available right now»** (503) | PostgreSQL выключен, либо неверный host или port в `backend/config.local.php` (на Render — в `DATABASE_URL`) | Запустите PostgreSQL, проверьте `db.host` и `db.port`. Из Docker с вашего компьютера адрес `localhost:5433` |
| `password authentication failed for user "tropa_app"` | пароль в `backend/config.local.php` не совпадает с паролем пользователя в базе | Впишите нужный пароль в `backend/config.local.php` и снова запустите `php backend/database/setup.php` (он обновит пароль в базе) |
| `Set a password for "tropa_app" in config.local.php` | в `setup.php` пустой пароль | Скопируйте `backend/config.example.php` в `backend/config.local.php` и заполните `db.password` |
| `Can't connect as "postgres"` | неверный пароль администратора базы | Введите правильный или задайте переменные `DB_ADMIN_USER` и `DB_ADMIN_PASSWORD` |
| `"my-db" is not a valid name` | в имени базы или пользователя заглавные буквы или спецсимволы | Только строчные буквы, цифры и `_` |
| `must be owner of table …` | вы пытались сделать `DROP` или `ALTER` от имени `tropa_app`; ему это нарочно запрещено | Меняйте схему от имени `postgres` или снова запустите `setup.php` |
| Данные в беспорядке после экспериментов | — | Админка → *Settings* → *Reset demo data*, либо `php backend/database/setup.php`, либо `docker compose down -v` |
| Docker: порт занят | заняты 8080 или 5433 | Поменяйте левое число в `ports:` в `docker-compose.yml` |
| Docker: таблицы пустые | том с данными создан до изменения SQL-файлов | `docker compose down -v && docker compose up --build` |

> `setup.php` **удаляет и заново создаёт все таблицы** (`schema.sql` начинается с `DROP TABLE IF EXISTS …`).
> Не запускайте его на базе, данные из которой нужны.

## Запуск сайта

| Что видите | Почему | Что делать |
|---|---|---|
| `Address already in use` | порт 8000 занят | `php -S localhost:8001 dev-router.php` |
| Каждая страница — 404 от PHP, API не работает | сервер запущен без роутера или не из корня проекта | Запускайте в **корне проекта**: `php -S localhost:8000 dev-router.php` (в конце обязательно `dev-router.php`) |
| `/api/...` отдаёт HTML, или сайт пишет *«Can't reach the server»* | веб-сервер не отправляет `/api` в `backend/api/index.php` | Локально — `dev-router.php`. Apache — включите `mod_rewrite` и `AllowOverride All`. Vercel — проверьте `destination` в `frontend/vercel.json`: там должен быть ваш адрес Render без опечаток |
| На Vercel любой `/api/...` даёт 404 или страницу ошибки Vercel | в `vercel.json` остался `REPLACE-WITH-YOUR-RENDER-SERVICE`, либо сервис Render «спит» (бесплатный план) | Впишите настоящий адрес Render в `frontend/vercel.json` и сделайте push. Один раз откройте `https://<render>/api/lookups` и подождите до минуты |
| На Vercel вы вошли, но на следующей странице вас «разлогинило» | сайт вызывает API не по относительному адресу, поэтому cookie не доходит | Оставьте запросы вида `/api/...` (без домена): их пересылает `vercel.json` |
| `403 Your session has expired. Please reload the page and try again.` | нет или неверный токен CSRF: страница долго была открыта, cookie выключены, или скрипт не прислал `X-CSRF-Token` (сайт берёт его через `GET /api/csrf-token`) | Обновите страницу. Для скриптов: [API.md](API.md), раздел «Вызов API не из браузера» |
| Вас неожиданно «разлогинило» | 2 часа без действий | Войдите снова (`Session::IDLE_TIMEOUT_SECONDS`) |
| `429 Too many failed attempts` | 5 неверных паролей подряд | Подождите 5 минут, или очистите cookie сайта, или нажмите *Forgot password* |
| Фото не загружается: *«The data is too big»* (413) или *«The photo is too big»* | фото профиля больше 500 000 символов, фото поездки больше 2 000 000, весь запрос больше 6 МБ | Выберите картинку поменьше (фото профиля браузер уменьшает сам) |
| *Forgot password* не показывает ссылку | `APP_ENV=production` (почты нет) | Возьмите ссылку из лога сервера: `[Tropa] Password reset link for …` |
| Ссылка сброса ведёт на адрес Render, а не на сайт | API видит только адрес Render | Задайте переменную `APP_URL` (адрес сайта, например `https://tropa.vercel.app`) на Render или `'app' => ['url' => …]` в `backend/config.local.php` |
| `/config.local.php` или `/database/seed.sql` дают 404 | **так и должно быть**: закрытые файлы не отдаются | — |
| Страница пустая или есть только шапка | упал скрипт страницы (откройте DevTools → *Console*), либо закрытая страница (profile, admin, booking) ждёт проверки входа | Прочитайте ошибку в консоли; войдите снова |

## Аккаунты и права

| Что видите | Почему | Что делать |
|---|---|---|
| В меню нет «Admin» | ваш аккаунт обычный | Зарегистрируйтесь, выполните `php backend/database/make-admin.php your@email.com` и обновите страницу |
| `There is no account with the email …` | опечатка или вы ещё не зарегистрированы | Сначала зарегистрируйтесь на сайте |
| Нельзя написать отзыв | нужна бронь этой поездки в статусе **Completed** | Войдите как `dana@example.com` (Assy star camp) или `timur.s@example.com` (Kok-Zhailau); либо админ переводит прошедшую бронь в *Completed* |
| Бронь: *«This trip doesn't run in …»* | месяц даты не в сезоне поездки | Выберите месяц, отмеченный на полосе сезона |
| Бронь: *«Only N places are left on this date»* или *fully booked* | места общие для всех броней на эту дату | Выберите другую дату или меньше людей |
| Нельзя отменить бронь | статус не Pending и не Confirmed, либо до поездки меньше 48 часов | Свяжитесь с гидом (так сказано в сообщении) |
| Админ: *«You can't change your own role»* | правило безопасности | Попросите другого админа или используйте `backend/database/make-admin.php` |

## Тесты

| Что видите | Почему | Что делать |
|---|---|---|
| `Call to undefined function curl_init()` | в PHP нет расширения `curl` | Включите `extension=curl` |
| Сразу много ошибок, connection refused | сайт не запущен | В другом терминале запустите в корне проекта `php -S localhost:8000 dev-router.php`. Другой адрес: `php backend/tests/run-tests.php http://localhost:8080` |
| После тестов данные изменились | тесты создают и сами удаляют своего пользователя, бронь и поездку; если тест упал, они могли остаться | Сбросьте демо-данные (Админка → Settings) |

Последняя строка при успехе: `Passed: 25, failed: 0`.

## Всё ещё не получается?

1. Откройте лог PHP (на Render — *Logs*) и найдите последнюю строку `[Tropa]`: в ней ошибка, файл и строка.
2. В браузере: DevTools → *Network* → упавший запрос `/api/…` → *Response*. Там лежит `{"error": …, "field": …}`.
3. Загляните в [CONFIGURATION.md](CONFIGURATION.md): какой из источников задал значение, которого вы ждёте.
