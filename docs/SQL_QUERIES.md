# SQL-запросы — что, где и зачем

Все запросы приложения находятся в репозиториях (`backend/app/Repositories`).
Те же запросы с примерами значений, готовые к запуску в **pgAdmin → Query Tool**, лежат в
[`backend/database/queries.sql`](../backend/database/queries.sql). Номера Q1–Q14 одинаковы в обоих файлах.

Каждый запрос — это **подготовленный запрос**: PHP-код (бэкенд) отправляет SQL с параметрами-заполнителями
(`:text`, `:from`), а значения — отдельно, поэтому пользовательский ввод никогда не может изменить SQL.

## 1. Покрытие требований

| Требование | Запросы |
|---|---|
| INSERT / SELECT / UPDATE / DELETE | Часть 1 `queries.sql`; каждый репозиторий (`create`, `find…`, `update…`, `delete`) |
| JOIN по нескольким таблицам | Q1, Q5, Q7, Q9, Q10, Q12, Q13, Q14 |
| LEFT JOIN | Q1, Q3, Q5, Q6, Q10, Q12, Q13, Q14 |
| Подзапросы | Q1 (EXISTS + json_agg), Q9 (рейтинг), Q10 (коррелированный), Q11 (подзапрос в HAVING), seed.sql |
| Агрегаты COUNT, AVG, SUM, MAX, MIN | Q1, Q3, Q4, Q5, Q6, Q7, Q8, Q9, Q10, Q11, Q13 |
| GROUP BY и HAVING | GROUP BY: Q1, Q3, Q5, Q7–Q11, Q13 · HAVING: Q11 (и `UPDATE` истории в seed.sql) |
| Фильтрация и сортировка по нескольким условиям | Q1 (текст + категория + сложность + цена + месяц, 6 вариантов сортировки), фильтр броней в админке (статус + текст) |
| Запросы по датам и статистические отчёты | Q7 (следующие 60 дней), Q8 (по месяцам), Q9–Q12 (период `BETWEEN :from AND :to`) |
| ≥ 3 запросов, объединяющих несколько таблиц **и** агрегаты | Q1, Q5, Q7, Q9, Q10, Q11, Q13 |
| Транзакция | Часть 3 `queries.sql`; `BookingService`, `AdventureService`, `AccountService` |
| Результаты показаны в приложении | каждый запрос ниже используется на странице сайта (столбец «Где показывается») |

## 2. Запросы

| # | На какой вопрос отвечает | Возможности SQL | Код | Где показывается |
|---|---|---|---|---|
| Q1 | Одна страница каталога с фильтрами и сортировкой | 3 JOIN, LEFT JOIN, AVG, COUNT, подзапрос `EXISTS`, подзапросы `json_agg`, ILIKE, 5 необязательных условий, белый список ORDER BY, LIMIT/OFFSET | `AdventureRepository::search()` | Каталог (`pages/adventures.html` ← `GET /api/adventures/search`) |
| Q2 | Сколько поездок подходит под фильтры | JOIN, COUNT, тот же WHERE | `AdventureRepository::search()` | «13 adventures» + кнопки страниц |
| Q3 | Каждая активность с числом поездок | LEFT JOIN, COUNT, GROUP BY | `LookupRepository::findCategoriesWithCounts()` | Категории на главной (`GET /api/home`), фильтр каталога «Hiking (6)», кнопки квиза |
| Q4 | Средний рейтинг и звёзды 5…1 для поездки | AVG, COUNT, `COUNT(*) FILTER (WHERE …)` | `ReviewRepository::findSummary()` | Блок отзывов на странице деталей |
| Q5 | Пользователи с числом броней, потраченными деньгами, последней поездкой | LEFT JOIN, COUNT, SUM … FILTER, MAX, GROUP BY, ILIKE | `UserRepository::findAllWithBookingStats()` | Admin → Users |
| Q6 | Свободные места поездки на дату | SUM, несколько условий | `BookingRepository::countBookedPeople()` | Форма бронирования («3 of 6 places left») и транзакция бронирования |
| Q7 | Отправления в ближайшие 60 дней и оставшиеся места | диапазон дат от `CURRENT_DATE`, JOIN, GROUP BY по двум столбцам, SUM | `ReportRepository::findUpcomingDepartures()` | Admin → Dashboard (`GET /api/admin/stats`) |
| Q8 | Брони, путешественники и выручка по месяцам | `date_trunc`, GROUP BY, COUNT/SUM/AVG с FILTER, BETWEEN | `ReportRepository::findMonthlyRevenue()` | Admin → Reports (`admin.html` ← `GET /api/admin/reports`) |
| Q9 | Лучшие поездки по выручке | 3 таблицы, COUNT, SUM, подзапрос | `ReportRepository::findTopAdventures()` | Admin → Reports |
| Q10 | Каждая активность: поездки, брони, выручка, % отмен | LEFT JOIN трёх таблиц, COUNT DISTINCT, NULLIF, коррелированный подзапрос | `ReportRepository::findCategoryPerformance()` | Admin → Reports |
| Q11 | Клиенты, потратившие больше среднего клиента | GROUP BY, **HAVING** со вложенным подзапросом | `ReportRepository::findTopCustomers()` | Admin → Reports |
| Q12 | Поездки, которые никто не бронировал за период | LEFT JOIN + `WHERE b.id IS NULL` | `ReportRepository::findAdventuresWithoutBookings()` | Admin → Reports |
| Q13 | Каждый регион, в том числе пустые | LEFT JOIN трёх таблиц, COUNT DISTINCT, MIN | `ReportRepository::findRegionSummary()` | Admin → Reports |
| Q14 | Похожие поездки | ORDER BY по булевому выражению, LEFT JOIN, AVG | `AdventureRepository::findSimilar()` | Страница деталей, «You might also like» (`GET /api/adventures/{id}/similar`) |

## 3. Разбор сложных мест

**LEFT JOIN и JOIN.** `JOIN` оставляет только строки, у которых есть пара с обеих сторон. `LEFT JOIN` оставляет каждую
строку левой таблицы и заполняет правую сторону значением `NULL`, если пары нет. Поэтому Q3
показывает категорию с `0` поездок, а Q13 — «Mangystau region — 0 trips».

**Поиск строк без пары (Q12).** `LEFT JOIN bookings … WHERE b.id IS NULL` оставляет только
поездки, для которых бронь не найдена. Условия по периоду нарочно стоят в части `ON`:
в `WHERE` они убрали бы строки с `NULL`, которые мы ищем.

**WHERE и HAVING (Q11).** `WHERE` фильтрует строки *до* группировки; `HAVING` фильтрует группы *после*
`GROUP BY`, поэтому может использовать `SUM(b.total)`. Подзапрос внутри `HAVING` считает среднее по итогам
всех клиентов, так что результат — «клиенты выше среднего».

**`FILTER (WHERE …)` (Q4, Q5, Q8, Q10).** Считает только часть строк внутри одного агрегата:
`COUNT(*) FILTER (WHERE status = 'Cancelled')` — так один запрос даёт брони, отмены и
выручку одновременно, без трёх отдельных запросов.

**`NULLIF` (Q10).** `100.0 * cancelled / NULLIF(COUNT(b.id), 0)` — если у категории нет броней,
деление на `NULL` даёт `NULL` (показывается как «—») вместо ошибки деления на ноль.

**Безопасная сортировка (Q1).** Название сортировки из браузера (`price-asc`) служит только для выбора одной из
фиксированных строк `ORDER BY` в `AdventureRepository::SORT_ORDERS`. Неверное название отклоняется в
`AdventureSearch::fromQuery()` ответом 400 до того, как строится какой-либо SQL.

**Текст поиска (Q1, Q5).** Текст передаётся как параметр; `%` и `_`, введённые пользователем, экранируются
(`Repository::containsPattern()`), поэтому «50%» ищет «50%», а не «50 и что угодно».

**Пагинация (Q1 + Q2).** `LIMIT :limit OFFSET :offset` при `offset = (page − 1) × perPage`.
Q2 считает все совпадения, чтобы страница знала, сколько кнопок страниц рисовать.

**Блокировка (Q6 внутри транзакции).** `SELECT … FROM adventures WHERE id = :id FOR UPDATE` блокирует
строку поездки до `COMMIT`. Вторая бронь той же поездки ждёт, затем снова считает места —
последние свободные места нельзя продать дважды.
