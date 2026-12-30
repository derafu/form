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

use Derafu\Form\Contract\Renderer\WidgetRendererProviderInterface;
use Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer;
use Derafu\Form\Renderer\Widget\ChipsWidgetRenderer;
use Derafu\Form\Renderer\Widget\CollectionWidgetRenderer;
use Derafu\Form\Renderer\Widget\InputWidgetRenderer;
use Derafu\Form\Renderer\Widget\RadioWidgetRenderer;
use Derafu\Form\Renderer\Widget\SelectWidgetRenderer;
use Derafu\Form\Renderer\Widget\SliderWidgetRenderer;
use Derafu\Form\Renderer\Widget\TextareaWidgetRenderer;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Widget renderer provider.
 */
final class WidgetRendererProvider implements WidgetRendererProviderInterface
{
    /**
     * Constructor.
     *
     * @param TranslatorInterface|null $translator The translator of the texts
     * of the widgets (the names of their buttons), or `null` for English.
     * @param string|null $locale The locale of the texts, or `null` for the
     * one of the translator.
     */
    public function __construct(
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?string $locale = null,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function getRenderers(): array
    {
        return [
            // Input types.
            'text' => new InputWidgetRenderer(),
            'button' => new InputWidgetRenderer('button'),
            'color' => new InputWidgetRenderer('color'),
            'checkbox' => new InputWidgetRenderer('checkbox'),
            'date' => new InputWidgetRenderer('date'),
            'datetime' => new InputWidgetRenderer('datetime-local'),
            'email' => new InputWidgetRenderer('email'),
            'file' => new InputWidgetRenderer('file'),
            'hidden' => new InputWidgetRenderer('hidden'),
            'image' => new InputWidgetRenderer('image'),
            'month' => new InputWidgetRenderer('month'),
            'number' => new InputWidgetRenderer('number'),
            'password' => new InputWidgetRenderer('password'),
            'range' => new InputWidgetRenderer('range'),
            'reset' => new InputWidgetRenderer('reset'),
            'search' => new InputWidgetRenderer('search'),
            'submit' => new InputWidgetRenderer('submit'),
            'tel' => new InputWidgetRenderer('tel'),
            'time' => new InputWidgetRenderer('time'),
            'url' => new InputWidgetRenderer('url'),
            'week' => new InputWidgetRenderer('week'),
            'textarea' => new TextareaWidgetRenderer(),
            'checkboxes' => new CheckboxWidgetRenderer($this->translator, $this->locale),
            'collection' => new CollectionWidgetRenderer($this->translator, $this->locale),
            'select' => new SelectWidgetRenderer(),
            'radio' => new RadioWidgetRenderer(),
            'slider' => new SliderWidgetRenderer(),
            'chips' => new ChipsWidgetRenderer($this->translator, $this->locale),
        ];
    }
}
