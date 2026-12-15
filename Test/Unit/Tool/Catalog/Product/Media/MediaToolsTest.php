<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Unit\Tool\Catalog\Product\Media;

use Magebit\McpCatalogTools\Model\EntityFinder;
use Magebit\McpCatalogTools\Model\Media\ImagePayloadDecoder;
use Magebit\McpCatalogTools\Model\Media\MediaGalleryEntryBuilder;
use Magebit\McpCatalogTools\Model\StoreScope;
use Magebit\McpCatalogTools\Tool\Catalog\Product\Media\MediaAdd;
use Magebit\McpCatalogTools\Tool\Catalog\Product\Media\MediaRemove;
use Magebit\McpCatalogTools\Tool\Catalog\Product\Media\MediaUpdate;
use Magento\Catalog\Api\Data\ProductAttributeMediaGalleryEntryInterface;
use Magento\Catalog\Api\Data\ProductAttributeMediaGalleryEntryInterfaceFactory;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Api\ProductAttributeMediaGalleryManagementInterface;
use Magento\Framework\Api\Data\ImageContentInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class MediaToolsTest extends TestCase
{
    /** @var array<int, string> */
    private array $calls = [];

    /** @var ProductAttributeMediaGalleryEntryInterface&MockObject */
    private ProductAttributeMediaGalleryEntryInterface $entry;

    /** @var ProductAttributeMediaGalleryManagementInterface&MockObject */
    private ProductAttributeMediaGalleryManagementInterface $galleryManagement;

    /** @var EntityFinder&MockObject */
    private EntityFinder $entityFinder;

    private StoreScope $storeScope;

    protected function setUp(): void
    {
        $this->calls = [];

        $this->entry = $this->createMock(ProductAttributeMediaGalleryEntryInterface::class);
        $this->entry->method('getId')->willReturn(7);
        $this->entry->method('getFile')->willReturn('/a/b/image.png');
        $this->entry->method('getTypes')->willReturn([]);

        $product = $this->createMock(ProductInterface::class);
        $product->method('getSku')->willReturn('SKU');
        $product->method('getMediaGalleryEntries')->willReturn([$this->entry]);
        $this->entityFinder = $this->createMock(EntityFinder::class);
        $this->entityFinder->method('productFrom')->willReturn($product);

        $this->galleryManagement = $this->createMock(ProductAttributeMediaGalleryManagementInterface::class);

        $currentStore = $this->createMock(StoreInterface::class);
        $currentStore->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($currentStore);
        $storeManager->method('setCurrentStore')->willReturnCallback(function ($store): void {
            $this->calls[] = 'switch:' . (string) $store;
        });
        $this->storeScope = new StoreScope($storeManager);
    }

    public function testUpdateKeepsTheFileAndWritesAtDefaultScope(): void
    {
        $this->entityFinder = $this->createMock(EntityFinder::class);
        $product = $this->createMock(ProductInterface::class);
        $product->method('getSku')->willReturn('SKU');
        $product->method('getMediaGalleryEntries')->willReturn([$this->entry]);
        $this->entityFinder->expects($this->once())
            ->method('productFrom')
            ->with($this->anything(), 0)
            ->willReturn($product);

        $this->entry->expects($this->never())->method('setContent');
        $this->entry->expects($this->once())->method('setLabel')->with('New label');
        // Only the read-back after saving may use get(): its entry carries base64 `content`,
        // which update() would treat as a new upload and save under a new file name.
        $this->galleryManagement->expects($this->once())
            ->method('get')
            ->willReturnCallback(function () {
                $this->calls[] = 'get';
                return $this->entry;
            });
        $this->galleryManagement->expects($this->once())
            ->method('update')
            ->with('SKU', $this->identicalTo($this->entry))
            ->willReturnCallback(function () {
                $this->calls[] = 'update';
                return true;
            });

        $this->updateTool()->execute(['sku' => 'SKU', 'entry_id' => 7, 'label' => 'New label']);

        $this->assertSame(['switch:0', 'update', 'get', 'switch:1'], $this->calls);
    }

    public function testUpdateRejectsUnknownEntryWithoutSaving(): void
    {
        $this->galleryManagement->expects($this->never())->method('update');
        $this->expectException(NoSuchEntityException::class);

        try {
            $this->updateTool()->execute(['sku' => 'SKU', 'entry_id' => 8, 'label' => 'New label']);
        } finally {
            $this->assertSame(['switch:0', 'switch:1'], $this->calls);
        }
    }

    public function testAddLoadsTheProductAtDefaultScopeAndWritesThere(): void
    {
        $content = $this->createMock(ImageContentInterface::class);
        $decoder = $this->createMock(ImagePayloadDecoder::class);
        $decoder->method('create')->willReturn($content);

        $newEntry = $this->createMock(ProductAttributeMediaGalleryEntryInterface::class);
        $factory = $this->createMock(ProductAttributeMediaGalleryEntryInterfaceFactory::class);
        $factory->method('create')->willReturn($newEntry);

        $this->galleryManagement->expects($this->once())
            ->method('create')
            ->with('SKU', $this->identicalTo($newEntry))
            ->willReturnCallback(function () {
                $this->calls[] = 'create';
                return 7;
            });
        $this->galleryManagement->method('get')->with('SKU', 7)->willReturnCallback(function () {
            $this->calls[] = 'get';
            return $this->entry;
        });

        $this->entityFinder = $this->createMock(EntityFinder::class);
        $addProduct = $this->createMock(ProductInterface::class);
        $addProduct->method('getSku')->willReturn('SKU');
        $this->entityFinder->expects($this->once())
            ->method('productFrom')
            ->with($this->anything(), 0)
            ->willReturn($addProduct);

        $tool = new MediaAdd(
            $this->entityFinder,
            $decoder,
            new MediaGalleryEntryBuilder($factory),
            $this->galleryManagement,
            $this->storeScope
        );
        $tool->execute(['sku' => 'SKU', 'content_base64' => 'AAAA', 'types' => ['image']]);

        $this->assertSame(['switch:0', 'create', 'get', 'switch:1'], $this->calls);
    }

    public function testRemoveLoadsTheProductAtDefaultScopeAndWritesThere(): void
    {
        $this->galleryManagement->method('get')->with('SKU', 7)->willReturn($this->entry);
        $this->galleryManagement->expects($this->once())
            ->method('remove')
            ->with('SKU', 7)
            ->willReturnCallback(function () {
                $this->calls[] = 'remove';
                return true;
            });

        $this->entityFinder = $this->createMock(EntityFinder::class);
        $removeProduct = $this->createMock(ProductInterface::class);
        $removeProduct->method('getSku')->willReturn('SKU');
        $this->entityFinder->expects($this->once())
            ->method('productFrom')
            ->with($this->anything(), 0)
            ->willReturn($removeProduct);

        $tool = new MediaRemove($this->entityFinder, $this->galleryManagement, $this->storeScope);
        $tool->execute(['sku' => 'SKU', 'entry_id' => 7]);

        $this->assertSame(['switch:0', 'remove', 'switch:1'], $this->calls);
    }

    private function updateTool(): MediaUpdate
    {
        return new MediaUpdate(
            $this->entityFinder,
            new MediaGalleryEntryBuilder($this->createMock(ProductAttributeMediaGalleryEntryInterfaceFactory::class)),
            $this->galleryManagement,
            $this->storeScope
        );
    }
}
