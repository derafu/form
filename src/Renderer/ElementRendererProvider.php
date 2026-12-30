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

use Derafu\Form\Contract\Processor\UiSchemaRuleEvaluatorInterface;
use Derafu\Form\Contract\Renderer\ElementRendererProviderInterface;
use Derafu\Form\Renderer\Element\CategorizationRenderer;
use Derafu\Form\Renderer\Element\ControlRenderer;
use Derafu\Form\Renderer\Element\GroupRenderer;
use Derafu\Form\Renderer\Element\HorizontalLayoutRenderer;
use Derafu\Form\Renderer\Element\LabelRenderer;
use Derafu\Form\Renderer\Element\VerticalLayoutRenderer;
use Derafu\Form\Renderer\Support\InputActionResolver;

/**
 * Element renderer provider.
 */
final class ElementRendererProvider implements ElementRendererProviderInterface
{
    /**
     * @param UiSchemaRuleEvaluatorInterface|null $ruleEvaluator Optional
     * evaluator forwarded to the renderers of the controls, the layouts, the
     * groups and the categorizations to draw the initial state of their rules.
     * When null, rule evaluation is skipped.
     * @param InputActionResolver|null $actionResolver Optional resolver
     * forwarded to ControlRenderer for the `options.actions` input-group
     * buttons. When null, ControlRenderer creates its own default instance
     * (untranslated, backwards compatible).
     */
    public function __construct(
        private readonly ?UiSchemaRuleEvaluatorInterface $ruleEvaluator = null,
        private readonly ?InputActionResolver $actionResolver = null,
    ) {
    }

    /**
     * {@inheritDoc}
     */
    public function getRenderers(): array
    {
        return [
            'Control' => new ControlRenderer($this->ruleEvaluator, $this->actionResolver),
            'Categorization' => new CategorizationRenderer($this->ruleEvaluator),
            'Group' => new GroupRenderer($this->ruleEvaluator),
            'HorizontalLayout' => new HorizontalLayoutRenderer($this->ruleEvaluator),
            'Label' => new LabelRenderer($this->ruleEvaluator),
            'VerticalLayout' => new VerticalLayoutRenderer($this->ruleEvaluator),
        ];
    }
}
