<?php

/**
 * Builds the FHIR R4 transaction-response for a PAIO-Diagnostics Bundle: one
 * response entry per request entry, in the same order, as FHIR requires.
 *
 * Vital-sign Observations are stored together in one OpenEMR vitals row, so all
 * of them report that row's location. ECG DiagnosticReports and their image
 * DocumentReference report the PDF filed in Documents.
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303\Ecg;

final class TransactionResponseBuilder
{
    /**
     * @param array  $entries     Bundle.entry of the request.
     * @param string $vitalUuid   uuid of the vitals row, '' when none was stored.
     * @param array<string, array{created: bool, uuid: string}> $ecgFiled Result of EcgReportService::fileAll().
     * @return array The transaction-response Bundle as an array, ready for JSON.
     */
    public function build(array $entries, string $vitalUuid, array $ecgFiled): array
    {
        $now = gmdate('Y-m-d\TH:i:s\Z');
        $response = [];
        foreach ($entries as $entry) {
            $resource = is_array($entry) ? (array)($entry['resource'] ?? []) : [];
            $response[] = ['response' => $this->entryResponse($resource, $vitalUuid, $ecgFiled) + ['lastModified' => $now]];
        }
        return ['resourceType' => 'Bundle', 'type' => 'transaction-response', 'entry' => $response];
    }

    private function entryResponse(array $resource, string $vitalUuid, array $ecgFiled): array
    {
        $type = (string)($resource['resourceType'] ?? '');
        $filed = $this->filedFor($resource, $ecgFiled);
        if ($filed !== null && $filed['uuid'] !== '') {
            return [
                'status' => $filed['created'] ? '201 Created' : '200 OK',
                'location' => 'DocumentReference/' . $filed['uuid'],
            ];
        }
        if ($type === 'Observation' && $vitalUuid !== '') {
            return ['status' => '201 Created', 'location' => 'Observation/' . $vitalUuid];
        }
        // Device and unmatched entries are read but not stored as their own resource.
        return ['status' => '200 OK'];
    }

    /** The filed ECG document for a DiagnosticReport, or for the DocumentReference pointing to one. */
    private function filedFor(array $resource, array $ecgFiled): ?array
    {
        $type = (string)($resource['resourceType'] ?? '');
        if ($type === 'DiagnosticReport') {
            return $ecgFiled[(string)($resource['id'] ?? '')] ?? null;
        }
        if ($type !== 'DocumentReference') {
            return null;
        }
        foreach ((array)($resource['context']['related'] ?? []) as $related) {
            $reference = (string)($related['reference'] ?? '');
            if (str_starts_with($reference, 'DiagnosticReport/')) {
                return $ecgFiled[substr($reference, strlen('DiagnosticReport/'))] ?? null;
            }
        }
        return null;
    }
}
