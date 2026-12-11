# Módulo PC303 para OpenEMR

Este módulo extiende OpenEMR con funcionalidades específicas para la implementación PC303.

## Descripción

El módulo PC303 proporciona integraciones y utilidades necesarias en entornos que usan la solución PC303. Incluye mecanismos para guardar información de signos vitales implementando el procesamiento de un Bundle del tipo `transaction` con recursos FHIR R4 relacionados a signos vitales, utilizando la clase `EncounterService`, `VitalsService` y `VitalsCalculatedService` del proyecto OpenEMR.

## Requisitos

- OpenEMR 8.x (rama v8_0_0_3 compatible según pruebas internas).
- PHP 8.2+ (consistente con el proyecto OpenEMR).
- Acceso de escritura al directorio de logs de OpenEMR (por defecto `/var/log/openemr/`).

## Instalación

1. Copiar la carpeta del módulo a `interface/modules/custom_modules/oe-module-pc303` (ya está incluida en este repositorio).
2. En el panel de administración de OpenEMR, ir a `Modules` → `Manage Modules` y activar `Module PC303 v1.0.0`.
3. Verificar permisos de archivos y que el servidor web pueda escribir en el directorio de logs.
4. Habilitar "Enable FHIR API Extension" en la configuración del módulo para permitir el procesamiento de recursos FHIR relacionados a signos vitales.

## Configuración

Si necesita cambiar la ubicación de logs o parámetros, edite la configuración general de OpenEMR o el archivo de configuración del módulo (si se añade en futuras versiones).

## Uso

- Al activar el módulo, las funciones relacionadas con PC303 se integran automáticamente en el flujo de formularios y almacenamiento de información de signos vitales.

## Notas de desarrollo

- Los desarrolladores que trabajen con este módulo deben revisar `src/Services/VitalsCalculatedService.php` del proyecto OpenEMR cuando realicen pruebas locales/reales.
- Nota temporal (uso interno): en entornos donde las variables de usuario causan conflicto, se sugirió comentar las siguientes dos líneas en `saveCalculationRecord` durante pruebas, ya que se sospecha que el problema radica en la obtención del ID del usuario actual, lo que impide guardar los registros de signos vitales. Esto es solo para pruebas locales y no debe considerarse una solución definitiva. Se planea proponer un cambio upstream en OpenEMR si se confirma el problema.:

```php
//$record['created_by'] ??= $this->getCurrentUserId();
//$record['updated_by'] = $this->getCurrentUserId();
```

Esto es una medida temporal para entornos específicos y no debe considerarse una solución definitiva; la intención es proponer un cambio o parche upstream en OpenEMR si se confirma el problema.


## Electrocardiograma (ECG)

Cada ECG que envía PAIO-Diagnostics llega en el Bundle como un `DiagnosticReport` con categoría HL7 v2-0074 `EC` (Electrocardiac) y código LOINC 11524-6 (EKG study), junto con sus dos `Observation` (resultado del dispositivo y registro) y el `DocumentReference` con la tira de ritmo en JPEG.

Por cada informe el módulo:

1. Genera un PDF (el informe emitido, `DiagnosticReport.presentedForm`): paciente, fecha y hora, dispositivo, frecuencia cardiaca (LOINC 8867-4), resultado del dispositivo, conclusión y la tira de ritmo a escala real (25 mm/s, 10 mm/mV) en una página A4 horizontal.
2. Lo guarda en los Documentos del paciente, categoría **Electrocardiac** (en pantalla en español: "Electrocardiograma"), vinculado al encuentro creado para los signos vitales. El nombre del archivo es `<id del DiagnosticReport>.pdf`.
3. Si el mismo informe llega otra vez (reintento de la app), no crea un duplicado: responde `200 OK` con el documento ya guardado.

La categoría se crea sola con el primer ECG, bajo la raíz de Documentos, con el código `LOINC:11524-6` y la traducción al español. Son filas de datos; no se modifica el código de OpenEMR.

Como el ECG queda como PDF en Documentos, el módulo de interoperabilidad lo ofrece en su pantalla de publicación igual que cualquier otro PDF del paciente.

La respuesta es un Bundle `transaction-response` con una entrada por cada entrada recibida, en el mismo orden. Un error de formato responde `400` con un `OperationOutcome`; si un PDF no se puede guardar, responde `500` con un `OperationOutcome`.

Requisito del servidor: cada ECG agrega unos 1.25 MB al envío. `post_max_size` y `upload_max_filesize` de PHP deben admitir el Bundle completo.

### Pruebas

- `php tests/run.php`: pruebas sin base de datos (lectura del Bundle, contenido del PDF, respuesta).
- `php tests/ecg-integration.php <pid> <ruta-del-pdf>`: prueba contra una base de datos local, como el usuario del servidor web (`su -s /bin/sh apache -c '...'`). Agrega un documento real al paciente; usar solo en desarrollo.

### Tablas relacionadas en OpenEMR

- `form`
- `form_encounter`
- `form_vitals`
- `documents`, `categories_to_documents`, `categories` (ECG)

## Creación de clientes OAuth2 para pruebas

* Se debe crear en **Admin->System->API Clients->Register New App**
* El cliente a crear debe tener los siguientes scopes:
  * openid
  * profile
  * offline_access
  * api:oemr
  * api:fhir
  * fhirUser
  * launch
  * user/Observation.crs
  * user/Patient.rs
  * user/Device.crs
  * user/DocumentReference.crs
* Tipo de aplicación: Confidential (OpenEMR solo permite scopes `user/` a clientes confidenciales).
* redirect_uri: `org.paho.paio.diagnostics:/oauth2redirect` 
* json Web Key Set: []



## Contribuciones

Si deseas contribuir:

- Crea un fork y un branch con tu cambio.
- Abre un pull request describiendo la modificación y pruebas realizadas.

## Autores

- Alejandro Medina <amedina@cens.cl>

## Licencia

GPL. Consulta el archivo `LICENSE` en la raíz del proyecto OpenEMR.

