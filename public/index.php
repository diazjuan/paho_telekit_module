<?php
/**
 * AQUI NO FUNCIONA EL GENERAR IPS -------------------------------------------------
 * @package   OpenEMR
 * @link      http://www.open-emr.org
 */

require_once "../../../../globals.php";
use OpenEMR\Modules\ModuleIPS\Bootstrap;
use OpenEMR\Core\Header;

$bootstrap = new Bootstrap($GLOBALS['kernel']->getEventDispatcher());
$globalsConfig = $bootstrap->getGlobalConfig();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Module PC303</title>
    <?php Header::setupHeader(['datatables', 'datatables-colreorder', 'datatables-dt', 'datatables-bs']); ?>
</head>
<body class="container mt-4">
</body>
</html>
