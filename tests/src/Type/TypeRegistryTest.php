<?php

declare(strict_types=1);

/**
 * Derafu: Form - Declarative Forms, Seamless Rendering.
 *
 * Copyright (c) 2026 Esteban De La Fuente Rubio / Derafu <https://www.derafu.dev>
 * Licensed under the MIT License.
 * See LICENSE file for more details.
 */

namespace Derafu\TestsForm\Type;

use Derafu\Form\Type\BooleanType;
use Derafu\Form\Type\EmailType;
use Derafu\Form\Type\FloatType;
use Derafu\Form\Type\IntegerType;
use Derafu\Form\Type\TextareaType;
use Derafu\Form\Type\TextType;
use Derafu\Form\Type\TypeProvider;
use Derafu\Form\Type\TypeRegistry;
use Derafu\Translation\Exception\Logic\TranslatableInvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * The registry has each type by its name and by its class, tells which ones can
 * be guessed and gives them in the order in which they were registered.
 */
#[UsesClass(\Derafu\Form\Type\BooleanType::class)]
#[UsesClass(\Derafu\Form\Type\EmailType::class)]
#[UsesClass(\Derafu\Form\Type\FloatType::class)]
#[UsesClass(\Derafu\Form\Type\TextType::class)]
#[UsesClass(\Derafu\Form\Type\TextareaType::class)]
#[CoversClass(TypeRegistry::class)]
#[CoversClass(TypeProvider::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Abstract\AbstractType::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\Derafu\Form\Schema\Pattern::class)]
final class TypeRegistryTest extends TestCase
{
    #[Test]
    public function shouldGiveEachTypeByItsNameAndByItsClass(): void
    {
        $registry = new TypeRegistry([new EmailType(), new TextType()]);

        $this->assertTrue($registry->has('email'));
        $this->assertTrue($registry->has(EmailType::class));
        $this->assertTrue($registry->has('text'));
        $this->assertFalse($registry->has('boolean'));
        $this->assertSame($registry->get('email'), $registry->get(EmailType::class));
        $this->assertInstanceOf(TextType::class, $registry->get('text'));
    }

    #[Test]
    public function shouldSayWhichTypesItHasWhenOneIsNotThere(): void
    {
        $registry = new TypeRegistry([new EmailType()]);

        $this->expectException(TranslatableInvalidArgumentException::class);
        $this->expectExceptionMessage("Type 'boolean' not found in registry. Available types: email, Derafu\\Form\\Type\\EmailType.");

        $registry->get('boolean');
    }

    #[Test]
    public function shouldGiveTheGuessableTypesOnceEachInTheOrderOfTheRegistration(): void
    {
        $registry = new TypeRegistry([new FloatType(), new TextareaType(), new EmailType(), new BooleanType(), new TextType()]);

        $guessable = array_map(static fn ($type): string => $type::class, $registry->getGuessableTypes());

        $this->assertSame([FloatType::class, EmailType::class, BooleanType::class], $guessable);
        $this->assertSame($guessable, array_map(static fn ($type): string => $type::class, $registry->getGuessableTypes()));
    }

    #[Test]
    public function shouldGiveNoGuessableTypeWhenThereAreNone(): void
    {
        $this->assertSame([], (new TypeRegistry([new TextareaType()]))->getGuessableTypes());
        $this->assertSame([], (new TypeRegistry())->getGuessableTypes());
    }

    #[Test]
    public function shouldListTheGuessableTypesOfTheProviderWithTheIntegerBeforeTheFloat(): void
    {
        $types = (new TypeProvider())->getTypes();

        $this->assertSame(EmailType::class, $types[0]);
        $this->assertLessThan(array_search(FloatType::class, $types, true), array_search(IntegerType::class, $types, true));
        $this->assertSame(TextType::class, $types[array_key_last($types)]);
    }
}
