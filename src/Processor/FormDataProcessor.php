<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Processor;

use Derafu\DataProcessor\Contract\ProcessorInterface;
use Derafu\DataProcessor\Exception\ProcessorException;
use Derafu\DataProcessor\RuleSet;
use Derafu\DataProcessor\ValueObject\ProcessorContext;
use Derafu\Form\Contract\Captcha\CaptchaProviderInterface;
use Derafu\Form\Contract\Csrf\CsrfTokenManagerInterface;
use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Processor\FormDataProcessorInterface;
use Derafu\Form\Contract\Processor\FormRulesResolverInterface;
use Derafu\Form\Contract\Processor\UiSchemaRuleEvaluatorInterface;
use Derafu\Form\Contract\Rules\FormRulesInterface;
use Derafu\Form\Contract\Schema\ArraySchemaInterface;
use Derafu\Form\Contract\Schema\ObjectSchemaInterface;
use Derafu\Form\Contract\Schema\PropertySchemaInterface;
use Derafu\Form\Contract\UiSchema\ControlInterface;
use Derafu\Form\Contract\UiSchema\ElementsAwareInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaElementInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaRuleInterface;
use Derafu\Form\Data\FieldPath;
use Derafu\Form\Exception\CaptchaUnavailableException;
use Derafu\Translation\Contract\TranslatableInterface;
use Derafu\Translation\Exception\Core\TranslatableLogicException as LogicException;
use Derafu\Translation\MessageTranslator;
use Derafu\Translation\TranslatableMessage;
use Derafu\Value\ValueInspector;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

/**
 * Service to process form data using form definitions and data processor rules.
 */
final class FormDataProcessor implements FormDataProcessorInterface
{
    /**
     * The translator of the messages of the processing.
     */
    private readonly MessageTranslator $translator;

    /**
     * Constructor.
     *
     * @param FormRulesResolverInterface $resolver The resolver that derives and
     * merges all processing rules for the form fields.
     * @param ProcessorInterface $processor The processor to process the data
     * using Derafu\DataProcessor.
     * @param UiSchemaRuleEvaluatorInterface $evaluator The evaluator that
     * determines whether a field is active given the submitted data and the
     * field's UI schema rule. Defaults to a plain UiSchemaRuleEvaluator so
     * that existing call sites that instantiate FormDataProcessor directly
     * (e.g., tests) do not need to change.
     * @param TranslatorInterface|null $translator Optional translator used to
     * translate processing errors that implement TranslatableInterface (e.g.
     * Derafu\DataProcessor's ValidationException). When null, the message of
     * the exception is used, in English.
     * @param string|null $locale The locale to translate error messages to, or
     * `null` for the one of the translator.
     * @param CsrfTokenManagerInterface|null $csrfTokenManager Checks the CSRF
     * token of the forms that are protected (see FormInterface::isCsrfProtected()).
     * A form that is protected can not be processed without it.
     * @param CaptchaProviderInterface|null $captchaProvider Checks the captcha
     * of the forms that are protected with it (see
     * FormInterface::isCaptchaProtected()). A form that is protected can not be
     * processed without it, unless the application decided not to have one.
     */
    public function __construct(
        private readonly FormRulesResolverInterface $resolver,
        private readonly ProcessorInterface $processor,
        private readonly UiSchemaRuleEvaluatorInterface $evaluator = new UiSchemaRuleEvaluator(),
        ?TranslatorInterface $translator = null,
        private readonly ?string $locale = null,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager = null,
        private readonly ?CaptchaProviderInterface $captchaProvider = null,
    ) {
        $this->translator = new MessageTranslator($translator);
    }

    /**
     * {@inheritDoc}
     */
    public function withContext(ProcessorContext $context): static
    {
        return clone($this, ['processor' => $this->processor->withContext($context)]);
    }

    /**
     * {@inheritDoc}
     */
    public function process(FormInterface $form, array $data = []): ProcessResult
    {
        // If no data is provided, get it from the request.
        if (empty($data)) {
            // The data should never be empty. It's the responsibility of the
            // caller to provide the data. This solution is a workaround to
            // avoid the need to pass the request to the processor in some
            // cases, but it's not a good solution neither recommended.
            $data = array_merge($_POST, $_FILES);
        }

        $processedData = [];
        $errors = [];
        $failedRules = [];
        $formErrors = [];
        $isValid = true;

        // The CSRF token is not data of the form: it is checked and it is not
        // part of what is processed.
        if ($form->isCsrfProtected()) {
            $csrfTokenManager = $this->csrfTokenManager ?? throw new LogicException([
                'The form "{form}" is protected with a CSRF token, but there is no CSRF token manager. Register one, or turn the protection off with the option "csrf_protection" of the form.',
                'form' => $form->getCsrfTokenId(),
            ]);

            $csrfField = $form->getCsrfFieldName();
            $token = $data[$csrfField] ?? null;
            unset($data[$csrfField]);

            if (!is_string($token) || !$csrfTokenManager->isValid($form->getCsrfTokenId(), $token)) {
                $formErrors[] = $this->translated(new TranslatableMessage(
                    'The form is not valid or has expired. Reload the page and try again.',
                    [],
                    'errors'
                ));
                $isValid = false;
            }
        }

        // What the visitor solved of the captcha is not data of the form either:
        // it is taken out here (the raw data is what was sent) and it is checked
        // at the end, when the rest is valid, so the service is not asked about
        // a form that is not going to be accepted.
        $captchaProvider = null;
        $captchaResponse = null;
        if ($form->isCaptchaProtected() && !$this->captchaProvider?->isDisabled()) {
            $captchaProvider = $this->captchaProvider;
            if ($captchaProvider === null || !$captchaProvider->isAvailable()) {
                throw new LogicException([
                    'The form "{form}" is protected with a captcha, but the application has none. Configure one (derafu/captcha has them: for example CAPTCHA_PROVIDER=altcha with CAPTCHA_SECRET_KEY, which needs no account), or turn the protection off with the option "captcha_protection" of the form.',
                    'form' => $form->getId(),
                ]);
            }

            $captchaField = $captchaProvider->getResponseField();
            $captchaResponse = $data[$captchaField] ?? null;
            unset($data[$captchaField]);
        }

        // Tracks field names that were intentionally skipped due to an
        // inactive UiSchema rule. These must not be re-added by the
        // extra-fields loop below, even if they were submitted in $data.
        $skippedFields = [];

        // Resolve the complete, merged rules into the form's own FormRules instance.
        $this->resolver->resolve($form);

        // A read-only field is not what was sent: it is the value that the form
        // has (the same that was drawn), which is also the one that the rules
        // of the UI schema see.
        $readOnlyValues = [];
        foreach ($form->getFields() as $fieldName => $field) {
            if ($field->getProperty()->isReadOnly() === true) {
                $readOnlyValues[$fieldName] = $field->getData();
                unset($data[$fieldName]);
                $data = FieldPath::set($data, $fieldName, $readOnlyValues[$fieldName]);
            }
        }

        // The rules of the UI schema see each field as the browser does: what
        // was sent, of the type of the field, before the other rules change it.
        $ruleData = $this->valuesForTheRules($form, $data);
        $rulesOfTheFields = $this->rulesOfTheFields([$form->getUiSchema()]);

        // Process each field using the rules now stored in the form.
        foreach ($form->getFields() as $fieldName => $field) {
            // Skip fields whose UiSchema rules make them inactive given the
            // current submitted data. Inactive fields are not validated and
            // not included in the processed result.
            if (!$this->isFieldActive($rulesOfTheFields[$fieldName] ?? [], $ruleData)) {
                $skippedFields[$fieldName] = true;
                continue;
            }

            // A read-only field has no rules to apply: its value is not an
            // input of the visitor.
            if (array_key_exists($fieldName, $readOnlyValues)) {
                $processedData = FieldPath::set($processedData, $fieldName, $readOnlyValues[$fieldName]);
                continue;
            }

            $fieldValue = $this->sentValue(
                FieldPath::get($data, $fieldName),
                $form->getRules()[$fieldName]['cast'] ?? null
            );

            // Process the field value through all rules. The errors are
            // collected by path: the one of the field and the ones of the
            // values inside it (the items of an array).
            $processedData = FieldPath::set(
                $processedData,
                $fieldName,
                $this->processValue(
                    $fieldValue,
                    $field->getProperty(),
                    $fieldName,
                    $fieldName,
                    $form->getRules(),
                    $errors,
                    $failedRules
                )
            );
        }

        if ($errors !== []) {
            $isValid = false;
        }

        // The fields that an object requires when another one has a value
        // (`dependentRequired`). The error is the one of `required`, in each
        // field that is missing.
        $missingDependents = $this->missingDependents(
            $form->getSchema(),
            '',
            $processedData,
            $form->getFields(),
            $skippedFields
        );
        foreach ($missingDependents as $name) {
            try {
                $this->processor->process(null, ['validate' => ['required']]);
            } catch (Throwable $e) {
                $this->recordError($e, $name, $errors, $failedRules);
                $isValid = false;
            }
        }

        // The form is closed: what was sent and is not a field of the form is
        // not in the result, unless the object that has it says
        // `additionalProperties` (`true`, or the schema of the properties).
        $processedData = $this->withAdditionalProperties(
            $form->getSchema(),
            '',
            $data,
            $processedData,
            array_keys($form->getFields()),
            $skippedFields
        );

        if ($captchaProvider !== null && $isValid) {
            $captchaError = $this->checkCaptcha($captchaProvider, $captchaResponse, $form->getId());
            if ($captchaError !== null) {
                $formErrors[] = $captchaError;
                $isValid = false;
            }
        }

        return new ProcessResult($form, $processedData, $errors, $isValid, $formErrors, $failedRules);
    }

    /**
     * Processes a value with its rules, and the values that it has with theirs.
     *
     * A value that has values with rules (the items of an array, the
     * properties of an object that is an item) is processed in three steps:
     * first its cast, transforms and sanitizers, that give the array or the
     * object; then its values, each one with its rules; and last its
     * validators, that see the values already processed (two tags are the
     * same tag after they are trimmed).
     *
     * The items of an array are in the positions of the list that its
     * transforms give (`indexed_to_list`), and so are their errors.
     *
     * The properties of an object that is a field are fields of the form, and
     * are processed as fields: only the ones of an item are reached here.
     *
     * A value that is not valid has its error in its path, and it is kept as
     * it was sent; an array or an object keeps what was processed of it, with
     * the values that are not valid as they were sent.
     *
     * @param mixed $value The value.
     * @param PropertySchemaInterface|null $schema The schema of the value, or
     * `null` when it has none (an item of an array without `items`).
     * @param string $pattern The path of its rules (`tags.*.tag`).
     * @param string $path The path of the value (`tags.2.tag`).
     * @param FormRulesInterface $rules The rules of the form, by path.
     * @param array<string, list<string>> $errors The errors, by path.
     * @param array<string, string> $failedRules The rule of each error, by path.
     * @return mixed The processed value.
     */
    private function processValue(
        mixed $value,
        ?PropertySchemaInterface $schema,
        string $pattern,
        string $path,
        FormRulesInterface $rules,
        array &$errors,
        array &$failedRules
    ): mixed {
        $set = RuleSet::fromArray($rules[$pattern]);
        $children = $this->childrenOf($schema, $pattern, $rules);

        try {
            if ($children === []) {
                return $this->processor->process($value, $set);
            }

            $processed = $this->processor->process(
                $value,
                new RuleSet($set->cast, $set->transform, $set->sanitize)
            );
        } catch (Throwable $e) {
            $this->recordError($e, $path, $errors, $failedRules);

            return $value;
        }

        if (is_array($processed)) {
            $sent = $processed;
            $processed = [];
            foreach ($children as $key => [$childSchema, $childPattern]) {
                foreach ($key === '*' ? array_keys($sent) : [$key] as $childKey) {
                    // A property of an object that is an item is sent as a
                    // field is (a checkbox that is not checked is not sent);
                    // an item is in the list only if it was sent.
                    $childValue = $sent[$childKey] ?? null;
                    $processed[$childKey] = $this->processValue(
                        $key === '*' ? $childValue : $this->sentValue($childValue, $rules[$childPattern]['cast'] ?? null),
                        $childSchema,
                        $childPattern,
                        $path . '.' . $childKey,
                        $rules,
                        $errors,
                        $failedRules
                    );
                }
            }

            if ($schema instanceof ObjectSchemaInterface) {
                // The properties that the object requires when another one has
                // a value (`dependentRequired`), as in the fields of the form.
                foreach ($this->missingDependentsOf($schema, $processed) as $name) {
                    try {
                        $this->processor->process(null, ['validate' => ['required']]);
                    } catch (Throwable $e) {
                        $this->recordError($e, $path . '.' . $name, $errors, $failedRules);
                    }
                }

                // An object that is an item is closed as the form is, unless
                // it says `additionalProperties`.
                if ($schema->getAdditionalProperties() !== false) {
                    $processed += $sent;
                }
            }
        }

        try {
            return $this->processor->process($processed, new RuleSet(validate: $set->validate));
        } catch (Throwable $e) {
            $this->recordError($e, $path, $errors, $failedRules);

            return is_array($processed) ? $processed : $value;
        }
    }

    /**
     * The properties of an object that is an item that are required because
     * of `dependentRequired`, and that have no value. A trigger that is `false`
     * (a checkbox that is not checked) has no value either.
     *
     * @param ObjectSchemaInterface $schema The schema of the object.
     * @param array<array-key, mixed> $object The processed object.
     * @return list<string> The names of the properties.
     */
    private function missingDependentsOf(ObjectSchemaInterface $schema, array $object): array
    {
        $missing = [];

        foreach ($schema->getDependentRequired() ?? [] as $trigger => $dependents) {
            $value = $object[$trigger] ?? null;
            if (ValueInspector::isBlank($value) || $value === false) {
                continue;
            }

            foreach ($dependents as $dependent) {
                if (ValueInspector::isBlank($object[$dependent] ?? null)) {
                    $missing[] = $dependent;
                }
            }
        }

        return $missing;
    }

    /**
     * The values of a value that have rules: the items of an array, and
     * the properties of an object that is an item.
     *
     * @param PropertySchemaInterface|null $schema The schema of the value.
     * @param string $pattern The path of its rules.
     * @param FormRulesInterface $rules The rules of the form, by path.
     * @return array<string, array{PropertySchemaInterface|null, string}> The
     * schema and the path of the rules of each value, by key (`*` for the
     * items).
     */
    private function childrenOf(?PropertySchemaInterface $schema, string $pattern, FormRulesInterface $rules): array
    {
        $children = [];

        if ($schema instanceof ArraySchemaInterface) {
            if (isset($rules[$pattern . '.*'])) {
                $children['*'] = [$schema->getItems(), $pattern . '.*'];
            }
        } elseif ($schema instanceof ObjectSchemaInterface && str_contains($pattern, '*')) {
            foreach ($schema->getProperties() as $name => $property) {
                if (isset($rules[$pattern . '.' . $name])) {
                    $children[(string) $name] = [$property, $pattern . '.' . $name];
                }
            }
        }

        return $children;
    }

    /**
     * Adds to the result what was sent in the objects that are open.
     *
     * An object is open when it has `additionalProperties` with `true` or with
     * a schema. The key of an object that has fields of the form is not an
     * extra one: its fields are the ones that were processed. A field that was
     * skipped due to an inactive rule is not added back, and a field that is
     * `null` was processed (an empty value is `null`), so it is not replaced
     * with what was sent.
     *
     * @param ObjectSchemaInterface $object The object of the schema.
     * @param string $path The path of the object (`''` is the root).
     * @param array<array-key, mixed> $data What was sent.
     * @param array<array-key, mixed> $processedData The processed data.
     * @param list<string> $fieldNames The names of the fields of the form.
     * @param array<string, true> $skippedFields The fields that were skipped.
     * @return array<array-key, mixed> The processed data with what was added.
     */
    private function withAdditionalProperties(
        ObjectSchemaInterface $object,
        string $path,
        array $data,
        array $processedData,
        array $fieldNames,
        array $skippedFields
    ): array {
        $prefix = $path === '' ? '' : $path . '.';

        $sent = $path === '' ? $data : FieldPath::get($data, $path);
        if ($object->getAdditionalProperties() !== false && is_array($sent)) {
            $level = $path === '' ? $processedData : FieldPath::get($processedData, $path);
            $level = is_array($level) ? $level : [];

            foreach ($sent as $key => $value) {
                $name = $prefix . $key;
                if (
                    !array_key_exists($key, $level)
                    && !isset($skippedFields[$name])
                    && !$this->hasFieldsIn($name, $fieldNames)
                ) {
                    $level[$key] = $value;
                }
            }

            $processedData = $path === '' ? $level : FieldPath::set($processedData, $path, $level);
        }

        foreach ($object->getProperties() as $name => $property) {
            if ($property instanceof ObjectSchemaInterface) {
                $processedData = $this->withAdditionalProperties(
                    $property,
                    $prefix . $name,
                    $data,
                    $processedData,
                    $fieldNames,
                    $skippedFields
                );
            }
        }

        return $processedData;
    }

    /**
     * Whether an object of the schema has fields of the form.
     *
     * @param string $path The path of the object.
     * @param list<string> $fieldNames The names of the fields of the form.
     */
    private function hasFieldsIn(string $path, array $fieldNames): bool
    {
        foreach ($fieldNames as $fieldName) {
            if (str_starts_with($fieldName, $path . '.')) {
                return true;
            }
        }

        return false;
    }

    /**
     * The fields that are required because of `dependentRequired`, and that
     * have no value.
     *
     * The names in the object are the ones of its path (in `contact`, the
     * field `card` is `contact.card`). A field that is not a field of the form,
     * or that was skipped due to an inactive rule, has no value and is not
     * required. A trigger that is a checkbox that is not checked (`false`) has
     * no value either.
     *
     * @param ObjectSchemaInterface $object The object of the schema.
     * @param string $path The path of the object (`''` is the root).
     * @param array<array-key, mixed> $processedData The processed data.
     * @param array<string, FormFieldInterface> $fields The fields of the form.
     * @param array<string, true> $skippedFields The fields that were skipped.
     * @return list<string> The names of the fields.
     */
    private function missingDependents(
        ObjectSchemaInterface $object,
        string $path,
        array $processedData,
        array $fields,
        array $skippedFields
    ): array {
        $prefix = $path === '' ? '' : $path . '.';
        $missing = [];

        foreach ($object->getDependentRequired() ?? [] as $trigger => $dependents) {
            $triggerName = $prefix . $trigger;
            if (
                !isset($fields[$triggerName])
                || isset($skippedFields[$triggerName])
                || ValueInspector::isBlank(FieldPath::get($processedData, $triggerName))
                || FieldPath::get($processedData, $triggerName) === false
            ) {
                continue;
            }

            foreach ($dependents as $dependent) {
                $name = $prefix . $dependent;
                if (
                    isset($fields[$name])
                    && !isset($skippedFields[$name])
                    && ValueInspector::isBlank(FieldPath::get($processedData, $name))
                ) {
                    $missing[] = $name;
                }
            }
        }

        foreach ($object->getProperties() as $name => $property) {
            if ($property instanceof ObjectSchemaInterface) {
                array_push($missing, ...$this->missingDependents(
                    $property,
                    $prefix . $name,
                    $processedData,
                    $fields,
                    $skippedFields
                ));
            }
        }

        return $missing;
    }

    /**
     * Checks what the visitor solved of the captcha.
     *
     * @param mixed $response What came in the field of the response.
     * @param string $formId The id of the form.
     * @return string|null The message of the error, or `null` if it is valid.
     */
    private function checkCaptcha(CaptchaProviderInterface $provider, mixed $response, string $formId): ?string
    {
        try {
            $valid = is_string($response)
                && $response !== ''
                && $provider->verify($response, $formId)
            ;
        } catch (CaptchaUnavailableException) {
            return $this->translated(new TranslatableMessage(
                'The captcha could not be verified. Try again in a moment.',
                [],
                'errors'
            ));
        }

        return $valid ? null : $this->translated(new TranslatableMessage(
            'The captcha is not valid. Try again.',
            [],
            'errors'
        ));
    }

    /**
     * A message of the processing, translated when there is a translator.
     */
    private function translated(TranslatableMessage $message): string
    {
        return $message->trans($this->translator, $this->locale);
    }

    /**
     * Records the error of a value, in its path, and the rule that rejected it
     * when the data processor says which one it was.
     *
     * @param Throwable $e The exception raised while processing the value.
     * @param string $path The path of the value (`roles.1`).
     * @param array<string, list<string>> $errors The errors, by path.
     * @param array<string, string> $failedRules The rule of each error, by path.
     */
    private function recordError(Throwable $e, string $path, array &$errors, array &$failedRules): void
    {
        $errors[$path] = [$this->resolveErrorMessage($e)];

        $rule = $e instanceof ProcessorException ? $e->getRule() : null;
        if ($rule !== null) {
            $failedRules[$path] = $rule;
        }
    }

    /**
     * Resolves the display message for a processing error.
     *
     * Translates the exception's message when the exception supports
     * translation (in English without a translator). Otherwise it is the
     * exception's own message.
     *
     * @param Throwable $e The exception raised while processing a field.
     * @return string
     */
    private function resolveErrorMessage(Throwable $e): string
    {
        if ($e instanceof TranslatableInterface) {
            return $e->trans($this->translator, $this->locale);
        }

        return $e->getMessage();
    }

    // =========================================================================
    // Rule evaluation
    // =========================================================================

    /**
     * The value of a field as it was sent.
     *
     * A checkbox that is not checked is not sent by the browser: the field that
     * is a boolean and has no value is `false`, not a value that is missing
     * (which the processor leaves as `null`).
     *
     * @param mixed $value What was sent for the field.
     * @param string|null $cast The cast of the field.
     * @return mixed
     */
    private function sentValue(mixed $value, ?string $cast): mixed
    {
        return in_array($cast, ['boolean', 'bool'], true) && ($value === null || $value === '')
            ? false
            : $value;
    }

    /**
     * The data that the rules of the UI schema see: each field as it was
     * sent, of its type (its cast), before the other rules change it. A
     * checkbox that is checked is `true`, and a number is a number, as the
     * conditions of the rules compare them.
     *
     * A value that is empty (`''`, `[]`) is seen as it was sent, as the
     * browser sees it. A value that is not of the type of the field is seen as
     * it was sent too: the field reports it when it is processed.
     *
     * @param FormInterface $form The form, with its rules resolved.
     * @param array<array-key, mixed> $data The data that was sent.
     * @return array<array-key, mixed>
     */
    private function valuesForTheRules(FormInterface $form, array $data): array
    {
        $values = $data;
        foreach (array_keys($form->getFields()) as $fieldName) {
            $cast = $form->getRules()[$fieldName]['cast'] ?? null;
            $value = $this->sentValue(FieldPath::get($data, $fieldName), $cast);
            if ($cast !== null && !ValueInspector::isBlank($value)) {
                try {
                    $value = $this->processor->process($value, new RuleSet(cast: $cast));
                } catch (ProcessorException) {
                }
            }
            $values = FieldPath::set($values, $fieldName, $value);
        }

        return $values;
    }

    /**
     * The rules of the UI schema that apply to each field: the rule of its
     * control and the rules of all the elements that contain it (layouts,
     * groups, categorizations and categories), from the outer one.
     *
     * @param array<UiSchemaElementInterface> $elements The elements to look in.
     * @param list<UiSchemaRuleInterface> $inherited The rules of the elements
     * that contain them.
     * @return array<string, list<UiSchemaRuleInterface>> The rules, by the name
     * of the field.
     */
    private function rulesOfTheFields(array $elements, array $inherited = []): array
    {
        $rules = [];

        foreach ($elements as $element) {
            $rule = $element->getRule();
            $elementRules = $rule === null ? $inherited : [...$inherited, $rule];

            if ($element instanceof ControlInterface) {
                $rules[$element->getPropertyName()] = $elementRules;
            }

            if ($element instanceof ElementsAwareInterface) {
                $rules = array_merge($rules, $this->rulesOfTheFields($element->getElements(), $elementRules));
            }
        }

        return $rules;
    }

    /**
     * Determines whether a field is active given the current submitted data:
     * every rule that applies to it must be active. A field with no rule is
     * always active.
     *
     * @param list<UiSchemaRuleInterface> $rules The rules of the field.
     * @param array<array-key, mixed> $data The values that the rules see.
     * @return bool True if the field should be processed, false if it must be skipped.
     */
    private function isFieldActive(array $rules, array $data): bool
    {
        foreach ($rules as $rule) {
            if (!$this->evaluator->isActive($rule, $data)) {
                return false;
            }
        }

        return true;
    }
}
