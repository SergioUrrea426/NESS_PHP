#!/usr/bin/env bash
(
    set -Eeuo pipefail

    run_sql_directory() {
        local sql_directory="$1"
        local sql_file

        for sql_file in "$sql_directory"/*.sql; do
            if [[ ! -f "$sql_file" ]]; then
                continue
            fi

            printf 'Applying %s\n' "${sql_file##*/}"
            psql \
                --set ON_ERROR_STOP=1 \
                --username "$POSTGRES_USER" \
                --dbname "$POSTGRES_DB" \
                --file "$sql_file"
        done
    }

    run_sql_directory /ness-sql/schema
    run_sql_directory /ness-sql/functions
    run_sql_directory /ness-sql/procedures
    run_sql_directory /ness-sql/triggers
    run_sql_directory /ness-sql/seed
)
