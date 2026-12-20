<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Router;

use EasyCorp\Bundle\EasyAdminBundle\Router\EntityIdReader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class EntityIdReaderTest extends TestCase
{
    /**
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $query
     */
    #[DataProvider('provideRequests')]
    public function testFromRequest(array $attributes, array $query, mixed $expectedEntityId): void
    {
        $request = new Request($query, [], $attributes);

        $this->assertSame($expectedEntityId, EntityIdReader::fromRequest($request));
    }

    public static function provideRequests(): \Generator
    {
        yield 'no entity ID' => [[], [], null];

        yield '{entityId}' => [
            ['entityId' => '2', '_route_params' => ['entityId' => '2']], [], '2',
        ];

        yield '{id}' => [
            ['id' => '2', '_route_params' => ['id' => '2']], [], '2',
        ];

        yield '{entityId:category.id}' => [
            ['category' => ['id' => '2'], '_route_params' => ['entityId' => '2']], [], '2',
        ];

        yield '{id:category.id}' => [
            ['category' => ['id' => '2'], '_route_params' => ['id' => '2']], [], '2',
        ];

        yield '{entityId} and {id}' => [
            ['entityId' => '2', 'id' => '5', '_route_params' => ['entityId' => '2', 'id' => '5']], [], '2',
        ];

        // the mapped "entityId" is only stored in "_route_params", but it still
        // identifies the current entity instead of the unrelated "id" placeholder
        yield '{entityId:category.id} and {id}' => [
            ['category' => ['id' => '2'], 'id' => '5', '_route_params' => ['entityId' => '2', 'id' => '5']], [], '2',
        ];

        yield '{entityId:category.id} and {id:replacement.id}' => [
            ['category' => ['id' => '2'], 'replacement' => ['id' => '5'], '_route_params' => ['entityId' => '2', 'id' => '5']], [], '2',
        ];

        yield 'entityId in the query string' => [[], ['entityId' => '2'], '2'];

        yield '{id} wins over entityId in the query string' => [
            ['id' => '2', '_route_params' => ['id' => '2']], ['entityId' => '5'], '2',
        ];

        yield 'id in the query string is ignored' => [[], ['id' => '2'], null];
    }
}
