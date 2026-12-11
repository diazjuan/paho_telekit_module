<?php

/**
 * Integration check against a local OpenEMR database: files the fixture ECG for
 * one patient, checks the category, its codes and Spanish name, the document
 * row and that a second run does not file it again. Writes the PDF to the path
 * given so it can be opened. Development use only: it adds a real document.
 *
 * Run inside the OpenEMR container:
 *   php tests/ecg-integration.php <pid> <pdf-output-path>
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

if (PHP_SAPI !== 'cli' || $argc < 3) {
    fwrite(STDERR, "Usage: php tests/ecg-integration.php <pid> <pdf-output-path>\n");
    exit(2);
}
$testPid = (int)$argv[1];
$pdfOut = (string)$argv[2];

$_GET['site'] = 'default';
$ignoreAuth = true;
require_once dirname(__DIR__, 4) . '/globals.php';
foreach (['EcgStudy', 'EcgBundleReader', 'EcgPdfBuilder', 'EcgDocumentCategory', 'EcgDocumentStore', 'EcgReportService'] as $class) {
    require_once dirname(__DIR__) . '/src/Ecg/' . $class . '.php';
}
require_once __DIR__ . '/EcgFixtures.php';

use OpenEMR\Modules\ModulePC303\Ecg\EcgBundleReader;
use OpenEMR\Modules\ModulePC303\Ecg\EcgDocumentCategory;
use OpenEMR\Modules\ModulePC303\Ecg\EcgPdfBuilder;
use OpenEMR\Modules\ModulePC303\Ecg\EcgReportService;

/** Draws a 30 s strip-like JPEG (3 rows of beats on a grid) so the PDF shows a real image. */
function sampleStrip(): string
{
    $w = 2144;
    $h = 1296;
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
    $grid = imagecolorallocate($img, 240, 190, 190);
    for ($x = 0; $x < $w; $x += 40) {
        imageline($img, $x, 0, $x, $h, $grid);
    }
    for ($y = 0; $y < $h; $y += 40) {
        imageline($img, 0, $y, $w, $y, $grid);
    }
    $ink = imagecolorallocate($img, 10, 40, 110);
    for ($row = 0; $row < 3; $row++) {
        $base = 300 + $row * 400;
        $prev = [0, $base];
        for ($x = 0; $x < $w; $x += 2) {
            $t = fmod($x / 2000 * 10, 0.833) / 0.833;
            $y = $base - (int)(160 * exp(-(($t - 0.38) ** 2) / 0.00016) + 25 * exp(-(($t - 0.62) ** 2) / 0.004));
            imageline($img, $prev[0], $prev[1], $x, $y, $ink);
            $prev = [$x, $y];
        }
    }
    ob_start();
    imagejpeg($img, null, 90);
    return (string)ob_get_clean();
}

$patient = sqlQuery('SELECT pid, pubpid, fname, lname FROM patient_data WHERE pid = ?', [$testPid]);
if (empty($patient['pid'])) {
    fwrite(STDERR, "No patient with pid $testPid\n");
    exit(2);
}
$captureId = 'ecg-it-' . gmdate('YmdHis');
$bundle = EcgFixtures::bundle('Patient/' . $patient['pubpid'], sampleStrip(), $captureId);
$studies = (new EcgBundleReader())->read($bundle);
$name = trim($patient['fname'] . ' ' . $patient['lname']);

$failures = 0;
$check = static function (string $label, bool $ok) use (&$failures): void {
    echo ($ok ? 'ok   ' : 'FAIL ') . $label . PHP_EOL;
    $failures += $ok ? 0 : 1;
};

file_put_contents($pdfOut, (new EcgPdfBuilder())->build($studies[0], $name, (string)$patient['pubpid']));
$first = (new EcgReportService())->fileAll($studies, $testPid, $name, (string)$patient['pubpid'], 0, 0);
$second = (new EcgReportService())->fileAll($studies, $testPid, $name, (string)$patient['pubpid'], 0, 0);
$reportId = 'ecg-report-' . $captureId;

$cat = sqlQuery('SELECT id, codes, aco_spec, parent FROM categories WHERE name = ?', [EcgDocumentCategory::NAME]);
$check('category exists under the Documents root', (int)($cat['parent'] ?? 0) === 1);
$check('category codes LOINC:11524-6', ($cat['codes'] ?? '') === 'LOINC:11524-6');
$es = sqlQuery(
    'SELECT d.definition FROM lang_definitions d JOIN lang_constants c ON c.cons_id = d.cons_id'
    . ' JOIN lang_languages l ON l.lang_id = d.lang_id WHERE c.constant_name = ? AND l.lang_description = ? LIMIT 1',
    [EcgDocumentCategory::NAME, 'Spanish (Latin American)']
);
$check('Spanish (Latin American) category name', ($es['definition'] ?? '') === EcgDocumentCategory::SPANISH_NAME);
$check('first run files the PDF', ($first[$reportId]['created'] ?? null) === true);
$check('second run keeps it (no duplicate)', ($second[$reportId]['created'] ?? null) === false);
$docs = sqlQuery(
    'SELECT COUNT(*) AS n, MAX(d.mimetype) AS mime, MAX(c.category_id) AS cat FROM documents d'
    . ' JOIN categories_to_documents c ON c.document_id = d.id WHERE d.foreign_id = ? AND d.name = ? AND d.deleted = 0',
    [$testPid, $reportId . '.pdf']
);
$check('exactly one document row', (int)$docs['n'] === 1);
$check('stored as application/pdf', ($docs['mime'] ?? '') === 'application/pdf');
$check('filed in the ECG category', (int)($docs['cat'] ?? 0) === (int)($cat['id'] ?? -1));

echo PHP_EOL . "Document: $reportId.pdf for pid $testPid; PDF copy at $pdfOut" . PHP_EOL;
exit($failures === 0 ? 0 : 1);
