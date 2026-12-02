# База данных — PostgreSQL

* **СУБД:** PostgreSQL 14 или новее (разработка велась на PostgreSQL 19).
* **База:** `tropa`, **13 связанных таблиц**.
* **Файлы:** [`backend/database/schema.sql`](../backend/database/schema.sql) (таблицы и ограничения),
  [`backend/database/seed.sql`](../backend/database/seed.sql) (тестовые данные),
  [`backend/database/queries.sql`](../backend/database/queries.sql) (запросы приложения, готовые для pgAdmin),
  [`backend/database/setup.php`](../backend/database/setup.php) (создаёт всё одной командой).

## 1. ER-диаграмма

```mermaid
erDiagram
    users ||--o{ bookings : "делает"
    users ||--o{ reviews : "пишет"
    users ||--o{ favorites : "сохраняет"
    users ||--o{ messages : "отправляет (необязательно)"
    users ||--o{ password_resets : "запрашивает"
    users ||--o{ booking_status_history : "меняет (необязательно)"
    regions ||--o{ adventures : "содержит"
    categories ||--o{ adventures : "объединяет"
    adventures ||--o{ adventure_months : "проходит в"
    adventures ||--o{ adventure_group_types : "подходит для"
    adventures ||--o{ adventure_includes : "включает"
    adventures ||--o{ bookings : "бронируется (SET NULL при удалении)"
    adventures ||--o{ reviews : "получает"
    adventures ||--o{ favorites : "сохраняется"
    bookings ||--o{ booking_status_history : "имеет"

    users {
        int id PK
        varchar email UK "уникален без учёта регистра"
        varchar password_hash "bcrypt"
        varchar role "user | admin"
        jsonb preferences "ответы квиза"
    }
    adventures {
        int id PK
        int region_id FK
        int category_id FK
        varchar difficulty "easy | moderate | hard"
        smallint days "1-14"
        int price "1000-1000000"
        smallint group_max "мест на дату"
    }
    bookings {
        int id PK "начинается с 10001"
        int user_id FK
        int adventure_id FK "NULL, если поездку удалили"
        date trip_date
        smallint people
        int price_per_person
        int total "считает сервер"
        varchar status "Pending | Confirmed | Completed | Cancelled"
    }
    reviews {
        int id PK
        int user_id FK
        int adventure_id FK
        smallint rating "1-5"
    }
    favorites {
        int user_id PK, FK
        int adventure_id PK, FK
    }
```

## 2. Таблицы

| # | Таблица | Что хранит | Ключевые ограничения |
|---|---|---|---|
| 1 | `users` | аккаунты клиентов и администраторов | `UNIQUE (lower(email))`, `CHECK role IN ('user','admin')`, `CHECK` непустых имён |
| 2 | `regions` | регионы Казахстана (справочник) | `UNIQUE (name)` |
| 3 | `categories` | типы активностей: hiking, water, snow… (справочник) | `UNIQUE (code)`, `CHECK code ~ '^[a-z]+$'` |
| 4 | `adventures` | поездки | FK → regions, categories (`RESTRICT`); `CHECK` дни 1–14, цена 1 000–1 000 000, группа 1–40, сложность |
| 5 | `adventure_months` | месяцы, когда проходит поездка (одна строка на месяц) | PK `(adventure_id, month)`, `CHECK month BETWEEN 1 AND 12`, FK `CASCADE` |
| 6 | `adventure_group_types` | кому подходит поездка: solo, couple, friends, family | PK `(adventure_id, group_type)`, `CHECK` допустимых значений |
| 7 | `adventure_includes` | список «что включено» по порядку | `UNIQUE (adventure_id, position)` |
| 8 | `bookings` | брони поездок | FK → users (`CASCADE`), adventures (`SET NULL`); `CHECK` people 1–40, `total >= price_per_person * people`, значения статуса |
| 9 | `booking_status_history` | каждая смена статуса, кто её сделал и когда | FK → bookings (`CASCADE`), users (`SET NULL`); `CHECK old_status IS DISTINCT FROM new_status` |
| 10 | `reviews` | оценки и комментарии | `UNIQUE (user_id, adventure_id)` — один отзыв на поездку; `CHECK rating 1–5`, комментарий ≥ 10 символов |
| 11 | `favorites` | сохранённые поездки (многие-ко-многим users ↔ adventures) | PK `(user_id, adventure_id)` |
| 12 | `messages` | форма контактов | FK → users (`SET NULL`, необязательно), `CHECK` сообщение ≥ 20 символов |
| 13 | `password_resets` | одноразовые ссылки сброса | PK = SHA-256 токена; `used_at`, `expires_at` |

## 3. Связи и нормализация

* **Один-ко-многим (1:N):** у региона много поездок; у пользователя много броней; у брони много
  смен статуса; у поездки много месяцев, типов групп, пунктов «что включено» и отзывов.
* **Многие-ко-многим (M:N):** users ↔ adventures через `favorites` (и через `reviews`, которые тоже
  несут данные: оценку и комментарий).
* **Нормализация (3НФ):** списки не хранятся текстом вроде `"5,6,7"` — каждый месяц, тип группы и
  пункт «что включено» — это отдельная строка (`adventure_months`, `adventure_group_types`, `adventure_includes`).
  Названия регионов и категорий хранятся один раз в справочниках, а поездки ссылаются на них по id.
* **Намеренные копии:** `bookings.title` и `bookings.price_per_person` копируют название и цену поездки
  на момент бронирования. Если админ позже изменит цену или удалит поездку, старые брони
  по-прежнему показывают то, с чем согласился клиент.

## 4. Что происходит при удалении (правила внешних ключей)

| Когда удаляется… | …происходит это | Почему |
|---|---|---|
| **пользователь** | его брони, отзывы, избранное, ссылки сброса удаляются (`CASCADE`); его сообщения и записи истории остаются с `NULL` (`SET NULL`) | личные данные уходят вместе с аккаунтом |
| **поездка** | месяцы, типы групп, «что включено», отзывы, избранное удаляются (`CASCADE`); **брони остаются** с `adventure_id = NULL` (`SET NULL`) | история броней и отчёты о выручке не должны меняться |
| **регион / категория** | отказ, пока ими пользуются поездки (`RESTRICT`) | поездка не может потерять свой регион |

## 5. Индексы

Помимо первичных ключей и уникальных ограничений (они тоже являются индексами):

| Индекс | Что ускоряет |
|---|---|
| `users_email_unique ON users (lower(email))` | вход и проверку «занята ли эта почта?» без учёта регистра |
| `adventures (category_id)`, `(region_id)`, `(price)` | фильтры каталога и отчёты |
| `adventure_months (month)` | «поездки в июле» |
| `bookings (adventure_id, trip_date)` | подсчёт свободных мест на дату |
| `bookings (user_id)`, `(status)`, `(trip_date)` | «мои брони», фильтры админа, отчёты по датам |
| `reviews (adventure_id)`, `booking_status_history (booking_id)` | страницу поездки и страницу брони |

## 6. Транзакции

`Database::transaction()` выполняет `BEGIN … COMMIT`, либо `ROLLBACK`, если что-то выбросило исключение.

| Операция | Таблицы, меняющиеся вместе | Дополнительная защита |
|---|---|---|
| Создание брони (`BookingService::createBooking`) | `bookings`, `booking_status_history`, `users.phone` | `SELECT … FOR UPDATE` блокирует строку поездки, чтобы двое не заняли последние места в один момент |
| Отмена брони (`cancelByCustomer`) / смена её статуса (`changeStatus`) | `bookings`, `booking_status_history` | `SELECT … FOR UPDATE` на строке брони |
| Сохранение поездки (`AdventureService::create` / `update`) | `adventures`, `adventure_months`, `adventure_group_types`, `adventure_includes` | поездка никогда не сохраняется без своих месяцев |
| Сброс пароля (`AccountService::resetPassword`) | `users.password_hash`, `password_resets.used_at` | ссылку нельзя использовать дважды |
| Сброс демо-данных (`seed.sql`) | все таблицы | у файла собственные `BEGIN … COMMIT` |

Это доказывает тест: **TC-12** пробует забронировать больше людей, чем есть мест, и проверяет, что
число строк в `bookings` и `booking_status_history` не изменилось.

## 7. Пользователи базы — минимальные привилегии

`backend/database/setup.php` создаёт два вида доступа:

| Пользователь | Кто использует | Права |
|---|---|---|
| `postgres` (суперпользователь) | только `setup.php`, один раз | создаёт роль, базу и таблицы |
| `tropa_app` | API (`backend/config.local.php` или `DATABASE_URL` на Render) | `SELECT, INSERT, UPDATE, DELETE, TRUNCATE` на таблицах, `USAGE, UPDATE` на последовательностях id — **не может удалять или изменять таблицы** |

Поэтому даже ошибка в сайте не сможет удалить таблицу. Это можно проверить:
`DROP TABLE messages;` от имени `tropa_app` → `ERROR: must be owner of table messages`.

## 8. Тестовые данные (`seed.sql`)

| Таблица | Строк | Примечания |
|---|---|---|
| users | 12 | 1 админ, 11 клиентов; у одного клиента (Kamila) нет броней |
| regions / categories | 6 / 7 | два региона без поездок (для отчётов с LEFT JOIN) |
| adventures | 13 | реальные маршруты по Казахстану, реальные фото |
| adventure_months / group_types / includes | 72 / 44 / 51 | |
| bookings | 41 | февраль 2026 – июнь 2027: завершённые, подтверждённые, ожидающие и отменённые |
| booking_status_history | 102 | построена из броней через `INSERT … SELECT` |
| reviews | 25 | каждый автор отзыва действительно прошёл эту поездку |
| favorites / messages | 14 / 5 | |

Названия, цены и итоги броней **не набраны вручную**: `seed.sql` берёт их из
поездок через `JOIN`, по той же формуле, что и приложение.

## 9. Настройка

**Автоматически (рекомендуется):**
```bash
cp backend/config.example.php backend/config.local.php    # затем выберите внутри пароль для tropa_app
php backend/database/setup.php                    # спросит пароль пользователя "postgres"
```

**Вручную, в pgAdmin:**
1. Правый клик по *Databases* → *Create* → *Database…* → имя `tropa`.
2. Выберите `tropa` → *Tools* → *Query Tool* → откройте `backend/database/schema.sql` → выполните (F5).
3. То же самое сделайте с `backend/database/seed.sql`.
4. В `backend/config.local.php` задайте `'user' => 'postgres'` и ваш пароль postgres.
