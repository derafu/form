<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Testing;

use Derafu\DataProcessor\Processor;
use Derafu\DataProcessor\Registrar\DefaultRuleRegistrar;
use Derafu\DataProcessor\RuleParser;
use Derafu\DataProcessor\RuleRegistry;
use Derafu\DataProcessor\RuleResolver;
use Derafu\DataProcessor\ValueObject\ProcessorContext;
use Derafu\Form\Factory\FormFactory;
use Derafu\Form\Loader\ChainFormLoader;
use Derafu\Form\Loader\JsonFormLoader;
use Derafu\Form\Loader\PhpFormLoader;
use Derafu\Form\Processor\FormDataProcessor;
use Derafu\Form\Processor\FormRulesResolver;
use Derafu\Form\Testing\FormSubmissions;
use Derafu\Form\Testing\RecordingFormDataProcessor;
use Derafu\Form\Testing\RecordingFormLoader;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\Attributes\UsesTrait;
use PHPUnit\Framework\TestCase;

/**
 * The record of what the tests do with the forms: the real loaders and the
 * real processor of the package, decorated, with the forms of
 * `tests/fixtures/testing/forms`.
 */
#[CoversClass(FormSubmissions::class)]
#[CoversClass(RecordingFormLoader::class)]
#[CoversClass(RecordingFormDataProcessor::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractFileFormLoader::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractPropertySchema::class)]
#[UsesClass(\Derafu\Form\Abstract\AbstractUiSchemaElement::class)]
#[UsesClass(\Derafu\Form\Data\FieldPath::class)]
#[UsesClass(\Derafu\Form\Factory\ChoicesShorthand::class)]
#[UsesClass(\Derafu\Form\Factory\FormFactory::class)]
#[UsesClass(\Derafu\Form\Factory\FormUiSchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\PropertySchemaFactory::class)]
#[UsesClass(\Derafu\Form\Factory\UiSchemaElementFactory::class)]
#[UsesClass(\Derafu\Form\Form::class)]
#[UsesClass(\Derafu\Form\FormDefinition::class)]
#[UsesClass(\Derafu\Form\FormField::class)]
#[UsesClass(\Derafu\Form\Loader\ChainFormLoader::class)]
#[UsesClass(\Derafu\Form\Loader\JsonFormLoader::class)]
#[UsesClass(\Derafu\Form\Loader\PhpFormLoader::class)]
#[UsesClass(\Derafu\Form\Options\FormAttributes::class)]
#[UsesClass(\Derafu\Form\Options\FormOptions::class)]
#[UsesClass(\Derafu\Form\Processor\FormDataProcessor::class)]
#[UsesClass(\Derafu\Form\Processor\FormRulesResolver::class)]
#[UsesClass(\Derafu\Form\Processor\ProcessResult::class)]
#[UsesClass(\Derafu\Form\Rules\FormRules::class)]
#[UsesClass(\Derafu\Form\Schema\ArraySchema::class)]
#[UsesClass(\Derafu\Form\Schema\FormSchema::class)]
#[UsesTrait(\Derafu\Form\Schema\ObjectSchemaTrait::class)]
#[UsesClass(\Derafu\Form\Schema\PropertyDefinition::class)]
#[UsesClass(\Derafu\Form\Schema\SchemaGuesser::class)]
#[UsesClass(\Derafu\Form\Schema\StringSchema::class)]
#[UsesClass(\Derafu\Form\UiSchema\Control::class)]
#[UsesClass(\Derafu\Form\UiSchema\UiSchemaElementDefinition::class)]
#[UsesClass(\Derafu\Form\UiSchema\VerticalLayout::class)]
#[UsesClass(\Derafu\Form\Widget\Widget::class)]
#[UsesClass(\Derafu\Form\Widget\WidgetFactory::class)]
#[UsesClass(\Derafu\Form\Schema\ObjectSchema::class)]
#[UsesClass(\Derafu\Form\Schema\IntegerSchema::class)]
#[UsesClass(\Derafu\Form\Schema\BooleanSchema::class)]
final class FormSubmissionsRecordTest extends TestCase
{
    private const array FORMS = ['notes', 'profile', 'settings/roles'];

    private FormFactory $factory;

    private FormDataProcessor $inner;

    private RecordingFormLoader $loader;

    private RecordingFormDataProcessor $processor;

    protected function setUp(): void
    {
        FormSubmissions::reset();
        $registry = new RuleRegistry();
        (new DefaultRuleRegistrar())->register($registry);
        $this->inner = new FormDataProcessor(
            new FormRulesResolver(),
            new Processor(new RuleResolver($registry), new RuleParser())
        );
        $this->factory = new FormFactory();
        $paths = [dirname(__DIR__, 2) . '/fixtures/testing/forms'];
        $this->loader = new RecordingFormLoader(new ChainFormLoader([
            new PhpFormLoader($this->factory, $paths),
            new JsonFormLoader($this->factory, $paths),
        ]));
        $this->processor = new RecordingFormDataProcessor($this->inner);
    }

    protected function tearDown(): void
    {
        FormSubmissions::reset();
    }

    /**
     * @param array<string, mixed> $data
     */
    private function send(string $form, array $data): bool
    {
        return $this->processor->process($this->loader->load($form), $data)->isValid();
    }

    public function testAFormThatNoTestSendsIsAGap(): void
    {
        $this->assertSame([
            'notes: no test sends it.',
            'profile: no test sends it.',
            'settings/roles: no test sends it.',
        ], FormSubmissions::gaps(self::FORMS));
    }

    public function testAFormSentWithValidDataLeavesItsRulesToBreak(): void
    {
        $this->assertTrue($this->send('profile', ['name' => 'Ana']));

        $this->assertSame([
            'profile: no test breaks the rule "required" of the field "name".',
            'profile: no test breaks the rule "min_length" of the field "name".',
            'profile: no test breaks the rule "email" of the field "email".',
        ], FormSubmissions::gaps(['profile']));
    }

    public function testEachRuleThatTheDataBreaksIsRecorded(): void
    {
        $this->assertFalse($this->send('profile', ['name' => 'A', 'email' => 'not an email']));
        $this->assertSame([
            'profile: no test sends it with valid data.',
            'profile: no test breaks the rule "required" of the field "name".',
        ], FormSubmissions::gaps(['profile']), 'A name that is too short breaks its length, not that it is required.');

        $this->assertFalse($this->send('profile', []));
        $this->assertTrue($this->send('profile', ['name' => 'Ana', 'email' => 'ana@example.com']));
        $this->assertSame([], FormSubmissions::gaps(['profile']));
    }

    public function testWithoutDataTheRulesAreCheckedWithTheDataOfTheRequest(): void
    {
        $_POST = ['name' => 'A'];
        $_FILES = ['email' => 'not an email'];
        try {
            $valid = $this->send('profile', []);
        } finally {
            $_POST = [];
            $_FILES = [];
        }

        $this->assertFalse($valid);
        $this->assertSame([
            'profile: no test sends it with valid data.',
            'profile: no test breaks the rule "required" of the field "name".',
        ], FormSubmissions::gaps(['profile']), 'The processor checks the data of the request, and so does the record.');
    }

    public function testTheRulesOfTheItemsOfAListAreRecordedApart(): void
    {
        $this->assertTrue($this->send('settings/roles', ['roles' => ['admin', 'member']]));
        $this->assertFalse($this->send('settings/roles', ['roles' => ['admin', 'owner']]));
        $this->assertSame([
            'settings/roles: no test breaks the rule "required" of the field "roles".',
            'settings/roles: no test breaks the rule "min_items" of the field "roles".',
            'settings/roles: no test breaks the rule "required" of the field "roles.*".',
        ], FormSubmissions::gaps(['settings/roles']), 'A role that can not be given breaks the rule of its item.');

        $this->assertFalse($this->send('settings/roles', ['roles' => ['admin']]));
        $this->assertFalse($this->send('settings/roles', ['roles' => []]));
        $this->assertFalse($this->send('settings/roles', ['roles' => ['admin', '']]));
        $this->assertSame([], FormSubmissions::gaps(['settings/roles']));
    }

    public function testTheItemsAreInThePositionsOfTheListThatTheFormMakes(): void
    {
        $this->assertFalse($this->send('settings/roles', ['roles' => [5 => 'admin', 7 => 'owner']]));

        $this->assertSame([
            'settings/roles: no test sends it with valid data.',
            'settings/roles: no test breaks the rule "required" of the field "roles".',
            'settings/roles: no test breaks the rule "min_items" of the field "roles".',
            'settings/roles: no test breaks the rule "required" of the field "roles.*".',
        ], FormSubmissions::gaps(['settings/roles']), 'The role that can not be given is the second item of the list, not the one in the position 1 of what was sent.');
    }

    public function testOnlyTheRuleThatRejectsTheValueIsBroken(): void
    {
        $this->assertFalse($this->send('settings/roles', ['roles' => []]));

        $this->assertSame([
            'settings/roles: no test sends it with valid data.',
            'settings/roles: no test breaks the rule "min_items" of the field "roles".',
            'settings/roles: no test breaks the rule "required" of the field "roles.*".',
            'settings/roles: no test breaks the rule "in" of the field "roles.*".',
        ], FormSubmissions::gaps(['settings/roles']), 'An empty list is rejected because it is required: its length is not what the test proves.');
    }

    public function testTheRulesOfTheObjectsOfAListAreRecordedByTheirProperty(): void
    {
        $this->assertTrue($this->send('contacts', ['contacts' => [['email' => 'ana@example.com']]]));
        $this->assertFalse($this->send('contacts', ['contacts' => [['email' => 'ana@example.com'], ['email' => 'not an email']]]));

        $this->assertSame([
            'contacts: no test breaks the rule "required" of the field "contacts.*".',
            'contacts: no test breaks the rule "array" of the field "contacts.*".',
            'contacts: no test breaks the rule "required" of the field "contacts.*.email".',
        ], FormSubmissions::gaps(['contacts']), 'The email of the second contact breaks the rule of the email of every contact.');

        $this->assertFalse($this->send('contacts', ['contacts' => [['email' => '']]]));
        $this->assertFalse($this->send('contacts', ['contacts' => ['ana@example.com']]));
        $this->assertFalse($this->send('contacts', ['contacts' => [null]]));
        $this->assertSame([], FormSubmissions::gaps(['contacts']));
    }

    public function testAValueThatIsNotOfTheTypeBreaksTheCast(): void
    {
        $this->assertTrue($this->send('quantity', ['quantity' => '3']));
        $this->assertSame([
            'quantity: no test breaks the rule "integer" of the field "quantity".',
            'quantity: no test breaks the rule "required" of the field "quantity".',
            'quantity: no test breaks the rule "gte" of the field "quantity".',
        ], FormSubmissions::gaps(['quantity']), 'The cast of a number rejects what is not a number: it is a rule to break.');

        $this->assertFalse($this->send('quantity', ['quantity' => 'three']));
        $this->assertSame([
            'quantity: no test breaks the rule "required" of the field "quantity".',
            'quantity: no test breaks the rule "gte" of the field "quantity".',
        ], FormSubmissions::gaps(['quantity']), 'A text where a number goes is rejected by its cast, not by its minimum.');

        $this->assertFalse($this->send('quantity', ['quantity' => '0']));
        $this->assertFalse($this->send('quantity', []));
        $this->assertSame([], FormSubmissions::gaps(['quantity']));
    }

    public function testABoxThatIsNotCheckedBreaksThatItMustBeAccepted(): void
    {
        $this->assertTrue($this->send('terms', ['accept' => '1', 'signature' => 'Ana']));
        $this->assertFalse($this->send('terms', []));

        $this->assertSame(
            ['terms: no test breaks the rule "boolean" of the field "accept".'],
            FormSubmissions::gaps(['terms']),
            'The box that is not checked is false, which is not accepted; the cast of a text only rejects an array, as in every form, with any of its names.',
        );

        $this->assertFalse($this->send('terms', ['accept' => 'maybe']));
        $this->assertSame([], FormSubmissions::gaps(['terms']));
    }

    public function testTheRuleIsCheckedWithTheValueThatTheFormValidates(): void
    {
        $this->assertTrue($this->send('code', ['code' => ' ab ']));
        $this->assertFalse($this->send('code', ['code' => ' a ']));
        $this->assertFalse($this->send('code', ['code' => 'ef']));

        $this->assertSame(
            ['code: no test breaks the rule "regex" of the field "code".'],
            FormSubmissions::gaps(['code']),
            'Without its spaces " a " is too short, and in capitals "ef" has the letters that the code allows.',
        );
    }

    public function testAFormWithoutRulesOnlyNeedsToBeSentWithValidData(): void
    {
        $this->assertTrue($this->send('notes', ['note' => 'Anything.']));

        $this->assertSame([], FormSubmissions::gaps(['notes']));
    }

    public function testAFormThatTheRecordingLoaderDidNotLoadIsNotRecorded(): void
    {
        $form = (new PhpFormLoader($this->factory, [dirname(__DIR__, 2) . '/fixtures/testing/forms']))->load('profile');

        $this->processor->process($form, ['name' => 'Ana']);

        $this->assertNull(FormSubmissions::nameOf($form));
        $this->assertSame(['profile: no test sends it.'], FormSubmissions::gaps(['profile']));
    }

    public function testTheProcessorInAnotherContextStillRecords(): void
    {
        $processor = $this->processor->withContext(new ProcessorContext());

        $this->assertTrue($processor->process($this->loader->load('notes'), ['note' => 'Anything.'])->isValid());
        $this->assertSame([], FormSubmissions::gaps(['notes']));
    }

    public function testTheResultIsTheOneOfTheRealProcessor(): void
    {
        $data = ['name' => 'A', 'email' => 'ana@example.com'];

        $recorded = $this->processor->process($this->loader->load('profile'), $data);
        $real = $this->inner->process($this->loader->load('profile'), $data);

        $this->assertSame($real->getErrors(), $recorded->getErrors());
        $this->assertSame($real->getProcessedData(), $recorded->getProcessedData());
        $this->assertFalse($recorded->isValid());
    }

    public function testEachFormKeepsItsNameWhenOthersAreLoaded(): void
    {
        $notes = $this->loader->load('notes');
        $profile = $this->loader->load('profile');

        $this->assertSame('notes', FormSubmissions::nameOf($notes));
        $this->assertSame('profile', FormSubmissions::nameOf($profile));
    }

    public function testAFailedTestIsRecorded(): void
    {
        $this->assertFalse(FormSubmissions::hasFailures());

        FormSubmissions::failed();

        $this->assertTrue(FormSubmissions::hasFailures());
    }

    public function testTheRecordOfAnotherProcessIsJoined(): void
    {
        $this->assertTrue($this->send('profile', ['name' => 'Ana']));
        $this->assertFalse($this->send('settings/roles', ['roles' => ['admin', 'owner']]));
        $record = FormSubmissions::export();
        FormSubmissions::reset();
        $this->assertFalse($this->send('profile', ['name' => 'A', 'email' => 'no']));

        FormSubmissions::merge($record);

        $this->assertSame([
            'profile: no test breaks the rule "required" of the field "name".',
            'settings/roles: no test sends it with valid data.',
            'settings/roles: no test breaks the rule "required" of the field "roles".',
            'settings/roles: no test breaks the rule "min_items" of the field "roles".',
            'settings/roles: no test breaks the rule "required" of the field "roles.*".',
        ], FormSubmissions::gaps(['profile', 'settings/roles']), 'What each process recorded counts.');
    }

    public function testTheRecordHasWhatWasRecorded(): void
    {
        $this->assertFalse($this->send('profile', ['name' => 'A']));

        $this->assertSame([
            'sent' => ['profile'],
            'valid' => [],
            'rules' => [
                ['profile', 'name', 'required'],
                ['profile', 'name', 'min_length'],
                ['profile', 'email', 'email'],
            ],
            'broken' => [['profile', 'name', 'min_length']],
        ], FormSubmissions::export());
    }

    public function testTheRecordHasTextsAlsoWhenTheNamesAreNumbers(): void
    {
        FormSubmissions::sent('7');
        FormSubmissions::valid('7');
        FormSubmissions::rule('7', '8', '9');
        FormSubmissions::broken('7', '8', '9');

        $record = FormSubmissions::export();

        $this->assertSame(['sent' => ['7'], 'valid' => ['7'], 'rules' => [['7', '8', '9']], 'broken' => [['7', '8', '9']]], $record);
        FormSubmissions::reset();
        FormSubmissions::merge($record);
        $this->assertSame([], FormSubmissions::gaps(['7']), 'The record of a form named "7" can be joined.');
    }

    #[DataProvider('provideInvalidRecords')]
    public function testARecordThatExportDoesNotGiveIsRejected(mixed $record, string $message): void
    {
        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        FormSubmissions::merge($record);
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function provideInvalidRecords(): array
    {
        $record = ['sent' => ['profile'], 'valid' => [], 'rules' => [['profile', 'name', 'required']], 'broken' => []];

        return [
            'not an array' => ['profile', 'The record of forms must be an array, string given.'],
            'without a key' => [array_diff_key($record, ['valid' => true]), 'The key "valid" of the record of forms must be a list.'],
            'a key that is not a list' => [['sent' => ['a' => 'profile']] + $record, 'The key "sent" of the record of forms must be a list.'],
            'a form that is not a text' => [['valid' => [1]] + $record, 'The key "valid" of the record of forms has a value that is not valid.'],
            'a rule that is not a list' => [['rules' => ['profile']] + $record, 'The key "rules" of the record of forms has a value that is not valid.'],
            'a rule without its name' => [['rules' => [['profile', 'name']]] + $record, 'The key "rules" of the record of forms has a value that is not valid.'],
            'a rule with more than three' => [['broken' => [['profile', 'name', 'required', 'x']]] + $record, 'The key "broken" of the record of forms has a value that is not valid.'],
            'a rule with keys' => [['rules' => [['form' => 'profile', 'field' => 'name', 'rule' => 'required']]] + $record, 'The key "rules" of the record of forms has a value that is not valid.'],
            'a form of a rule that is not a text' => [['rules' => [[1, 'name', 'required']]] + $record, 'The key "rules" of the record of forms has a value that is not valid.'],
            'a field of a rule that is not a text' => [['rules' => [['profile', null, 'required']]] + $record, 'The key "rules" of the record of forms has a value that is not valid.'],
            'a name of a rule that is not a text' => [['rules' => [['profile', 'name', true]]] + $record, 'The key "rules" of the record of forms has a value that is not valid.'],
        ];
    }

    public function testResetForgetsWhatWasRecorded(): void
    {
        $form = $this->loader->load('notes');
        $this->processor->process($form, ['note' => 'Anything.']);
        FormSubmissions::failed();

        FormSubmissions::reset();

        $this->assertNull(FormSubmissions::nameOf($form));
        $this->assertFalse(FormSubmissions::hasFailures());
        $this->assertSame(['notes: no test sends it.'], FormSubmissions::gaps(['notes']));
    }
}
