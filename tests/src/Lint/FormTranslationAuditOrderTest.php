<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Lint;

use Derafu\Form\Lint\FormText;
use Derafu\Form\Lint\FormTranslationAudit;
use Derafu\Form\Lint\FormTranslationAuditReport;
use Derafu\Translation\SimpleTranslationResourceProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The entries of the catalogues that no text uses are given by domain, in the
 * order of the names of the domains, and their ids are text; the files of the
 * report are told from the directory that was audited, with or without a slash at
 * its end.
 */
#[UsesClass(\Derafu\Form\Lint\FormDefinitionScanner::class)]
#[UsesClass(\Derafu\Form\Lint\FormText::class)]
#[UsesClass(\Derafu\Form\Translation\FormTexts::class)]
#[CoversClass(FormTranslationAudit::class)]
#[CoversClass(FormTranslationAuditReport::class)]
final class FormTranslationAuditOrderTest extends TestCase
{
    private string $directory = '';

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/derafu-form-audit-' . uniqid('', true);
        mkdir($this->directory . '/forms', recursive: true);
        mkdir($this->directory . '/translations');
    }

    protected function tearDown(): void
    {
        foreach (['forms', 'translations'] as $directory) {
            foreach (glob($this->directory . '/' . $directory . '/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($this->directory . '/' . $directory);
        }
        rmdir($this->directory);
    }

    #[Test]
    public function shouldGiveTheEntriesThatNoTextUsesByDomainInOrderAndWithTheIdAsText(): void
    {
        // The domain that is found first is not the first one by its name.
        file_put_contents($this->directory . '/forms/a.form.yaml', "options:\n  translation_domain: messages\nschema:\n  title: Hello\n");
        file_put_contents($this->directory . '/forms/b.form.yaml', "options:\n  translation_domain: contact\nschema:\n  title: Contact\n");
        file_put_contents($this->directory . '/translations/messages+intl-icu.es.php', "<?php return ['Hello' => 'Hola', 'Extra of messages' => 'x'];\n");
        file_put_contents($this->directory . '/translations/contact+intl-icu.es.php', "<?php return ['Contact' => 'Contacto', '404' => 'No encontrado'];\n");

        $report = (new FormTranslationAudit())->audit(
            $this->directory . '/forms',
            new SimpleTranslationResourceProvider([$this->directory . '/translations'])
        );

        $this->assertSame(
            [['domain' => 'contact', 'id' => '404'], ['domain' => 'messages', 'id' => 'Extra of messages']],
            $report->notUsedBySources
        );
    }

    #[Test]
    public function shouldTellTheFilesFromADirectoryThatEndsWithASlash(): void
    {
        $text = new FormText('Title', 'forms', '/project/forms/a.form.yaml', 'schema.title');
        $report = new FormTranslationAuditReport('/project/forms/', [$text], [], [], [$text], [], false);

        $this->assertSame(['a.form.yaml schema.title "Title" [forms]'], $report->describe($report->missingTranslations));
    }
}
