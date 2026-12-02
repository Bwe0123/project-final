# PostgreSQL with the Tropa tables and test data built in.
# Files in /docker-entrypoint-initdb.d run once, when the database is created for the first time.

FROM postgres:16

COPY schema.sql /docker-entrypoint-initdb.d/1-schema.sql
COPY seed.sql /docker-entrypoint-initdb.d/2-seed.sql
