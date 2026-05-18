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
        $serverConfig = new ServerConfig();
        $strategy = new BearerTokenAuthorizationStrategy(new OEGlobalsBag(), EventAuditLogger::getInstance(), $this->logger);
        $strategy->setPublicKey($serverConfig->getPublicRestKey());
        if(!$strategy->authorizeRequest($request)){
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
        $scopes_array = $scopeValidatorFactory->buildScopeValidatorArray($scopes);
        $request->setAccessTokenScopeValidationArray($scopes_array);


        $this->validateRequestScopes($request);

        $bundle = new FHIRBundle(json_decode($request->getContent(), true));
        $bundleEntries = $bundle->getEntry();
        $openemrObservation = [];
        foreach ($bundleEntries as $entry) {
            $entryObject = new FHIRBundleEntry($entry);
            if (!isset($entryObject->resource['resourceType'])) {
                continue;
            }
            if ($entryObject->resource['resourceType'] == 'Device') {
                $device = new FHIRDevice($entryObject->resource);
                $openemrDevice = $this->customFhirDeviceService->parseFhirResource($device);
                //$this->customFhirDeviceService->saveDevice($device);
                //print_r($openemrDevice);
            } else if ($entryObject->resource['resourceType'] == 'Observation') {
                $observation = new FHIRObservation($entryObject->resource);
                $openemrObservation = $this->customFhirObservationService->addObservationData($observation, $openemrObservation);
            }
        }
        $entryObject = new FHIRBundleEntry($bundleEntries[1]);
        $firstObservation = new FHIRObservation($entryObject->resource);
        $patientReference = new FHIRReference($firstObservation->getSubject());
        $pubid = preg_split("/\//", (string)$patientReference->getReference())[1];
        //$patientRecord = $this->patientService->getOne($puuid);
        $patientRecord = $this->patientService->search(['pubpid' => $pubid]);
        $pid = $patientRecord->getData()[0]['id'];
        $puuid = $patientRecord->getData()[0]['uuid'];
        $session = $request->getSession();
        $session->get('authUser');
        $authUser = $session->get('authUser');
        $authProvider = $session->get('authProvider');
        $UUIDS = $this->customFhirObservationService->createEncounterAndInsertObservation($pid, $puuid, $openemrObservation, $authUser, $authProvider);
        $bundleResponse = $this->customFhirObservationService->createBundleResponse($UUIDS[0], $UUIDS[1]);
        $searchResponseBody = RestControllerHelper::responseHandler($bundleResponse, null, 200);
        $searchResponseBody->headers->set('Content-type', "application/fhir+json");
        return $searchResponseBody;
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