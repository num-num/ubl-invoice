<?php

namespace NumNum\UBL\Tests\Write;

use PHPUnit\Framework\TestCase;

/**
 * Test writing a party with a VAT identifier (BT-31) and a tax registration identifier (BT-32)
 */
class MultiplePartyTaxSchemesTest extends TestCase
{
    private $schema = 'http://docs.oasis-open.org/ubl/os-UBL-2.2/xsd/maindoc/UBL-Invoice-2.2.xsd';

    private function createInvoice(): \NumNum\UBL\Invoice
    {
        $country = (new \NumNum\UBL\Country())
            ->setIdentificationCode('DE');

        $address = (new \NumNum\UBL\Address())
            ->setStreetName('Musterstrasse')
            ->setBuildingNumber(1)
            ->setCityName('Berlin')
            ->setPostalZone('10115')
            ->setCountry($country);

        $vatIdentifier = (new \NumNum\UBL\PartyTaxScheme())
            ->setCompanyId('DE123456789')
            ->setTaxScheme((new \NumNum\UBL\TaxScheme())->setId('VAT'));

        $taxRegistrationIdentifier = (new \NumNum\UBL\PartyTaxScheme())
            ->setCompanyId('201/999/12345')
            ->setTaxScheme((new \NumNum\UBL\TaxScheme())->setId('FC'));

        $supplierCompany = (new \NumNum\UBL\Party())
            ->setName('Supplier Company Name')
            ->setPostalAddress($address)
            ->addPartyTaxScheme($vatIdentifier)
            ->addPartyTaxScheme($taxRegistrationIdentifier);

        $clientCompany = (new \NumNum\UBL\Party())
            ->setName('My client')
            ->setPostalAddress($address);

        $legalMonetaryTotal = (new \NumNum\UBL\LegalMonetaryTotal())
            ->setPayableAmount(10 + 2)
            ->setAllowanceTotalAmount(0);

        $taxScheme = (new \NumNum\UBL\TaxScheme())
            ->setId(0);

        $productItem = (new \NumNum\UBL\Item())
            ->setName('Product Name')
            ->setDescription('Product Description');

        $price = (new \NumNum\UBL\Price())
            ->setBaseQuantity(1)
            ->setUnitCode(\NumNum\UBL\UnitCode::UNIT)
            ->setPriceAmount(10);

        $lineTaxTotal = (new \NumNum\UBL\TaxTotal())
            ->setTaxAmount(2.1);

        $invoiceLine = (new \NumNum\UBL\InvoiceLine())
            ->setId(0)
            ->setItem($productItem)
            ->setPrice($price)
            ->setTaxTotal($lineTaxTotal)
            ->setInvoicedQuantity(1);

        $taxCategory = (new \NumNum\UBL\TaxCategory())
            ->setId(0)
            ->setName('VAT21%')
            ->setPercent(.21)
            ->setTaxScheme($taxScheme);

        $taxSubTotal = (new \NumNum\UBL\TaxSubTotal())
            ->setTaxableAmount(10)
            ->setTaxAmount(2.1)
            ->setTaxCategory($taxCategory);

        $taxTotal = (new \NumNum\UBL\TaxTotal())
            ->addTaxSubTotal($taxSubTotal)
            ->setTaxAmount(2.1);

        return (new \NumNum\UBL\Invoice())
            ->setUBLVersionId('2.2')
            ->setId(1234)
            ->setCopyIndicator(false)
            ->setIssueDate(new \DateTime())
            ->setInvoiceTypeCode(\NumNum\UBL\InvoiceTypeCode::INVOICE)
            ->setDueDate(new \DateTime())
            ->setAccountingSupplierParty((new \NumNum\UBL\AccountingParty())->setParty($supplierCompany))
            ->setAccountingCustomerParty((new \NumNum\UBL\AccountingParty())->setParty($clientCompany))
            ->setInvoiceLines([$invoiceLine])
            ->setLegalMonetaryTotal($legalMonetaryTotal)
            ->setTaxTotal($taxTotal);
    }

    public function testIfXMLIsValid()
    {
        $outputXMLString = (new \NumNum\UBL\Generator())->invoice($this->createInvoice());

        $dom = new \DOMDocument();
        $dom->loadXML($outputXMLString);

        $this->assertEquals(true, $dom->schemaValidate($this->schema));
    }

    public function testWritesAllPartyTaxSchemesInOrder()
    {
        $outputXMLString = (new \NumNum\UBL\Generator())->invoice($this->createInvoice());

        $dom = new \DOMDocument();
        $dom->loadXML($outputXMLString);
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('cac', 'urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2');
        $xpath->registerNamespace('cbc', 'urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2');

        $companyIds = [];
        foreach ($xpath->query('//cac:AccountingSupplierParty/cac:Party/cac:PartyTaxScheme/cbc:CompanyID') as $node) {
            $companyIds[] = $node->textContent;
        }

        $this->assertEquals(['DE123456789', '201/999/12345'], $companyIds);
    }

    public function testSetPartyTaxSchemeReplacesAllPartyTaxSchemes()
    {
        $party = $this->createInvoice()->getAccountingSupplierParty()->getParty();
        $replacement = (new \NumNum\UBL\PartyTaxScheme())
            ->setCompanyId('DE987654321')
            ->setTaxScheme((new \NumNum\UBL\TaxScheme())->setId('VAT'));

        $party->setPartyTaxScheme($replacement);

        $this->assertEquals([$replacement], $party->getPartyTaxSchemes());
    }
}
