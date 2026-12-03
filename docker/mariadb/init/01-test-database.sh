#!/bin/bash
# Initialisation MariaDB (exécutée UNIQUEMENT à la création d'un volume neuf).
# Accorde à l'utilisateur applicatif les droits sur les bases de test :
# "<base>_test" et ses variantes ParaTest ("<base>_test<N>"), nécessaires à
# Foundry (ResetDatabase) / doctrine:database:create --env=test.
# Les noms viennent des variables MARIADB_* du service `database` (compose.yaml).
# Le "\_" échappe le joker "_" de LIKE pour ne cibler que le préfixe exact.
set -euo pipefail

mariadb -uroot -p"${MARIADB_ROOT_PASSWORD}" <<SQL
GRANT ALL PRIVILEGES ON \`${MARIADB_DATABASE}\_test%\`.* TO '${MARIADB_USER}'@'%';
FLUSH PRIVILEGES;
SQL
