<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Processor;

use DateTimeImmutable;
use DateTimeZone;
use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\Registrar\DefaultRuleRegistrar;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\DataProcessor\ValueObject\ProcessorContext;
use Derafu\Date\Service\DateContext;
use Derafu\Date\Service\FixedClock;
use Derafu\Date\ValueObject\Day;
use Derafu\Form\Contract\Processor\FormDataProcessorInterface;
use Derafu\Form\Form;
use Derafu\Form\Processor\FormDataProcessor;
use Derafu\Form\Processor\FormRulesResolver;
use Derafu\Form\Processor\ProcessResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * A form processed in another context reads the dates of its fields in the time
 * zone of who sent them: the day that a user writes, and the `today` that it
 * is compared with, are the ones of that user and not the ones of the
 * application.
 */
#[CoversClass(FormDataProcessor::class)]
#[UsesClass(FormRulesResolver::class)]
#[UsesClass(ProcessResult::class)]
#[UsesClass(Form::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Data\FieldPath::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\FormDefinition::class)]
#[UsesClass(\Derafu\Form\FormField::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\Widget\Widget::class)]
#[UsesClass(\Derafu\Form\Widget\WidgetFactory::class)]
final class FormDataProcessorContextTest extends TestCase
{
    /**
     * The zone of the application: none of the zones of the users.
     */
    private const string APPLICATION_ZONE = 'Pacific/Honolulu';

    /**
     * The moment of the cases: December 2, 2026 at 23:16 in Santiago (and at
     * 16:16 in Honolulu), already December 3 in UTC and in Tokyo.
     */
    private const string NOW = '2026-12-03T02:16:00Z';

    /**
     * The form processor of the application, registered in its own zone.
     */
    private function application(): FormDataProcessorInterface
    {
        $registry = new RuleRegistry();
        (new DefaultRuleRegistrar($this->dates(self::APPLICATION_ZONE)))->register($registry);

        return new FormDataProcessor(new FormRulesResolver(), new Processor(new RuleResolver($registry), new RuleParser()));
    }

    /**
     * The zone and the clock of the dates of a user.
     */
    private function dates(string $zone): DateContext
    {
        return new DateContext(new DateTimeZone($zone), new FixedClock(new DateTimeImmutable(self::NOW)));
    }

    /**
     * A form with a date that must be today or later, and a text.
     */
    private function form(): Form
    {
        return Form::fromArray([
            'options' => ['csrf_protection' => false],
            'schema' => [
                'type' => 'object',
                'properties' => [
                    'name' => ['type' => 'string', 'minLength' => 2],
                    'expires_at' => ['type' => 'string', 'format' => 'date'],
                ],
            ],
            'uischema' => [
                'type' => 'VerticalLayout',
                'elements' => [
                    ['type' => 'Control', 'scope' => '#/properties/name'],
                    ['type' => 'Control', 'scope' => '#/properties/expires_at'],
                ],
            ],
            'rules' => [
                'expires_at' => ['cast' => 'date', 'validate' => ['after_or_equal:today']],
            ],
        ]);
    }

    /**
     * Processes a date of the form with a processor, and gives the date that it
     * read or `null` when the date is not valid.
     */
    private function expiresAt(FormDataProcessorInterface $processor, string $date): ?string
    {
        $result = $processor->process($this->form(), ['name' => '  Ana  ', 'expires_at' => $date]);
        if ($result->hasErrors()) {
            $this->assertNotSame([], $result->getFieldErrors('expires_at'));

            return null;
        }

        $data = $result->getProcessedData();
        $this->assertIsArray($data);
        $value = $data['expires_at'] ?? null;
        $this->assertInstanceOf(Day::class, $value);

        return $value->toString();
    }

    /**
     * @return array<string, array{string, string, string|null}>
     */
    public static function provideDatesOfUsers(): array
    {
        return [
            'today in Santiago' => ['America/Santiago', '2026-12-02', '2026-12-02'],
            'tomorrow in Santiago' => ['America/Santiago', '2026-12-03', '2026-12-03'],
            'yesterday in Santiago' => ['America/Santiago', '2026-12-01', null],
            'December 2 is yesterday in UTC' => ['UTC', '2026-12-02', null],
            'today in UTC' => ['UTC', '2026-12-03', '2026-12-03'],
            'December 2 is yesterday in Tokyo' => ['Asia/Tokyo', '2026-12-02', null],
            'today in Tokyo' => ['Asia/Tokyo', '2026-12-03', '2026-12-03'],
        ];
    }

    #[DataProvider('provideDatesOfUsers')]
    public function testTheDateIsReadAndComparedInTheZoneOfTheUser(string $zone, string $date, ?string $expected): void
    {
        $processor = $this->application()->withContext(new ProcessorContext($this->dates($zone)));

        $this->assertSame($expected, $this->expiresAt($processor, $date));
    }

    public function testTheOtherFieldsAreProcessedAsBefore(): void
    {
        $processor = $this->application()->withContext(new ProcessorContext($this->dates('Asia/Tokyo')));

        $result = $processor->process($this->form(), ['name' => '  Ana  ', 'expires_at' => '2026-12-03']);

        $this->assertFalse($result->hasErrors());
        $data = $result->getProcessedData();
        $this->assertIsArray($data);
        $this->assertSame('Ana', $data['name'] ?? null);

        $short = $processor->process($this->form(), ['name' => 'A', 'expires_at' => '2026-12-03']);
        $this->assertNotSame([], $short->getFieldErrors('name'));
    }

    public function testTheProcessorOfTheApplicationDoesNotChange(): void
    {
        $application = $this->application();

        $user = $application->withContext(new ProcessorContext($this->dates('Asia/Tokyo')));

        $this->assertNotSame($application, $user);
        // In Honolulu, the zone of the application, December 2 is still today.
        $this->assertSame('2026-12-02', $this->expiresAt($application, '2026-12-02'));
        $this->assertNull($this->expiresAt($user, '2026-12-02'));
    }

    public function testAContextWithoutDatesLeavesTheZoneOfTheApplication(): void
    {
        $processor = $this->application()->withContext(new ProcessorContext());

        $this->assertSame('2026-12-02', $this->expiresAt($processor, '2026-12-02'));
        $this->assertNull($this->expiresAt($processor, '2026-12-01'));
    }
}
