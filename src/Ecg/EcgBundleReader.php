<?php

/**
 * Reads the ECG studies of a PAIO-Diagnostics transaction Bundle.
 *
 * An ECG study is a FHIR R4 DiagnosticReport with category HL7 v2-0074 "EC"
 * (Electrocardiac). Its result list points to the ECG result Observation
 * (LOINC 11524-6 with heart rate component LOINC 8867-4) and to the ECG
 * recording Observation. The rhythm strip image is the DocumentReference whose
 * context.related points back to the report. See the app specification
 * "PAIO-Diagnostics: ECG data sent to OpenEMR".
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303\Ecg;

final class EcgBundleReader
{
    public const CATEGORY_SYSTEM = 'http://terminology.hl7.org/CodeSystem/v2-0074';
    public const CATEGORY_CODE = 'EC';
    public const LOINC_SYSTEM = 'http://loinc.org';
    public const LOINC_HEART_RATE = '8867-4';
    public const INTERPRETATION_TEXT = 'ECG interpretation result';

    /** Upper bound on ECG studies read from one Bundle; the app sends one per 30 s recording. */
    public const MAX_STUDIES = 50;

    /** Upper bound on one decoded image, in bytes. A 30 s strip is about 0.9 MB. */
    public const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

    /**
     * @param array $bundle Decoded FHIR Bundle (json_decode(..., true)).
     * @return list<EcgStudy> One study per ECG DiagnosticReport, in Bundle order. Empty when there is none.
     * @throws \InvalidArgumentException When the Bundle has no entry list or a report breaks the limits.
     */
    public function read(array $bundle): array
    {
        $entries = $bundle['entry'] ?? null;
        if (!is_array($entries)) {
            throw new \InvalidArgumentException('Bundle.entry is missing.');
        }
        $index = $this->index($entries);
        $studies = [];
        foreach ($entries as $position => $entry) {
            $resource = is_array($entry) ? ($entry['resource'] ?? null) : null;
            if (!is_array($resource) || !$this->isEcgReport($resource)) {
                continue;
            }
            if (count($studies) >= self::MAX_STUDIES) {
                throw new \InvalidArgumentException('Bundle has more than ' . self::MAX_STUDIES . ' ECG reports.');
            }
            $studies[] = $this->study($resource, (int)$position, $entries, $index);
        }
        return $studies;
    }

    /**
     * @param array $resource Any FHIR resource.
     * @return bool True for a DiagnosticReport with category HL7 v2-0074 EC.
     */
    public function isEcgReport(array $resource): bool
    {
        if (($resource['resourceType'] ?? '') !== 'DiagnosticReport') {
            return false;
        }
        foreach ((array)($resource['category'] ?? []) as $category) {
            foreach ((array)($category['coding'] ?? []) as $coding) {
                if (($coding['system'] ?? '') === self::CATEGORY_SYSTEM && ($coding['code'] ?? '') === self::CATEGORY_CODE) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Maps each entry's fullUrl and "Type/id" to its resource, so references of
     * both forms resolve.
     */
    private function index(array $entries): array
    {
        $index = [];
        foreach ($entries as $entry) {
            $resource = is_array($entry) ? ($entry['resource'] ?? null) : null;
            if (!is_array($resource)) {
                continue;
            }
            if (!empty($entry['fullUrl'])) {
                $index[(string)$entry['fullUrl']] = $resource;
            }
            if (!empty($resource['resourceType']) && !empty($resource['id'])) {
                $index[$resource['resourceType'] . '/' . $resource['id']] = $resource;
            }
        }
        return $index;
    }

    private function study(array $report, int $position, array $entries, array $index): EcgStudy
    {
        $reportId = (string)($report['id'] ?? '');
        if ($reportId === '') {
            throw new \InvalidArgumentException('ECG DiagnosticReport at entry ' . $position . ' has no id.');
        }
        [$heartRate, $interpretation, $deviceRef] = $this->resultValues($report, $index);
        [$jpeg, $description] = $this->image($reportId, $entries);
        return new EcgStudy(
            $reportId,
            (string)($report['subject']['reference'] ?? ''),
            (string)($report['effectiveDateTime'] ?? ''),
            (string)($report['conclusion'] ?? ''),
            $heartRate,
            $interpretation,
            $this->deviceText($deviceRef, $index),
            $description,
            $jpeg,
            $position
        );
    }

    /**
     * @return array{0: float|null, 1: string, 2: string} Heart rate (/min), device result text and
     *         the device reference of the report's result Observations.
     */
    private function resultValues(array $report, array $index): array
    {
        $heartRate = null;
        $interpretation = '';
        $deviceRef = '';
        foreach ((array)($report['result'] ?? []) as $result) {
            $observation = $index[(string)($result['reference'] ?? '')] ?? null;
            if (!is_array($observation)) {
                continue;
            }
            $deviceRef = $deviceRef ?: (string)($observation['device']['reference'] ?? '');
            foreach ((array)($observation['component'] ?? []) as $component) {
                if ($this->hasLoinc($component, self::LOINC_HEART_RATE) && isset($component['valueQuantity']['value'])) {
                    $heartRate = (float)$component['valueQuantity']['value'];
                }
                if (($component['code']['text'] ?? '') === self::INTERPRETATION_TEXT && isset($component['valueString'])) {
                    $interpretation = (string)$component['valueString'];
                }
            }
        }
        return [$heartRate, $interpretation, $deviceRef];
    }

    private function hasLoinc(array $element, string $code): bool
    {
        foreach ((array)($element['code']['coding'] ?? []) as $coding) {
            if (($coding['system'] ?? '') === self::LOINC_SYSTEM && ($coding['code'] ?? '') === $code) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array{0: string|null, 1: string} JPEG bytes and description of the DocumentReference
     *         whose context.related points to the report; [null, ''] when none.
     * @throws \InvalidArgumentException When the image is not valid base64 or exceeds MAX_IMAGE_BYTES.
     */
    private function image(string $reportId, array $entries): array
    {
        $target = 'DiagnosticReport/' . $reportId;
        foreach ($entries as $entry) {
            $resource = is_array($entry) ? ($entry['resource'] ?? null) : null;
            if (!is_array($resource) || ($resource['resourceType'] ?? '') !== 'DocumentReference') {
                continue;
            }
            $related = array_column((array)($resource['context']['related'] ?? []), 'reference');
            if (!in_array($target, $related, true)) {
                continue;
            }
            $attachment = $resource['content'][0]['attachment'] ?? [];
            return [$this->decodeJpeg($attachment, $reportId), (string)($resource['description'] ?? '')];
        }
        return [null, ''];
    }

    private function decodeJpeg(array $attachment, string $reportId): ?string
    {
        if (($attachment['contentType'] ?? '') !== 'image/jpeg' || empty($attachment['data'])) {
            return null;
        }
        $data = (string)$attachment['data'];
        if (strlen($data) > (int)ceil(self::MAX_IMAGE_BYTES * 4 / 3) + 4) {
            throw new \InvalidArgumentException('ECG image of ' . $reportId . ' is larger than the limit.');
        }
        $bytes = base64_decode($data, true);
        if ($bytes === false || !str_starts_with($bytes, "\xFF\xD8")) {
            throw new \InvalidArgumentException('ECG image of ' . $reportId . ' is not a valid base64 JPEG.');
        }
        return $bytes;
    }

    /** Device model and MAC from the referenced Device entry, '' when it is not in the Bundle. */
    private function deviceText(string $deviceRef, array $index): string
    {
        $device = $index[$deviceRef] ?? null;
        if (!is_array($device)) {
            return '';
        }
        $model = (string)($device['deviceName'][0]['name'] ?? ($device['modelNumber'] ?? ''));
        $mac = (string)($device['identifier'][0]['value'] ?? '');
        return trim($model . ($mac !== '' ? ' (' . $mac . ')' : ''));
    }
}
