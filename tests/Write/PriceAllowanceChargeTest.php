<?php

namespace NumNum\UBL\Tests\Write;

use NumNum\UBL\AllowanceCharge;
use NumNum\UBL\Generator;
use NumNum\UBL\Price;
use NumNum\UBL\Schema;
use PHPUnit\Framework\TestCase;
use Sabre\Xml\Service;

/**
 * The price must be equal to the gross price (BaseAmount) minus the discount
 * (Amount), see rule PEPPOL-EN16931-R046.
 */
class PriceAllowanceChargeTest extends TestCase
{
    private function write(string $name, $element): \SimpleXMLElement
    {
        Generator::$currencyID = 'EUR';

        $service = new Service();
        $service->namespaceMap = [
            trim(Schema::CBC, '{}') => 'cbc',
            trim(Schema::CAC, '{}') => 'cac',
        ];

        return simplexml_load_string($service->write(Schema::CAC . $name, $element));
    }

    /**
     * @test
     * @dataProvider priceProvider
     */
    public function testDiscountHasTheDecimalsOfThePrice(
        float $price,
        float $discount,
        float $grossPrice,
        array $expected
    ) {
        $allowanceCharge = (new AllowanceCharge())
            ->setChargeIndicator(false)
            ->setAmount($discount)
            ->setBaseAmount($grossPrice);

        $xml = $this->write('Price', (new Price())
            ->setPriceAmount($price)
            ->setAllowanceCharge($allowanceCharge));

        $written = $xml->children('cac', true)->AllowanceCharge->children('cbc', true);

        $this->assertSame($expected, [
            (string) $xml->children('cbc', true)->PriceAmount,
            (string) $written->Amount,
            (string) $written->BaseAmount,
        ]);
    }

    public function priceProvider(): array
    {
        return [
            // The first one is sample-discount-price.xml of the EN 16931 examples
            '4 decimals'           => [0.1212, 0.0022, 0.1234, ['0.1212', '0.0022', '0.1234']],
            '3 decimals'           => [158.125, 10, 168.125, ['158.125', '10.000', '168.125']],
            'scientific notation'  => [0.00001, 0.00002, 0.00003, ['0.00001', '0.00002', '0.00003']],
            '2 decimals'           => [84.99, 14.9985, 99.99, ['84.99', '15.00', '99.99']],
            'no decimals'          => [90, 10, 100, ['90', '10.00', '100.00']],
        ];
    }

    /** @test */
    public function testOtherAllowancesKeepTwoDecimals()
    {
        $allowanceCharge = (new AllowanceCharge())
            ->setChargeIndicator(false)
            ->setAmount(0.0022)
            ->setBaseAmount(0.1234);

        // Writing it as part of a price must not change the object itself
        $this->write('Price', (new Price())->setPriceAmount(0.1212)->setAllowanceCharge($allowanceCharge));

        $written = $this->write('AllowanceCharge', $allowanceCharge)->children('cbc', true);

        $this->assertSame('0.00', (string) $written->Amount);
        $this->assertSame('0.12', (string) $written->BaseAmount);
    }
}
