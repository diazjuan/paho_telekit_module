<?php

/**
 * Bootstrap custom module skeleton.  This file is an example custom module that can be used
 * to create modules that can be utilized inside the OpenEMR system.  It is NOT intended for
 * production and is intended to serve as the barebone requirements you need to get started
 * writing modules that can be installed and used in OpenEMR.
 *
 * @package   OpenEMR
 * @link      http://www.open-emr.org
 *
 * @author    Stephen Nielson <stephen@nielson.org>
 * @copyright Copyright (c) 2021 Stephen Nielson <stephen@nielson.org>
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303;

use OpenEMR\Common\Crypto\CryptoGen;
use OpenEMR\Services\Globals\GlobalSetting;

class GlobalConfig
{
    //const CONFIG_OPTION_SERVER_IPSVIWER_URL = 'oe_ips_config_option_ipsviewer_url';
    //const CONFIG_OPTION_SERVER_PATIENT_APIKEY = 'oe_ips_config_option_patient_apikey';
    // const CONFIG_OPTION_TEXT = 'oe_skeleton_config_option_text';
    // const CONFIG_OPTION_ENCRYPTED = 'oe_skeleton_config_option_encrypted';
    //const CONFIG_OVERRIDE_TEMPLATES = "oe_skeleton_override_twig_templates";
    //const CONFIG_ENABLE_MENU = "oe_pc303_add_menu_button";
    // const CONFIG_ENABLE_BODY_FOOTER = "oe_skeleton_add_body_footer";
    const CONFIG_ENABLE_FHIR_API = "oe_pc303_enable_fhir_api";

    private $globalsArray;

    /**
     * @var CryptoGen
     */
    private $cryptoGen;

    public function __construct(array $globalsArray)
    {
        $this->globalsArray = $globalsArray;
        $this->cryptoGen = new CryptoGen();
    }

    /**
     * Returns true if all of the settings have been configured.  Otherwise it returns false.
     * @return bool
     */
    public function isConfigured()
    {
        //$keys = [self::CONFIG_OPTION_SERVER_IPSVIWER_URL, self::CONFIG_OPTION_SERVER_PATIENT_APIKEY];
        // $keys = [self::CONFIG_OPTION_SERVER_IPSVIWER_URL];
        // foreach ($keys as $key) {
        //     $value = $this->getGlobalSetting($key);
        //     if (empty($value)) {
        //         return false;
        //     }
        // }
        return true;
    }

    // public function getTextOption()
    // {
    //     return $this->getGlobalSetting(self::CONFIG_OPTION_TEXT);
    // }

    //     public function getIPSViewerUrl()
    // {
    //     return $this->getGlobalSetting(self::CONFIG_OPTION_SERVER_IPSVIWER_URL);
    // }

    //     public function getPatientApikey()
    // {
    //     return $this->getGlobalSetting(self::CONFIG_OPTION_SERVER_PATIENT_APIKEY);
    // }
    /**
     * Returns our decrypted value if we have one, or false if the value could not be decrypted or is empty.
     * @return bool|string
     */
    // public function getEncryptedOption()
    // {
    //     $encryptedValue = $this->getGlobalSetting(self::CONFIG_OPTION_ENCRYPTED);
    //     return $this->cryptoGen->decryptStandard($encryptedValue);
    // }

    public function getGlobalSetting($settingKey)
    {
        return $this->globalsArray[$settingKey] ?? null;
    }

    public function getGlobalSettingSectionConfiguration()
    {
        $settings = [
            // self::CONFIG_OPTION_SERVER_IPSVIWER_URL => [
            //     'title' => 'IPS Viewer Server URL'
            //     ,'description' => 'URL of the IPS Viewer Server'
            //     ,'type' => GlobalSetting::DATA_TYPE_TEXT
            //     ,'default' => ''
            // ]            
            // ,self::CONFIG_OPTION_SERVER_PATIENT_APIKEY => [
            //     'title' => 'Patient Server APIKEY'
            //     ,'description' => 'APIKEY optional of the Patient Server'
            //     ,'type' => GlobalSetting::DATA_TYPE_TEXT
            //     ,'default' => ''
            // ]
            // ,self::CONFIG_OPTION_TEXT => [
            //     'title' => 'Skeleton Module Text Option'
            //     ,'description' => 'Example global config option with text'
            //     ,'type' => GlobalSetting::DATA_TYPE_TEXT
            //     ,'default' => ''
            // ]
            // ,self::CONFIG_OPTION_ENCRYPTED => [
            //     'title' => 'Skeleton Module Encrypted Option (Encrypted)'
            //     ,'description' => 'Example of adding an encrypted global configuration value for your module.  Used for sensitive data'
            //     ,'type' => GlobalSetting::DATA_TYPE_ENCRYPTED
            //     ,'default' => ''
            // ]
            // self::CONFIG_OVERRIDE_TEMPLATES => [
            //     'title' => 'Enable overriding twig files'
            //     ,'description' => 'Shows example of overriding a twig file'
            //     ,'type' => GlobalSetting::DATA_TYPE_BOOL
            //     ,'default' => true
            // ]
            // ,self::CONFIG_ENABLE_MENU => [
            //     'title' => 'PC303 Module add module menu item'
            //     ,'description' => 'Adding a menu item to the system (requires logging out and logging in again)'
            //     ,'type' => GlobalSetting::DATA_TYPE_BOOL
            //     ,'default' => true
            // ]
            // ,self::CONFIG_ENABLE_BODY_FOOTER => [
            //     'title' => 'Skeleton Module Enable Body Footer example.'
            //     ,'description' => 'Shows example of adding a menu item to the system (requires logging out and logging in again)'
            //     ,'type' => GlobalSetting::DATA_TYPE_BOOL
            //     ,'default' => ''
            // ]
            self::CONFIG_ENABLE_FHIR_API => [
                'title' => 'Enable FHIR API Extension.'
                ,'description' => 'Extend the FHIR api with the PC303 module.'
                ,'type' => GlobalSetting::DATA_TYPE_BOOL
                ,'default' => true
            ]
        ];
        return $settings;
    }
}
