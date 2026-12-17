#!/bin/bash
# Cria o banco usado pela suíte de testes (executado só na primeira inicialização do volume).
# A permissão em `testing%` cobre também os bancos `testing_test_N` do `pest --parallel`.
set -e

mariadb -uroot -p"${MARIADB_ROOT_PASSWORD}" <<-SQL
    CREATE DATABASE IF NOT EXISTS testing;
    GRANT ALL PRIVILEGES ON \`testing%\`.* TO '${MARIADB_USER}'@'%';
    FLUSH PRIVILEGES;
SQL
