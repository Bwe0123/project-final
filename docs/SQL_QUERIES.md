# SQL-запросы — что, где и зачем

Все запросы приложения лежат в репозиториях (`backend/app/Repositories`).
Те же запросы с примерами значений, готовые к запуску в **pgAdmin → Query Tool**, собраны в
[`backend/database/queries.sql`](../backend/database/queries.sql). Номера Q1–Q14 в обоих местах одинаковые.

Каждый запрос — **подготовленный**: PHP отправляет текст SQL с «дырками» (`:text`, `:from`), а значения передаёт отдельно. Поэтому то, что вводит пользователь, не может изменить сам запрос.

## 1. Какие требования закрывают запросы

| Что нужно | Где это есть |
|---|---|
| INSERT / SELECT / UPDATE / DELETE | часть 1 в `queries.sql`; методы `create`, `find…`, `update…`, `delete` в репозиториях |
| JOIN по нескольким таблицам | Q1, Q5, Q7, Q9, Q10, Q12, Q13, Q14 |
| LEFT JOIN | Q1, Q3, Q5, Q6, Q10, Q12, Q13, Q14 |
| Подзапросы | Q1, Q9, Q10, Q11, `seed.sql` |
| COUNT, AVG, SUM, MAX, MIN | Q1, Q3–Q11, Q13 |
| GROUP BY и HAVING | GROUP BY: Q1, Q3, Q5, Q7–Q11, Q13; HAVING: Q11 (и в `seed.sql`) |
| Фильтры и сортировка по нескольким условиям | Q1 (текст, категория, сложность, цена, месяц, 6 видов сортировки); фильтр броней в админке |
| Запросы по датам и отчёты | Q7 (ближайшие 60 дней), Q8 (по месяцам), Q9–Q12 (за период `BETWEEN :from AND :to`) |
| Транзакции | часть 3 в `queries.sql`; `BookingService`, `AdventureService`, `AccountService` |
| Результат виден на сайте | каждый запрос показан на странице (последний столбец таблицы ниже) |

## 2. Все запросы: вопрос, код, где виден на сайте

| # | На какой вопрос отвечает | Какие приёмы SQL | Метод в коде | Где виден на сайте |
|---|---|---|---|---|
| Q1 | Одна страница каталога с фильтрами и сортировкой | JOIN, LEFT JOIN, AVG, COUNT, `EXISTS`, `json_agg`, ILIKE, LIMIT/OFFSET | `AdventureRepository::search()` | Каталог (`GET /api/adventures/search`) |
| Q2 | Сколько всего поездок подходит под фильтры | JOIN, COUNT | `AdventureRepository::search()` | «13 adventures» и кнопки страниц |
| Q3 | Все активности и сколько в каждой поездок | LEFT JOIN, COUNT, GROUP BY | `LookupRepository::findCategoriesWithCounts()` | Главная, фильтр каталога «Hiking (6)», подбор |
| Q4 | Средняя оценка поездки и сколько отзывов с 5, 4 и т. д. звёздами | AVG, COUNT, `COUNT(*) FILTER` | `ReviewRepository::findSummary()` | Блок отзывов на странице поездки |
| Q5 | Пользователи: сколько броней, сколько потратили, когда была последняя поездка | LEFT JOIN, COUNT, SUM, MAX, GROUP BY | `UserRepository::findAllWithBookingStats()` | Admin → Users |
| Q6 | Сколько мест свободно у поездки на дату | SUM | `BookingRepository::countBookedPeople()` | Форма брони («3 of 6 places left») |
| Q7 | Какие поездки отправляются в ближайшие 60 дней и сколько мест осталось | даты от `CURRENT_DATE`, JOIN, GROUP BY, SUM | `ReportRepository::findUpcomingDepartures()` | Admin → Dashboard |
| Q8 | Сколько броней, путешественников и денег по месяцам | `date_trunc`, GROUP BY, `FILTER`, BETWEEN | `ReportRepository::findMonthlyRevenue()` | Admin → Reports |
| Q9 | Какие поездки принесли больше всего денег | 3 таблицы, COUNT, SUM, подзапрос | `ReportRepository::findTopAdventures()` | Admin → Reports |
| Q10 | По каждой активности: поездки, брони, выручка, % отмен | LEFT JOIN трёх таблиц, `COUNT DISTINCT`, `NULLIF` | `ReportRepository::findCategoryPerformance()` | Admin → Reports |
| Q11 | Кто из клиентов потратил больше среднего клиента | GROUP BY, **HAVING** с подзапросом | `ReportRepository::findTopCustomers()` | Admin → Reports |
| Q12 | Какие поездки никто не бронировал за период | LEFT JOIN + `WHERE … IS NULL` | `ReportRepository::findAdventuresWithoutBookings()` | Admin → Reports |
| Q13 | Все регионы, даже без поездок | LEFT JOIN трёх таблиц, `COUNT DISTINCT`, MIN | `ReportRepository::findRegionSummary()` | Admin → Reports |
| Q14 | Похожие поездки | ORDER BY по булевому условию, LEFT JOIN, AVG | `AdventureRepository::findSimilar()` | «You might also like» (`GET /api/adventures/{id}/similar`) |

## 3. Сложные места простыми словами

### JOIN и LEFT JOIN
`JOIN` оставляет только строки, у которых есть пара в обеих таблицах. `LEFT JOIN` оставляет **все** строки левой таблицы, а если пары нет, пишет `NULL`.

Поэтому Q3 показывает категорию с `0` поездок, а Q13 — регион «Mangystau region — 0 trips». С обычным `JOIN` эти строки пропали бы.

```sql
-- Q3: все категории, даже пустые
SELECT c.code, c.name, COUNT(a.id) AS adventures_count
FROM categories c
LEFT JOIN adventures a ON a.category_id = c.id
GROUP BY c.id
ORDER BY c.id;
```

### Как найти «то, чего нет» (Q12)
Нужны поездки, у которых нет броней. Для этого делаем `LEFT JOIN` с бронями и оставляем только строки, где пары не нашлось (`b.id IS NULL`).

Условия по периоду стоят **в `ON`, а не в `WHERE`**. Иначе `WHERE` выбросил бы строки с `NULL`, которые мы как раз ищем.

```sql
SELECT a.title, r.name AS region, a.price
FROM adventures a
JOIN regions r ON r.id = a.region_id
LEFT JOIN bookings b ON b.adventure_id = a.id
                    AND b.status <> 'Cancelled'
                    AND b.trip_date BETWEEN DATE '2026-01-01' AND DATE '2026-03-31'   -- период
WHERE b.id IS NULL
ORDER BY a.title;
```

### WHERE и HAVING (Q11)
`WHERE` отбирает строки **до** группировки. `HAVING` отбирает группы **после** `GROUP BY`, поэтому в нём можно использовать `SUM(b.total)`.

В Q11 внутри `HAVING` стоит подзапрос: он считает среднюю сумму по всем клиентам. Остаются клиенты, у которых сумма больше этой средней.

```sql
SELECT u.first_name || ' ' || u.last_name AS customer,
       COUNT(b.id) AS trips, SUM(b.total) AS spent, MAX(b.trip_date) AS last_trip
FROM users u
JOIN bookings b ON b.user_id = u.id
WHERE b.status IN ('Confirmed', 'Completed')
GROUP BY u.id
HAVING SUM(b.total) > (
    SELECT AVG(customer_total)
    FROM (SELECT SUM(total) AS customer_total
          FROM bookings
          WHERE status IN ('Confirmed', 'Completed')
          GROUP BY user_id) AS totals_per_customer
)
ORDER BY spent DESC;
```

### `FILTER (WHERE …)` (Q4, Q5, Q8, Q10)
Считает только часть строк внутри одной функции. Например, `COUNT(*) FILTER (WHERE status = 'Cancelled')` считает только отмены. Так один запрос сразу даёт и брони, и отмены, и выручку.

### `NULLIF` (Q10)
Формула `100.0 * cancelled / NULLIF(COUNT(b.id), 0)` защищает от деления на ноль. Если у категории нет броней, вместо ошибки получится `NULL`, и сайт покажет «—».

### Безопасная сортировка (Q1)
Название сортировки из браузера (например, `price-asc`) только выбирает одну готовую строку `ORDER BY` из списка `AdventureRepository::SORT_ORDERS`. Неверное название отклоняется ответом 400 ещё до того, как строится SQL.

### Текст в поиске (Q1, Q5)
Текст поиска передаётся как параметр. Символы `%` и `_`, которые ввёл пользователь, экранируются (`Repository::containsPattern()`). Поэтому запрос «50%» ищет именно «50%», а не «50 и что угодно».

### Страницы каталога (Q1 + Q2)
`LIMIT :limit OFFSET :offset`, где `offset = (страница − 1) × размер страницы`. Q2 отдельно считает все подходящие поездки, чтобы страница знала, сколько нарисовать кнопок.

### Блокировка строки (Q6 внутри транзакции)
`SELECT … FROM adventures WHERE id = :id FOR UPDATE` блокирует строку поездки до `COMMIT`. Вторая бронь на эту же поездку ждёт, потом заново считает места. Поэтому последние места нельзя продать дважды.
