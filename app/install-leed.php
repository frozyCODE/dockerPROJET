<?php
// installe leed tout seul au demarrage de app (remplace le formulaire install.php)
// on reutilise la classe Install de leed donc les tables sont les memes qu'une vraie install
chdir('/var/www/html');
require_once 'constant.php';

// on attend que la bdd reponde
mysqli_report(MYSQLI_REPORT_OFF);
for ($i = 1; $i <= 30; $i++) {
    $db = @mysqli_connect(MYSQL_HOST, MYSQL_LOGIN, MYSQL_MDP, MYSQL_BDD);
    if ($db) break;
    echo "[leed] la bdd repond pas encore ($i/30)\n";
    sleep(2);
}
if (!$db) {
    echo "[leed] impossible de joindre la bdd\n";
    exit(1);
}

// si la table de config existe leed est deja installe, on touche a rien
$res = $db->query("SHOW TABLES LIKE '" . MYSQL_PREFIX . "configuration'");
if ($res->num_rows > 0) {
    echo "[leed] deja installe\n";
    exit(0);
}

require_once 'Functions.class.php';
require_once 'i18n.php';
require_once 'Install.class.php';
i18n_init(array('fr'), '/var/www/html');

// constant.php est deja la, on empeche leed de le reecrire
class InstallAuto extends Install {
    protected function createConstantFile() {}
}

// ce que leed lit normalement dans le formulaire
$_SESSION = array();
$_POST = array(
    'install_changeLngLeed' => 'fr',
    'template' => 'marigolds',
    'root' => getenv('LEED_URL'),
);

$install = new InstallAuto();
$install->launch(array(
    'installButton' => true,
    'login' => getenv('LEED_ADMIN_LOGIN'),
    'password' => getenv('LEED_ADMIN_PASSWORD'),
    'mysqlHost' => MYSQL_HOST,
    'mysqlLogin' => MYSQL_LOGIN,
    'mysqlMdp' => MYSQL_MDP,
    'mysqlBase' => MYSQL_BDD,
    'mysqlPrefix' => MYSQL_PREFIX,
), 'installButton');

if (!$install->getFinished()) {
    echo "[leed] echec de l'install : " . implode(' / ', $install->logs['errors']) . "\n";
    exit(1);
}
echo "[leed] install ok, compte admin : " . getenv('LEED_ADMIN_LOGIN') . "\n";
