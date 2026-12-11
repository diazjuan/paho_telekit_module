<?php

/**
 * Unit tests for the ECG code that needs no database: Bundle reading, PDF page
 * text and the transaction-response. Plain PHP, no PHPUnit.
 *
 * Run: php tests/run.php   (exit code 0 = all passed)
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

$src = dirname(__DIR__) . '/src/Ecg/';
foreach (['EcgStudy', 'EcgBundleReader', 'TransactionResponseBuilder'] as $class) {
    require_once $src . $class . '.php';
}
// EcgPdfBuilder imports mPDF and OpenEMR classes only inside build(); html() is pure.
require_once $src . 'EcgPdfBuilder.php';
require_once __DIR__ . '/EcgFixtures.php';

use OpenEMR\Modules\ModulePC303\Ecg\EcgBundleReader;
use OpenEMR\Modules\ModulePC303\Ecg\EcgPdfBuilder;
use OpenEMR\Modules\ModulePC303\Ecg\TransactionResponseBuilder;

$failures = 0;
$check = static function (string $name, bool $ok) use (&$failures): void {
    echo ($ok ? 'ok   ' : 'FAIL ') . $name . PHP_EOL;
    $failures += $ok ? 0 : 1;
};
$throws = static function (callable $fn): bool {
    try {
        $fn();
    } catch (\InvalidArgumentException) {
        return true;
    }
    return false;
};

$reader = new EcgBundleReader();
$studies = $reader->read(EcgFixtures::bundle());
$s = $studies[0] ?? null;
$check('reads one ECG study', count($studies) === 1);
$check('report id', $s?->reportId === 'ecg-report-ecg-test');
$check('patient reference', $s?->patientRef === 'Patient/40269418327');
$check('heart rate from LOINC 8867-4', $s?->heartRate === 72.0);
$check('device result text', $s?->interpretation === 'Normal rhythm');
$check('device text from Device entry', $s?->deviceText === 'PC-303 (02:50:43:33:30:33)');
$check('image decoded from DocumentReference', $s?->jpeg === EcgFixtures::TINY_JPEG);
$check('entry position of the report', $s?->sourceIndex === 5);

$noCategory = EcgFixtures::bundle();
$noCategory['entry'][5]['resource']['category'] = [['coding' => [['system' => 'http://loinc.org', 'code' => 'LAB']]]];
$check('report without category EC is not an ECG study', $reader->read($noCategory) === []);

$noImage = EcgFixtures::bundle();
unset($noImage['entry'][2]);
$check('study without image keeps jpeg null', ($reader->read($noImage)[0] ?? null)?->jpeg === null);

$badImage = EcgFixtures::bundle();
$badImage['entry'][2]['resource']['content'][0]['attachment']['data'] = base64_encode('not a jpeg');
$check('non-JPEG image is rejected', $throws(fn() => $reader->read($badImage)));
$check('Bundle without entry is rejected', $throws(fn() => $reader->read(['resourceType' => 'Bundle'])));

$html = (new EcgPdfBuilder())->html($s, 'Ana <b>Pérez</b>', '40269418327');
$check('PDF names the standard category and code', str_contains($html, 'EC Electrocardiac (HL7 v2-0074)') && str_contains($html, 'LOINC 11524-6'));
$check('PDF escapes patient text', str_contains($html, 'Ana &lt;b&gt;Pérez&lt;/b&gt;'));
$check('PDF shows heart rate', str_contains($html, '72 /min'));
$check('PDF embeds the strip', str_contains($html, 'var:ecgstrip'));
$check('date keeps its offset', EcgPdfBuilder::formatDate('2026-12-11T16:30:00-03:00') === '11/12/2026 16:30 (-03:00)');

$entries = EcgFixtures::bundle()['entry'];
$out = (new TransactionResponseBuilder())->build($entries, 'vital-uuid', ['ecg-report-ecg-test' => ['created' => true, 'uuid' => 'doc-uuid']]);
$check('one response entry per request entry', count($out['entry']) === count($entries));
$check('response type', $out['type'] === 'transaction-response');
$check('vital Observation location', $out['entry'][1]['response']['location'] === 'Observation/vital-uuid');
$check('DocumentReference points to filed PDF', $out['entry'][2]['response']['location'] === 'DocumentReference/doc-uuid');
$check('DiagnosticReport created', $out['entry'][5]['response']['status'] === '201 Created');
$again = (new TransactionResponseBuilder())->build($entries, 'v', ['ecg-report-ecg-test' => ['created' => false, 'uuid' => 'doc-uuid']]);
$check('report already filed answers 200 OK', $again['entry'][5]['response']['status'] === '200 OK');

echo PHP_EOL . ($failures === 0 ? 'All tests passed.' : $failures . ' test(s) failed.') . PHP_EOL;
exit($failures === 0 ? 0 : 1);
