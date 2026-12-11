<?php

/**
 * Files ECG report PDFs in the patient's Documents through the core Document
 * class, in the ECG category. The file name is "<DiagnosticReport.id>.pdf", so a
 * report the app sends again (a retried Bundle) is found and not filed twice.
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303\Ecg;

final class EcgDocumentStore
{
    public const MIME_PDF = 'application/pdf';

    /**
     * @param int    $pid        patient_data.pid, > 0.
     * @param string $reportId   DiagnosticReport.id, not empty.
     * @return array{id: int, uuid: string}|null The document already filed for this report, or null.
     */
    public function findExisting(int $pid, string $reportId): ?array
    {
        self::requirePid($pid);
        $row = sqlQueryNoLog(
            'SELECT id, uuid FROM documents WHERE foreign_id = ? AND name = ? AND mimetype = ? AND deleted = 0'
            . ' ORDER BY id DESC LIMIT 1',
            [$pid, self::fileName($reportId), self::MIME_PDF]
        );
        if (empty($row['id'])) {
            return null;
        }
        return ['id' => (int)$row['id'], 'uuid' => self::uuidText($row['uuid'] ?? null)];
    }

    /**
     * @param int    $pid        patient_data.pid, > 0.
     * @param int    $categoryId categories.id of the ECG category, > 0.
     * @param string $reportId   DiagnosticReport.id, not empty; gives the file name.
     * @param string $pdf        PDF bytes, not empty.
     * @param int    $encounter  form_encounter.encounter to link, or 0 for none.
     * @param int    $owner      users.id that files the document, or 0 when unknown.
     * @return array{id: int, uuid: string} The new document.
     * @throws \RuntimeException When the core Document class reports an error.
     */
    public function save(int $pid, int $categoryId, string $reportId, string $pdf, int $encounter, int $owner): array
    {
        self::requirePid($pid);
        if ($categoryId <= 0 || $pdf === '') {
            throw new \InvalidArgumentException('An ECG document needs a category and PDF content.');
        }
        $document = new \Document();
        $error = $document->createDocument(
            $pid,
            $categoryId,
            self::fileName($reportId),
            self::MIME_PDF,
            $pdf,
            '',
            1,
            $owner,
            null,
            null,
            null,
            null,
            $encounter > 0 ? $encounter : ''
        );
        if (!empty($error)) {
            throw new \RuntimeException('ECG document not filed: ' . $error);
        }
        return ['id' => (int)$document->get_id(), 'uuid' => self::uuidText($document->get_uuid())];
    }

    /** "<reportId>.pdf"; the report id is already a FHIR id ([A-Za-z0-9-.]{1,64}). */
    public static function fileName(string $reportId): string
    {
        if ($reportId === '' || !preg_match('/^[A-Za-z0-9\-.]{1,64}$/', $reportId)) {
            throw new \InvalidArgumentException('Invalid DiagnosticReport id.');
        }
        return $reportId . '.pdf';
    }

    private static function requirePid(int $pid): void
    {
        if ($pid <= 0) {
            throw new \InvalidArgumentException('A patient pid is required.');
        }
    }

    /** documents.uuid is binary(16); the response needs the text form. */
    private static function uuidText(?string $uuid): string
    {
        if ($uuid === null || $uuid === '') {
            return '';
        }
        return strlen($uuid) === 16 ? \OpenEMR\Common\Uuid\UuidRegistry::uuidToString($uuid) : $uuid;
    }
}
