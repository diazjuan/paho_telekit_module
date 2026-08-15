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

use OpenEMR\Services\FHIR\UtilsService;
use OpenEMR\FHIR\R4\FHIRElement\FHIRAllergyIntoleranceCriticality;
use OpenEMR\Services\FHIR\FhirDeviceService;
use OpenEMR\FHIR\R4\FHIRDomainResource\FHIRDevice;
use OpenEMR\FHIR\R4\FHIRElement\FHIRReference;
use OpenEMR\FHIR\R4\FHIRElement\FHIRIdentifier;
use OpenEMR\FHIR\R4\FHIRResource\FHIRDomainResource;

class CustomFhirDeviceService extends FhirDeviceService
{

    function __construct()
    {
        parent::__construct();
    }

    /**
     * Parses a FHIR Device Resource, returning the equivalent OpenEMR device record.
     *
     * @param array $fhirResource The source FHIR resource
     * @return array a mapped OpenEMR data record (array)
     */
    public function parseFhirResource($fhirResource = [])
    {
        if (!$fhirResource instanceof FHIRDevice) {
            throw new \BadMethodCallException("fhir resource must be of type " . FHIRDevice::class);
        }
        $openemr_device = [];
        $openemr_device['uuid'] = $fhirResource->getId();
        $identifier = new FHIRIdentifier($fhirResource->getIdentifier()[0]);
        $udi_data = [];
        $udi_data['manufacturer'] = $fhirResource->getManufacturer();
        $udi_data['deviceName'] = $fhirResource->getDeviceName()[0];
        $udi_data['modelNumber'] = $fhirResource->getModelNumber();

        $openemr_device['udi_data'] = json_encode($udi_data);
        return $openemr_device;
    }

    // /**
    //  * Parses an OpenEMR allergy record, returning the equivalent FHIR AllergyIntolerance Resource
    //  *
    //  * @param  array   $dataRecord The source OpenEMR data record
    //  * @param  boolean $encode     Indicates if the returned resource is encoded into a string. Defaults to false.
    //  * @return FHIRAllergyIntolerance
    //  */
    // public function parseOpenEMRRecord($dataRecord = array(), $encode = false, $patientUUID = null)
    // {
    //     $allergyResource = parent::parseOpenEMRRecord($dataRecord, false);
    //     if($allergyResource->getCriticality()->getValue() == null){
    //         $allergyResource->setCriticality((new FHIRAllergyIntoleranceCriticality())->setValue("unable-to-assess"));
    //     }
    //     $allergyResource->getMeta()->addProfile("http://hl7.org/fhir/uv/ips/StructureDefinition/AllergyIntolerance-uv-ips");
    //     $allergyResource->setPatient((new FHIRReference())->setReference($patientUUID));
    //     if(!empty($dataRecord['begdate'])){
    //         $allergyResource->setOnsetDateTime(UtilsService::getDateFormattedAsUTC($dataRecord['begdate']));
    //     }

    //     if ($encode) {
    //         return json_encode($allergyResource);
    //     } else {
    //         return $allergyResource;
    //     }
    // }
    
}