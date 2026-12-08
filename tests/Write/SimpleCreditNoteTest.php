<?php

namespace NumNum\UBL\Tests\Write;

use DateTime;
use DOMDocument;
use NumNum\UBL\AccountingParty;
use NumNum\UBL\Address;
use NumNum\UBL\Country;
use NumNum\UBL\CreditNote;
use NumNum\UBL\CreditNoteLine;
use NumNum\UBL\Generator;
use NumNum\UBL\InvoiceTypeCode;
use NumNum\UBL\Item;
use NumNum\UBL\LegalMonetaryTotal;
use NumNum\UBL\Party;
use NumNum\UBL\Price;
use NumNum\UBL\TaxCategory;
use NumNum\UBL\TaxScheme;
use NumNum\UBL\TaxSubTotal;
use NumNum\UBL\TaxTotal;
use NumNum\UBL\UnitCode;
use PHPUnit\Framework\TestCase;

/**
 * Test an UBL2.1 credit note document
 */
class SimpleCreditNoteTest extends TestCase
{
    private string $schema = 'http://docs.oasis-open.org/ubl/os-UBL-2.1/xsd/maindoc/UBL-CreditNote-2.1.xsd';

    /** @test */
    public function testIfXMLIsValid()
    {
        // Address country
        $country = (new Country())
            ->setIdentificationCode('BE');

        // Full address
        $address = (new Address())
            ->setStreetName('Korenmarkt')
            ->setBuildingNumber(1)
            ->setCityName('Gent')
            ->setPostalZone('9000')
            ->setCountry($country);

        // Supplier company node
        $supplierCompany = (new Party())
            ->setName('Supplier Company Name')
            ->setPhysicalLocation($address)
            ->setPostalAddress($address);

        // Client company node
        $clientCompany = (new Party())
            ->setName('My client')
            ->setPostalAddress($address);

        $legalMonetaryTotal = (new LegalMonetaryTotal())
            ->setPayableAmount(10 + 2)
            ->setAllowanceTotalAmount(0);

        // Tax scheme
        $taxScheme = (new TaxScheme())
            ->setId(0);

        // Product
        $productItem = (new Item())
            ->setName('Product Name')
            ->setDescription('Product Description')
            ->setSellersItemIdentification('SELLERID')
            ->setBuyersItemIdentification('BUYERID');

        // Price
        $price = (new Price())
            ->setBaseQuantity(1)
            ->setUnitCode(UnitCode::UNIT)
            ->setPriceAmount(10);

        // Invoice Line tax totals
        $lineTaxTotal = (new TaxTotal())
            ->setTaxAmount(2.1);

        // Invoice Line(s)
        $creditNoteLine = (new CreditNoteLine())
            ->setId(0)
            ->setItem($productItem)
            ->setPrice($price)
            ->setTaxTotal($lineTaxTotal)
            ->setInvoicedQuantity(1);

        $creditNoteLines = [$creditNoteLine];

        // Total Taxes
        $taxCategory = (new TaxCategory())
            ->setId(0)
            ->setName('VAT21%')
            ->setPercent(.21)
            ->setTaxScheme($taxScheme);

        $taxSubTotal = (new TaxSubTotal())
            ->setTaxableAmount(10)
            ->setTaxAmount(2.1)
            ->setTaxCategory($taxCategory);

        $taxTotal = (new TaxTotal())
            ->addTaxSubTotal($taxSubTotal)
            ->setTaxAmount(2.1);

        $accountingSupplierParty = (new AccountingParty())
            ->setParty($supplierCompany);

        $accountingCustomerParty = (new AccountingParty())
            ->setParty($clientCompany);

        // Invoice object
        $creditNote = (new CreditNote())
            ->setId(1234)
            ->setCopyIndicator(false)
            ->setIssueDate(new DateTime())
            ->setTaxPointDate(new DateTime('2026-01-15'))
            ->setNote('Credit note')
            ->setAccountingSupplierParty($accountingSupplierParty)
            ->setAccountingCustomerParty($accountingCustomerParty)
            ->setCreditNoteLines($creditNoteLines)
            ->setLegalMonetaryTotal($legalMonetaryTotal)
            ->setTaxTotal($taxTotal)
            ->setInvoiceTypeCode(InvoiceTypeCode::CREDIT_NOTE);

        $creditNote->setTaxTotals([$taxTotal])
            ->setTaxCurrencyCode('CZK')
            ->addTaxTotal(
                (new \NumNum\UBL\TaxTotal())
                    ->setTaxAmount(52.5)
                    ->setCurrencyCode('CZK')
            );

        // Test created object
        // Use \NumNum\UBL\Generator to generate an XML string
        $generator = new Generator();
        $outputXMLString = $generator->creditNote($creditNote);

        // Create PHP Native DomDocument object, that can be
        // used to validate the generated XML
        $dom = new DOMDocument();
        $dom->loadXML($outputXMLString);

        $dom->save('./tests/SimpleCreditNoteTest.xml');

        $this->assertEquals(true, $dom->schemaValidate($this->schema));

        $this->assertStringContainsString('<cbc:TaxCurrencyCode>CZK</cbc:TaxCurrencyCode>', $outputXMLString);
        $this->assertStringContainsString('<cbc:TaxAmount currencyID="EUR">2.10</cbc:TaxAmount>', $outputXMLString);
        $this->assertStringContainsString('<cbc:TaxAmount currencyID="CZK">52.50</cbc:TaxAmount>', $outputXMLString);

        $parsed = \NumNum\UBL\Reader::ubl()->parse($outputXMLString);
        $taxTotals = $parsed->getTaxTotals();

        $this->assertSame('CZK', $parsed->getTaxCurrencyCode());
        $this->assertCount(2, $taxTotals);
        $this->assertSame($taxTotals[0], $parsed->getTaxTotal());
        $this->assertSame(2.1, $taxTotals[0]->getTaxAmount());
        $this->assertSame('EUR', $taxTotals[0]->getCurrencyCode());
        $this->assertSame(52.5, $taxTotals[1]->getTaxAmount());
        $this->assertSame('CZK', $taxTotals[1]->getCurrencyCode());

        $creditNote->setTaxTotal($taxTotal)->setTaxCurrencyCode(null);
        $this->assertSame([$taxTotal], $creditNote->getTaxTotals());
        $this->assertStringNotContainsString('TaxCurrencyCode', $generator->creditNote($creditNote));
    }
}
