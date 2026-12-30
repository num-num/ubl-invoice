<?php

namespace NumNum\UBL\Tests\Read;

use NumNum\UBL\Generator;
use NumNum\UBL\Invoice;
use NumNum\UBL\Reader;
use PHPUnit\Framework\TestCase;

/**
 * Test reading the issue time and the copy indicator
 */
class IssueTimeAndCopyIndicatorTest extends TestCase
{
    private function read(string $copyIndicator = '', string $issueTime = ''): Invoice
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"'
            . ' xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"'
            . ' xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">'
            . '<cbc:ID>123</cbc:ID>'
            . $copyIndicator
            . '<cbc:IssueDate>2024-01-01</cbc:IssueDate>'
            . $issueTime
            . '<cbc:InvoiceTypeCode>380</cbc:InvoiceTypeCode>'
            . '<cbc:DocumentCurrencyCode>EUR</cbc:DocumentCurrencyCode>'
            . '<cac:AccountingSupplierParty><cac:Party/></cac:AccountingSupplierParty>'
            . '<cac:AccountingCustomerParty><cac:Party/></cac:AccountingCustomerParty>'
            . '<cac:TaxTotal><cbc:TaxAmount currencyID="EUR">21.00</cbc:TaxAmount></cac:TaxTotal>'
            . '<cac:LegalMonetaryTotal>'
            . '<cbc:PayableAmount currencyID="EUR">121.00</cbc:PayableAmount>'
            . '</cac:LegalMonetaryTotal>'
            . '<cac:InvoiceLine>'
            . '<cbc:ID>1</cbc:ID>'
            . '<cbc:InvoicedQuantity unitCode="C62">1</cbc:InvoicedQuantity>'
            . '<cbc:LineExtensionAmount currencyID="EUR">100.00</cbc:LineExtensionAmount>'
            . '<cac:Item><cbc:Name>Service</cbc:Name></cac:Item>'
            . '</cac:InvoiceLine>'
            . '</Invoice>';

        return Reader::ubl()->parse($xml);
    }

    /** @test */
    public function testIssueTimeIsNullWhenTheDocumentHasNone()
    {
        $invoice = $this->read();

        $this->assertNull($invoice->getIssueTime());
        $this->assertStringNotContainsString('IssueTime', (new Generator())->invoice($invoice));
    }

    /** @test */
    public function testIssueTimeIsRead()
    {
        $invoice = $this->read('', '<cbc:IssueTime>08:30:15</cbc:IssueTime>');

        $this->assertSame('08:30:15', $invoice->getIssueTime()->format('H:i:s'));
    }

    /** @test */
    public function testCopyIndicatorIsRead()
    {
        $this->assertFalse($this->read()->isCopyIndicator());
        $this->assertFalse($this->read('<cbc:CopyIndicator>false</cbc:CopyIndicator>')->isCopyIndicator());
        $this->assertFalse($this->read('<cbc:CopyIndicator>0</cbc:CopyIndicator>')->isCopyIndicator());
        $this->assertTrue($this->read('<cbc:CopyIndicator>true</cbc:CopyIndicator>')->isCopyIndicator());
        $this->assertTrue($this->read('<cbc:CopyIndicator>1</cbc:CopyIndicator>')->isCopyIndicator());
    }
}
