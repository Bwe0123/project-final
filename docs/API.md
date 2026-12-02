# Справочник по API

Всё, что сайт делает после загрузки страницы, идёт через этот JSON API.
Маршруты описаны в [`backend/app/routes.php`](../backend/app/routes.php); все примеры ответов ниже сняты
с работающего приложения. API — это **бэкенд** (PHP, Render); сайт (`frontend/`, Vercel) является его клиентом и
обращается к нему через rewrite Vercel `/api/*` → Render, то есть вызывает тот же адрес `/api/...`, что и страницы.

## 1. Соглашения

| | |
|---|---|
| **Базовый URL** | `/api` — например, `http://localhost:8000/api/adventures` локально, `https://<site>.vercel.app/api/adventures` (пересылается на Render) или `https://<service>.onrender.com/api/adventures` напрямую |
| **Формат** | JSON на входе, JSON на выходе. С телом запроса отправляйте `Content-Type: application/json`. Ответы в UTF-8, `Cache-Control: no-store` |
| **Аутентификация** | cookie PHP-сессии `TROPA_SESSION` (HttpOnly, SameSite=Lax). Вход — `POST /login`; cookie устанавливается автоматически |
| **CSRF** | Каждый `POST`, `PUT`, `PATCH`, `DELETE` обязан отправлять заголовок `X-CSRF-Token`. Для `GET` токен не нужен. См. §2 |
| **Идентификаторы** | `{id}` в пути совпадает только с цифрами; `/adventures/abc` — это 404 |
| **Имена** | поля JSON — `camelCase` (`groupMax`), столбцы базы данных — `snake_case` (`group_max`) |
| **Даты** | Вход: `YYYY-MM-DD` (только реальные календарные даты; `2026-02-30` отклоняется). Выход: поля `date` в формате `YYYY-MM-DD`, временные метки в ISO 8601 со смещением (`2026-03-10T18:30:00+05:00`) |
| **Деньги** | Целые тенге (₸), целые числа. Нигде нет дробной части |
| **Макс. тело запроса** | 6 МБ (фото отправляются текстом `data:image/...;base64,...`). Больше → `413` |

**Кто может вызывать** (столбец «Доступ» в таблицах ниже):

| Значение | Что означает | Если условие не выполнено |
|---|---|---|
| anyone | вход не нужен | — |
| user | выполнен вход | `401 Please log in first` |
| owner | пользователь, которому принадлежит запись | чужая запись отвечает `404` (не 403), чтобы нельзя было перебирать id |
| admin | роль `admin` | `403 Only administrators can do this` |

## 2. Вызов API не из браузера (curl, Postman, тесты)

Сам сайт делает то же самое: `js/core/api.js` один раз запрашивает `GET /api/csrf-token` перед первым запросом, который меняет данные. Скрипт делает это вручную:

```bash
JAR=/tmp/tropa.cookies

# 1. получить токен (это заодно создаёт cookie сессии)
TOKEN=$(curl -s -c $JAR -b $JAR http://localhost:8000/api/csrf-token | php -r 'echo json_decode(stream_get_contents(STDIN))->csrfToken;')

# 2. войти
curl -s -c $JAR -b $JAR -X POST http://localhost:8000/api/login \
  -H "X-CSRF-Token: $TOKEN" -H 'Content-Type: application/json' \
  -d '{"email":"dana@example.com","password":"hiking2026"}'

# 3. вызывать что угодно
curl -s -b $JAR http://localhost:8000/api/bookings/mine
```

Токен принадлежит сессии и переживает вход (идентификатор сессии пересоздаётся, данные сохраняются).
`backend/tests/run-tests.php` делает ровно это в своём классе `Browser` и для надёжности запрашивает свежий токен после входа.

## 3. Ошибки

У каждой ошибки одинаковая форма:

```json
{ "error": "Please enter a valid email, like name@mail.com", "field": "email" }
```

`error` — сообщение, которое безопасно показывать человеку. `field` — имя неверного поля запроса
(сайт выводит сообщение под этим полем) или `null`.

| Статус | Когда |
|---|---|
| `400` | неверный или отсутствующий ввод (`field` называет поле); нарушено правило (дата в прошлом, недопустимая смена статуса) |
| `401` | не выполнен вход; неверная почта или пароль |
| `403` | отсутствует/неверный токен CSRF; вход выполнен, но пользователь не админ; отзыв без завершённой поездки |
| `404` | нет такой записи, неизвестный адрес API или чужая бронь/отзыв |
| `405` | такой адрес есть, но не с этим методом |
| `409` | конфликт с существующими данными: почта занята, дата полностью занята, отзыв уже написан, нарушение уникальности или внешнего ключа в БД |
| `413` | тело запроса больше 6 МБ |
| `429` | 5 неверных паролей подряд — вход заблокирован на 5 минут |
| `500` | непредвиденная ошибка (подробности только в логе сервера) |
| `503` | база данных недоступна |

## 4. Объекты

**User** (`/me`, `/login`, `/register`; никогда не содержит хэш пароля)

```json
{
  "id": 1, "firstName": "Admin", "lastName": "Tropa", "email": "admin@tropa.kz",
  "phone": "", "birthDate": "", "photo": "", "role": "admin",
  "preferences": null, "createdAt": "2026-01-10T09:00:00+05:00"
}
```

`photo` — это `""`, путь на сайте или URL `data:image/...`. `preferences` — `null` или ответы квиза
(см. `PUT /me/preferences`).

**Adventure** (`/adventures`, `/adventures/{id}`, элементы `/adventures/search`)

```json
{
  "id": 4, "title": "Shymbulak ski day with instructor", "location": "Shymbulak resort",
  "regionId": 1, "region": "Almaty city",
  "category": "snow", "categoryName": "Snow",
  "difficulty": "moderate", "days": 1, "price": 38000, "groupMax": 6,
  "months": [1, 2, 3, 12],
  "groupTypes": ["solo", "couple", "friends", "family"],
  "includes": ["Full day gondola and lift pass", "Skis or snowboard, boots, helmet"],
  "rating": 4.5, "reviewsCount": 2, "bookingsCount": 6,
  "image": "images/adventures/shymbulak.jpg",
  "short": "Full day lift pass, rental gear and two hours with an instructor.",
  "description": "We meet at the Medeu gondola at 9:00. ..."
}
```

`rating` равен `null`, пока нет отзывов. `bookingsCount` не учитывает отменённые брони.
`price` — цена за человека, `groupMax` — число мест на одну дату отправления.

**Booking**

```json
{
  "id": 10001, "userId": 11, "adventureId": 4, "title": "Shymbulak ski day with instructor",
  "date": "2026-02-14", "people": 2, "gear": true, "pickup": false,
  "phone": "+7 705 771 03 92", "notes": "",
  "pricePerPerson": 38000, "total": 84000, "status": "Completed",
  "createdAt": "2026-02-01T16:30:00+05:00",
  "customerName": "Daniyar Tulegenov", "customerEmail": "daniyar.t@example.com",
  "hasReview": true
}
```

`adventureId` равен `null`, если поездку потом удалили; `title` и `pricePerPerson` — копии, снятые в момент
бронирования. `GET /bookings/{id}` добавляет `history`:

```json
"history": [{ "oldStatus": null, "newStatus": "Pending", "changedAt": "2026-02-01T16:30:00+05:00",
              "changedBy": "Daniyar Tulegenov", "changedByRole": "user" }]
```

**Review**

```json
{ "id": 3, "userId": 12, "adventureId": 4, "rating": 4, "comment": "Good instructor ...",
  "createdAt": "2026-03-10T18:30:00+05:00", "updatedAt": null,
  "authorName": "Saule M.", "authorPhoto": "" }
```

## 5. Эндпоинты

### 5.1 Аккаунт

| Метод и путь | Доступ | Назначение |
|---|---|---|
| `GET /me` | anyone | текущий пользователь или `null` для гостей (это **не** ошибка, статус 200) |
| `GET /csrf-token` | anyone | `{ "csrfToken": "…" }` для клиентов не из браузера |
| `POST /register` | anyone | создать аккаунт |
| `POST /login` | anyone | начать сессию |
| `POST /logout` | user | уничтожить сессию |
| `PATCH /me` | user | изменить профиль |
| `PUT /me/preferences` | user | сохранить ответы квиза |
| `POST /password-reset` | anyone | запросить ссылку для сброса |
| `POST /password-reset/confirm` | anyone | задать новый пароль по токену из ссылки |

**`POST /register`** — возвращает нового **User** (вход *не* выполняется; сайт затем отправляет человека на страницу входа).

| Поле | Правило |
|---|---|
| `firstName`, `lastName` | обязательны, ≤ 40 символов |
| `email` | обязателен, корректный формат, ≤ 254; хранится в нижнем регистре; должен быть свободным (в любом регистре) → `409` |
| `password` | ≥ 8 символов, хотя бы одна буква и одна цифра (пробелы учитываются, не обрезаются) |
| `phone` | необязателен; казахстанский мобильный `+7 7xx xxx xx xx` или `8 7xx …`, пробелы/дефисы/скобки игнорируются |
| `birthDate` | необязательна; реальная дата, возраст 14–110 |
| `photo` | необязательно; `data:image/(jpeg\|png\|webp\|gif);base64,…`, `images/…` или `https://…`; ≤ 500 000 символов |

**`POST /login`** — `{ "email", "password" }` → **User**. Неверная почта *или* пароль → `401`
`"The email or the password is wrong"` (один и тот же текст в обоих случаях). Пять неудач блокируют вход на 5 минут (`429`).

**`PATCH /me`** — те же поля, что при регистрации, только `password` необязателен (пусто = оставить старый).
`photo`: ключа нет = оставить текущее фото, `""` = удалить, значение = заменить. Возвращает **User**.

**`PUT /me/preferences`** — ответы квиза «Find my trip». Возвращает **User**.

| Поле | Правило |
|---|---|
| `interests` | непустой список кодов категорий (`hiking`, `water`, `snow`, `horse`, `cycling`, `camping`, `roadtrip`) |
| `level` | `easy` \| `moderate` \| `hard` |
| `budget` | целое 5 000 – 120 000 |
| `length` | `day` \| `weekend` \| `long` |
| `month` | целое 1 – 12 |
| `company` | `solo` \| `couple` \| `friends` \| `family` |

**`POST /password-reset`** — `{ "email" }` → `{ "ok": true, "demoResetLink": "…" | null }`.
Ответ одинаков независимо от того, существует ли почта. Ссылка записывается в лог сервера;
`demoResetLink` содержит её **только когда `app.env` не равно `production`** (почтового сервера нет).

**`POST /password-reset/confirm`** — `{ "token", "password" }` → `{ "email": "…" }`. Токен — это
64-символьное значение из ссылки (`forgot.html?token=…` на сайте, строится из настройки `APP_URL`); действует 1 час, срабатывает один раз. Неверный/просроченный → `400`.

### 5.2 Приключения

| Метод и путь | Доступ | Назначение |
|---|---|---|
| `GET /lookups` | anyone | категории (с числом поездок) и регионы, для фильтров и форм |
| `GET /adventures` | anyone | все приключения (массив **Adventure**) |
| `GET /adventures/search` | anyone | одна страница каталога |
| `GET /home` | anyone | всё, что показывает главная: `numbers`, `categories`, `popular` |
| `GET /adventures/{id}` | anyone | один **Adventure** |
| `GET /adventures/{id}/similar` | anyone | до 3 похожих **Adventure** («Вам также может понравиться»); `404`, если поездки нет |
| `GET /adventures/{id}/availability?date=` | anyone | свободные места на дату |
| `POST /adventures` | admin | создать |
| `PUT /adventures/{id}` | admin | заменить все поля |
| `DELETE /adventures/{id}` | admin | удалить (брони остаются с `adventureId: null`) |

**`GET /home`**

```json
{ "numbers":    { "trips": 13, "cheapest": 9000, "longest": 3 },
  "categories": [{ "code": "hiking", "name": "Hiking", "description": "lakes, canyons, glaciers", "count": 6 }],
  "popular":    [ /* 6 Adventure, сначала лучше оценённые */ ] }
```

**`GET /adventures/{id}/similar`** → массив **Adventure** (сначала та же категория, затем лучше оценённые; сама поездка не включается).

**`GET /lookups`**

```json
{ "categories": [{ "code": "hiking", "name": "Hiking", "description": "lakes, canyons, glaciers", "count": 6 }],
  "regions":    [{ "id": 3, "name": "Akmola region" }] }
```

**`GET /adventures/search`** — все параметры необязательны:

| Параметр | Значения | По умолчанию |
|---|---|---|
| `q` | текст, ≤ 100; ищет по названию, месту, региону, категории, краткому описанию (без учёта регистра) | — |
| `category` | код категории | любая |
| `difficulty` | `easy` \| `moderate` \| `hard` | любая |
| `maxPrice` | целое 0 – 1 000 000 (0 = любая) | любая |
| `month` | 1 – 12 (0 = любой); поездка должна проходить в этом месяце | любой |
| `sort` | `rating` \| `price-asc` \| `price-desc` \| `days` \| `popular` \| `newest` | `rating` |
| `page` | 1 – 1000 | `1` |
| `perPage` | 1 – 24 | `6` |

Фильтры объединяются через AND. Неизвестные значения → `400` с названием параметра.

```json
{ "items": [ /* Adventure, … */ ], "total": 13, "page": 1, "perPage": 6, "pages": 3 }
```

**`GET /adventures/{id}/availability?date=2027-01-09`**

```json
{ "date": "2027-01-09", "runsThatMonth": true, "groupMax": 6, "booked": 3, "placesLeft": 3 }
```

**`POST /adventures`, `PUT /adventures/{id}`** — тело (все поля обязательны) → **Adventure**:

| Поле | Правило |
|---|---|
| `title` | 4 – 60 символов |
| `location` | ≤ 200 |
| `regionId` | id существующего региона |
| `category` | существующий **код** категории (не id) |
| `difficulty` | `easy` \| `moderate` \| `hard` |
| `days` | целое 1 – 14 |
| `price` | целое 1 000 – 1 000 000 |
| `groupMax` | целое 1 – 40 |
| `months` | непустой список из чисел 1 – 12 |
| `groupTypes` | непустой список из `solo` / `couple` / `friends` / `family` |
| `short` | ≤ 160 символов |
| `description` | 40 – 3 000 символов |
| `includes` | список текстов, каждый ≤ 200, не более 15; пустые строки отбрасываются (может быть пустым) |
| `image` | ссылка (`images/…`, `https://…`) или `data:image/…;base64,…`, ≤ 2 000 000 символов |

Четыре таблицы поездки сохраняются в одной транзакции.

### 5.3 Отзывы

| Метод и путь | Доступ | Назначение |
|---|---|---|
| `GET /adventures/{id}/reviews` | anyone | отзывы, сводка и то, что разрешено вызывающему |
| `POST /adventures/{id}/reviews` | user (завершил эту поездку) | добавить отзыв |
| `PUT /reviews/{id}` | owner | изменить свой отзыв |
| `DELETE /reviews/{id}` | owner, admin | удалить |

**`GET /adventures/{id}/reviews`**

```json
{ "summary": { "average": 4.5, "total": 2, "byStars": { "5": 1, "4": 1, "3": 0, "2": 0, "1": 0 } },
  "reviews": [ /* Review, … */ ],
  "canReview": false, "currentUserId": null, "isAdmin": false }
```

`canReview` равно `true` только для вошедшего пользователя, у которого есть бронь этой поездки со статусом **Completed** и который ещё не писал отзыв.

Тело **`POST` / `PUT`**: `rating` — целое 1 – 5; `comment` — 10 – 1 000 символов. Возвращает **Review**.
Ошибки: `403` нет завершённой поездки · `409` отзыв уже написан · `404` неизвестная поездка или чужой отзыв.

### 5.4 Сохранённые поездки

| Метод и путь | Доступ | Назначение |
|---|---|---|
| `GET /favorites` | user | мои сохранённые поездки, сначала новые: `[{ id, title, image, price, days, region, savedAt }]` |
| `POST /favorites/{adventureId}` | user | сохранить → `{ "adventureId": 4, "isFavorite": true }`; повторное сохранение допустимо |
| `DELETE /favorites/{adventureId}` | user | убрать → `{ "adventureId": 4, "isFavorite": false }` |

### 5.5 Брони

| Метод и путь | Доступ | Назначение |
|---|---|---|
| `POST /bookings` | user | создать бронь |
| `GET /bookings/mine` | user | мои брони (массив **Booking**) |
| `GET /bookings/{id}` | owner, admin | одна **Booking** с `history` |
| `POST /bookings/{id}/cancel` | owner | отменить мою бронь |
| `GET /bookings?status=&q=` | admin | все брони; `status` — один из четырёх статусов, `q` ≤ 100 символов, ищет по номеру брони, названию поездки, имени или почте клиента |
| `PATCH /bookings/{id}/status` | admin | сменить статус: `{ "status": "Confirmed" }` |

**`POST /bookings`** → **Booking** (статус `Pending`).

| Поле | Правило |
|---|---|
| `adventureId` | существующая поездка (иначе `404`) |
| `date` | завтра … сегодня + 1 год, в месяце, когда поездка проходит |
| `people` | целое 1 – 40 и ≤ оставшихся мест на эту дату (иначе `409`, поле `people`; всё занято → `409`, поле `date`) |
| `gear` | boolean, `true` добавляет 4 000 ₸ за человека |
| `pickup` | boolean, `true` добавляет 6 000 ₸ за группу |
| `phone` | обязателен, формат казахстанского мобильного |
| `notes` | необязательно, ≤ 300 символов |
| `agree` | должно быть `true` (правила отмены), иначе `400`, поле `agree` |

Присланные клиентом `total` или `price` **игнорируются**: сервер считает
`price × people + gear × 4000 × people + pickup × 6000`.

**`POST /bookings/{id}/cancel`** — только для броней `Pending`/`Confirmed`, не позднее чем за 48 часов до поездки.

**`PATCH /bookings/{id}/status`** — допустимые переходы: `Pending → Confirmed | Cancelled`,
`Confirmed → Completed | Cancelled`. `Completed` и `Cancelled` — конечные; поездку можно завершить
только в день поездки или позже. Всё остальное → `400`. Каждое изменение сохраняется в `history` брони.

Обоснование этих правил смотрите в [BUSINESS_RULES.md](BUSINESS_RULES.md).

### 5.6 Админ-панель (всё только для admin)

| Метод и путь | Назначение |
|---|---|
| `GET /admin/stats` | числа для дашборда |
| `GET /admin/reports?from=&to=` | аналитические отчёты за период (по умолчанию текущий год); `400` с полем `from`, если период перевёрнут или дата неверна |
| `GET /admin/users?q=` | пользователи со статистикой броней; `q` ищет по имени и почте |
| `PATCH /admin/users/{id}` | `{ "role": "user" \| "admin" }`; свою роль менять нельзя (`400`) |
| `DELETE /admin/users/{id}` | удалить пользователя вместе с его бронями, отзывами и избранным (каскадно); себя удалить нельзя (`400`) |
| `GET /admin/messages` | сообщения из формы контактов: сначала непрочитанные, затем новые |
| `PATCH /admin/messages/{id}` | `{ "isRead": true }` |
| `DELETE /admin/messages/{id}` | удалить сообщение |
| `POST /admin/reset` | восстановить исходные демо-данные (выполняет `backend/database/seed.sql`; **все изменения теряются**) |

**`GET /admin/stats`**

```json
{ "totals":   { "users": 13, "adventures": 13, "bookings": 42, "revenue": 3021000, "unreadMessages": 2 },
  "byStatus": [{ "status": "Cancelled", "count": 4 }],
  "latest":   [ /* последние 5 Booking, … */ ],
  "upcoming": [{ "date": "2026-12-12", "adventureId": 13, "title": "Kok-Zhailau meadow walk",
                 "groupMax": 15, "bookings": 1, "people": 2, "placesLeft": 13 }] }
```

`upcoming` — отправления в ближайшие 60 дней. `revenue` — сумма `total` броней со статусом **Confirmed** и **Completed** (Pending и Cancelled ещё не деньги).

**`GET /admin/reports?from=2026-01-01&to=2026-12-31`**

```json
{ "from": "2026-01-01", "to": "2026-12-31",
  "monthlyRevenue": [ /* Q8: одна строка на месяц: брони, путешественники, выручка … */ ],
  "topAdventures": [ /* Q9: топ-5 по выручке */ ],
  "categoryPerformance": [ /* Q10 */ ], "topCustomers": [ /* Q11 */ ],
  "adventuresWithoutBookings": [ /* Q12 */ ], "regionSummary": [ /* Q13 (период не ограничивает) */ ] }
```

Что содержит каждый список, смотрите в [SQL_QUERIES.md](SQL_QUERIES.md). Раздел Reports в `admin.html` показывает их (`js/pages/admin/reports.js`).

Элемент **`GET /admin/users`**:

```json
{ "id": 1, "firstName": "Admin", "lastName": "Tropa", "email": "admin@tropa.kz", "phone": "",
  "photo": "", "role": "admin", "createdAt": "2026-01-10T09:00:00+05:00",
  "bookingsCount": 0, "totalSpent": 0, "lastTripDate": null }
```

Элемент **`GET /admin/messages`**:

```json
{ "id": 5, "userId": null, "name": "Elena P.", "email": "elena.p@gmail.com", "topic": "I'm a guide",
  "message": "…", "isRead": false, "sentAt": "2026-11-21T11:30:00+05:00" }
```

### 5.7 Форма контактов

**`POST /messages`** (anyone) → `{ "ok": true }`. Если отправитель вошёл в аккаунт, сообщение привязывается к нему.

| Поле | Правило |
|---|---|
| `name` | 2 – 80 символов |
| `email` | корректная почта |
| `topic` | `Question about a booking` \| `Suggest a new route` \| `I'm a guide` \| `Something else` |
| `message` | 20 – 1 000 символов |

## 6. Где используется каждый эндпоинт

JavaScript-клиент — [`frontend/js/core/api.js`](../frontend/js/core/api.js): по одной функции на эндпоинт
(`api.searchAdventures()`, `api.createBooking()`, `api.getHome()`, `api.getSimilar()`, `api.getReports()`, …). Страницы сами никогда не вызывают `fetch`.
