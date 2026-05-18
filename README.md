# OpenEMR PC303 Module

PC303

## Desarrollo

- El módulo utiliza el sistema de logging de OpenEMR.
- Los logs se encuentran en `/var/log/openemr/` o el directorio configurado.

## Licencia

GPL Ver archivo LICENSE.

## Autor

- **Alejandro Medina** - [amedina@cens.cl](mailto:amedina@cens.cl)
- **Juan Francisco Añasco** - [jfanasco@cens.cl](mailto:jfanasco@cens.cl)


## Infomración para el desarrollo

### Requerimientos

* editar el archivo: /home/jano/Projects/PAIO/v8/openemr/src/Services/VitalsCalculatedService.php
* Comentar dos lineas del metodo 'saveCalculationRecord' para evitar problemas con variables de usuarios(revisar para proponer cambio a OpenEMR)

```php
        //$record['created_by'] ??= $this->getCurrentUserId();
        //$record['updated_by'] = $this->getCurrentUserId();
```

### Tablas Relacionadas del OpenEMR

form
form->encounter->form_encounter
form->form_name->Vitals
form->vitals->form_vitals