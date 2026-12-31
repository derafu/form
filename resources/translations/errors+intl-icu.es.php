<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

return [
    // Forms and loaders.
    'The form schema definition must be assigned if form data is not provided.' =>
        'La definición del esquema del formulario debe asignarse si no se entregan los datos del formulario.',
    'Invalid form name "{name}".' =>
        'Nombre de formulario inválido "{name}".',
    'Form definition "{name}" not found (extension "{extension}"). Searched in: {paths}' =>
        'No se encontró la definición del formulario "{name}" (extensión "{extension}"). Se buscó en: {paths}',
    'No loaders registered in ChainFormLoader.' =>
        'No hay cargadores registrados en ChainFormLoader.',
    'No loader could resolve form "{name}". Attempts: {attempts}' =>
        'Ningún cargador pudo resolver el formulario "{name}". Intentos: {attempts}',
    'Failed to parse JSON form file "{file}": {error}' =>
        'No se pudo interpretar el archivo JSON del formulario "{file}": {error}',
    'Form file "{file}" must decode to an array, got {type}.' =>
        'El archivo de formulario "{file}" debe decodificarse a un arreglo, se obtuvo {type}.',
    'Form file "{file}" must return a Closure or an array, got {type}.' =>
        'El archivo de formulario "{file}" debe retornar un Closure o un arreglo, se obtuvo {type}.',
    'YamlFormLoader requires "symfony/yaml". Run: composer require symfony/yaml' =>
        'YamlFormLoader requiere "symfony/yaml". Ejecuta: composer require symfony/yaml',
    'Failed to parse YAML form file "{file}": {error}' =>
        'No se pudo interpretar el archivo YAML del formulario "{file}": {error}',
    'Form file "{file}" must parse to an array, got {type}.' =>
        'El archivo de formulario "{file}" debe interpretarse como un arreglo, se obtuvo {type}.',

    // CSRF protection.
    'The form "{form}" is protected with a CSRF token, but there is no CSRF token manager. Register one, or turn the protection off with the option "csrf_protection" of the form.' =>
        'El formulario "{form}" está protegido con un token CSRF, pero no hay un gestor de tokens CSRF. Registra uno, o desactiva la protección con la opción "csrf_protection" del formulario.',
    'The form is not valid or has expired. Reload the page and try again.' =>
        'El formulario no es válido o ha expirado. Recarga la página e inténtalo de nuevo.',

    // Captcha.
    'The form "{form}" is protected with a captcha, but the application has none. Configure one (derafu/captcha has them: for example CAPTCHA_PROVIDER=altcha with CAPTCHA_SECRET_KEY, which needs no account), or turn the protection off with the option "captcha_protection" of the form.' =>
        'El formulario "{form}" está protegido con un captcha, pero la aplicación no tiene uno. Configura uno (derafu/captcha los tiene: por ejemplo CAPTCHA_PROVIDER=altcha con CAPTCHA_SECRET_KEY, que no necesita cuenta), o desactiva la protección con la opción "captcha_protection" del formulario.',
    'The captcha is not valid. Try again.' =>
        'El captcha no es válido. Inténtalo de nuevo.',
    'The captcha could not be verified. Try again in a moment.' =>
        'No se pudo verificar el captcha. Inténtalo de nuevo en un momento.',

    // Choices shorthand.
    'choices shorthand does not support nested scopes: "{scope}". Use oneOf directly in the schema for nested properties.' =>
        'El atajo choices no soporta scopes anidados: "{scope}". Usa oneOf directamente en el esquema para propiedades anidadas.',
    'choices shorthand: property "{name}" not found in schema (referenced by scope "{scope}").' =>
        'Atajo choices: no se encontró la propiedad "{name}" en el esquema (referenciada por el scope "{scope}").',
    'choices shorthand is not supported for type "{type}" (property "{name}"). Use oneOf directly in the schema to preserve numeric const values.' =>
        'El atajo choices no está soportado para el tipo "{type}" (propiedad "{name}"). Usa oneOf directamente en el esquema para conservar los valores const numéricos.',
    'choices shorthand: property "{name}" items already has oneOf defined. Remove either the choices shorthand or the items.oneOf.' =>
        'Atajo choices: los items de la propiedad "{name}" ya tienen oneOf definido. Quita el atajo choices o items.oneOf.',
    'choices shorthand: property "{name}" already has oneOf defined. Remove either the choices shorthand or the schema oneOf.' =>
        'Atajo choices: la propiedad "{name}" ya tiene oneOf definido. Quita el atajo choices o el oneOf del esquema.',

    // UI schema.
    'Invalid UI schema type: {type}. Valid types are: {types}.' =>
        'Tipo de esquema de UI inválido: {type}. Los tipos válidos son: {types}.',
    'Invalid UI schema element type: {type}. Valid types are: {types}.' =>
        'Tipo de elemento de esquema de UI inválido: {type}. Los tipos válidos son: {types}.',
    'Invalid scope format: {scope}. Expected format: #/properties/path/to/property' =>
        'Formato de scope inválido: {scope}. Formato esperado: #/properties/ruta/a/la/propiedad',
    'A UiSchemaRule definition requires an "effect" key.' =>
        'Una definición de UiSchemaRule requiere la clave "effect".',
    'A UiSchemaRule definition requires a "condition" key.' =>
        'Una definición de UiSchemaRule requiere la clave "condition".',
    'A UiSchemaCondition definition requires a "scope" key.' =>
        'Una definición de UiSchemaCondition requiere la clave "scope".',
    'A UiSchemaCondition definition requires a "schema" key.' =>
        'Una definición de UiSchemaCondition requiere la clave "schema".',
    'A UiSchemaCompositeCondition definition requires a "type" key.' =>
        'Una definición de UiSchemaCompositeCondition requiere la clave "type".',
    'A UiSchemaCompositeCondition definition requires a non-empty "conditions" array.' =>
        'Una definición de UiSchemaCompositeCondition requiere un arreglo "conditions" no vacío.',
    'The value or the title of a choice must be a string, a number or a boolean, {given} given.' =>
        'El valor o el título de una opción debe ser un string, un número o un booleano, se entregó {given}.',
    'The "{option}" option of the control "{scope}" is only for image controls.' =>
        'La opción "{option}" del control "{scope}" es solo de los controles de imagen.',
    'The "widget" option of the control "{scope}" must be a string, {given} given.' =>
        'La opción "widget" del control "{scope}" debe ser un string, se entregó {given}.',
    'The type "{type}" of the control "{scope}" is not a type of an input.' =>
        'El tipo "{type}" del control "{scope}" no es un tipo de input.',
    'Invalid PCRE pattern in rule condition: "{pattern}": {error}' =>
        'Patrón PCRE inválido en la condición de la regla: "{pattern}": {error}',

    // Schema guesser.
    'Cannot guess type for value of type {type}.' =>
        'No se puede deducir el tipo de un valor de tipo {type}.',

    // Renderers.
    'No renderers registered for form elements.' =>
        'No hay renderizadores registrados para los elementos del formulario.',
    'No renderers registered for form widgets.' =>
        'No hay renderizadores registrados para los widgets del formulario.',
    'Element must be an instance of {expected} in CategorizationRenderer, {given} given.' =>
        'El elemento debe ser una instancia de {expected} en CategorizationRenderer, se entregó {given}.',
    'Element must be an instance of {expected} in ControlRenderer, {given} given.' =>
        'El elemento debe ser una instancia de {expected} en ControlRenderer, se entregó {given}.',
    'Element must be an instance of {expected} in GroupRenderer, {given} given.' =>
        'El elemento debe ser una instancia de {expected} en GroupRenderer, se entregó {given}.',
    'Element must be an instance of {expected} in HorizontalLayoutRenderer, {given} given.' =>
        'El elemento debe ser una instancia de {expected} en HorizontalLayoutRenderer, se entregó {given}.',
    'Element must be an instance of {expected} in LabelRenderer, {given} given.' =>
        'El elemento debe ser una instancia de {expected} en LabelRenderer, se entregó {given}.',
    'Element must be an instance of {expected} in VerticalLayoutRenderer, {given} given.' =>
        'El elemento debe ser una instancia de {expected} en VerticalLayoutRenderer, se entregó {given}.',
    'The "renderer" in GroupRenderer must be an instance of FormRenderer.' =>
        'El "renderer" en GroupRenderer debe ser una instancia de FormRenderer.',
    'The "renderer" option in CategorizationRenderer must be an instance of FormRenderer.' =>
        'La opción "renderer" en CategorizationRenderer debe ser una instancia de FormRenderer.',
    'The "renderer" option in HorizontalLayoutRenderer must be an instance of FormRenderer.' =>
        'La opción "renderer" en HorizontalLayoutRenderer debe ser una instancia de FormRenderer.',
    'The "renderer" option in VerticalLayoutRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en VerticalLayoutRenderer debe ser una instancia de FormRendererInterface.',
    'The "renderer" option in ControlRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en ControlRenderer debe ser una instancia de FormRendererInterface.',
    'Field with property name "{name}" not found in form.' =>
        'No se encontró en el formulario el campo con nombre de propiedad "{name}".',
    'The "renderer" option in CheckboxWidgetRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en CheckboxWidgetRenderer debe ser una instancia de FormRendererInterface.',
    'CheckboxWidgetRenderer: No choices found for multiple checkbox field "{name}"' =>
        'CheckboxWidgetRenderer: no se encontraron opciones para el campo checkbox múltiple "{name}"',
    'The "renderer" option in CollectionWidgetRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en CollectionWidgetRenderer debe ser una instancia de FormRendererInterface.',
    'CollectionWidgetRenderer requires an ArraySchemaInterface property.' =>
        'CollectionWidgetRenderer requiere una propiedad ArraySchemaInterface.',
    'The collection "{name}" needs the schema of its items: the array has no "items".' =>
        'La colección "{name}" necesita el esquema de sus items: el array no tiene "items".',
    'The "{key}" of the field "{name}" must be greater than 0, {value} given.' =>
        'El "{key}" del campo "{name}" debe ser mayor que 0, se recibió {value}.',
    'The "renderer" option in InputWidgetRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en InputWidgetRenderer debe ser una instancia de FormRendererInterface.',
    'The "renderer" option in RadioWidgetRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en RadioWidgetRenderer debe ser una instancia de FormRendererInterface.',
    'The "renderer" option in SelectWidgetRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en SelectWidgetRenderer debe ser una instancia de FormRendererInterface.',
    'The "renderer" option in SliderWidgetRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en SliderWidgetRenderer debe ser una instancia de FormRendererInterface.',
    'The "renderer" option in ChipsWidgetRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en ChipsWidgetRenderer debe ser una instancia de FormRendererInterface.',
    'ChipsWidgetRenderer requires an ArraySchemaInterface property.' =>
        'ChipsWidgetRenderer requiere una propiedad ArraySchemaInterface.',
    'The "renderer" option in TextareaWidgetRenderer must be an instance of FormRendererInterface.' =>
        'La opción "renderer" en TextareaWidgetRenderer debe ser una instancia de FormRendererInterface.',
    'FormRules does not support offsetSet(). Use fill() to populate resolved rules.' =>
        'FormRules no soporta offsetSet(). Usa fill() para entregar las reglas resueltas.',
    'FormRules does not support offsetUnset().' =>
        'FormRules no soporta offsetUnset().',
    'Failed to read JSON form file "{file}".' =>
        'No se pudo leer el archivo JSON del formulario "{file}".',
    'The directory "{directory}" does not exist.' =>
        'El directorio "{directory}" no existe.',
    'The file "{file}" does not exist.' =>
        'El archivo "{file}" no existe.',
    'The file "{file}" is not a form definition (YAML, JSON or PHP).' =>
        'El archivo "{file}" no es una definición de formulario (YAML, JSON o PHP).',

    // Testing.
    'The extension of the forms needs the parameter "forms" with the directories of the definitions.' =>
        'La extensión de los formularios necesita el parámetro "forms" con los directorios de las definiciones.',
    'The directory of forms "{directory}" does not exist.' =>
        'El directorio de formularios "{directory}" no existe.',
    'The form "{form}" that is processed elsewhere is not in the directories of forms.' =>
        'El formulario "{form}" que se procesa en otra parte no está en los directorios de formularios.',
    'The record of forms must be an array, {type} given.' =>
        'El registro de formularios debe ser un arreglo, se recibió {type}.',
    'The key "{key}" of the record of forms must be a list.' =>
        'La clave "{key}" del registro de formularios debe ser una lista.',
    'The key "{key}" of the record of forms has a value that is not valid.' =>
        'La clave "{key}" del registro de formularios tiene un valor que no es válido.',
    'The record of forms "{file}" can not be written.' =>
        'No se puede escribir el registro de formularios "{file}".',
    'The record of forms "{file}" can not be read.' =>
        'No se puede leer el registro de formularios "{file}".',
    'The record of forms "{file}" is not valid JSON: {error}' =>
        'El registro de formularios "{file}" no es un JSON válido: {error}',
    'The directory of the records of forms "{directory}" can not be created.' =>
        'No se puede crear el directorio de los registros de formularios "{directory}".',
    'The configuration of PHPUnit "{file}" can not be read.' =>
        'No se puede leer la configuración de PHPUnit "{file}".',
    'The control "{scope}" has its choices in groups and the option "choice_groups" too: write only one of them.' =>
        'El control "{scope}" tiene sus opciones en grupos y también la opción "choice_groups": escribe solo una de ellas.',
    'The choice "{value}" of the control "{scope}" is in more than one group.' =>
        'La opción "{value}" del control "{scope}" está en más de un grupo.',
    'The choice "{value}" of the control "{scope}" is in no group.' =>
        'La opción "{value}" del control "{scope}" no está en ningún grupo.',
    'The group "{group}" of the control "{scope}" has the value "{value}", which is not one of its choices.' =>
        'El grupo "{group}" del control "{scope}" tiene el valor "{value}", que no es una de sus opciones.',
    'The group "{group}" of the control "{scope}" has no choices.' =>
        'El grupo "{group}" del control "{scope}" no tiene opciones.',
    'The option "search" of the control "{scope}" must be a boolean or an integer greater than 0, {type} given.' =>
        'La opción "search" del control "{scope}" debe ser un booleano o un entero mayor que 0, se entregó {type}.',
    'The control "{scope}" has its choices in groups, which only the widget of checkboxes draws.' =>
        'El control "{scope}" tiene sus opciones en grupos, que solo dibuja el widget de checkboxes.',
];
