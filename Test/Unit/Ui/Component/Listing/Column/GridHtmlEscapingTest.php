<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Channable\Test\Unit\Ui\Component\Listing\Column;

use Magento\Framework\Escaper;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magmodules\Channable\Ui\Component\Listing\Column\Order\Billing;
use Magmodules\Channable\Ui\Component\Listing\Column\Order\Customer;
use Magmodules\Channable\Ui\Component\Listing\Column\Order\Error;
use Magmodules\Channable\Ui\Component\Listing\Column\Order\Price;
use Magmodules\Channable\Ui\Component\Listing\Column\Order\Products;
use Magmodules\Channable\Ui\Component\Listing\Column\Order\Shipping;
use Magmodules\Channable\Ui\Component\Listing\Column\Returns\Item;
use Magmodules\Channable\Ui\Component\Listing\Column\Returns\Order;
use Magmodules\Channable\Ui\Component\Listing\Column\Returns\Reason;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * These columns render through ui/grid/cells/html, so whatever they return becomes innerHTML in the
 * admin. Every value below originates from a marketplace buyer or a webhook body.
 */
class GridHtmlEscapingTest extends TestCase
{
    private const PAYLOAD = '<img src=x onerror=alert(1)>';
    private const ESCAPED = '&lt;img src=x onerror=alert(1)&gt;';

    #[DataProvider('orderColumnProvider')]
    public function testOrderColumnEscapesPayloadValues(string $class, string $name, array $value): void
    {
        $column = $this->orderColumn($class, $name);

        $html = $this->render($column, [$name => json_encode($value)])[$name];

        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString(self::ESCAPED, $html);
        self::assertStringContainsString('<i class="grid-more-info">', $html);
    }

    public static function orderColumnProvider(): array
    {
        $address = [
            'first_name' => self::PAYLOAD,
            'middle_name' => self::PAYLOAD,
            'last_name' => self::PAYLOAD,
            'street' => self::PAYLOAD,
            self::PAYLOAD => 'value',
        ];

        return [
            'customer' => [Customer::class, 'customer', $address],
            'billing' => [Billing::class, 'billing', $address],
            'shipping' => [Shipping::class, 'shipping', $address],
            'products' => [Products::class, 'products', [['quantity' => 1, 'title' => self::PAYLOAD]]],
            'products quantity' => [Products::class, 'products', [['quantity' => self::PAYLOAD, 'title' => 'T']]],
            'price' => [Price::class, 'price', ['currency' => self::PAYLOAD, 'total' => '10']],
        ];
    }

    #[DataProvider('errorMessageProvider')]
    public function testErrorColumnEscapesMessage(string $message): void
    {
        $column = $this->orderColumn(Error::class, 'error_msg');

        $html = $this->render($column, ['error_msg' => $message])['error_msg'];

        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    public static function errorMessageProvider(): array
    {
        return [
            'short' => ['<img src=x onerror=a()>'],
            'long' => [str_repeat('a', 40) . self::PAYLOAD],
            'long, payload in the summary' => [self::PAYLOAD . str_repeat('a', 40)],
            'comma separated' => ['<script>a()</script>, ' . self::PAYLOAD . ', ' . self::PAYLOAD],
        ];
    }

    public function testErrorColumnKeepsPlainMessageReadable(): void
    {
        $column = $this->orderColumn(Error::class, 'error_msg');

        self::assertSame('Out of stock', $this->render($column, ['error_msg' => 'Out of stock'])['error_msg']);
    }

    public function testReasonColumnEscapesReasonAndComment(): void
    {
        $column = new Reason(new Escaper(), ...$this->columnArguments('reason'));

        $row = $this->render($column, ['reason' => self::PAYLOAD, 'comment' => self::PAYLOAD]);

        self::assertSame(self::ESCAPED . '<br/>' . self::ESCAPED, $row['reason']);
    }

    public function testReasonColumnEscapesReasonWithoutComment(): void
    {
        $column = new Reason(new Escaper(), ...$this->columnArguments('reason'));

        $row = $this->render($column, ['reason' => self::PAYLOAD, 'comment' => null]);

        self::assertSame(self::ESCAPED, $row['reason']);
    }

    public function testReasonColumnKeepsPlainTextReadable(): void
    {
        $column = new Reason(new Escaper(), ...$this->columnArguments('reason'));

        $row = $this->render($column, ['reason' => 'Wrong size', 'comment' => 'Too small']);

        self::assertSame('Wrong size<br/>Too small', $row['reason']);
    }

    public function testReturnsItemColumnEscapesItemValues(): void
    {
        $column = new Item(new Json(), new Escaper(), ...$this->columnArguments('item'));
        $item = ['quantity' => self::PAYLOAD, 'title' => self::PAYLOAD, 'gtin' => self::PAYLOAD];

        $html = (string)$this->render($column, ['item' => json_encode($item)])['item'];

        self::assertStringNotContainsString('<img', $html);
        self::assertSame(3, substr_count($html, self::ESCAPED));
    }

    public function testReturnsItemColumnEscapesUnreadableItem(): void
    {
        $column = new Item(new Json(), new Escaper(), ...$this->columnArguments('item'));

        $html = (string)$this->render($column, ['item' => self::PAYLOAD])['item'];

        self::assertSame(self::ESCAPED, $html);
    }

    public function testReturnsOrderColumnEscapesIncrementIdWithoutMagentoOrder(): void
    {
        $column = new Order(new Escaper(), ...$this->columnArguments('magento_increment_id'));

        $row = $this->render($column, ['magento_increment_id' => self::PAYLOAD, 'magento_order_id' => null]);

        self::assertSame(self::ESCAPED, $row['magento_increment_id']);
    }

    public function testReturnsOrderColumnEscapesIncrementIdInsideTheLink(): void
    {
        $context = $this->createMock(ContextInterface::class);
        $context->method('getUrl')->willReturn('https://shop.test/admin/sales/order/view/order_id/5/');
        $column = new Order(
            new Escaper(),
            $context,
            $this->createMock(UiComponentFactory::class),
            [],
            ['name' => 'magento_increment_id']
        );

        $row = $this->render($column, ['magento_increment_id' => self::PAYLOAD, 'magento_order_id' => 5]);

        self::assertSame(
            '<a href="https://shop.test/admin/sales/order/view/order_id/5/">#' . self::ESCAPED . '</a>',
            $row['magento_increment_id']
        );
    }

    private function orderColumn(string $class, string $name): Column
    {
        return new $class(new Json(), new Escaper(), ...$this->columnArguments($name));
    }

    private function columnArguments(string $name): array
    {
        return [
            $this->createMock(ContextInterface::class),
            $this->createMock(UiComponentFactory::class),
            [],
            ['name' => $name],
        ];
    }

    private function render(Column $column, array $row): array
    {
        return $column->prepareDataSource(['data' => ['items' => [$row]]])['data']['items'][0];
    }
}
