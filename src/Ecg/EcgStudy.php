<?php

/**
 * One ECG study read from a PAIO-Diagnostics transaction Bundle: the FHIR
 * DiagnosticReport (category HL7 v2-0074 EC, code LOINC 11524-6), the values of
 * its ECG result Observation and the rhythm strip image of its DocumentReference.
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303\Ecg;

final class EcgStudy
{
    /**
     * @param string      $reportId       DiagnosticReport.id, for example ecg-report-<captureId>. Never empty.
     * @param string      $patientRef     DiagnosticReport.subject.reference, for example Patient/123.
     * @param string      $effective      DiagnosticReport.effectiveDateTime, ISO 8601 with offset; '' when absent.
     * @param string      $conclusion     DiagnosticReport.conclusion; '' when absent.
     * @param float|null  $heartRate      LOINC 8867-4 component of the ECG result, in /min; null when not paired.
     * @param string      $interpretation Device result text (component "ECG interpretation result"); '' when absent.
     * @param string      $deviceText     Device model and MAC for the PDF header; '' when unknown.
     * @param string      $description    DocumentReference.description of the image; '' when absent.
     * @param string|null $jpeg           Decoded JPEG bytes of the rhythm strip; null when the Bundle has none.
     * @param int         $sourceIndex    Position of the DiagnosticReport entry in Bundle.entry, from 0.
     */
    public function __construct(
        public readonly string $reportId,
        public readonly string $patientRef,
        public readonly string $effective,
        public readonly string $conclusion,
        public readonly ?float $heartRate,
        public readonly string $interpretation,
        public readonly string $deviceText,
        public readonly string $description,
        public readonly ?string $jpeg,
        public readonly int $sourceIndex,
    ) {
        if ($reportId === '') {
            throw new \InvalidArgumentException('EcgStudy needs a DiagnosticReport id.');
        }
    }
}
