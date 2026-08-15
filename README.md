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


### Tablas relacionadas en OpenEMR

- `form`
- `form_encounter`
- `form_vitals`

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
* redirect_uri: `com.example.prototype:/oauth2redirect` 
* json Web Key Set: []



## Contribuciones

Si deseas contribuir:

- Crea un fork y un branch con tu cambio.
- Abre un pull request describiendo la modificación y pruebas realizadas.

## Autores

- Alejandro Medina <amedina@cens.cl>

## Licencia

GPL. Consulta el archivo `LICENSE` en la raíz del proyecto OpenEMR.

