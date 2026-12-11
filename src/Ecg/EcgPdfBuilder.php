<?php

/**
 * Builds the PDF of an ECG study: the report as issued (FHIR
 * DiagnosticReport.presentedForm, application/pdf). It holds the identification
 * of the study, the heart rate, the device result, the report conclusion and the
 * calibrated rhythm strip image sent by the app. Text is Spanish because the PDF
 * is a clinical document for Spanish-speaking institutions.
 *
 * @package   OpenEMR
 * @license   https://github.com/openemr/openemr/blob/master/LICENSE GNU General Public License 3
 */

namespace OpenEMR\Modules\ModulePC303\Ecg;

use Mpdf\Mpdf;
use OpenEMR\Pdf\Config_Mpdf;

final class EcgPdfBuilder
{
    /**
     * The app draws the strip at 8 px per mm of ECG paper, 2144 x 1296 px for 30 s
     * (app specification, "The rhythm strip image"). Printing it at 268 x 162 mm
     * keeps 25 mm/s and 10 mm/mV, so it can be measured with a ruler.
     */
    public const STRIP_WIDTH_MM = 268;
    public const STRIP_HEIGHT_MM = 162;
    private const MARGIN_MM = 8;

    /**
     * @param EcgStudy $study       The study to print.
     * @param string   $patientName Patient full name for the header; may be ''.
     * @param string   $patientId   Patient identifier shown to readers (pubpid); may be ''.
     * @return string PDF bytes. The caller owns them.
     * @throws \Mpdf\MpdfException When mPDF cannot render the page.
     */
    public function build(EcgStudy $study, string $patientName, string $patientId): string
    {
        $config = Config_Mpdf::getConfigMpdf();
        // Landscape A4 with fixed margins leaves room for the strip at true size
        // (STRIP_WIDTH_MM x STRIP_HEIGHT_MM) under a compact header, on one page.
        $config['format'] = 'A4-L';
        $config['orientation'] = 'L';
        foreach (['margin_left', 'margin_right', 'margin_top', 'margin_bottom'] as $margin) {
            $config[$margin] = self::MARGIN_MM;
        }
        $mpdf = new Mpdf($config);
        $mpdf->SetTitle('Informe ECG ' . $study->reportId);
        if ($study->jpeg !== null) {
            $mpdf->imageVars['ecgstrip'] = $study->jpeg;
        }
        $mpdf->WriteHTML($this->html($study, $patientName, $patientId));
        return $mpdf->Output('', 'S');
    }

    /** HTML of the page; every value is escaped. Header fits in about 30 mm above the strip. */
    public function html(EcgStudy $study, string $patientName, string $patientId): string
    {
        $pairs = [
            ['Paciente', trim($patientName . ($patientId !== '' ? ' · ID ' . $patientId : '')),
                'Fecha y hora del registro', self::formatDate($study->effective)],
            ['Dispositivo', $study->deviceText,
                'Frecuencia cardiaca', $study->heartRate !== null ? self::formatNumber($study->heartRate) . ' /min' : ''],
            ['Resultado del dispositivo', $study->interpretation, 'Identificador del informe', $study->reportId],
        ];
        $label = 'padding:1px 8px 1px 0;color:#555;white-space:nowrap';
        $html = '<div style="font-size:13pt;font-weight:bold">Informe ECG</div>'
            . '<div style="font-size:7pt;color:#555;margin-bottom:2mm">DiagnosticReport · categoría EC Electrocardiac (HL7 v2-0074)'
            . ' · LOINC 11524-6 EKG study' . ($study->description !== '' ? ' · ' . self::e($study->description) : '') . '</div>'
            . '<table style="font-size:8pt;border-collapse:collapse;width:100%">';
        foreach ($pairs as [$l1, $v1, $l2, $v2]) {
            $html .= '<tr><td style="' . $label . '">' . self::e($l1) . '</td><td style="padding:1px 16px 1px 0">' . self::e($v1)
                . '</td><td style="' . $label . '">' . self::e($l2) . '</td><td>' . self::e($v2) . '</td></tr>';
        }
        if ($study->conclusion !== '') {
            $html .= '<tr><td style="' . $label . '">Conclusión</td><td colspan="3">' . self::e($study->conclusion) . '</td></tr>';
        }
        $html .= '</table>';
        return $html . ($study->jpeg !== null
            ? '<div style="margin-top:2mm"><img src="var:ecgstrip" style="width:' . self::STRIP_WIDTH_MM . 'mm;height:'
                . self::STRIP_HEIGHT_MM . 'mm"/></div>'
            : '<p style="margin-top:4mm"><b>La tira de ritmo no se recibió con este informe.</b></p>');
    }

    /** ISO 8601 date-time as dd/mm/yyyy hh:mm with its UTC offset; the input when it does not parse. */
    public static function formatDate(string $iso): string
    {
        if ($iso === '') {
            return '';
        }
        try {
            return (new \DateTimeImmutable($iso))->format('d/m/Y H:i (P)');
        } catch (\Exception) {
            return $iso;
        }
    }

    private static function formatNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
