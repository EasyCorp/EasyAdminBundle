<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Security;

use EasyCorp\Bundle\EasyAdminBundle\Security\AutocompleteContextSigner;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;

final class AutocompleteContextSignerTest extends TestCase
{
    public function testSignatureIsValidForTheSignedContext(): void
    {
        $signer = new AutocompleteContextSigner(new ParameterBag(['kernel.secret' => 'test_secret']));
        $signature = $signer->sign('App\Controller\UserCrudController', 'category', 'new', 'custom_page');

        static::assertTrue($signer->isValid($signature, 'App\Controller\UserCrudController', 'category', 'new', 'custom_page'));
    }

    #[DataProvider('provideOtherContexts')]
    public function testSignatureIsNotValidForAnotherContext(string $crudControllerFqcn, string $propertyName, string $originatingPage, string $crudControllerPageName): void
    {
        $signer = new AutocompleteContextSigner(new ParameterBag(['kernel.secret' => 'test_secret']));
        $signature = $signer->sign('App\Controller\UserCrudController', 'category', 'new', 'custom_page');

        static::assertFalse($signer->isValid($signature, $crudControllerFqcn, $propertyName, $originatingPage, $crudControllerPageName));
    }

    public static function provideOtherContexts(): \Generator
    {
        yield 'another CRUD controller' => ['App\Controller\PostCrudController', 'category', 'new', 'custom_page'];
        yield 'another property' => ['App\Controller\UserCrudController', 'address', 'new', 'custom_page'];
        yield 'another originating page' => ['App\Controller\UserCrudController', 'category', 'edit', 'custom_page'];
        yield 'another page name' => ['App\Controller\UserCrudController', 'category', 'new', 'edit'];
        yield 'values split in another way' => ['App\Controller\UserCrudController', 'category&2=new', 'custom_page', ''];
    }

    public function testSignatureIsNotValidForAnotherSecret(): void
    {
        $signature = (new AutocompleteContextSigner(new ParameterBag(['kernel.secret' => 'test_secret'])))->sign('App\Controller\UserCrudController', 'category', 'new', 'custom_page');
        $signer = new AutocompleteContextSigner(new ParameterBag(['kernel.secret' => 'another_secret']));

        static::assertFalse($signer->isValid($signature, 'App\Controller\UserCrudController', 'category', 'new', 'custom_page'));
    }

    public function testSigningNeedsASecret(): void
    {
        $signer = new AutocompleteContextSigner(new ParameterBag());

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('A non-empty value for the "kernel.secret" parameter is required');

        $signer->sign('App\Controller\UserCrudController', 'category', 'new', 'custom_page');
    }

    public function testMissingSignatureIsNotValidEvenWithoutASecret(): void
    {
        $signer = new AutocompleteContextSigner(new ParameterBag());

        static::assertFalse($signer->isValid('', 'App\Controller\UserCrudController', 'category', 'new', 'custom_page'));
    }
}
