<?php
// ce fichier est cree par install.php avec ce qu'on tape dans le formulaire
// ici il lit direct les valeurs du .env (passees par docker compose)
define('MYSQL_HOST', getenv('LEED_DB_HOST'));
define('MYSQL_LOGIN', getenv('LEED_DB_USER'));
define('MYSQL_MDP', getenv('LEED_DB_PASSWORD'));
define('MYSQL_BDD', getenv('LEED_DB_NAME'));
define('MYSQL_PREFIX', getenv('LEED_DB_PREFIX'));
