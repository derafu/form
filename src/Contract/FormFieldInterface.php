<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Contract;

use Derafu\Form\Contract\Schema\PropertySchemaInterface;
use Derafu\Form\Contract\UiSchema\ControlInterface;
use Derafu\Form\Contract\Widget\WidgetInterface;
use JsonSerializable;

/**
 * Represents a field within a form.
 *
 * A form field connects a schema property (data definition) with a UI element
 * (visual representation), creating a complete field that can be rendered and
 * processed.
 */
interface FormFieldInterface extends JsonSerializable
{
    /**
     * Gets the property associated with this field.
     *
     * @return PropertySchemaInterface The property that defines the data
     * structure and validation rules for this field.
     */
    public function getProperty(): PropertySchemaInterface;

    /**
     * Gets the control associated with this field.
     *
     * @return ControlInterface The control that defines how the field should be
     * visually represented.
     */
    public function getControl(): ControlInterface;

    /**
     * Gets the widget associated with this field.
     *
     * @return WidgetInterface The widget that defines how the field should be
     * visually represented.
     */
    public function getWidget(): WidgetInterface;

    /**
     * Sets the widget associated with this field.
     *
     * @param WidgetInterface $widget The widget associated with this field.
     * @return static The current instance.
     */
    public function setWidget(WidgetInterface $widget): static;

    /**
     * Gets the name for the field.
     *
     * @return string The name for the field.
     */
    public function getName(): string;

    /**
     * Sets the name pattern for the field.
     *
     * @param string $pattern The name pattern for the field.
     * @return static The current instance.
     */
    public function setNamePattern(string $pattern): static;

    /**
     * Checks if the field is required.
     *
     * @return bool True if the field is required, false otherwise.
     */
    public function isRequired(): bool;

    /**
     * Sets the required state of the field.
     *
     * @param bool $required True if the field is required, false otherwise.
     * @return static The current instance.
     */
    public function setRequired(bool $required = true): static;

    /**
     * Checks if the browser must ask for the field when it is required.
     *
     * It is the field that says it, so a widget that is rendered alone does
     * not need to know the form: the form that has the field decides it.
     *
     * @return bool True if the control has the native `required`, false if it
     * only says that it is required (`aria-required`).
     */
    public function isNativeRequired(): bool;

    /**
     * Sets if the browser must ask for the field when it is required.
     *
     * @param bool $nativeRequired True to ask for it with the native `required`.
     * @return static The current instance.
     */
    public function setNativeRequired(bool $nativeRequired = true): static;

    /**
     * Checks if the label of the field hides the asterisk of the required
     * fields.
     *
     * @return bool True if the asterisk is hidden, false if it is shown.
     */
    public function isRequiredAsteriskHidden(): bool;

    /**
     * Sets if the label of the field hides the asterisk of the required fields.
     *
     * @param bool $hidden True to hide the asterisk.
     * @return static The current instance.
     */
    public function setRequiredAsteriskHidden(bool $hidden = true): static;

    /**
     * Checks if the field has been rendered.
     *
     * @return bool True if the field has been rendered, false otherwise.
     */
    public function isRendered(): bool;

    /**
     * Sets the rendered state of the field.
     *
     * @param bool $rendered True if the field has been rendered, false otherwise.
     * @return static The current instance.
     */
    public function setRendered(bool $rendered = true): static;

    /**
     * Gets the data for the field.
     *
     * @return mixed The data for the field.
     */
    public function getData(): mixed;

    /**
     * Sets the data for the field.
     *
     * @param mixed $data The data for the field.
     * @return static The current instance.
     */
    public function setData(mixed $data): static;

    /**
     * Gets the errors for the field.
     *
     * @return array<string> The errors for the field.
     */
    public function getErrors(): array;

    /**
     * Sets the errors for the field.
     *
     * @param array<string> $errors The errors for the field.
     * @return static The current instance.
     */
    public function setErrors(array $errors): static;

    /**
     * Gets the errors of the values inside the field (the items of an
     * array, and what they have), by their path in the field (`2`, `0.tag`).
     *
     * @return array<array-key, array<string>> The errors, by path.
     */
    public function getItemErrors(): array;

    /**
     * Sets the errors of the values inside the field.
     *
     * @param array<array-key, array<string>> $errors The errors, by path in the
     * field.
     * @return static The current instance.
     */
    public function setItemErrors(array $errors): static;

    /**
     * Checks if the field is valid.
     *
     * @return bool True if the field has no errors, neither its own nor of the
     * values inside it, false otherwise.
     */
    public function isValid(): bool;

    /**
     * Converts the FormField to an array representation.
     *
     * @return array<string, mixed> The complete form field as an array.
     */
    public function toArray(): array;

    /**
     * Converts the FormField to a JSON representation.
     *
     * @return string
     */
    public function toJson(): string;
}
