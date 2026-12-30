<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Translation;

use Derafu\Form\Renderer\FormTwigExtension;
use Derafu\Form\Renderer\Support\InputActionResolver;
use Derafu\Form\Renderer\Support\UiText;
use Derafu\Form\Translation\FormTranslationResourceProvider;
use Derafu\TestsForm\Fixture\FormTestContainer;
use Derafu\Translation\Lint\MessageMethod;
use Derafu\Translation\Lint\MessageReference;
use Derafu\Twig\Lint\TwigTranslationAudit;
use Derafu\Twig\Service\TwigService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The package is translated: every message of its code and of its templates has
 * its Spanish translation (in the domain of the exceptions, `errors`, and in the
 * one of the interface texts, `form`), the catalogue has nothing that they do
 * not use, every text of the templates goes through the translation, and every
 * exception that the package throws is translatable.
 *
 * It is found by reading the code and the templates, so a new message without an
 * entry in the catalogue fails here, instead of showing in the original language
 * when it is shown.
 *
 * `UiText::trans()` and `InputActionResolver::trans()` are declared here as
 * methods of messages of the domain `form`, so what their callers write is
 * audited. Some calls can not have a literal, by nature, and they are fixed here
 * by their whole call, so any other message that is not a literal makes this
 * test fail:
 *
 *   - `TranslatingFormFactory` and the function `_t` of `PhpFormLoader` translate
 *     the text that the author of a form wrote: it is audited where it is
 *     written, by `Derafu\Form\Lint\FormTranslationAudit`.
 *   - The message of the exception of a field that is not valid is translated
 *     as it is: it is audited where the exception is thrown.
 *   - `UiText::trans()` translates the message that it is given: it is audited
 *     where it is called.
 */
#[CoversClass(FormTranslationResourceProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\ChainElementRendererProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\ChainWidgetRendererProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\Element\ControlRenderer::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\ElementRendererProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\ElementRendererRegistry::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\FormRenderer::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\FormTwigExtension::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\Support\InputActionResolver::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\Support\UiText::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\Widget\InputWidgetRenderer::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\Widget\RadioWidgetRenderer::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\Widget\SliderWidgetRenderer::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\WidgetRendererProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Renderer\WidgetRendererRegistry::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\CategorizationRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\GroupRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\HorizontalLayoutRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\VerticalLayoutRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Element\LabelRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\ChipsWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CollectionWidgetRenderer::class)]
#[UsesClass(\Derafu\Form\Renderer\Widget\CheckboxWidgetRenderer::class)]
final class FormMessagesTest extends TestCase
{
    public function testThePackageIsTranslated(): void
    {
        $root = dirname(__DIR__, 3);

        // The templates use the functions of the form renderer: the extension
        // that declares them, with the real renderer.
        $renderer = new FormTwigExtension((new FormTestContainer())->getFormRenderer());

        $report = (new TwigTranslationAudit())->audit(
            $root . '/src',
            $root . '/resources/templates',
            new FormTranslationResourceProvider(),
            (new TwigService([
                'extra' => false,
                'paths' => [$root . '/resources/templates'],
                'extensions' => [$renderer],
            ]))->getTwig(),
            messageMethods: [
                new MessageMethod(InputActionResolver::class, 'trans', domain: 'form', id: 0),
                new MessageMethod(UiText::class, 'trans', domain: 'form', id: 2),
            ]
        );

        // Finding nothing would look like a clean result.
        $this->assertFalse($report->nothingFound);
        $this->assertSame([], $report->describe($report->missingTranslations));
        $this->assertSame([], $report->describe($report->notUsedBySources));
        $this->assertSame([], $report->describe($report->notTranslatable));
        $this->assertSame([], $report->describe($report->untranslatedTexts));

        $this->assertSame(
            [
                'Derafu\\Form\\Loader\\PhpFormLoader::load::{closure}: '
                    . '$translator->trans($id, $parameters, $domain)',
                'Derafu\\Form\\Renderer\\Support\\UiText::trans: '
                    . '$translatable->trans($translator, $locale)',
            ],
            array_map(fn (MessageReference $reference) => $reference->identity(), $report->dynamicMessages)
        );
    }
}
