-- =====================================================================
--  Tropa — realistic test data
--
--  Run AFTER schema.sql on the "tropa" database:
--      psql -U postgres -d tropa -f database/seed.sql
--  The admin panel button "Reset demo data" runs this same file again,
--  so it starts by emptying every table.
--
--  Test accounts (password in brackets):
--      admin@tropa.kz          (admin1234)   administrator
--      dana@example.com        (hiking2026)  customer with bookings, can write a review
--      arman.bekov@example.com (snowboard1)  customer
--      aliya.n@example.com     (rafting22)   customer
--      all other @example.com  (tropa2026)   customers
--  Passwords are stored as bcrypt hashes made with PHP password_hash().
-- =====================================================================

BEGIN;

TRUNCATE password_resets, messages, favorites, reviews, booking_status_history,
         bookings, adventure_includes, adventure_group_types, adventure_months,
         adventures, categories, regions, users
CASCADE;

-- start the id counters again (setval only needs the UPDATE right,
-- so the limited application user can run this file too)
SELECT setval(pg_get_serial_sequence('bookings', 'id'), 10001, false);
SELECT setval(pg_get_serial_sequence('booking_status_history', 'id'), 1, false);
SELECT setval(pg_get_serial_sequence('reviews', 'id'), 1, false);
SELECT setval(pg_get_serial_sequence('messages', 'id'), 1, false);
SELECT setval(pg_get_serial_sequence('adventure_includes', 'id'), 1, false);

-- ---------------------------------------------------------------------
-- users
-- ---------------------------------------------------------------------
INSERT INTO users (id, first_name, last_name, email, password_hash, phone, birth_date, role, preferences, created_at) VALUES
  (1,  'Admin',     'Tropa',       'admin@tropa.kz',          '$2y$10$nK9EUGOge864KmT9xaPN6udIilCQxCLb8b9t35nrbnEsEXnC/bAcO', '',                 NULL,         'admin', NULL, '2026-01-10 09:00+05'),
  (2,  'Dana',      'Akhmetova',   'dana@example.com',        '$2y$10$gAeEFl/iCtZpUudAlLG6TuOBD4zfrNwughCyWVpd/LCP3XlsAY5rq', '+7 701 555 12 34', '2003-04-17', 'user',
       '{"interests": ["hiking", "camping"], "level": "moderate", "budget": 50000, "length": "weekend", "month": 6, "company": "friends"}',
       '2026-02-03 18:24+05'),
  (3,  'Arman',     'Bekov',       'arman.bekov@example.com', '$2y$10$owaNDt8bU/gSb9zBGraXwuTc9SBvKb10Ft8KyDUl/2o08gThiupge', '+7 777 210 44 90', NULL,         'user',  NULL, '2026-01-21 12:02+05'),
  (4,  'Aliya',     'Nurlanova',   'aliya.n@example.com',     '$2y$10$vW2bv/J3eBvP3eOv2FPL1eo1X.XjJGxK8XgDXTOduqrHLBd00OwBa', '+7 705 118 20 20', '1998-11-02', 'user',  NULL, '2026-02-14 09:40+05'),
  (5,  'Timur',     'Sadykov',     'timur.s@example.com',     '$2y$10$5THFEiDsXVjqEO9errdhx.600ESNLQNm3PlnjE36eKpRwif2yZ9ri', '+7 701 340 77 12', '1995-06-09', 'user',  NULL, '2026-03-02 20:15+05'),
  (6,  'Madina',    'Ospanova',    'madina.o@example.com',    '$2y$10$5THFEiDsXVjqEO9errdhx.600ESNLQNm3PlnjE36eKpRwif2yZ9ri', '+7 747 902 11 05', '2000-01-25', 'user',  NULL, '2026-02-27 11:30+05'),
  (7,  'Yerlan',    'Kassymov',    'yerlan.k@example.com',    '$2y$10$5THFEiDsXVjqEO9errdhx.600ESNLQNm3PlnjE36eKpRwif2yZ9ri', '+7 702 615 48 30', '1991-09-14', 'user',  NULL, '2026-04-11 08:05+05'),
  (8,  'Aigerim',   'Zhumabayeva', 'aigerim.z@example.com',   '$2y$10$5THFEiDsXVjqEO9errdhx.600ESNLQNm3PlnjE36eKpRwif2yZ9ri', '+7 778 233 90 61', '1999-03-30', 'user',  NULL, '2026-05-05 19:50+05'),
  (9,  'Nursultan', 'Abenov',      'nursultan.a@example.com', '$2y$10$5THFEiDsXVjqEO9errdhx.600ESNLQNm3PlnjE36eKpRwif2yZ9ri', '+7 700 418 26 74', '1988-12-03', 'user',  NULL, '2026-05-19 14:10+05'),
  (10, 'Kamila',    'Iskakova',    'kamila.i@example.com',    '$2y$10$5THFEiDsXVjqEO9errdhx.600ESNLQNm3PlnjE36eKpRwif2yZ9ri', '',                 NULL,         'user',  NULL, '2026-10-30 22:45+05'),
  (11, 'Daniyar',   'Tulegenov',   'daniyar.t@example.com',   '$2y$10$5THFEiDsXVjqEO9errdhx.600ESNLQNm3PlnjE36eKpRwif2yZ9ri', '+7 705 771 03 92', '1997-07-21', 'user',  NULL, '2026-01-29 16:00+05'),
  (12, 'Saule',     'Mukanova',    'saule.m@example.com',     '$2y$10$5THFEiDsXVjqEO9errdhx.600ESNLQNm3PlnjE36eKpRwif2yZ9ri', '+7 771 554 62 18', '1993-05-11', 'user',  NULL, '2026-02-20 10:20+05');

-- ---------------------------------------------------------------------
-- lookup tables (two regions have no trips yet: useful for LEFT JOIN reports)
-- ---------------------------------------------------------------------
INSERT INTO regions (id, name) VALUES
  (1, 'Almaty city'),
  (2, 'Almaty region'),
  (3, 'Akmola region'),
  (4, 'Turkistan region'),
  (5, 'East Kazakhstan region'),
  (6, 'Mangystau region');

INSERT INTO categories (id, code, name, description) VALUES
  (1, 'hiking',   'Hiking',       'lakes, canyons, glaciers'),
  (2, 'water',    'Water',        'rafting and boats'),
  (3, 'snow',     'Snow',         'ski and snowboard'),
  (4, 'horse',    'Horse riding', 'no experience needed'),
  (5, 'cycling',  'Cycling',      'mountain trails'),
  (6, 'camping',  'Camping',      'nights under the stars'),
  (7, 'roadtrip', 'Road trip',    '4x4 through the parks');

-- ---------------------------------------------------------------------
-- adventures with their months, group types and "what's included"
-- ---------------------------------------------------------------------
-- 1 = Charyn Canyon day trip
-- 2 = Kolsai Lakes & Kaindy
-- 3 = Big Almaty Lake sunrise hike
-- 4 = Shymbulak ski day with instructor
-- 5 = Ile river rafting
-- 6 = Altyn-Emel jeep tour
-- 7 = Tuyuksu glacier trek
-- 8 = Aksu canyon & Zhabagly
-- 9 = Assy plateau star camp
-- 10 = Burabay lakes weekend
-- 11 = Horse ride to Butakovka waterfall
-- 12 = Medeu mountain bike trails
-- 13 = Kok-Zhailau meadow walk
INSERT INTO adventures (id, title, location, region_id, category_id, difficulty, days, price, group_max,
                        image, short_description, description, created_at) VALUES
  (1, 'Charyn Canyon day trip', 'Charyn National Park', 2, 1, 'easy', 1, 19000, 15,
   'images/adventures/charyn.jpg',
   'Walk the Valley of Castles down to the Charyn river and back. The classic first trip out of Almaty.',
   'We leave Almaty at 7:00 and get to the canyon around 10:30. The walk through the Valley of Castles is about 3 km each way on a wide, mostly flat path, so it works for kids and people who don''t hike much. At the bottom there is a small eco-park by the river where we stop for lunch. In summer it gets really hot between the walls (35°C+), so bring a hat and at least 1.5 L of water. Back in the city around 20:00.',
   '2026-01-05 10:00:00+05'),
  (2, 'Kolsai Lakes & Kaindy', 'Saty village, Kolsai Lakes NP', 2, 1, 'moderate', 2, 52000, 12,
   'images/adventures/kolsai.jpg',
   'Two days in the Tian Shan: the sunken forest of Kaindy, a night in Saty and a hike to the second Kolsai lake.',
   'Day one is the drive (about 5 hours) with a stop at Kaindy, the lake with dead spruce trunks sticking out of the water. We sleep at a family guesthouse in Saty. Day two we hike from the first Kolsai lake up to the second one — 8 km one way with around 500 m of climbing, on a forest trail with roots and a few steep parts. You need normal hiking shoes and to be fine walking 5–6 hours. You can rent a boat on the first lake if there''s time.',
   '2026-01-06 10:00:00+05'),
  (3, 'Big Almaty Lake sunrise hike', 'Ile-Alatau National Park', 2, 1, 'moderate', 1, 14000, 10,
   'images/adventures/big-almaty-lake.jpg',
   'Early start, steep road up to the turquoise lake, then on to the viewpoint above the Cosmostation.',
   'Pickup at 4:30 so we are at the lake for sunrise. The last part is a steep 4 km walk on the road and a path, around 600 m up. After breakfast at the lake we go higher to the viewpoint near the Tien Shan observatory. It is cold in the morning even in July, so take a warm layer. Swimming and drones are not allowed at the lake.',
   '2026-01-07 10:00:00+05'),
  (4, 'Shymbulak ski day with instructor', 'Shymbulak resort', 1, 3, 'moderate', 1, 38000, 6,
   'images/adventures/shymbulak.jpg',
   'Full day lift pass, rental gear and two hours with an instructor. Good if you skied a few times before.',
   'We meet at the Medeu gondola at 9:00. Gear is ready at the rental point, you just tell us your size when booking. The instructor works with groups of up to 6 people and picks the slope by level — from the blue runs near Talgar pass to the long red ones. After the lesson you are free to ride until the lifts close. On weekends it is crowded, weekdays are much better.',
   '2026-01-08 10:00:00+05'),
  (5, 'Ile river rafting', 'Ile river, Kapshagay', 2, 2, 'moderate', 1, 27000, 16,
   'images/adventures/ile-rafting.jpg',
   'About 15 km on the raft with a couple of real rapids, then plov at the camp on the riverbank.',
   'The river below Kapshagay dam is wide and mostly calm, with two grade II–III rapids. Before starting the instructor explains how to paddle and what to do if you fall out — everyone wears a helmet and a life jacket. Kids from 12 can come with parents. You will get wet, so bring clothes to change into. The rafting part takes around 3 hours.',
   '2026-01-09 10:00:00+05'),
  (6, 'Altyn-Emel jeep tour', 'Altyn-Emel National Park', 2, 7, 'easy', 2, 68000, 6,
   'images/adventures/altyn-emel.jpg',
   'Singing Dune, the striped Aktau mountains and a night in Basshi. Lots of driving, very little walking.',
   'A 4x4 trip through the park with an experienced driver. Day one: the Singing Dune — a 150 m sand dune that hums when the wind is right — and the 700-year-old willow. Night in a guesthouse in Basshi. Day two: the white and red Aktau mountains and the Katutau lava hills. Walking is short, 1–2 km at a time. We don''t run it in July and August because it''s above 40°C.',
   '2026-01-10 10:00:00+05'),
  (7, 'Tuyuksu glacier trek', 'Upper Malaya Almatinka gorge', 2, 1, 'hard', 3, 85000, 8,
   'images/adventures/tuyuksu.jpg',
   'Three days above 3 000 m with a night by the glacier. For people who already did a few big hikes.',
   'We start from Shymbulak and climb up to the Tuyuksu glaciology station (3 400 m), sleeping in tents. Day two is a walk on the glacier with crampons and a guide, and if the weather allows — up to the Molodezhny pass. Day three we go down. You need to be fit: 6–8 hours of walking a day with a backpack. Altitude can hit hard, so we go slowly and the guide can turn anyone back.',
   '2026-01-11 10:00:00+05'),
  (8, 'Aksu canyon & Zhabagly', 'Aksu-Zhabagly Nature Reserve', 4, 1, 'moderate', 3, 74000, 10,
   'images/adventures/aksu-zhabagly.jpg',
   'The oldest reserve in Central Asia: tulips in spring, a 500 m deep canyon and nights in a village guesthouse.',
   'Start in Shymkent (the train from Almaty takes one night). We stay in Zhabagly village and do day hikes: the edge of the Aksu canyon, the Kshi-Kaindy valley and, in May, the fields of Greig''s tulips. Hikes are 10–14 km with moderate climbs. Rangers come with us inside the reserve, which is the rule there.',
   '2026-01-12 10:00:00+05'),
  (9, 'Assy plateau star camp', 'Assy plateau, 2 600 m', 2, 6, 'easy', 2, 45000, 12,
   'images/adventures/assy.jpg',
   'Drive up to the high plateau, sleep in tents and look at the Milky Way through a telescope.',
   'The plateau is far from any city light, which is why the Assy-Turgen observatory is here. We set up camp by the river in the afternoon, cook dinner on the fire and after dark the guide shows planets and star clusters in a 200 mm telescope. Nights are cold (around +3°C even in August), so the warm sleeping bags are not optional. Almost no walking — it''s a good first camping trip.',
   '2026-01-13 10:00:00+05'),
  (10, 'Burabay lakes weekend', 'Burabay National Park', 3, 2, 'easy', 2, 49000, 14,
   'images/adventures/burabay.jpg',
   'Pine forests and lakes in the north: a wooden boat on Lake Burabay, a short climb to Bolektau and a sauna.',
   'Meeting point is Astana (3 hours by car to the park). Day one: boat trip around Zhumbaktas rock and a walk on the lake shore. Day two: an easy hike to the Bolektau viewpoint, then free time — swimming, bikes or just the sauna at the guest house. Calm trip, good for families and people who want a break from the city.',
   '2026-01-14 10:00:00+05'),
  (11, 'Horse ride to Butakovka waterfall', 'Butakovka gorge', 1, 4, 'easy', 1, 17000, 8,
   'images/adventures/butakovka.jpg',
   'Three hours in the saddle up the gorge, tea and baursaks at the waterfall, and back down by lunch.',
   'Only 30 minutes from the city. No experience needed — the horses are calm and used to beginners, and the herder walks next to the first-timers. The trail goes through the forest along the river to a 20 m waterfall. Kids from 7 years can ride with a parent. Long trousers and closed shoes are a must.',
   '2026-01-15 10:00:00+05'),
  (12, 'Medeu mountain bike trails', 'Medeu / Kok-Zhailau trails', 1, 5, 'hard', 1, 24000, 8,
   'images/adventures/medeu-bike.jpg',
   'Single tracks above Medeu on full suspension bikes. Long climbs, fast and rocky descents.',
   'We ride the trails between Medeu and the Kok-Zhailau pass, around 30 km with 900 m of climbing. Parts of the descent are rocky and technical, so you should already be confident on a bike off-road. The guide checks everyone on a short test loop first. Bikes are serviced before every ride.',
   '2026-01-16 10:00:00+05'),
  (13, 'Kok-Zhailau meadow walk', 'Kok-Zhailau plateau', 1, 1, 'easy', 1, 9000, 15,
   'images/adventures/kok-zhailau.jpg',
   'Half-day walk to the alpine meadow right above the city. In winter we do it on snowshoes.',
   'Start from the Prosveshchenets trailhead, about 5 km up through the pine forest to the open meadow. Takes around 4 hours there and back with a picnic stop. Good as a first hike in Almaty or for a free morning. From December to March we give out snowshoes and poles because the trail is under snow.',
   '2026-01-17 10:00:00+05');

INSERT INTO adventure_months (adventure_id, month) VALUES
  (1, 4), (1, 5), (1, 6), (1, 7), (1, 8), (1, 9), (1, 10),
  (2, 5), (2, 6), (2, 7), (2, 8), (2, 9),
  (3, 5), (3, 6), (3, 7), (3, 8), (3, 9), (3, 10),
  (4, 12), (4, 1), (4, 2), (4, 3),
  (5, 5), (5, 6), (5, 7), (5, 8), (5, 9),
  (6, 4), (6, 5), (6, 6), (6, 9), (6, 10),
  (7, 7), (7, 8), (7, 9),
  (8, 4), (8, 5), (8, 6), (8, 9), (8, 10),
  (9, 6), (9, 7), (9, 8), (9, 9),
  (10, 6), (10, 7), (10, 8), (10, 9),
  (11, 5), (11, 6), (11, 7), (11, 8), (11, 9), (11, 10),
  (12, 5), (12, 6), (12, 7), (12, 8), (12, 9), (12, 10),
  (13, 1), (13, 2), (13, 3), (13, 4), (13, 5), (13, 6), (13, 7), (13, 8), (13, 9), (13, 10), (13, 11), (13, 12);

INSERT INTO adventure_group_types (adventure_id, group_type) VALUES
  (1, 'solo'), (1, 'couple'), (1, 'friends'), (1, 'family'),
  (2, 'solo'), (2, 'couple'), (2, 'friends'),
  (3, 'solo'), (3, 'couple'), (3, 'friends'),
  (4, 'solo'), (4, 'couple'), (4, 'friends'), (4, 'family'),
  (5, 'solo'), (5, 'couple'), (5, 'friends'), (5, 'family'),
  (6, 'couple'), (6, 'friends'), (6, 'family'),
  (7, 'solo'), (7, 'friends'),
  (8, 'solo'), (8, 'couple'), (8, 'friends'), (8, 'family'),
  (9, 'solo'), (9, 'couple'), (9, 'friends'), (9, 'family'),
  (10, 'couple'), (10, 'friends'), (10, 'family'),
  (11, 'solo'), (11, 'couple'), (11, 'friends'), (11, 'family'),
  (12, 'solo'), (12, 'friends'),
  (13, 'solo'), (13, 'couple'), (13, 'friends'), (13, 'family');

INSERT INTO adventure_includes (adventure_id, position, item) VALUES
  (1, 1, 'Transfer from Almaty and back'),
  (1, 2, 'Park entrance fee'),
  (1, 3, 'Guide for the whole day'),
  (1, 4, 'Lunch by the river'),
  (2, 1, 'Transfer from Almaty'),
  (2, 2, '1 night in a guesthouse in Saty'),
  (2, 3, 'Dinner and breakfast'),
  (2, 4, 'Mountain guide'),
  (2, 5, 'National park fees'),
  (3, 1, 'Early transfer from Almaty'),
  (3, 2, 'Park entrance fee'),
  (3, 3, 'Hot tea and breakfast box'),
  (3, 4, 'Guide'),
  (4, 1, 'Full day gondola and lift pass'),
  (4, 2, 'Skis or snowboard, boots, helmet'),
  (4, 3, '2-hour lesson with an instructor'),
  (5, 1, 'Transfer from Almaty'),
  (5, 2, 'Raft, paddles, helmet and life jacket'),
  (5, 3, 'Instructor on every raft'),
  (5, 4, 'Lunch at the camp'),
  (6, 1, '4x4 with driver'),
  (6, 2, 'Park permits'),
  (6, 3, '1 night in Basshi guesthouse'),
  (6, 4, 'All meals'),
  (7, 1, 'Certified mountain guide'),
  (7, 2, 'Tents, crampons and helmets'),
  (7, 3, 'Meals on the route'),
  (7, 4, 'Mountain rescue registration'),
  (8, 1, 'Transfers from Shymkent'),
  (8, 2, '2 nights in a guesthouse'),
  (8, 3, 'All meals'),
  (8, 4, 'Reserve permits and ranger'),
  (9, 1, 'Transfer by 4x4'),
  (9, 2, 'Tents, mats and warm sleeping bags'),
  (9, 3, 'Dinner and breakfast'),
  (9, 4, 'Telescope session with a guide'),
  (10, 1, 'Transfer from Astana'),
  (10, 2, '1 night at a lake guest house'),
  (10, 3, 'Boat trip'),
  (10, 4, 'Breakfast and dinner'),
  (10, 5, 'Park fee'),
  (11, 1, 'Horse and saddle for 3 hours'),
  (11, 2, 'Local herder as a guide'),
  (11, 3, 'Tea with baursaks'),
  (12, 1, 'Full suspension bike and helmet'),
  (12, 2, 'Knee and elbow pads'),
  (12, 3, 'Guide and support car'),
  (12, 4, 'Snacks and water'),
  (13, 1, 'Guide'),
  (13, 2, 'Snowshoes and poles in winter'),
  (13, 3, 'Picnic snacks and tea');

-- ---------------------------------------------------------------------
-- bookings
-- The title, the price and the total are not typed by hand: they are taken
-- from the adventures table with a JOIN, exactly like the application does
-- (total = price × people + gear 4 000 × people + pickup 6 000 per group).
-- Today in the demo is late November 2026, so older trips are Completed.
-- ---------------------------------------------------------------------
INSERT INTO bookings (user_id, adventure_id, title, trip_date, people, gear, pickup, phone, notes,
                      price_per_person, total, status, created_at)
SELECT b.user_id, a.id, a.title, b.trip_date, b.people, b.gear, b.pickup, u.phone, b.notes,
       a.price,
       a.price * b.people
         + CASE WHEN b.gear   THEN 4000 * b.people ELSE 0 END
         + CASE WHEN b.pickup THEN 6000            ELSE 0 END,
       b.status, b.created_at
FROM (VALUES
  -- user, adventure, trip date, people, gear, pickup, notes, status, booked at
  (3,  13, DATE '2026-02-21', 1, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-02-10 20:20+05'),
  (11, 4,  DATE '2026-02-14', 2, TRUE,  FALSE, '',                              'Completed', TIMESTAMPTZ '2026-02-01 16:30+05'),
  (12, 4,  DATE '2026-03-07', 2, TRUE,  FALSE, 'First time on a snowboard',     'Completed', TIMESTAMPTZ '2026-02-24 10:45+05'),
  (6,  13, DATE '2026-03-14', 2, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-03-01 09:00+05'),
  (5,  1,  DATE '2026-04-25', 4, FALSE, TRUE,  '',                              'Completed', TIMESTAMPTZ '2026-04-10 10:15+05'),
  (12, 8,  DATE '2026-05-16', 2, FALSE, TRUE,  '',                              'Completed', TIMESTAMPTZ '2026-04-28 08:20+05'),
  (7,  3,  DATE '2026-05-30', 2, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-05-12 12:00+05'),
  (8,  11, DATE '2026-06-07', 3, FALSE, FALSE, 'Kids are 8 and 10 years old',   'Completed', TIMESTAMPTZ '2026-05-20 11:20+05'),
  (2,  3,  DATE '2026-06-14', 2, FALSE, FALSE, '',                              'Cancelled', TIMESTAMPTZ '2026-05-30 09:10+05'),
  (9,  5,  DATE '2026-06-20', 5, TRUE,  TRUE,  '',                              'Completed', TIMESTAMPTZ '2026-06-01 13:00+05'),
  (5,  2,  DATE '2026-07-04', 2, TRUE,  FALSE, '',                              'Completed', TIMESTAMPTZ '2026-06-18 14:05+05'),
  (7,  5,  DATE '2026-07-11', 6, TRUE,  FALSE, 'Two kids, 12 and 14 years old', 'Completed', TIMESTAMPTZ '2026-06-25 19:15+05'),
  (6,  9,  DATE '2026-07-18', 2, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-07-01 22:10+05'),
  (8,  10, DATE '2026-07-25', 4, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-07-08 10:30+05'),
  (8,  2,  DATE '2026-08-01', 3, TRUE,  TRUE,  '',                              'Completed', TIMESTAMPTZ '2026-07-15 08:50+05'),
  (4,  5,  DATE '2026-08-02', 3, FALSE, TRUE,  '',                              'Completed', TIMESTAMPTZ '2026-07-20 15:10+05'),
  (7,  7,  DATE '2026-08-08', 3, TRUE,  FALSE, '',                              'Completed', TIMESTAMPTZ '2026-07-22 21:30+05'),
  (11, 12, DATE '2026-08-15', 2, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-08-01 17:00+05'),
  (2,  9,  DATE '2026-08-22', 2, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-08-05 19:00+05'),
  (12, 10, DATE '2026-08-29', 2, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-08-14 16:45+05'),
  (9,  3,  DATE '2026-09-05', 3, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-08-22 18:25+05'),
  (2,  2,  DATE '2026-09-12', 2, TRUE,  FALSE, 'One vegetarian in the group',   'Completed', TIMESTAMPTZ '2026-08-28 20:31+05'),
  (11, 11, DATE '2026-09-19', 2, FALSE, FALSE, '',                              'Cancelled', TIMESTAMPTZ '2026-09-04 13:35+05'),
  (4,  6,  DATE '2026-09-26', 2, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-09-10 10:00+05'),
  (6,  1,  DATE '2026-10-03', 3, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-09-20 19:40+05'),
  (5,  6,  DATE '2026-10-10', 4, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-09-25 18:00+05'),
  (2,  1,  DATE '2026-10-18', 2, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-10-05 11:00+05'),
  (3,  4,  DATE '2027-01-09', 1, FALSE, FALSE, 'Snowboard, boots size 43',      'Pending',   TIMESTAMPTZ '2026-10-08 13:45+05'),
  (9,  12, DATE '2026-10-24', 1, FALSE, FALSE, '',                              'Cancelled', TIMESTAMPTZ '2026-10-11 10:10+05'),
  (3,  4,  DATE '2027-01-23', 2, FALSE, FALSE, '',                              'Cancelled', TIMESTAMPTZ '2026-10-12 15:00+05'),
  (4,  13, DATE '2026-11-08', 2, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-10-27 12:15+05'),
  (5,  4,  DATE '2026-12-27', 3, TRUE,  TRUE,  '',                              'Confirmed', TIMESTAMPTZ '2026-11-02 17:20+05'),
  (5,  13, DATE '2026-11-15', 3, FALSE, FALSE, '',                              'Completed', TIMESTAMPTZ '2026-11-03 18:40+05'),
  (11, 6,  DATE '2027-05-08', 2, FALSE, FALSE, '',                              'Confirmed', TIMESTAMPTZ '2026-11-10 09:45+05'),
  (2,  13, DATE '2026-12-12', 2, FALSE, FALSE, '',                              'Confirmed', TIMESTAMPTZ '2026-11-16 10:05+05'),
  (12, 2,  DATE '2027-06-19', 4, TRUE,  FALSE, '',                              'Pending',   TIMESTAMPTZ '2026-11-18 21:10+05'),
  (4,  5,  DATE '2027-06-12', 3, FALSE, TRUE,  '',                              'Pending',   TIMESTAMPTZ '2026-11-19 12:40+05'),
  (9,  1,  DATE '2027-04-17', 2, FALSE, TRUE,  '',                              'Pending',   TIMESTAMPTZ '2026-11-20 09:30+05'),
  (6,  4,  DATE '2027-01-09', 2, TRUE,  FALSE, '',                              'Pending',   TIMESTAMPTZ '2026-11-21 11:05+05'),
  (8,  13, DATE '2027-01-17', 5, FALSE, FALSE, 'Birthday trip!',                'Pending',   TIMESTAMPTZ '2026-11-21 15:30+05'),
  (7,  4,  DATE '2027-02-06', 4, FALSE, FALSE, '',                              'Pending',   TIMESTAMPTZ '2026-11-22 20:00+05')
) AS b (user_id, adventure_id, trip_date, people, gear, pickup, notes, status, created_at)
JOIN adventures a ON a.id = b.adventure_id
JOIN users u ON u.id = b.user_id
ORDER BY b.created_at;

-- ---------------------------------------------------------------------
-- status history, built from the bookings themselves:
--   every booking starts as Pending (by the customer),
--   the admin confirms it, and later marks finished trips as Completed;
--   cancellations are made by the customer
-- ---------------------------------------------------------------------
INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by, changed_at)
SELECT id, NULL, 'Pending', user_id, created_at
FROM bookings;

INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by, changed_at)
SELECT id, 'Pending', 'Confirmed', 1, created_at + INTERVAL '5 hours'
FROM bookings
WHERE status IN ('Confirmed', 'Completed');

INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by, changed_at)
SELECT b.id, 'Confirmed', 'Completed', 1, (b.trip_date + a.days - 1) + TIME '21:00'
FROM bookings b
JOIN adventures a ON a.id = b.adventure_id
WHERE b.status = 'Completed';

INSERT INTO booking_status_history (booking_id, old_status, new_status, changed_by, changed_at)
SELECT id, 'Pending', 'Cancelled', user_id, created_at + INTERVAL '2 days'
FROM bookings
WHERE status = 'Cancelled';

-- updated_at = time of the last status change
UPDATE bookings b
SET updated_at = h.last_change
FROM (SELECT booking_id, MAX(changed_at) AS last_change
      FROM booking_status_history
      GROUP BY booking_id
      HAVING COUNT(*) > 1) AS h
WHERE h.booking_id = b.id;

-- ---------------------------------------------------------------------
-- reviews — every reviewer really completed that trip (the app checks the same rule)
-- Dana has not reviewed the Assy star camp yet: log in as her to try writing a review.
-- ---------------------------------------------------------------------
INSERT INTO reviews (user_id, adventure_id, rating, comment, created_at) VALUES
  (3,  13, 4, 'Nice winter walk on snowshoes. Short and easy, good for a free Saturday morning.', '2026-02-24 19:00+05'),
  (11, 4,  5, 'Two hours with the instructor made a huge difference. Gear was ready and fitted well.', '2026-02-17 21:10+05'),
  (12, 4,  4, 'Good instructor who adjusted the lesson to our level. Weekend crowds at the lift were the only minus.', '2026-03-10 18:30+05'),
  (6,  13, 5, 'Snowshoes made the walk easy and the meadow was completely white. A lovely half day without leaving the city.', '2026-03-16 12:00+05'),
  (5,  1,  4, 'Great canyon and well organised, but the April wind at the bottom was cold, so bring a jacket. Lunch by the river was tasty.', '2026-04-28 20:45+05'),
  (12, 8,  5, 'The tulip fields in May are something everyone should see once. Our ranger knew every bird and plant.', '2026-05-20 09:15+05'),
  (7,  3,  4, 'The early start is hard, but the lake at sunrise is worth it. The last part of the road is steeper than it looks.', '2026-06-02 22:00+05'),
  (8,  11, 5, 'My kids rode for the first time and the herder walked next to them the whole way. Tea and baursaks at the waterfall were a nice touch.', '2026-06-10 17:40+05'),
  (9,  5,  4, 'Good fun with a big group. Only one real rapid at this water level, but the camp and the food made up for it.', '2026-06-23 13:20+05'),
  (5,  2,  5, 'Two great days in the mountains. Gear rental saved us from carrying our own poles, and the boat on the first lake was a bonus.', '2026-07-07 10:05+05'),
  (7,  5,  5, 'Took our kids and they loved it. Everyone got helmets and life jackets and the instructors were very careful.', '2026-07-14 19:30+05'),
  (6,  9,  5, 'Saw Saturn''s rings through the telescope! The sleeping bags were really warm even though the night was close to zero.', '2026-07-21 11:50+05'),
  (8,  10, 4, 'Calm and relaxing weekend. The boat trip around Zhumbaktas was beautiful; the sauna could be a bit bigger.', '2026-07-28 16:00+05'),
  (8,  2,  5, 'Best trip of the summer. The sunken forest of Kaindy is magical and the hike is challenging but doable.', '2026-08-04 21:25+05'),
  (4,  5,  5, 'The rapids were more fun than we expected, and the instructor explained everything twice. Plov at the camp was the best part.', '2026-08-05 15:00+05'),
  (7,  7,  5, 'Hard but unforgettable. Walking on the glacier with crampons was the highlight. The guide checked on everyone at altitude.', '2026-08-12 20:10+05'),
  (11, 12, 4, 'Technical descents and well-serviced bikes. The test loop at the start is a good idea. Not for beginners at all.', '2026-08-18 18:45+05'),
  (12, 10, 4, 'Beautiful lakes and pine forest. Good choice for a family weekend away from the city.', '2026-09-01 10:30+05'),
  (9,  3,  5, 'September colours around the lake were amazing and the breakfast box with hot tea was very welcome.', '2026-09-08 14:15+05'),
  (2,  2,  5, 'Kaindy at sunrise looks unreal. The hike to the second lake is long but the guide kept a calm pace. The guesthouse in Saty was cosy.', '2026-09-15 21:00+05'),
  (4,  6,  5, 'The Singing Dune really hums! Lots of driving, as promised, but our driver told stories the whole way.', '2026-09-29 12:40+05'),
  (6,  1,  5, 'Second time at Charyn, with friends this time, and still impressive. October is the best month, not too hot.', '2026-10-06 19:05+05'),
  (5,  6,  4, 'The Aktau mountains look like another planet. A bit tiring to sit in the car so much, but the guesthouse in Basshi was great.', '2026-10-13 22:30+05'),
  (2,  1,  5, 'Perfect first trip out of Almaty. Easy path, amazing views of the Valley of Castles and we were back in the city before nine.', '2026-10-20 18:00+05'),
  (4,  13, 5, 'Golden autumn on the plateau, a short walk and a picnic with tea. Our guide was friendly and knew the area well.', '2026-11-10 17:30+05');

-- ---------------------------------------------------------------------
-- favorites ("saved trips")
-- ---------------------------------------------------------------------
INSERT INTO favorites (user_id, adventure_id, created_at) VALUES
  (2, 7,  '2026-09-20 10:00+05'), (2, 6,  '2026-10-02 21:15+05'), (2, 4,  '2026-11-05 08:40+05'),
  (3, 4,  '2026-10-01 12:00+05'), (3, 12, '2026-10-01 12:02+05'),
  (4, 10, '2026-08-10 19:30+05'),
  (5, 7,  '2026-07-10 09:00+05'),
  (6, 9,  '2026-06-20 23:10+05'),
  (8, 2,  '2026-07-01 14:00+05'),
  (9, 6,  '2026-09-12 16:20+05'),
  (10, 1, '2026-11-01 20:00+05'), (10, 2, '2026-11-01 20:03+05'), (10, 9, '2026-11-02 07:45+05'),
  (12, 3, '2026-09-03 11:11+05');

-- ---------------------------------------------------------------------
-- messages from the contact form
-- ---------------------------------------------------------------------
INSERT INTO messages (user_id, name, email, topic, message, is_read, sent_at) VALUES
  (2,    'Dana Akhmetova', 'dana@example.com',  'Question about a booking', 'Hi! Can we bring our own sleeping bags to the Assy star camp, or do we have to use yours?', TRUE,  '2026-08-10 13:00+05'),
  (NULL, 'Bauyrzhan',      'bauka@mail.kz',     'Suggest a new route',      'The quiz is great! Could you add a kayaking trip on Lake Kaindy or a route around Lake Balkhash?', TRUE, '2026-10-02 18:20+05'),
  (3,    'Arman Bekov',    'arman.bekov@example.com', 'Question about a booking', 'Is it possible to move my Shymbulak ski day to another weekend without cancelling the booking?', FALSE, '2026-11-12 09:45+05'),
  (NULL, 'Ruslan K.',      'ruslan.k@mail.kz',  'Something else',           'We are a team of 18 people looking for a one-day trip in spring. Can you organise a private group to Charyn?', FALSE, '2026-11-18 16:05+05'),
  (NULL, 'Elena P.',       'elena.p@gmail.com', 'I''m a guide',             'I am a certified mountain guide from Almaty with 8 years of experience and would like to lead your Tuyuksu groups.', FALSE, '2026-11-21 11:30+05');

-- ---------------------------------------------------------------------
-- the identity counters continue after the ids typed above
-- ---------------------------------------------------------------------
SELECT setval(pg_get_serial_sequence('users', 'id'),      (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('regions', 'id'),    (SELECT MAX(id) FROM regions));
SELECT setval(pg_get_serial_sequence('categories', 'id'), (SELECT MAX(id) FROM categories));
SELECT setval(pg_get_serial_sequence('adventures', 'id'), (SELECT MAX(id) FROM adventures));

COMMIT;
