<?php

/**
 * Test data: an ECG transaction Bundle shaped like the one PAIO-Diagnostics
 * sends (specification example, 2026-12-11), with a small generated JPEG.
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

final class EcgFixtures
{
    /** Smallest valid JPEG header and end marker; enough for the reader's checks. */
    public const TINY_JPEG = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x00\x00\x01\x00\x01\x00\x00\xFF\xD9";

    /**
     * @param string $patientRef Patient reference used by every entry.
     * @param string $jpeg       JPEG bytes for the DocumentReference.
     * @param string $captureId  App capture id; the report id is ecg-report-<captureId>.
     */
    public static function bundle(string $patientRef = 'Patient/40269418327', string $jpeg = self::TINY_JPEG, string $captureId = 'ecg-test'): array
    {
        $report = 'ecg-report-' . $captureId;
        $loinc = static fn(string $code, string $display) => ['coding' => [['system' => 'http://loinc.org', 'code' => $code, 'display' => $display]]];
        return ['resourceType' => 'Bundle', 'type' => 'transaction', 'entry' => [
            ['fullUrl' => 'urn:uuid:dev-1', 'request' => ['method' => 'PUT', 'url' => 'Device/pc303-02-50-43-33-30-33'], 'resource' => [
                'resourceType' => 'Device', 'id' => 'pc303-02-50-43-33-30-33',
                'identifier' => [['system' => 'urn:system:lepu:pc303:device:mac', 'value' => '02:50:43:33:30:33']],
                'deviceName' => [['name' => 'PC-303', 'type' => 'model-name']], 'modelNumber' => '122']],
            ['fullUrl' => 'urn:uuid:spo2-1', 'request' => ['method' => 'POST', 'url' => 'Observation'], 'resource' => [
                'resourceType' => 'Observation', 'status' => 'final', 'code' => $loinc('59408-5', 'SpO2'),
                'subject' => ['reference' => $patientRef], 'effectiveDateTime' => '2026-12-11T16:29:00-03:00',
                'component' => [['code' => $loinc('55415-4', 'SpO2'), 'valueQuantity' => ['value' => 98, 'unit' => '%']]]]],
            ['fullUrl' => 'urn:uuid:doc-1', 'request' => ['method' => 'PUT', 'url' => 'DocumentReference/ecg-wave-doc-' . $captureId], 'resource' => [
                'resourceType' => 'DocumentReference', 'id' => 'ecg-wave-doc-' . $captureId, 'status' => 'current',
                'subject' => ['reference' => $patientRef], 'description' => 'Tira de ritmo ECG, 25 mm/s · 10 mm/mV',
                'content' => [['attachment' => ['contentType' => 'image/jpeg', 'data' => base64_encode($jpeg), 'title' => 'Tira.jpg']]],
                'context' => ['related' => [['reference' => 'DiagnosticReport/' . $report]]]]],
            ['fullUrl' => 'urn:uuid:rec-1', 'request' => ['method' => 'POST', 'url' => 'Observation'], 'resource' => [
                'resourceType' => 'Observation', 'status' => 'final', 'code' => $loinc('11524-6', 'EKG study'),
                'subject' => ['reference' => $patientRef], 'device' => ['reference' => 'Device/pc303-02-50-43-33-30-33'],
                'valueSampledData' => ['origin' => ['value' => 0, 'code' => 'mV'], 'period' => 4.0, 'dimensions' => 1, 'data' => '0.000 0.001'],
                'component' => [['code' => $loinc('80404-7', 'Sampling frequency'), 'valueQuantity' => ['value' => 250, 'code' => 'Hz']]]]],
            ['fullUrl' => 'urn:uuid:res-1', 'request' => ['method' => 'POST', 'url' => 'Observation'], 'resource' => [
                'resourceType' => 'Observation', 'status' => 'final', 'code' => $loinc('11524-6', 'EKG study'),
                'subject' => ['reference' => $patientRef], 'device' => ['reference' => 'Device/pc303-02-50-43-33-30-33'],
                'component' => [
                    ['code' => $loinc('8867-4', 'Heart rate'), 'valueQuantity' => ['value' => 72, 'unit' => 'beats/min', 'code' => '/min']],
                    ['code' => ['text' => 'ECG interpretation result'], 'valueString' => 'Normal rhythm']]]],
            ['fullUrl' => 'urn:uuid:rep-1', 'request' => ['method' => 'PUT', 'url' => 'DiagnosticReport/' . $report], 'resource' => [
                'resourceType' => 'DiagnosticReport', 'id' => $report, 'status' => 'final',
                'category' => [['coding' => [['system' => 'http://terminology.hl7.org/CodeSystem/v2-0074', 'code' => 'EC', 'display' => 'Electrocardiac (e.g., EKG, EEC, Holter)']]]],
                'code' => $loinc('11524-6', 'EKG study'), 'subject' => ['reference' => $patientRef],
                'effectiveDateTime' => '2026-12-11T16:30:00-03:00',
                'result' => [['reference' => 'urn:uuid:res-1'], ['reference' => 'urn:uuid:rec-1']],
                'conclusion' => 'ECG de monitoreo de 1 derivación registrado con PC-303. Frecuencia cardiaca 72 /min.']],
        ]];
    }
}
