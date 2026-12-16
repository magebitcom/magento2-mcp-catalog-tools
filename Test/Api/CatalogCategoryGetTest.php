<?php
/**
 * @author    Magebit <info@magebit.com>
 * @copyright Copyright (c) Magebit, Ltd. (https://magebit.com)
 * @license   MIT
 */
declare(strict_types=1);

namespace Magebit\McpCatalogTools\Test\Api;

use Magebit\Mcp\Model\JsonRpc\ErrorCode;
use Magebit\Mcp\Test\Api\McpTestCase;

/**
 * `catalog.category.get` end-to-end. The upstream `category.php` fixture
 * creates category id 333 under parent 2.
 */
class CatalogCategoryGetTest extends McpTestCase
{
    /**
     * @magentoApiDataFixture Magento/User/_files/user_with_role.php
     * @magentoApiDataFixture Magento/Catalog/_files/category.php
     */
    public function testGetByIdReturnsDefaultSlices(): void
    {
        $response = $this->toolsCall('catalog.category.get', ['id' => 333]);

        $this->assertJsonRpcSuccess($response);
        $payload = $this->decodePayload($response);

        foreach (['identity', 'state', 'tree', 'content', 'meta', 'products', 'timestamps'] as $key) {
            self::assertArrayHasKey($key, $payload, sprintf('Missing %s slice.', $key));
        }
        $identity = $payload['identity'] ?? null;
        self::assertIsArray($identity);
        self::assertSame(333, $identity['entity_id'] ?? null);
        $tree = $payload['tree'] ?? null;
        self::assertIsArray($tree);
        self::assertSame(2, $tree['parent_id'] ?? null);
    }

    /**
     * @magentoApiDataFixture Magento/User/_files/user_with_role.php
     * @magentoApiDataFixture Magento/Catalog/_files/category.php
     */
    public function testExcludeDropsProductsSlice(): void
    {
        $response = $this->toolsCall('catalog.category.get', [
            'id' => 333,
            'exclude' => ['products'],
        ]);

        $this->assertJsonRpcSuccess($response);
        $payload = $this->decodePayload($response);

        self::assertArrayNotHasKey('products', $payload);
        // Other default slices should still be present.
        self::assertArrayHasKey('identity', $payload);
    }

    /**
     * @magentoApiDataFixture Magento/User/_files/user_with_role.php
     */
    public function testReturnsErrorForMissingId(): void
    {
        $response = $this->toolsCall('catalog.category.get', ['id' => 99999999]);

        $this->assertJsonRpcError($response, ErrorCode::TOOL_EXECUTION_FAILED->value, 200);
    }

    /**
     * @phpstan-param array{status: int, headers: array<string, string>, body: array<string, mixed>|null} $response
     * @phpstan-return array<string, mixed>
     */
    private function decodePayload(array $response): array
    {
        $body = $response['body'];
        self::assertIsArray($body);
        $result = $body['result'] ?? null;
        self::assertIsArray($result);
        $content = $result['content'] ?? null;
        self::assertIsArray($content);
        $item = $content[0] ?? null;
        self::assertIsArray($item);
        $text = $item['text'] ?? null;
        self::assertIsString($text);
        $decoded = json_decode($text, true);
        self::assertIsArray($decoded);
        return $decoded;
    }
}
