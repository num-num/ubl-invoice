<?php

namespace NumNum\UBL\Tests\Read;

use NumNum\UBL\Reader as UBLReader;
use PHPUnit\Framework\TestCase;

/**
 * @description tests multiple cac:PartyTaxScheme elements on a party (EN 16931 BT-31 and BT-32)
 */
class MultiplePartyTaxSchemesTest extends TestCase
{
    private function invoiceXml(string $supplierTaxSchemes): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<Invoice xmlns="urn:oasis:names:specification:ubl:schema:xsd:Invoice-2"
         xmlns:cac="urn:oasis:names:specification:ubl:schema:xsd:CommonAggregateComponents-2"
         xmlns:cbc="urn:oasis:names:specification:ubl:schema:xsd:CommonBasicComponents-2">
    <cbc:UBLVersionID>2.1</cbc:UBLVersionID>
    <cbc:ID>456</cbc:ID>
    <cbc:IssueDate>2024-01-01</cbc:IssueDate>
    <cbc:DocumentCurrencyCode>EUR</cbc:DocumentCurrencyCode>
    <cac:AccountingSupplierParty>
        <cac:Party>
            <cac:PostalAddress>
                <cbc:StreetName>Test Street</cbc:StreetName>
                <cbc:CityName>Test City</cbc:CityName>
                <cac:Country>
                    <cbc:IdentificationCode>DE</cbc:IdentificationCode>
                </cac:Country>
            </cac:PostalAddress>
            {$supplierTaxSchemes}
        </cac:Party>
    </cac:AccountingSupplierParty>
    <cac:AccountingCustomerParty>
        <cac:Party>
            <cac:PostalAddress>
                <cbc:StreetName>Customer Street</cbc:StreetName>
                <cbc:CityName>Customer City</cbc:CityName>
                <cac:Country>
                    <cbc:IdentificationCode>DE</cbc:IdentificationCode>
                </cac:Country>
            </cac:PostalAddress>
        </cac:Party>
    </cac:AccountingCustomerParty>
    <cac:TaxTotal>
        <cbc:TaxAmount currencyID="EUR">0</cbc:TaxAmount>
    </cac:TaxTotal>
    <cac:LegalMonetaryTotal>
        <cbc:PayableAmount currencyID="EUR">50</cbc:PayableAmount>
    </cac:LegalMonetaryTotal>
    <cac:InvoiceLine>
        <cbc:ID>1</cbc:ID>
        <cbc:InvoicedQuantity unitCode="C62">1</cbc:InvoicedQuantity>
        <cbc:LineExtensionAmount currencyID="EUR">50</cbc:LineExtensionAmount>
    </cac:InvoiceLine>
</Invoice>
XML;
    }

    private function partyTaxSchemeXml(string $companyId, string $taxSchemeId): string
    {
        return <<<XML
<cac:PartyTaxScheme>
                <cbc:CompanyID>{$companyId}</cbc:CompanyID>
                <cac:TaxScheme>
                    <cbc:ID>{$taxSchemeId}</cbc:ID>
                </cac:TaxScheme>
            </cac:PartyTaxScheme>
XML;
    }

    /**
     * @return void
     */
    public function testReadsVatIdentifierAndTaxRegistrationIdentifier()
    {
        $xml = $this->invoiceXml(
            $this->partyTaxSchemeXml('DE123456789', 'VAT') . $this->partyTaxSchemeXml('201/999/12345', 'FC')
        );

        $invoice = UBLReader::ubl()->parse($xml);
        $partyTaxSchemes = $invoice->getAccountingSupplierParty()->getParty()->getPartyTaxSchemes();

        $this->assertCount(2, $partyTaxSchemes);
        $this->assertEquals([0, 1], array_keys($partyTaxSchemes));
        $this->assertEquals('DE123456789', $partyTaxSchemes[0]->getCompanyId());
        $this->assertEquals('VAT', $partyTaxSchemes[0]->getTaxScheme()->getId());
        $this->assertEquals('201/999/12345', $partyTaxSchemes[1]->getCompanyId());
        $this->assertEquals('FC', $partyTaxSchemes[1]->getTaxScheme()->getId());
    }

    /**
     * @return void
     */
    public function testGetPartyTaxSchemeReturnsFirstPartyTaxScheme()
    {
        $xml = $this->invoiceXml(
            $this->partyTaxSchemeXml('DE123456789', 'VAT') . $this->partyTaxSchemeXml('201/999/12345', 'FC')
        );

        $invoice = UBLReader::ubl()->parse($xml);
        $partyTaxScheme = $invoice->getAccountingSupplierParty()->getParty()->getPartyTaxScheme();

        $this->assertEquals('DE123456789', $partyTaxScheme->getCompanyId());
    }

    /**
     * @return void
     */
    public function testPartyWithoutPartyTaxSchemeHasNone()
    {
        $invoice = UBLReader::ubl()->parse($this->invoiceXml(''));
        $party = $invoice->getAccountingSupplierParty()->getParty();

        $this->assertSame([], $party->getPartyTaxSchemes());
        $this->assertNull($party->getPartyTaxScheme());
    }
}
