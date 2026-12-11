<?php declare(strict_types=1);

namespace LokiCheckout\LoosenCityValidator\Test\Unit\Validator;

use LokiCheckout\LoosenCityValidator\Validator\CityValidator;
use Magento\Customer\Model\Customer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class CityValidatorTest extends TestCase
{
    /**
     * @dataProvider validCityProvider
     */
    #[DataProvider('validCityProvider')]
    public function testValidCity(string $city): void
    {
        $validator = new CityValidator();
        $this->assertTrue($validator->isValid($this->createCustomer($city)));
        $this->assertSame([], $validator->getMessages());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validCityProvider(): array
    {
        return [
            'empty' => [''],
            'simple' => ['Amsterdam'],
            'precomposed accent' => ["Z\u{00FC}rich"],
            'combining accent' => ["Zu\u{0308}rich"],
            'period' => ['St. Gallen'],
            'typographic apostrophe' => ['L’Aquila'],
            'straight apostrophe' => ["'s-Hertogenbosch"],
            'parentheses' => ['Bergen op Zoom (NB)'],
            'comma and ampersand' => ['Foo, Bar & Baz'],
            'slash' => ['Brussel/Bruxelles'],
            'digits' => ['Paris 15'],
            'maximum length in characters' => [str_repeat('ü', 100)],
        ];
    }

    /**
     * @dataProvider invalidCityProvider
     */
    #[DataProvider('invalidCityProvider')]
    public function testInvalidCity(string $city): void
    {
        $validator = new CityValidator();
        $this->assertFalse($validator->isValid($this->createCustomer($city)));
        $this->assertNotEmpty($validator->getMessages());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidCityProvider(): array
    {
        return [
            'script tag' => ['<script>alert(1)</script>'],
            'attribute injection' => ['"><img src=x onerror=alert(1)>'],
            'template directive' => ['{{var this.getTemplateFilter()}}'],
            'newline' => ["Amster\ndam"],
            'tab' => ["Amster\tdam"],
            'formula' => ['=HYPERLINK("x")'],
            'invalid utf-8' => ["\xff\xfe"],
            'too long' => [str_repeat('a', 101)],
        ];
    }

    private function createCustomer(string $city): Customer
    {
        $customer = (new ReflectionClass(Customer::class))->newInstanceWithoutConstructor();
        $customer->setData('city', $city);

        return $customer;
    }
}
