<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Renderer\Widget;

use Derafu\Array\ArrayReader;
use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\Renderer\FormRendererInterface;
use Derafu\Form\Contract\Renderer\WidgetRendererInterface;
use Derafu\Form\Contract\Schema\ArraySchemaInterface;
use Derafu\Form\Contract\Schema\ObjectSchemaInterface;
use Derafu\Form\Contract\Schema\PropertySchemaInterface;
use Derafu\Form\Contract\UiSchema\ControlInterface;
use Derafu\Form\Contract\UiSchema\FormUiSchemaInterface;
use Derafu\Form\Data\FormData;
use Derafu\Form\Factory\FormUiSchemaFactory;
use Derafu\Form\Form;
use Derafu\Form\Schema\FormSchema;
use Derafu\Form\Translation\FormTranslationResourceProvider;
use Derafu\Form\UiSchema\Control;
use Derafu\Form\UiSchema\VerticalLayout;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException as InvalidArgumentException;
use Derafu\Translation\MessageTranslator;
use Derafu\Value\ValueType;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Renderer for collection widgets (array of objects).
 *
 * Supports two rendering modes:
 * - Simple: all detail elements are direct Controls → table-like layout with
 *   a header row and compact widget-only rows.
 * - Complex: detail contains nested layouts → bordered block rows with the
 *   full sub-form rendered inside each.
 *
 * The buttons that add and remove rows have names in the language of the
 * translator.
 */
final class CollectionWidgetRenderer implements WidgetRendererInterface
{
    /**
     * The translator of the texts of the package.
     */
    private readonly MessageTranslator $translator;

    /**
     * Constructor.
     *
     * @param TranslatorInterface|null $translator The translator of the names
     * of the buttons, or `null` for English.
     * @param string|null $locale The locale of the names, or `null` for the
     * one of the translator.
     */
    public function __construct(?TranslatorInterface $translator = null, ?string $locale = null)
    {
        $this->translator = new MessageTranslator($translator, FormTranslationResourceProvider::TEXTS_DOMAIN, $locale);
    }

    /**
     * The name of the value of a row whose item is not an object (a text, a
     * number, a list): the row is drawn as an object with only that value.
     */
    private const VALUE = 'value';

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function render(
        FormFieldInterface $field,
        array $options = []
    ): string {
        $formRenderer = $options['renderer'] ?? null;
        if (!$formRenderer instanceof FormRendererInterface) {
            throw new InvalidArgumentException(
                'The "renderer" option in CollectionWidgetRenderer must be an instance of FormRendererInterface.'
            );
        }

        $property = $field->getProperty();
        if (!$property instanceof ArraySchemaInterface) {
            throw new InvalidArgumentException(
                'CollectionWidgetRenderer requires an ArraySchemaInterface property.'
            );
        }

        // Each item is drawn with the schema of the items: an array without
        // items has none.
        $itemsSchema = $property->getItems() ?? throw new InvalidArgumentException([
            'The collection "{name}" needs the schema of its items: the array has no "items".',
            'name' => $field->getName(),
        ]);
        $controlOptions = $field->getControl()->getOptions();

        $detail = ArrayReader::fromArray($controlOptions)->getMap('detail');
        $detailUiSchema = $detail !== null
            ? FormUiSchemaFactory::create($detail)
            : $this->buildDefaultDetail($itemsSchema);

        $rows = $field->getData() ?? [];
        if (!is_array($rows)) {
            $rows = [];
        }

        // An item that is not an object is the only value of its row.
        if (!$this->hasObjectRows($itemsSchema)) {
            $rows = array_map(static fn (mixed $row): array => [self::VALUE => $row], $rows);
        }

        $fieldName = $field->getName();
        $controls = $this->simpleDetailControls($detailUiSchema);

        if ($controls !== null) {
            $headers = $this->extractHeaders($itemsSchema, $controls);
            $renderedRows = [];
            foreach ($rows as $i => $rowData) {
                $renderedRows[] = $this->renderSimpleRow(
                    $formRenderer,
                    $itemsSchema,
                    $detailUiSchema,
                    $controls,
                    ValueType::map()->parse(
                        is_array($rowData) ? $rowData : [],
                        path: $fieldName . '[' . $i . ']',
                        source: 'collection row'
                    ),
                    $fieldName,
                    $i,
                    $field->getItemErrors()
                );
            }
            $templateRow = $this->renderSimpleRow(
                $formRenderer,
                $itemsSchema,
                $detailUiSchema,
                $controls,
                [],
                $fieldName,
                '__INDEX__'
            );
        } else {
            $headers = [];
            $renderedRows = [];
            foreach ($rows as $i => $rowData) {
                $renderedRows[] = $this->renderRow(
                    $formRenderer,
                    $itemsSchema,
                    $detailUiSchema,
                    $rowData,
                    $fieldName,
                    $i,
                    $field->getItemErrors()
                );
            }
            $templateRow = $this->renderRow(
                $formRenderer,
                $itemsSchema,
                $detailUiSchema,
                [],
                $fieldName,
                '__INDEX__'
            );
        }

        return $formRenderer->getRenderer()->render('form/widget/collection', [
            'field' => $field,
            'field_name' => $fieldName,
            'rows' => $renderedRows,
            'template_row' => $templateRow,
            'is_simple' => $controls !== null,
            'headers' => $headers,
            'options' => $options,
            'add_label' => $this->translator->trans('Add row'),
            'remove_label' => $this->translator->trans('Remove row'),
        ]);
    }

    /**
     * Builds a sub-form for a single row and applies the name pattern.
     *
     * @param array<string, mixed> $rowData
     * @param array<array-key, array<string>> $itemErrors The errors of the
     * items of the collection, by their path in it.
     */
    private function buildSubForm(
        PropertySchemaInterface $itemsSchema,
        FormUiSchemaInterface $detailUiSchema,
        array $rowData,
        string $fieldName,
        int|string $index,
        array $itemErrors = []
    ): Form {
        $objectRows = $this->hasObjectRows($itemsSchema);
        $schema = FormSchema::fromArray(
            $objectRows
            ? $itemsSchema->toArray()
            : ['type' => 'object', 'properties' => [self::VALUE => $itemsSchema->toArray()]]
        );

        // The errors of the row. In a row of an object, the ones of the row
        // itself are errors of its form as a whole, and the ones of its values
        // are errors of its fields. In a row of another item, they are the
        // errors of its only value.
        $rowErrors = [];
        $valueErrors = [];
        foreach ($itemErrors as $path => $errors) {
            $path = (string) $path;
            if ($path === (string) $index) {
                if ($objectRows) {
                    array_push($rowErrors, ...$errors);
                } else {
                    $valueErrors[self::VALUE] = $errors;
                }
            } elseif (str_starts_with($path, $index . '.')) {
                $rest = substr($path, strlen((string) $index) + 1);
                $valueErrors[$objectRows ? $rest : self::VALUE . '.' . $rest] = $errors;
            }
        }

        $subForm = new Form(
            schema: $schema,
            uischema: $detailUiSchema,
            data: $rowData ? FormData::fromArray($rowData) : null,
            errors: $valueErrors,
            formErrors: $rowErrors,
        );

        // The value of a row that is not an object is the item itself.
        $namePattern = $objectRows
            ? $fieldName . '[' . $index . '][%s]'
            : $fieldName . '[' . $index . ']';
        foreach ($subForm->getFields() as $subField) {
            $subField->setNamePattern($namePattern);
        }

        return $subForm;
    }

    /**
     * Renders a complex row as a full sub-form (block mode), with the errors
     * of the row and of its fields.
     *
     * @param array<array-key, array<string>> $itemErrors The errors of the
     * items of the collection, by their path in it.
     */
    private function renderRow(
        FormRendererInterface $formRenderer,
        PropertySchemaInterface $itemsSchema,
        FormUiSchemaInterface $detailUiSchema,
        mixed $rowData,
        string $fieldName,
        int|string $index,
        array $itemErrors = []
    ): string {
        if (is_string($rowData)) {
            $rowData = json_decode($rowData, true) ?? [];
        }
        if (!is_array($rowData)) {
            $rowData = [];
        }

        $subForm = $this->buildSubForm(
            $itemsSchema,
            $detailUiSchema,
            ValueType::map()->parse(
                $rowData,
                path: $fieldName . '[' . $index . ']',
                source: 'collection row'
            ),
            $fieldName,
            $index,
            $itemErrors
        );

        return $formRenderer->renderGlobalErrors($subForm)
            . $formRenderer->renderElement(
                $subForm->getUiSchema(),
                $subForm,
                ['floating_labels' => false]
            );
    }

    /**
     * Renders a simple row as an array of widget HTML strings (table mode),
     * each one with the errors of its field, and the errors of the row.
     *
     * @param list<ControlInterface> $controls The controls of the detail.
     * @param array<string, mixed> $rowData
     * @param array<array-key, array<string>> $itemErrors The errors of the
     * items of the collection, by their path in it.
     * @return array{widgets: list<string>, errors: string}
     */
    private function renderSimpleRow(
        FormRendererInterface $formRenderer,
        PropertySchemaInterface $itemsSchema,
        FormUiSchemaInterface $detailUiSchema,
        array $controls,
        array $rowData,
        string $fieldName,
        int|string $index,
        array $itemErrors = []
    ): array {
        $subForm = $this->buildSubForm(
            $itemsSchema,
            $detailUiSchema,
            $rowData,
            $fieldName,
            $index,
            $itemErrors
        );

        // Each widget with the errors of its field below it.
        $widgets = [];
        foreach ($controls as $control) {
            $html = $formRenderer->renderElement(
                $control,
                $subForm,
                ['render_mode' => 'widget']
            );
            // The errors of the items that the widget of the field renders
            // next to each item are not among its errors.
            $subField = $subForm->getField($control->getPropertyName());
            if ($subField !== null) {
                $errors = trim($formRenderer->renderErrors($subField));
                if ($errors !== '') {
                    $html .= '<div class="invalid-feedback d-block">'
                        . $errors
                        . '</div>';
                }
            }
            $widgets[] = $html;
        }

        return [
            'widgets' => $widgets,
            'errors' => $formRenderer->renderGlobalErrors($subForm),
        ];
    }

    /**
     * Gives the controls of the detail when all its elements are direct
     * controls (no nested layouts), or `null` when one of them is not.
     *
     * @return list<ControlInterface>|null
     */
    private function simpleDetailControls(FormUiSchemaInterface $detailUiSchema): ?array
    {
        $controls = [];
        foreach ($detailUiSchema->getElements() as $element) {
            if (!$element instanceof ControlInterface) {
                return null;
            }
            $controls[] = $element;
        }

        return $controls;
    }

    /**
     * Extracts header labels from items schema in detail element order.
     *
     * @param list<ControlInterface> $controls The controls of the detail.
     * @return list<string>
     */
    private function extractHeaders(
        PropertySchemaInterface $itemsSchema,
        array $controls
    ): array {
        // A row of an item that is not an object has the title of its
        // items, if they have one.
        if (!$this->hasObjectRows($itemsSchema)) {
            $title = $itemsSchema->getTitle();

            return $title !== null ? [$title] : [];
        }

        $headers = [];
        foreach ($controls as $element) {
            $propName = $element->getPropertyName();
            $title = null;
            if ($itemsSchema instanceof ObjectSchemaInterface) {
                $title = $itemsSchema->getProperty($propName)?->getTitle();
            }
            $headers[] = $title ?? ucfirst($propName);
        }

        return $headers;
    }

    /**
     * Builds a default VerticalLayout detail from items schema properties.
     */
    private function buildDefaultDetail(PropertySchemaInterface $itemsSchema): FormUiSchemaInterface
    {
        $layout = new VerticalLayout();
        if (!$this->hasObjectRows($itemsSchema)) {
            $layout->addElement(Control::fromArray([
                'type' => 'Control',
                'scope' => '#/properties/' . self::VALUE,
            ]));
        } elseif ($itemsSchema instanceof ObjectSchemaInterface) {
            foreach (array_keys($itemsSchema->getProperties()) as $propName) {
                $layout->addElement(Control::fromArray([
                    'type' => 'Control',
                    'scope' => '#/properties/' . $propName,
                ]));
            }
        }

        return $layout;
    }

    /**
     * Whether the items are objects, each one drawn with its values. An
     * object without properties has no values to draw: it is the only value
     * of its row, a text with its JSON, as an object without properties is in
     * a field.
     */
    private function hasObjectRows(PropertySchemaInterface $itemsSchema): bool
    {
        return $itemsSchema instanceof ObjectSchemaInterface && $itemsSchema->getProperties() !== [];
    }
}
