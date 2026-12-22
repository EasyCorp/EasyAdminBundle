<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Security;

use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

/**
 * Signs the autocomplete contexts that tell the autocomplete action to load the fields of a
 * page different from the originating page (e.g. the custom page name of an embedded CRUD
 * form). The autocomplete context is a query string parameter and those page names have no
 * permission to check, so the signature is the only proof that EasyAdmin generated them.
 *
 * @internal
 */
final readonly class AutocompleteContextSigner
{
    public function __construct(
        private ParameterBagInterface $parameterBag,
    ) {
    }

    public function sign(string $crudControllerFqcn, string $propertyName, string $originatingPage, string $crudControllerPageName): string
    {
        // the secret is read here (and not injected in the constructor) because applications
        // that don't use this feature are not required to define it
        $secret = $this->parameterBag->has('kernel.secret') ? $this->parameterBag->get('kernel.secret') : null;
        if (!\is_string($secret) || '' === $secret) {
            throw new \RuntimeException('A non-empty value for the "kernel.secret" parameter is required to use autocomplete fields in embedded CRUD forms with custom page names. Did you forget to configure the "framework.secret" option?');
        }

        // the prefix makes these signatures useless for anything else signed with the same secret
        return hash_hmac('sha256', 'easyadmin_autocomplete_context|'.json_encode([$crudControllerFqcn, $propertyName, $originatingPage, $crudControllerPageName], \JSON_THROW_ON_ERROR), $secret);
    }

    public function isValid(string $signature, string $crudControllerFqcn, string $propertyName, string $originatingPage, string $crudControllerPageName): bool
    {
        // contexts without signature are checked first so that rejecting them doesn't need the secret
        return '' !== $signature && hash_equals($this->sign($crudControllerFqcn, $propertyName, $originatingPage, $crudControllerPageName), $signature);
    }
}
