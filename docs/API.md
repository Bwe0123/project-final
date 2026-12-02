# API: все адреса и примеры

Сайт после загрузки страницы работает только через этот API. API возвращает данные в формате JSON.
Список адресов лежит в [`backend/app/routes.php`](../backend/app/routes.php). Примеры ответов взяты с работающего приложения.

API — это **бэкенд** (PHP на Render). Сайт (Vercel) вызывает те же адреса `/api/...`, а Vercel пересылает их на Render.

## Содержание

1. [Общие правила](#1-общие-правила)
2. [Вызов API не из браузера](#2-вызов-api-не-из-браузера-curl-postman)
3. [Ошибки](#3-ошибки)
4. [Как выглядят объекты](#4-как-выглядят-объекты)
5. [Адреса](#5-адреса)

## 1. Общие правила

| | |
|---|---|
| **Адрес** | всё начинается с `/api`. Локально `http://localhost:8000/api/adventures`, в интернете `https://<сайт>.vercel.app/api/adventures` |
| **Формат** | JSON туда и обратно. Если отправляете тело, добавьте заголовок `Content-Type: application/json` |
| **Вход** | cookie `TROPA_SESSION` ставится сама после `POST /login` |
| **Защита CSRF** | каждый запрос `POST`, `PUT`, `PATCH`, `DELETE` должен слать заголовок `X-CSRF-Token`. Для `GET` не нужен. См. §2 |
| **`{id}` в адресе** | только цифры. `/adventures/abc` даст 404 |
| **Имена полей** | в JSON `camelCase` (`groupMax`), в базе `snake_case` (`group_max`) |
| **Даты** | отправляем `YYYY-MM-DD` (только настоящие даты, `2026-02-30` не пройдёт). Получаем даты так же, а время — как `2026-03-10T18:30:00+05:00` |
| **Деньги** | тенге (₸), целые числа |
| **Размер запроса** | до 6 МБ (фото передаются текстом `data:image/...;base64,...`), больше — ошибка `413` |

**Кто может вызывать** (колонка «Доступ» ниже):

| Значение | Что значит | Если нельзя |
|---|---|---|
| anyone | вход не нужен | — |
| user | нужно войти | `401 Please log in first` |
| owner | запись принадлежит вам | чужая запись отвечает `404`, чтобы нельзя было перебирать номера |
| admin | роль `admin` | `403 Only administrators can do this` |

## 2. Вызов API не из браузера (curl, Postman)

Сайт делает то же самое: `js/core/api.js` один раз просит токен через `GET /api/csrf-token`, потом шлёт его в запросах, которые меняют данные. Руками это так:

```bash
JAR=/tmp/tropa.cookies

# 1. получить токен (заодно создаётся cookie сессии)
TOKEN=$(curl -s -c $JAR -b $JAR http://localhost:8000/api/csrf-token | php -r 'echo json_decode(stream_get_contents(STDIN))->csrfToken;')

# 2. войти
curl -s -c $JAR -b $JAR -X POST http://localhost:8000/api/login \
  -H "X-CSRF-Token: $TOKEN" -H 'Content-Type: application/json' \
  -d '{"email":"dana@example.com","password":"hiking2026"}'

# 3. вызывать что угодно
curl -s -b $JAR http://localhost:8000/api/bookings/mine
```

Токен привязан к сессии и после входа остаётся рабочим. Автотесты (`backend/tests/run-tests.php`) делают то же самое.

## 3. Ошибки

Любая ошибка выглядит одинаково:

```json
{ "error": "Please enter a valid email, like name@mail.com", "field": "email" }
```

`error` — текст, который можно показать человеку. `field` — какое поле неверно (сайт показывает текст под этим полем) или `null`.

| Код | Что случилось |
|---|---|
| `400` | неверные или пустые данные; нарушено правило (дата в прошлом, нельзя так менять статус) |
| `401` | вы не вошли, либо неверные почта или пароль |
| `403` | нет или неверный токен CSRF; вы не админ; отзыв без завершённой поездки |
| `404` | такой записи или такого адреса нет; или это чужая бронь или отзыв |
| `405` | адрес есть, но другим способом (например, `GET` вместо `POST`) |
| `409` | конфликт с данными: почта занята, места на дату кончились, отзыв уже написан |
| `413` | запрос больше 6 МБ |
| `429` | 5 неверных паролей подряд: вход закрыт на 5 минут |
| `500` | непредвиденная ошибка сервера (подробности только в его логе) |
| `503` | база данных недоступна |

## 4. Как выглядят объекты

**User** — пользователь (`/me`, `/login`, `/register`). Пароля в нём нет.

```json
{
  "id": 1, "firstName": "Admin", "lastName": "Tropa", "email": "admin@tropa.kz",
  "phone": "", "birthDate": "", "photo": "", "role": "admin",
  "preferences": null, "createdAt": "2026-01-10T09:00:00+05:00"
}
```

`photo`: `""`, путь на сайте или `data:image/...`. `preferences`: `null` или ответы квиза.

**Adventure** — поездка (`/adventures`, `/adventures/{id}`, список из `/adventures/search`).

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

- `rating` = `null`, пока нет отзывов.
- `bookingsCount` считает брони без отменённых.
- `price` — цена за человека, `groupMax` — мест на одну дату.

**Booking** — бронь.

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

- `adventureId` = `null`, если поездку потом удалили.
- `title` и `pricePerPerson` — копии на момент брони.
- `GET /bookings/{id}` добавляет `history` (кто и когда менял статус):

```json
"history": [{ "oldStatus": null, "newStatus": "Pending", "changedAt": "2026-02-01T16:30:00+05:00",
              "changedBy": "Daniyar Tulegenov", "changedByRole": "user" }]
```

**Review** — отзыв.

```json
{ "id": 3, "userId": 12, "adventureId": 4, "rating": 4, "comment": "Good instructor ...",
  "createdAt": "2026-03-10T18:30:00+05:00", "updatedAt": null,
  "authorName": "Saule M.", "authorPhoto": "" }
```

## 5. Адреса

### 5.1 Аккаунт

| Адрес | Доступ | Что делает |
|---|---|---|
| `GET /me` | anyone | кто вошёл; для гостя вернёт `null` (это не ошибка) |
| `GET /csrf-token` | anyone | выдаёт `{ "csrfToken": "…" }` |
| `POST /register` | anyone | создать аккаунт |
| `POST /login` | anyone | войти |
| `POST /logout` | user | выйти |
| `PATCH /me` | user | изменить профиль |
| `PUT /me/preferences` | user | сохранить ответы квиза |
| `POST /password-reset` | anyone | попросить ссылку для сброса пароля |
| `POST /password-reset/confirm` | anyone | задать новый пароль по токену из ссылки |

**`POST /register`** возвращает нового **User**. Войти он при этом не входит: сайт после этого открывает страницу входа.

| Поле | Правило |
|---|---|
| `firstName`, `lastName` | обязательно, до 40 символов |
| `email` | обязательно, правильный формат, до 254 символов; хранится строчными буквами; занята — `409` |
| `password` | от 8 символов, хотя бы одна буква и одна цифра |
| `phone` | не обязательно; мобильный Казахстана `+7 7xx xxx xx xx` или `8 7xx …`; пробелы, дефисы и скобки не мешают |
| `birthDate` | не обязательно; настоящая дата, возраст 14–110 лет |
| `photo` | не обязательно; `data:image/(jpeg\|png\|webp\|gif);base64,…`, `images/…` или `https://…`; до 500 000 символов |

**`POST /login`**: `{ "email", "password" }` → **User**.

- Неверная почта или неверный пароль → `401 "The email or the password is wrong"`. Текст один и тот же, чтобы нельзя было проверять чужие почты.
- 5 ошибок подряд → вход закрыт на 5 минут (`429`).

**`PATCH /me`**: те же поля, что при регистрации; `password` можно не слать (останется старый).
Поле `photo`: нет ключа — фото не меняется, `""` — удалить, значение — заменить. Возвращает **User**.

**`PUT /me/preferences`** — ответы квиза. Возвращает **User**.

| Поле | Правило |
|---|---|
| `interests` | список кодов категорий, не пустой: `hiking`, `water`, `snow`, `horse`, `cycling`, `camping`, `roadtrip` |
| `level` | `easy`, `moderate` или `hard` |
| `budget` | целое от 5 000 до 120 000 |
| `length` | `day`, `weekend` или `long` |
| `month` | целое от 1 до 12 |
| `company` | `solo`, `couple`, `friends` или `family` |

**`POST /password-reset`**: `{ "email" }` → `{ "ok": true, "demoResetLink": "…" | null }`.

- Ответ одинаковый, есть такая почта или нет.
- Ссылка пишется в лог сервера (почты в проекте нет).
- В ответе `demoResetLink` есть **только когда `app.env` не `production`**.

**`POST /password-reset/confirm`**: `{ "token", "password" }` → `{ "email": "…" }`.
Токен — 64 символа из ссылки (`forgot.html?token=…`, адрес берётся из настройки `APP_URL`).
Он живёт 1 час и срабатывает один раз. Неверный или просроченный → `400`.

### 5.2 Поездки

| Адрес | Доступ | Что делает |
|---|---|---|
| `GET /lookups` | anyone | категории (с числом поездок) и регионы для фильтров и форм |
| `GET /adventures` | anyone | все поездки |
| `GET /adventures/search` | anyone | одна страница каталога |
| `GET /home` | anyone | всё для главной: `numbers`, `categories`, `popular` |
| `GET /adventures/{id}` | anyone | одна поездка |
| `GET /adventures/{id}/similar` | anyone | до 3 похожих поездок; `404`, если поездки нет |
| `GET /adventures/{id}/availability?date=` | anyone | сколько мест свободно на дату |
| `POST /adventures` | admin | создать поездку |
| `PUT /adventures/{id}` | admin | заменить все поля |
| `DELETE /adventures/{id}` | admin | удалить (брони остаются с `adventureId: null`) |

**`GET /home`**

```json
{ "numbers":    { "trips": 13, "cheapest": 9000, "longest": 3 },
  "categories": [{ "code": "hiking", "name": "Hiking", "description": "lakes, canyons, glaciers", "count": 6 }],
  "popular":    [ /* 6 поездок, сначала с лучшей оценкой */ ] }
```

**`GET /adventures/{id}/similar`** → список поездок: сначала та же категория, потом с лучшей оценкой. Сама поездка в список не входит.

**`GET /lookups`**

```json
{ "categories": [{ "code": "hiking", "name": "Hiking", "description": "lakes, canyons, glaciers", "count": 6 }],
  "regions":    [{ "id": 3, "name": "Akmola region" }] }
```

**`GET /adventures/search`** — все параметры по желанию:

| Параметр | Значения | По умолчанию |
|---|---|---|
| `q` | текст до 100 символов; ищет в названии, месте, регионе, категории, кратком описании | — |
| `category` | код категории | любая |
| `difficulty` | `easy`, `moderate`, `hard` | любая |
| `maxPrice` | от 0 до 1 000 000 (0 = без ограничения) | без ограничения |
| `month` | 1–12 (0 = любой); поездка должна идти в этом месяце | любой |
| `sort` | `rating`, `price-asc`, `price-desc`, `days`, `popular`, `newest` | `rating` |
| `page` | 1–1000 | `1` |
| `perPage` | 1–24 | `6` |

Фильтры работают вместе (и то, и другое). Неизвестное значение → `400` с названием параметра.

```json
{ "items": [ /* поездки */ ], "total": 13, "page": 1, "perPage": 6, "pages": 3 }
```

**`GET /adventures/{id}/availability?date=2027-01-09`**

```json
{ "date": "2027-01-09", "runsThatMonth": true, "groupMax": 6, "booked": 3, "placesLeft": 3 }
```

**`POST /adventures` и `PUT /adventures/{id}`** — все поля обязательны, в ответ приходит **Adventure**:

| Поле | Правило |
|---|---|
| `title` | 4–60 символов |
| `location` | до 200 символов |
| `regionId` | номер существующего региона |
| `category` | **код** существующей категории (не номер) |
| `difficulty` | `easy`, `moderate`, `hard` |
| `days` | целое 1–14 |
| `price` | целое 1 000–1 000 000 |
| `groupMax` | целое 1–40 |
| `months` | список чисел 1–12, не пустой |
| `groupTypes` | список из `solo`, `couple`, `friends`, `family`, не пустой |
| `short` | до 160 символов |
| `description` | 40–3 000 символов |
| `includes` | список текстов, каждый до 200 символов, не больше 15; пустые строки выбрасываются; список может быть пустым |
| `image` | путь (`images/…`), ссылка (`https://…`) или `data:image/…;base64,…`; до 2 000 000 символов |

Данные поездки лежат в четырёх таблицах, и сохраняются они одной транзакцией (всё или ничего).

### 5.3 Отзывы

| Адрес | Доступ | Что делает |
|---|---|---|
| `GET /adventures/{id}/reviews` | anyone | отзывы, сводка и что можно делать вам |
| `POST /adventures/{id}/reviews` | user (прошёл эту поездку) | написать отзыв |
| `PUT /reviews/{id}` | owner | изменить свой отзыв |
| `DELETE /reviews/{id}` | owner, admin | удалить |

**`GET /adventures/{id}/reviews`**

```json
{ "summary": { "average": 4.5, "total": 2, "byStars": { "5": 1, "4": 1, "3": 0, "2": 0, "1": 0 } },
  "reviews": [ /* отзывы */ ],
  "canReview": false, "currentUserId": null, "isAdmin": false }
```

`canReview` = `true`, если вы вошли, у вас есть бронь этой поездки в статусе **Completed** и вы ещё не писали отзыв.

Тело **`POST` и `PUT`**: `rating` — целое 1–5, `comment` — 10–1 000 символов. Возвращает **Review**.
Ошибки: `403` — поездка не завершена, `409` — отзыв уже есть, `404` — нет такой поездки или это чужой отзыв.

### 5.4 Сохранённые поездки (кнопка ♥)

| Адрес | Доступ | Что делает |
|---|---|---|
| `GET /favorites` | user | мои сохранённые, новые сверху: `[{ id, title, image, price, days, region, savedAt }]` |
| `POST /favorites/{adventureId}` | user | сохранить → `{ "adventureId": 4, "isFavorite": true }`; повторно можно |
| `DELETE /favorites/{adventureId}` | user | убрать → `{ "adventureId": 4, "isFavorite": false }` |

### 5.5 Брони

| Адрес | Доступ | Что делает |
|---|---|---|
| `POST /bookings` | user | создать бронь |
| `GET /bookings/mine` | user | мои брони |
| `GET /bookings/{id}` | owner, admin | одна бронь с `history` |
| `POST /bookings/{id}/cancel` | owner | отменить свою бронь |
| `GET /bookings?status=&q=` | admin | все брони; `status` — один из четырёх статусов, `q` — до 100 символов (ищет по номеру, поездке, имени или почте клиента) |
| `PATCH /bookings/{id}/status` | admin | сменить статус: `{ "status": "Confirmed" }` |

**`POST /bookings`** → **Booking** со статусом `Pending`.

| Поле | Правило |
|---|---|
| `adventureId` | существующая поездка (иначе `404`) |
| `date` | от завтра до «сегодня + 1 год», в месяц, когда поездка идёт |
| `people` | целое 1–40, не больше свободных мест на дату (иначе `409`, поле `people`; места кончились совсем → `409`, поле `date`) |
| `gear` | `true`/`false`; `true` добавляет 4 000 ₸ за человека |
| `pickup` | `true`/`false`; `true` добавляет 6 000 ₸ за всю группу |
| `phone` | обязательно, мобильный Казахстана |
| `notes` | не обязательно, до 300 символов |
| `agree` | должно быть `true` (согласие с правилами отмены), иначе `400`, поле `agree` |

Цену, которую присылает браузер (`total`, `price`), сервер **игнорирует** и считает сам:
`price × people + gear × 4000 × people + pickup × 6000`.

**`POST /bookings/{id}/cancel`**: можно только для `Pending` и `Confirmed` и не позже чем за 48 часов до поездки.

**`PATCH /bookings/{id}/status`**: разрешено только:

- `Pending` → `Confirmed` или `Cancelled`
- `Confirmed` → `Completed` или `Cancelled`

`Completed` и `Cancelled` — конец, из них не выйти. Завершить поездку можно только в день поездки или позже.
Всё остальное — `400`. Каждое изменение записывается в `history`.

Зачем нужны эти правила: [BUSINESS_RULES.md](BUSINESS_RULES.md).

### 5.6 Админка (всё только для admin)

| Адрес | Что делает |
|---|---|
| `GET /admin/stats` | цифры для сводки |
| `GET /admin/reports?from=&to=` | отчёты за период (по умолчанию — текущий год); если даты неверны или перепутаны — `400`, поле `from` |
| `GET /admin/users?q=` | пользователи и их статистика; `q` ищет по имени и почте |
| `PATCH /admin/users/{id}` | `{ "role": "user" \| "admin" }`; свою роль менять нельзя (`400`) |
| `DELETE /admin/users/{id}` | удалить пользователя вместе с его бронями, отзывами и избранным; себя удалить нельзя (`400`) |
| `GET /admin/messages` | сообщения из формы контактов: сначала непрочитанные, потом новые |
| `PATCH /admin/messages/{id}` | `{ "isRead": true }` |
| `DELETE /admin/messages/{id}` | удалить сообщение |
| `POST /admin/reset` | вернуть исходные демо-данные (запускает `backend/database/seed.sql`; **все изменения пропадут**) |

**`GET /admin/stats`**

```json
{ "totals":   { "users": 13, "adventures": 13, "bookings": 42, "revenue": 3021000, "unreadMessages": 2 },
  "byStatus": [{ "status": "Cancelled", "count": 4 }],
  "latest":   [ /* 5 последних броней */ ],
  "upcoming": [{ "date": "2026-12-12", "adventureId": 13, "title": "Kok-Zhailau meadow walk",
                 "groupMax": 15, "bookings": 1, "people": 2, "placesLeft": 13 }] }
```

`upcoming` — отправления в ближайшие 60 дней. `revenue` — сумма броней в статусах **Confirmed** и **Completed** (Pending и Cancelled пока не деньги).

**`GET /admin/reports?from=2026-01-01&to=2026-12-31`**

```json
{ "from": "2026-01-01", "to": "2026-12-31",
  "monthlyRevenue": [ /* Q8: по строке на месяц: брони, путешественники, выручка … */ ],
  "topAdventures": [ /* Q9: топ-5 по выручке */ ],
  "categoryPerformance": [ /* Q10 */ ], "topCustomers": [ /* Q11 */ ],
  "adventuresWithoutBookings": [ /* Q12 */ ], "regionSummary": [ /* Q13 (период не учитывает) */ ] }
```

Что в каждом списке: [SQL_QUERIES.md](SQL_QUERIES.md). Показывает их раздел Reports в `admin.html` (`js/pages/admin/reports.js`).

Одна запись в **`GET /admin/users`**:

```json
{ "id": 1, "firstName": "Admin", "lastName": "Tropa", "email": "admin@tropa.kz", "phone": "",
  "photo": "", "role": "admin", "createdAt": "2026-01-10T09:00:00+05:00",
  "bookingsCount": 0, "totalSpent": 0, "lastTripDate": null }
```

Одна запись в **`GET /admin/messages`**:

```json
{ "id": 5, "userId": null, "name": "Elena P.", "email": "elena.p@gmail.com", "topic": "I'm a guide",
  "message": "…", "isRead": false, "sentAt": "2026-11-21T11:30:00+05:00" }
```

### 5.7 Форма контактов

**`POST /messages`** (anyone) → `{ "ok": true }`. Если человек вошёл, сообщение привязывается к его аккаунту.

| Поле | Правило |
|---|---|
| `name` | 2–80 символов |
| `email` | правильная почта |
| `topic` | `Question about a booking`, `Suggest a new route`, `I'm a guide` или `Something else` |
| `message` | 20–1 000 символов |

## 6. Где это вызывается в коде сайта

Все вызовы лежат в [`frontend/js/core/api.js`](../frontend/js/core/api.js): по одной функции на адрес
(`api.searchAdventures()`, `api.createBooking()`, `api.getHome()`, `api.getSimilar()`, `api.getReports()` и другие).
Сами страницы `fetch` не вызывают.
