<?php

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Dto;

use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Dto\AssetDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\AssetsDto;
use PHPUnit\Framework\TestCase;

final class AssetsDtoTest extends TestCase
{
    public function testRepriseAssetsDefaultsToEmptyArray(): void
    {
        $this->assertSame([], (new AssetsDto())->getRepriseAssets());
    }

    public function testAddRepriseAsset(): void
    {
        $assetsDto = new AssetsDto();
        $assetsDto->addRepriseAsset(new AssetDto('admin'));

        $this->assertArrayHasKey('admin', $assetsDto->getRepriseAssets());
    }

    public function testAddRepriseAssetThrowsOnDuplicate(): void
    {
        $assetsDto = new AssetsDto();
        $assetsDto->addRepriseAsset(new AssetDto('admin'));

        $this->expectException(\InvalidArgumentException::class);
        $assetsDto->addRepriseAsset(new AssetDto('admin'));
    }

    public function testLoadedOnFiltersRepriseAssetsByPage(): void
    {
        $assetsDto = new AssetsDto();
        $indexOnly = new AssetDto('index-entry');
        $indexOnly->setLoadedOn(KeyValueStore::new([Crud::PAGE_INDEX => Crud::PAGE_INDEX]));
        $assetsDto->addRepriseAsset($indexOnly);

        $detailOnly = new AssetDto('detail-entry');
        $detailOnly->setLoadedOn(KeyValueStore::new([Crud::PAGE_DETAIL => Crud::PAGE_DETAIL]));
        $assetsDto->addRepriseAsset($detailOnly);

        $filtered = $assetsDto->loadedOn(Crud::PAGE_INDEX);

        $this->assertArrayHasKey('index-entry', $filtered->getRepriseAssets());
        $this->assertArrayNotHasKey('detail-entry', $filtered->getRepriseAssets());
    }

    public function testLoadedOnFiltersAssetMapperAssetsByPage(): void
    {
        $assetsDto = new AssetsDto();
        $indexOnly = new AssetDto('index-entry');
        $indexOnly->setLoadedOn(KeyValueStore::new([Crud::PAGE_INDEX => Crud::PAGE_INDEX]));
        $assetsDto->addAssetMapperAsset($indexOnly);

        $detailOnly = new AssetDto('detail-entry');
        $detailOnly->setLoadedOn(KeyValueStore::new([Crud::PAGE_DETAIL => Crud::PAGE_DETAIL]));
        $assetsDto->addAssetMapperAsset($detailOnly);

        $this->assertSame(['index-entry' => $indexOnly], $assetsDto->loadedOn(Crud::PAGE_INDEX)->getAssetMapperAssets());
    }

    public function testMergeWithMergesRepriseAssets(): void
    {
        $a = new AssetsDto();
        $a->addRepriseAsset(new AssetDto('a-entry'));

        $b = new AssetsDto();
        $b->addRepriseAsset(new AssetDto('b-entry'));

        $a->mergeWith($b);

        $this->assertArrayHasKey('a-entry', $a->getRepriseAssets());
        $this->assertArrayHasKey('b-entry', $a->getRepriseAssets());
    }

    public function testMergeWithDoesNotRepeatHtmlContents(): void
    {
        $a = new AssetsDto();
        $a->addHtmlContentToHead('<meta name="a">');
        $a->addHtmlContentToBody('<script>a</script>');

        $b = new AssetsDto();
        $b->addHtmlContentToHead('<meta name="b">');
        $b->addHtmlContentToHead('<meta name="a">');
        $b->addHtmlContentToBody('<script>a</script>');
        $b->addHtmlContentToBody('<script>b</script>');

        $a->mergeWith($b);

        $this->assertSame(['<meta name="a">', '<meta name="b">'], $a->getHeadContents());
        $this->assertSame(['<script>a</script>', '<script>b</script>'], $a->getBodyContents());
    }
}
