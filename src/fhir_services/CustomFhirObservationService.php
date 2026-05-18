<?php

/**
 * Represents a custom FHIR resource that is used for example purposes only.  It is NOT in the FHIR specification
 *
 * @package   OpenEMR
 * @link      http://www.open-emr.org
 *
 * @author    Stephen Nielson <stephen@nielson.org>
 * @copyright Copyright (c) 2022 Stephen Nielson <stephen@nielson.org>
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303\fhir_services;

use OpenEMR\FHIR\R4\FHIRDomainResource\FHIRObservation;;
use \OpenEMR\FHIR\R4\FHIRElement\FHIRMeta;
use OpenEMR\Services\FHIR\Observation\FhirObservationVitalsService;
use OpenEMR\Services\FHIR\UtilsService;
use OpenEMR\FHIR\R4\FHIRElement\FHIRId;
use OpenEMR\FHIR\R4\FHIRElement\FHIRReference;
use OpenEMR\FHIR\R4\FHIRElement\FHIRCodeableConcept;
use OpenEMR\FHIR\R4\FHIRElement\FHIRCoding;
use OpenEMR\FHIR\R4\FHIRElement\FHIRIdentifier;
use OpenEMR\FHIR\R4\FHIRResource\FHIRObservation\FHIRObservationComponent;
use OpenEMR\FHIR\R4\FHIRElement\FHIRQuantity;
use OpenEMR\Services\EncounterService;
use OpenEMR\Services\FacilityService;
use OpenEMR\FHIR\R4\FHIRResource\FHIRBundle;
use OpenEMR\FHIR\R4\FHIRResource\FHIRBundle\FHIRBundleEntry;
use OpenEMR\FHIR\R4\FHIRResource\FHIRBundle\FHIRBundleResponse;

class CustomFhirObservationService extends FhirObservationVitalsService
{

    /**
     * @var EncounterService
     */
    private $encounterService;

    /**
     * @var FacilityService
     */
    private $facilityService;

    function __construct()
    {
        $this->encounterService = new EncounterService();
        $this->facilityService = new FacilityService();
        parent::__construct();
    }


    /**
     * Parses a FHIR Observation Resource, returning the equivalent OpenEMR observation record.
     *
     * @param FHIRObservation $fhirResource The source FHIR resource
     * @return array a mapped OpenEMR data record (array)
     */
    public function addObservationData(FHIRObservation $fhirResource, $openemrObservation = [])
    {
        if (!$fhirResource instanceof FHIRObservation) {
            throw new \BadMethodCallException("fhir resource must be of type " . FHIRObservation::class);
        }
        $code = new FHIRCodeableConcept($fhirResource->getCode());
        $coding = new FHIRCoding($code->getCoding()[0]);
        if ($coding->getCode() == '59408-5') {
            foreach($fhirResource->getComponent() as $component) {
                $component = new FHIRObservationComponent($component);
                $componentCode = new FHIRCodeableConcept($component->getCode());
                $componentCoding = new FHIRCoding($componentCode->getCoding()[0]);
                if($componentCoding->getCode() == '55415-4') {
                    $valueQuantity = new FHIRQuantity($component->getValueQuantity());
                    $openemrObservation['oxygen_saturation'] = (float)$valueQuantity->getValue();
                    }
                if($componentCoding->getCode() == '8889-5') {
                    $valueQuantity = new FHIRQuantity($component->getValueQuantity());
                    $openemrObservation['pulse'] = (float)$valueQuantity->getValue();
                }
                if($componentCode->getText() == 'Perfusion index') {
                    $valueQuantity = new FHIRQuantity($component->getValueQuantity());
                    $text = "Perfusion index: \n";
                    $text .= "Value: " . $valueQuantity->getValue() . "\n";
                    $text .= "Unit: " . $valueQuantity->getUnit() . "\n";
                    $text .= "Code: " . $componentCoding->getCode() . "\n";
                    $text .= "System: " . $componentCoding->getSystem() . "\n";
                    $openemrObservation['note'] .= $text . "\n";
                }
            }
        }
        else if ($coding->getCode() == '85354-9') {
            foreach($fhirResource->getComponent() as $component) {
                $component = new FHIRObservationComponent($component);
                $componentCode = new FHIRCodeableConcept($component->getCode());
                $componentCoding = new FHIRCoding($componentCode->getCoding()[0]);
                if($componentCoding->getCode() == '8460-6') {
                    $valueQuantity = new FHIRQuantity($component->getValueQuantity());
                    $openemrObservation['bps'] = (float)$valueQuantity->getValue();
                }
                if($componentCoding->getCode() == '8462-4') {
                    $valueQuantity = new FHIRQuantity($component->getValueQuantity());
                    $openemrObservation['bpd'] = (float)$valueQuantity->getValue();
                }
                if($componentCoding->getCode() == '8867-4') {
                    $valueQuantity = new FHIRQuantity($component->getValueQuantity());
                    $openemrObservation['pulse'] = (float)$valueQuantity->getValue();
                }
                if($componentCoding->getCode() == '8478-0') {
                    $valueQuantity = new FHIRQuantity($component->getValueQuantity());
                    $text = "Mean arterial pressure: \n";
                    $text .= "Value: " . $valueQuantity->getValue(). "\n";
                    $text .= "Unit: " . $valueQuantity->getUnit() . "\n";
                    $text .= "Code: " . $componentCoding->getCode() . "\n";
                    $text .= "System: " . $componentCoding->getSystem() . "\n";
                    $openemrObservation['note'] .= $text . "\n";
                }
            }
        }
        else if ($coding->getCode() == '8310-5') {
            $valueQuantity = new FHIRQuantity($fhirResource->getValueQuantity());
            if ($valueQuantity->getUnit() == 'Cel') {
                $openemrObservation['temperature'] = round(((float)$valueQuantity->getValue() - 32) * 5.0/9.0, 2);
            } else if ($valueQuantity->getUnit() == '[degF]') {
                $openemrObservation['temperature'] = (float)$valueQuantity->getValue();
            }
            $openemrObservation['temp_method'] = "Axillary";
        }
        else if($coding->getCode() == '11524-6') {
            foreach($fhirResource->getComponent() as $component) {
                $component = new FHIRObservationComponent($component);
                $componentCode = new FHIRCodeableConcept($component->getCode());
                $componentCoding = new FHIRCoding($componentCode->getCoding()[0]);
                if($componentCoding->getCode() == '8867-4') {
                    $valueQuantity = new FHIRQuantity($component->getValueQuantity());
                    $text = "EKG study(Heart rate): \n";
                    $text .= "Value: " . $valueQuantity->getValue(). "\n";
                    $text .= "Unit: " . $valueQuantity->getUnit() . "\n";
                    $text .= "Code: " . $componentCoding->getCode() . "\n";
                    $text .= "System: " . $componentCoding->getSystem() . "\n";
                    $openemrObservation['note'] .= $text . "\n";
                }
            }
        }
        if (isset($openemrObservation['date'])) {
            $openemrObservation['date'] = date('Y-m-d H:i:s', strtotime($fhirResource->getEffectiveDateTime()));
        }

        // $validator->optional('temp_method')->lengthBetween(1, 255);
        // $validator->optional('note')->lengthBetween(1, 255);
        // $validator->optional('BMI_status')->lengthBetween(1, 255);
        // $validator->optional('bps')->numeric();
        // $validator->optional('bpd')->numeric();
        // $validator->optional('weight')->numeric();
        // $validator->optional('height')->numeric();
        // $validator->optional('temperature')->numeric();
        // $validator->optional('pulse')->numeric();
        // $validator->optional('respiration')->numeric();
        // $validator->optional('BMI')->numeric();
        // $validator->optional('waist_circ')->numeric();
        // $validator->optional('head_circ')->numeric();
        // $validator->optional('oxygen_saturation')->numeric();
        // $encounterData = [
        //     'date' => $date,
        //     'onset_date' => $onset_date,
        //     'sensitivity' => $sensitivity,
        //     'pc_catid' => $pc_catid,
        //     'facility_id' => $facility_id,
        //     'facility' => $facility,
        //     'billing_facility' => $billing_facility,
        //     'reason' => $reason,
        //     'referral_source' => $referral_source,
        //     'class_code' => $class_code,
        //     'pos_code' => $pos_code,
        //     'in_collection' => $in_collection,
        //     'provider_id' => $provider_id,
        //     'referring_provider_id' => $referring_provider_id,
        //     'ordering_provider_id' => $ordering_provider_id,
        //     'discharge_disposition' => $discharge_disposition,
        //     'external_id' => $external_id,
        //     'encounter_type_code' => $encounter_type_code,
        //     'encounter_type_description' => $encounter_type_description,
        //     'pid' => $pid,
        //     'parent_encounter_id' => $parent_enc_id,
        //     'user' => $_SESSION['authUser'],
        //     'group' => $_SESSION['authProvider'],
        // ];
        // $result = $encounterService->insertEncounter($puuid, $encounterData);
        // if (!$result->isValid()) {
        //     // Handle errors
        //     die("Error creating encounter: " . var_export($result->getValidationMessages(), true));
        // }
        // $encounter = $result->getData()[0]['eid'];
        // $serviceResult = $this->encounterService->insertVital($pid, $encounter, $data);
        return $openemrObservation;
    }
    public function createEncounterAndInsertObservation(string $pid, string $puuid, array $data, $authUser, $authProvider) : array{
        // create encounter
        $data['user'] = $authUser;
        $data['groupname'] = $authProvider;
        $encounterData = [
            'date' => date('Y-m-d H:i:s'),
            'pid' => $pid,
            'provider_id' => $data['provider_id'],
            'user' =>$authUser,
            'class_code' => 'HH',
            'authorized' => 1,
            'pc_catid' => 13,
            'group' => $authProvider,
            'reason' => 'Observation from External Device'
        ];
        $facility = $this->facilityService->getPrimaryBusinessEntity();
        if ($facility) {
            $encounterData['facility_id'] = $facility['id'];
            $encounterData['facility'] = $facility['name'];
        }
        $result = $this->encounterService->insertEncounter($puuid, $encounterData);
        if (!$result->isValid()) {
            die("Error creating encounter: " . var_export($result->getValidationMessages(), true));
        }
        $encounter = $result->getData()[0]['eid'];
        // insert observation
        $serviceResult = $this->encounterService->insertVital($pid, $encounter, $data);
        if(empty($serviceResult)) {
            // Handle errors
            die("Error inserting observation");
        }
        $encounterResult = $this->encounterService->getEncounterById($encounter);
        $encounterUUID = null;
        if ($encounterResult->hasData()) {
            $encounterUUID = $encounterResult->getFirstDataResult()['euuid'];
        }
        $vitalResult = $this->encounterService->getVital($pid, $encounter, $serviceResult[0]);
        $vitalUUID = null;
        if (!empty($vitalResult)) {
            $vitalUUID = $vitalResult['uuid'];
        }
        return [$encounterUUID, $vitalUUID];
    }

    public function createBundleResponse(string $encounterUUID, string $vitalUUID) : FHIRBundle {
        // Implementation for creating a bundle response
        $bundle = new FHIRBundle();
        $bundle->setType('transaction-response');
        $entryObservation = new FHIRBundleEntry();
        $entryObservation->setResponse((new FHIRBundleResponse([
            'status' => '201',
            'location' => "/Observation/{$vitalUUID}",
            'etag' => '1',
            'lastModified' => date('Y-m-d\TH:i:s\Z')
        ])));
        $bundle->addEntry($entryObservation);
        $entryEncounter = new FHIRBundleEntry();
        $entryEncounter->setResponse((new FHIRBundleResponse([
            'status' => '201',
            'location' => "/Encounter/{$encounterUUID}",
            'etag' => '1',
            'lastModified' => date('Y-m-d\TH:i:s\Z')
        ])));
        $bundle->addEntry($entryEncounter);
        return $bundle;
    }

}
