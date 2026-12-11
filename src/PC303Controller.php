<?php
/**
 * FHIR Resource Controller example for handling and responding to
 *
 * @package   OpenEMR
 * @link      http://www.open-emr.org
 *
 * @author    Stephen Nielson <stephen@nielson.org>
 * @copyright Copyright (c) 2022 Stephen Nielson <stephen@nielson.org>
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303;

use OpenEMR\Common\Acl\AccessDeniedException;
use OpenEMR\Common\Auth\OpenIDConnect\Entities\ScopeEntity;
use OpenEMR\Common\Http\HttpRestRequest;
use OpenEMR\FHIR\R4\FHIRResource\FHIRBundle;
use OpenEMR\FHIR\R4\FHIRResource\FHIRBundle\FHIRBundleEntry;
use OpenEMR\FHIR\R4\FHIRResourceContainer;
use OpenEMR\RestControllers\RestControllerHelper;
use OpenEMR\Services\FHIR\FhirResourcesService;
use Psr\Http\Message\ResponseInterface;
use OpenEMR\Common\Auth\OpenIDConnect\JWT\JsonWebKeyParser;
use OpenEMR\Common\Auth\OAuth2KeyConfig;
use OpenEMR\Common\Auth\OpenIDConnect\Entities\ResourceScopeEntityList;
use OpenEMR\Common\Auth\OpenIDConnect\Validators\ScopeValidatorFactory;
use OpenEMR\FHIR\R4\FHIRDomainResource\FHIRDevice;
use OpenEMR\FHIR\R4\FHIRDomainResource\FHIRObservation;
use OpenEMR\Services\FHIR\FhirDeviceService;
use Symfony\Component\HttpKernel\Bundle\BundleExtension;
use OpenEMR\Modules\ModulePC303\fhir_services\CustomFhirDeviceService;
use OpenEMR\Modules\ModulePC303\fhir_services\CustomFhirObservationService;
use OpenEMR\FHIR\R4\FHIRElement\FHIRReference;
use OpenEMR\Services\PatientService;
use OpenEMR\Common\Logging\SystemLogger;
use OpenEMR\RestControllers\Authorization\BearerTokenAuthorizationStrategy;
use Monolog\Level;
use OpenEMR\Common\Logging\EventAuditLogger;
use OpenEMR\Core\OEGlobalsBag;
use Psr\Log\LoggerInterface;
use OpenEMR\FHIR\Config\ServerConfig;
use OpenEMR\Modules\ModulePC303\Ecg\EcgBundleReader;
use OpenEMR\Modules\ModulePC303\Ecg\EcgReportService;
use OpenEMR\Modules\ModulePC303\Ecg\TransactionResponseBuilder;

class PC303Controller
{
    private const REQUEST_SCOPES = [
        'user/Observation.crs',
        'user/Patient.rs',
        'user/Device.crs',
    ];

    private LoggerInterface $logger;

    /**
     * @var CustomFhirDeviceService
     */
    private $customFhirDeviceService;

        /**
     * @var CustomFhirObservationService
     */
    private $customFhirObservationService;

    /**
     * @var PatientService
     */
    private $patientService;

    /**
     * @var FhirResourcesService
     */
    private $fhirService;

    public function __construct()
    {
        $this->fhirService = new FhirResourcesService();
        $this->customFhirDeviceService = new CustomFhirDeviceService();
        $this->customFhirObservationService = new CustomFhirObservationService();
        $this->patientService = new PatientService();
        $this->logger = new SystemLogger();
    }

    // /**
    //  * Handles the response to the API request GET /fhir/CustomSkeletonResource and returns the FHIRBundle resource
    //  * that was found for the given request.  Any query search parameters are processed by this method.  If the method
    //  * is run in the patient context (as a logged in patient) it restricts the search to just that patient.
    //  * @param HttpRestRequest
    //  * @return FHIRBundle
    //  */
    // public function listResources(HttpRestRequest $request)
    // {

    //     if ($request->isPatientRequest()) {
    //         // only allow access to data of binded patient
    //         $result = $this->getAll($request->getQueryParams(), $request->getPatientUUIDString());
    //     } else {
    //         /**
    //          * If you need to check the API against any kind of ACL the RestConfig object will do an authorization check
    //          * and handle the API result back to the HTTP client
    //          */
    //         // RestConfig::authorization_check("patients", "med");
    //         $result = $this->getAll($request->getQueryParams());
    //     }
    //     return $result;
    // }

    // /**
    //  * Retrieves a single api resource.  Handles the response to the API request GET /fhir/CustomSkeletonResource/:fhirId
    //  * The $fhirId is populated from the API request by the rest route dispatcher.
    //  * @see HttpRestRouteHandler::dispatch to see how this parsing is done.
    //  * @param $fhirId The unique id of the resource to be returned.
    //  * @param HttpRestRequest $request
    //  * @return ResponseInterface
    //  */
    // public function getOneResource($fhirId, HttpRestRequest $request)
    // {
    //     if ($request->isPatientRequest()) {
    //         // only allow access to data of binded patient
    //         $result = $this->getOne($fhirId, $request->getPatientUUIDString());
    //     } else {
    //         /**
    //          * If you need to check the API against any kind of ACL the RestConfig object will do an authorization check
    //          * and handle the API result back to the HTTP client
    //          */
    //         // RestConfig::authorization_check("patients", "med");
    //         $result = $this->getOne($fhirId);
    //     }

    //     return $result;
    // }


    // /**
    //  * Queries for FHIR encounter resources using various search parameters.
    //  * Search parameters include:
    //  * - _id (euuid)
    //  * - patient (puuid)
    //  * - date {gt|lt|ge|le}
    //  * @param $puuidBind - Optional variable to only allow visibility of the patient with this puuid.
    //  * @return FHIR bundle with query results, if found
    //  */
    // public function getAll($searchParams, $puuidBind = null)
    // {
    //     $processingResult = $this->ipsGeneratorService->getAll($searchParams, $puuidBind);
    //     $bundleEntries = array();
    //     foreach ($processingResult->getData() as $index => $searchResult) {
    //         $bundleEntry = [
    //             'fullUrl' =>  $GLOBALS['site_addr_oath'] . ($_SERVER['REDIRECT_URL'] ?? '') . '/' . $searchResult->getId(),
    //             'resource' => $searchResult
    //         ];
    //         $fhirBundleEntry = new FHIRBundleEntry($bundleEntry);
    //         array_push($bundleEntries, $fhirBundleEntry);
    //     }
    //     $bundleSearchResult = $this->fhirService->createBundle('CustomSkeletonResource', $bundleEntries, false);
    //     $searchResponseBody = RestControllerHelper::responseHandler($bundleSearchResult, null, 200);
    //     return $searchResponseBody;
    // }

    // /**
    //  * Queries for a single FHIR encounter resource by FHIR id
    //  * @param $fhirId The FHIR encounter resource id (uuid)
    //  * @param $puuidBind - Optional variable to only allow visibility of the patient with this puuid.
    //  * @returns 200 if the operation completes successfully
    //  */
    // public function getOne($fhirId, $puuidBind = null)
    // {
    //     $processingResult = $this->ipsGeneratorService->getOne($fhirId, $puuidBind);
    //     print_r($puuidBind);
    //     return RestControllerHelper::handleFhirProcessingResult($processingResult, 200);
    // }
    /**
     * Queries for FHIR encounter resources using various search parameters.
     * Search parameters include:
     * - _id (euuid)
     * - patient (puuid)
     * - date {gt|lt|ge|le}
     * @param $puuidBind - Optional variable to only allow visibility of the patient with this puuid.
     * @return FHIR bundle with query results, if found
     */
    public function processBundle(HttpRestRequest $request, $puuidBind = null)
    {
        $this->authorizeRequest($request);
        $bundle = json_decode((string)$request->getContent(), true);
        if (!is_array($bundle) || !is_array($bundle['entry'] ?? null) || $bundle['entry'] === []) {
            return $this->outcomeResponse(400, 'The request body is not a FHIR Bundle with entries.');
        }
        $entries = array_values($bundle['entry']);
        try {
            $studies = (new EcgBundleReader())->read($bundle);
        } catch (\InvalidArgumentException $e) {
            return $this->outcomeResponse(400, $e->getMessage());
        }
        $patientRef = $this->firstPatientReference($entries);
        $patient = $this->findPatient($patientRef);
        if ($patient === null) {
            return $this->outcomeResponse(400, 'Patient not found for reference ' . $patientRef . '.');
        }
        foreach ($studies as $study) {
            if ($study->patientRef !== $patientRef) {
                return $this->outcomeResponse(400, 'ECG report ' . $study->reportId . ' is for another patient.');
            }
        }
        $session = $request->getSession();
        $UUIDS = $this->customFhirObservationService->createEncounterAndInsertObservation(
            (string)$patient['pid'],
            (string)$patient['uuid'],
            $this->vitalsFromEntries($entries),
            $session->get('authUser'),
            $session->get('authProvider')
        );
        try {
            $ecgFiled = (new EcgReportService())->fileAll(
                $studies,
                (int)$patient['pid'],
                trim(($patient['fname'] ?? '') . ' ' . ($patient['lname'] ?? '')),
                (string)($patient['pubpid'] ?? ''),
                (int)$UUIDS[2],
                (int)($session->get('authUserID') ?? 0)
            );
        } catch (\Throwable $e) {
            $this->logger->error('PC303 ECG documents not filed', ['exception' => $e->getMessage()]);
            return $this->outcomeResponse(500, 'ECG documents could not be filed: ' . $e->getMessage());
        }
        $body = (new TransactionResponseBuilder())->build($entries, (string)$UUIDS[1], $ecgFiled);
        $response = RestControllerHelper::responseHandler($body, null, 200);
        $response->headers->set('Content-type', 'application/fhir+json');
        return $response;
    }

    /**
     * Checks the bearer token and loads its scopes into the request.
     * @throws AccessDeniedException When the token is missing, invalid or lacks a PC303 scope.
     */
    private function authorizeRequest(HttpRestRequest $request): void
    {
        $serverConfig = new ServerConfig();
        $strategy = new BearerTokenAuthorizationStrategy(new OEGlobalsBag(), EventAuditLogger::getInstance(), $this->logger);
        $strategy->setPublicKey($serverConfig->getPublicRestKey());
        if (!$strategy->authorizeRequest($request)) {
            throw new AccessDeniedException('patient', 'demo', 'Access token is missing or invalid.');
        }
        $keyConfig = new OAuth2KeyConfig();
        $keyConfig->configKeyPairs();
        $webKeyParser = new JsonWebKeyParser($keyConfig->getEncryptionKey(), $keyConfig->getPublicKeyLocation());
        $authorization = $request->getHeader("Authorization")[0];
        $rawtoken = $authorization ? str_replace("Bearer ", "", $authorization) : null;
        $token = $webKeyParser->parseAccessToken($rawtoken);
        $scopes = preg_split('/\s+/', trim($token['scope']));
        unset($scopes[count($scopes) - 1]);
        for ($i = 0; $i < count($scopes); $i++) {
            $scopes[$i] = ScopeEntity::createFromString($scopes[$i]);
        }
        $scopeValidatorFactory = new ScopeValidatorFactory();
        $request->setAccessTokenScopeValidationArray($scopeValidatorFactory->buildScopeValidatorArray($scopes));
        $this->validateRequestScopes($request);
    }

    /** subject.reference of the first entry that has one, '' when none does. */
    private function firstPatientReference(array $entries): string
    {
        foreach ($entries as $entry) {
            $reference = (string)($entry['resource']['subject']['reference'] ?? '');
            if (str_starts_with($reference, 'Patient/')) {
                return $reference;
            }
        }
        return '';
    }

    /**
     * The app sends Patient/<id> with the id the user picked, which this module
     * matches to patient_data.pubpid.
     * @return array|null patient_data row (pid, uuid, pubpid, fname, lname), or null when not found.
     *         Callers use pid: the row's id is patient_data.id, a different number.
     */
    private function findPatient(string $patientRef): ?array
    {
        $pubpid = substr($patientRef, strlen('Patient/'));
        if (!str_starts_with($patientRef, 'Patient/') || $pubpid === '') {
            return null;
        }
        $result = $this->patientService->search(['pubpid' => $pubpid]);
        $row = $result->getData()[0] ?? null;
        return is_array($row) && !empty($row['pid']) ? $row : null;
    }

    /** Vital-sign values of every Observation entry, merged into one OpenEMR vitals record. */
    private function vitalsFromEntries(array $entries): array
    {
        $openemrObservation = [];
        foreach ($entries as $entry) {
            if (($entry['resource']['resourceType'] ?? '') !== 'Observation') {
                continue;
            }
            $observation = new FHIRObservation($entry['resource']);
            $openemrObservation = $this->customFhirObservationService->addObservationData($observation, $openemrObservation);
        }
        return $openemrObservation;
    }

    /** FHIR OperationOutcome response with one error issue. */
    private function outcomeResponse(int $status, string $message)
    {
        $body = [
            'resourceType' => 'OperationOutcome',
            'issue' => [['severity' => 'error', 'code' => $status >= 500 ? 'exception' : 'invalid', 'diagnostics' => $message]],
        ];
        $response = RestControllerHelper::responseHandler($body, null, $status);
        $response->headers->set('Content-type', 'application/fhir+json');
        return $response;
    }

    private function validateRequestScopes(HttpRestRequest $request): void
    {
        foreach (self::REQUEST_SCOPES as $scope) {
            if ($request->requestHasScopeEntity(ScopeEntity::createFromString($scope))) {
                return;
            }
        }

        throw new AccessDeniedException('patient', 'demo', 'Access token does not include a supported PC303 FHIR scope.');
    }

}