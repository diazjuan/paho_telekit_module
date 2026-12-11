<?php

/**
 * Files each ECG study of a Bundle as a PDF in the patient's Documents.
 *
 * Every PDF is built before anything is written, so an image that cannot be
 * rendered stops the request before the first document is filed. A report
 * already filed for the patient (same DiagnosticReport id) is kept as it is.
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303\Ecg;

final class EcgReportService
{
    public function __construct(
        private readonly EcgPdfBuilder $pdfBuilder = new EcgPdfBuilder(),
        private readonly EcgDocumentStore $store = new EcgDocumentStore(),
        private readonly EcgDocumentCategory $category = new EcgDocumentCategory(),
    ) {
    }

    /**
     * @param list<EcgStudy> $studies     Studies of one Bundle, all for the patient below.
     * @param int            $pid         patient_data.pid, > 0.
     * @param string         $patientName Full name for the PDF header.
     * @param string         $patientId   pubpid for the PDF header.
     * @param int            $encounter   form_encounter.encounter to link the documents to, or 0.
     * @param int            $owner       users.id filing the documents, or 0.
     * @return array<string, array{created: bool, uuid: string}> By DiagnosticReport id: whether the
     *         document was filed now (false = already there) and its uuid.
     * @throws \RuntimeException When a PDF cannot be built or a document cannot be filed.
     */
    public function fileAll(array $studies, int $pid, string $patientName, string $patientId, int $encounter, int $owner): array
    {
        if ($pid <= 0) {
            throw new \InvalidArgumentException('A patient pid is required.');
        }
        $results = [];
        $pending = [];
        foreach ($studies as $study) {
            $existing = $this->store->findExisting($pid, $study->reportId);
            if ($existing !== null) {
                $results[$study->reportId] = ['created' => false, 'uuid' => $existing['uuid']];
                continue;
            }
            $pending[$study->reportId] = $this->pdfBuilder->build($study, $patientName, $patientId);
        }
        if ($pending === []) {
            return $results;
        }
        $categoryId = $this->category->ensure();
        foreach ($pending as $reportId => $pdf) {
            $saved = $this->store->save($pid, $categoryId, $reportId, $pdf, $encounter, $owner);
            $results[$reportId] = ['created' => true, 'uuid' => $saved['uuid']];
        }
        return $results;
    }
}
