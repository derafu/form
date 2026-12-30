<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2025 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\Form\Renderer;

use Derafu\Array\ArrayReader;
use Derafu\Form\Contract\Captcha\CaptchaProviderInterface;
use Derafu\Form\Contract\Csrf\CsrfTokenManagerInterface;
use Derafu\Form\Contract\FormFieldInterface;
use Derafu\Form\Contract\FormInterface;
use Derafu\Form\Contract\Renderer\ElementRendererRegistryInterface;
use Derafu\Form\Contract\Renderer\FormRendererInterface;
use Derafu\Form\Contract\Renderer\WidgetRendererRegistryInterface;
use Derafu\Form\Contract\UiSchema\UiSchemaElementInterface;
use Derafu\Form\Renderer\Support\ControlId;
use Derafu\Form\Renderer\Support\RequiredField;
use Derafu\Renderer\Contract\RendererInterface;
use Derafu\Translation\Exception\Core\TranslatableLogicException as LogicException;
use Derafu\Value\ValueType;

/**
 * Form renderer implementation.
 */
final class FormRenderer implements FormRendererInterface
{
    public function __construct(
        private readonly RendererInterface $renderer,
        private readonly ElementRendererRegistryInterface $elementRendererRegistry,
        private readonly WidgetRendererRegistryInterface $widgetRendererRegistry,
        private readonly ?CsrfTokenManagerInterface $csrfTokenManager = null,
        private readonly ?CaptchaProviderInterface $captchaProvider = null
    ) {
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function render(FormInterface $form, array $options = []): string
    {
        $context = [
            'form' => $form,
            'options' => $options,
        ];

        return $this->renderer->render('form/form', $context);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderStart(
        FormInterface $form,
        array $options = []
    ): string {
        $formOptions = $form->getOptions()?->toArray() ?? [];
        $options = array_merge(
            array_filter($formOptions, static fn ($v) => $v !== null && $v !== ''),
            $options,
        );

        $context = [
            'form' => $form,
            'form_attributes' => $form->getOptions()?->getAttributes()->toArray() ?? [],
            'options' => $options,
        ];

        return $this->renderer->render('form/form_start', $context);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderEnd(
        FormInterface $form,
        array $options = []
    ): string {
        $context = [
            'form' => $form,
            'options' => $options,
        ];

        return $this->renderer->render('form/form_end', $context);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderLabel(
        FormFieldInterface $field,
        ?string $label = null,
        array $options = []
    ): string {
        $context = [
            'field' => $field,
            'label' => $label
                ?? $field->getControl()->getLabel()
                ?? $field->getProperty()->getTitle()
                ?? $field->getProperty()->getName()
            ,
            'options' => $options,
            'control_id' => ControlId::of($field, $options),
            'is_required' => RequiredField::isMarked($field),
            'hide_required_asterisk' => ($options['hide_required_asterisk'] ?? $field->isRequiredAsteriskHidden()) === true,
        ];

        return $this->renderer->render('form/label', $context);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderErrors(
        FormFieldInterface $field,
        array $options = []
    ): string {
        $context = [
            'field' => $field,
            'errors' => $this->resolveErrors($field),
            'options' => $options,
        ];

        return $this->renderer->render('form/errors', $context);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderWidget(
        FormFieldInterface $field,
        array $options = []
    ): string {
        $renderer = $this->widgetRendererRegistry->getRenderer(
            $field->getWidget()->getType()
        );

        $html = $renderer->render($field, array_merge([
            'renderer' => $this,
        ], $options));

        $field->setRendered();

        return $html;
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderHelp(
        FormFieldInterface $field,
        array $options = []
    ): string {
        $context = [
            'field' => $field,
            'help' => $field->getProperty()->getDescription(),
            'options' => $options,
        ];

        return $this->renderer->render('form/help', $context);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderRow(
        FormFieldInterface $field,
        array $options = []
    ): string {
        $options = array_merge([
            'floating_labels' => $field->getWidget()->supportsFloatingLabel(),
        ], $options);

        $reader = ArrayReader::fromArray($options);
        $attr = $reader->getMapOf('attr', ValueType::scalar()) ?? [];
        $placeholder = $field->getControl()->getLabel();
        if (
            $reader->getBool('floating_labels')
            && empty($attr['placeholder'])
            && $placeholder !== null
        ) {
            $attr['placeholder'] = $placeholder;
            $options['attr'] = $attr;
        }

        $context = [
            'field' => $field,
            'label' => $this->renderLabel(
                $field,
                $reader->getString('label'),
                $options
            ),
            'errors' => $this->renderErrors($field, $options),
            'has_errors' => $this->resolveErrors($field) !== [],
            'widget' => $this->renderWidget($field, $options),
            'help' => $this->renderHelp($field, $options),
            'has_help' => ($field->getProperty()->getDescription() ?? '') !== '',
            'options' => $options,
        ];

        return $this->renderer->render('form/row', $context);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderBody(
        FormInterface $form,
        array $options = []
    ): string {
        $html = $this->renderGlobalErrors($form, $options);
        $html .= $this->renderElement($form->getUiSchema(), $form, $options);
        $html .= $this->renderCaptcha($form);
        $html .= $this->renderCsrf($form);

        return $html;
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderRest(
        FormInterface $form,
        array $options = []
    ): string {
        $fields = $form->getFields();

        $html = '';
        foreach ($fields as $field) {
            if ($field->isRendered()) {
                continue;
            }
            $html .= $this->renderElement($field->getControl(), $form, $options);
        }

        return $html;
    }

    /**
     * {@inheritDoc}
     */
    public function renderEnctype(FormInterface $form): string
    {
        $fields = $form->getFields();

        foreach ($fields as $field) {
            if ($field->getControl()->getControlType() === 'file') {
                return 'multipart/form-data';
            }
        }

        return 'application/x-www-form-urlencoded';
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderElement(
        UiSchemaElementInterface $element,
        FormInterface $form,
        array $options = []
    ): string {
        $renderer = $this->elementRendererRegistry->getRenderer(
            $element->getType()
        );

        return $renderer->render($element, $form, array_merge([
            'renderer' => $this,
        ], $options));
    }

    /**
     * {@inheritDoc}
     *
     * @param array<UiSchemaElementInterface> $elements
     * @param array<string, mixed> $options
     * @return list<string>
     */
    public function renderElements(
        array $elements,
        FormInterface $form,
        array $options = []
    ): array {
        $html = [];
        foreach ($elements as $element) {
            $html[] = $this->renderElement($element, $form, $options);
        }

        return $html;
    }

    /**
     * {@inheritDoc}
     */
    public function renderCsrf(FormInterface $form): string
    {
        if (!$form->isCsrfProtected()) {
            return '';
        }

        $csrfTokenManager = $this->csrfTokenManager ?? throw new LogicException([
            'The form "{form}" is protected with a CSRF token, but there is no CSRF token manager. Register one, or turn the protection off with the option "csrf_protection" of the form.',
            'form' => $form->getCsrfTokenId(),
        ]);

        $context = [
            'form' => $form,
            'name' => $form->getCsrfFieldName(),
            'token' => $csrfTokenManager->getToken($form->getCsrfTokenId()),
        ];

        return $this->renderer->render('form/csrf', $context);
    }

    /**
     * {@inheritDoc}
     */
    public function renderCaptcha(FormInterface $form): string
    {
        if (!$form->isCaptchaProtected() || $this->captchaProvider?->isDisabled()) {
            return '';
        }

        $captchaProvider = $this->captchaProvider;
        if ($captchaProvider === null || !$captchaProvider->isAvailable()) {
            throw new LogicException([
                'The form "{form}" is protected with a captcha, but the application has none. Configure one (derafu/captcha has them: for example CAPTCHA_PROVIDER=altcha with CAPTCHA_SECRET_KEY, which needs no account), or turn the protection off with the option "captcha_protection" of the form.',
                'form' => $form->getId(),
            ]);
        }

        return $captchaProvider->getWidget($form->getId());
    }

    /**
     * {@inheritDoc}
     *
     * @param array<string, mixed> $options
     */
    public function renderGlobalErrors(
        FormInterface $form,
        array $options = []
    ): string {
        // The errors of a hidden field are errors of the form: nothing of the
        // field is seen.
        $errors = $form->getErrors();
        foreach ($form->getFields() as $field) {
            if ($field->getWidget()->getType() === 'hidden') {
                array_push($errors, ...$this->resolveErrors($field));
            }
        }

        if ($errors === []) {
            return '';
        }

        $context = [
            'form' => $form,
            'errors' => $errors,
            'options' => $options,
        ];

        return $this->renderer->render('form/global_errors', $context);
    }

    /**
     * {@inheritDoc}
     */
    public function getRenderer(): RendererInterface
    {
        return $this->renderer;
    }

    /**
     * Resolves the errors that are rendered with the errors of the field.
     *
     * The errors of the items that the widget does not render next to each
     * item are errors of the field too.
     *
     * @param FormFieldInterface $field The field.
     * @return array<int, string> The errors, without repeated ones.
     */
    private function resolveErrors(FormFieldInterface $field): array
    {
        $errors = $field->getErrors();
        if (!$field->getWidget()->supportsItemErrors()) {
            foreach ($field->getItemErrors() as $itemErrors) {
                array_push($errors, ...$itemErrors);
            }
        }

        return array_values(array_unique($errors));
    }
}
