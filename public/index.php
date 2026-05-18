<?php
/**
 * AQUI NO FUNCIONA EL GENERAR IPS -------------------------------------------------
 * @package   OpenEMR
 * @link      http://www.open-emr.org
 */

require_once "../../../../globals.php";
use OpenEMR\Modules\ModuleIPS\Bootstrap;
use OpenEMR\Common\Csrf\CsrfUtils;
use OpenEMR\Core\Header;

$bootstrap = new Bootstrap($GLOBALS['kernel']->getEventDispatcher());
$globalsConfig = $bootstrap->getGlobalConfig();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Patient List</title>
    <?php Header::setupHeader(['datatables', 'datatables-colreorder', 'datatables-dt', 'datatables-bs']); ?>

<script>

// ------------------------------
// Generar IPS con rango de fechas
// ------------------------------
let selectedPatientId = null;

function abrirModalRangoFecha(pubpid) {
    selectedPatientId = pubpid || null;
    $('#dateRangeModal').modal('show');
}

function generarIPSConRango(pubpid, startDate, endDate, resources) {
    let paciente = window._lastIPSdataArray.find(obj => obj.pubpid == pubpid);
    if (!paciente) return alert("Patient not found");
    let patientUUID = paciente.uuid;
    let resourceParams = resources.map(r => `resources[]=${encodeURIComponent(r)}`).join('&');
    const url = `../../../../../apis/default/api/ips-generator/${patientUUID}/$summary?startDate=${encodeURIComponent(startDate)}&endDate=${encodeURIComponent(endDate)}&${resourceParams}`;
    $.ajax({
        type: 'GET',
        url: url,
        dataType: 'json',
        headers: {
            'apicsrftoken': <?php echo js_escape(CsrfUtils::collectCsrfToken('api')); ?>
        },
        success: function (fhirData) {
            $("#ipsJsonOutput").text(JSON.stringify(fhirData, null, 2));
            $("#ipsModal").modal('show');
        },
        error: function (xhr) {
            console.error('Error al obtener FHIR Summary:', xhr.responseText);
            $("#ipsJsonOutput").text(xhr.responseText);
            $("#ipsModal").modal('show');
        }
    });
}

// Manejar el envío del formulario de rango de fecha y generar IPS para el paciente seleccionado
$(document).ready(function() {
    $("[data-target='#dateRangeModal']").on('click', function(e) {
        selectedPatientId = null;
    });

    $('#dateRangeForm').on('submit', function(e) {
        e.preventDefault();
        const startDate = $('#startDate').val();
        const endDate = $('#endDate').val();
        $('#dateRangeModal').modal('hide');

        // Si hay paciente seleccionado, generar IPS para ese paciente
        if (selectedPatientId) {
            generarIPSConRango(selectedPatientId, startDate, endDate, resources = [
                $('#activeProblems').is(':checked') ? 'activeProblems' : null,
                $('#inactiveProblems').is(':checked') ? 'inactiveProblems' : null,
                $('#laboratoryResults').is(':checked') ? 'laboratoryResults' : null,
                $('#immunizations').is(':checked') ? 'immunizations' : null,
                $('#medications').is(':checked') ? 'medications' : null,
                $('#allergies').is(':checked') ? 'allergies' : null
            ].filter(Boolean));
        } else {
            // Si no, mostrar mensaje o lógica global
            alert('Seleccione un paciente para generar IPS con rango de fechas.');
        }
    });
});


// ------------------------------
// DATATABLES — DynamicFinder SIEMPRE
// ------------------------------
$(function () {

    $('#objectDataTable').DataTable({
        serverSide: true,
        processing: true,
        pageLength: 10,
        lengthChange: false,
        info: false,
        pagingType: 'simple',
        searching: true,
        ordering: false,

        ajax: function (data, callback, settings) {

            const offset = data.start;
            const count = data.length;
            const searchValue = data.search.value?.trim() || "";

            const encodedKeyword = encodeURIComponent(searchValue);

            // ------------------------------
            // ÚNICA URL — SIEMPRE Dynamic Finder
            // ------------------------------
            const url =
                "../../../../../interface/modules/custom_modules/oe-module-ips/public/custom_dynamic_finder_ajax.php"
                + "?sSearch=" + encodedKeyword
                + "&iColumns=4"
                + "&sColumns=pubpid%2Cfname%2Clname%2Cuuid"
                + "&iDisplayStart=" + offset
                + "&iDisplayLength=" + count
                + "&mDataProp_0=0&mDataProp_1=1&mDataProp_2=2"
                + "&bSearchable_0=true&bSearchable_1=true&bSearchable_2=true"
                + "&bSortable_0=true&bSortable_1=true&bSortable_2=true"
                + "&bRegex=true"

                // 🔥 ORDENAR POR COLUMNA 0 (pubpid) ASCENDENTE ✔
                + "&iSortCol_0=0"
                + "&sSortDir_0=asc"
                + "&iSortingCols=0";


            console.log("[Dynamic Finder] URL ejecutada:", url);

            $.ajax({
                type: 'GET',
                url: url,
                dataType: 'json',

                success: function (finderData) {
                    console.log("[Dynamic Finder Responsess]", finderData);

                    // DynamicFinder: r[0]=pubpid, r[1]=fname, r[2]=lname
                    const rows = (finderData.aaData || []).map(r => {
                        const id = r[0] ?? "";
                        return {
                            pubpid: id,
                            fname: r[1] ?? "",
                            lname: r[2] ?? "",
                            uuid: r[3] ?? ""
                        
                        };
                    });
                    rows.sort((a, b) => a.pubpid.localeCompare(b.pubpid, undefined, { numeric: true }));

                    // Guardar para generar IPS
                    window._lastIPSdataArray = rows;

                    const dtRows = rows.map(obj => [
                        obj.pubpid,
                        obj.fname,
                        obj.lname,
                        '<button class="btn btn-success btn-sm" onclick="abrirModalRangoFecha(\'' + obj.pubpid + '\')">Generar IPS</button>'
                    ]);

                    callback({
                        draw: data.draw,
                        recordsTotal: finderData.iTotalRecords,
                        recordsFiltered: finderData.iTotalDisplayRecords,
                        data: dtRows
                    });
                },

                error: function (xhr) {
                    console.error("Dynamic Finder error:", xhr.responseText);
                    callback({
                        draw: data.draw,
                        data: [],
                        recordsTotal: 0,
                        recordsFiltered: 0
                    });
                }
            });

        },

        language: {
            search: "Search:",
            paginate: { previous: "Prev", next: "Next" },
            zeroRecords: "Nothing found - sorry",
        }
    });
});
const copyCode = async () => {
    try {
        // Get the pre element by its ID
        const codeElement = document.getElementById('ipsJsonOutput');
        // Extract the text content, removing leading/trailing whitespace
        const textToCopy = codeElement.textContent || codeElement.innerText;
        
        // Use the Clipboard API to write the text
        await navigator.clipboard.writeText(textToCopy.trim());
        
        console.log('Code copied to clipboard!');
        // Optional: Provide visual feedback to the user
        // alert('Code copied!'); 

    } catch (err) {
        console.error('Failed to copy code: ', err);
        // Fallback for older browsers if needed
        // execCommand('copy') is an older method
    }
};
</script>
</head>
<body class="container mt-4">

    <h4 class="mb-3">Patients (IPS Generator)</h4>

        <!-- Modal para capturar rango de fecha -->
        <div class="modal fade" id="dateRangeModal" tabindex="-1" aria-labelledby="dateRangeModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="dateRangeModalLabel">Seleccionar rango de fecha</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form id="dateRangeForm">
                        <div class="modal-body">
                            <div class="form-group">
                                <label for="startDate">Fecha inicio</label>
                                <input type="date" class="form-control" id="startDate" name="startDate" required>
                            </div>
                            <div class="form-group">
                                <label for="endDate">Fecha fin</label>
                                <input type="date" class="form-control" id="endDate" name="endDate" required>
                            </div>
                            <hr>
                            <label>Recursos a incluir:</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="activeProblems" name="resources" value="activeProblems" checked>
                                <label class="form-check-label" for="activeProblems">Active Problems</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="inactiveProblems" name="resources" value="inactiveProblems" checked>
                                <label class="form-check-label" for="inactiveProblems">Inactive Problems</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="laboratoryResults" name="resources" value="laboratoryResults" checked>
                                <label class="form-check-label" for="laboratoryResults">Laboratory Results</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="immunizations" name="resources" value="immunizations" checked>
                                <label class="form-check-label" for="immunizations">Immunizations</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="medications" name="resources" value="medications" checked>
                                <label class="form-check-label" for="medications">Medications</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="allergies" name="resources" value="allergies" checked>
                                <label class="form-check-label" for="allergies">Allergies and Adverse Reactions</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="submit" class="btn btn-success">Generar IPS</button>
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <div id="ajaxapi" class="mb-4 p-2 border rounded bg-light">
        <table id="objectDataTable" class="table table-bordered table-striped table-sm">
            <thead style="background-color: #e0e0e0;">
                <tr>
                    <th>ID</th>
                    <th>First Name</th>
                    <th>Last Name</th>
                    <th>IPS</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <!-- Modal -->
<div class="modal fade" id="ipsModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header d-flex justify-content-between align-items-center">
        <h5 class="modal-title mb-0">IPS Document (FHIR Bundle)</h5>
        <div>
          <button type="button" class="btn btn-primary me-2" onclick="copyCode()" id="copyIpsBtn">Copy</button>
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
      </div>
      <div class="modal-body">
        <pre id="ipsJsonOutput" style="white-space: pre-wrap;"></pre>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary me-2" onclick="copyCode()" id="copyIpsBtn">Copy</button>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

</body>
</html>
