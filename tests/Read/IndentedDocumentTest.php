<?php

namespace NumNum\UBL\Tests\Read;

use Doctrine\Common\Collections\ArrayCollection;
use NumNum\UBL\Invoice;
use NumNum\UBL\Reader;
use NumNum\UBL\ReaderHelper;
use PHPUnit\Framework\TestCase;

/**
 * Test reading documents with whitespace between the elements
 */
class IndentedDocumentTest extends TestCase
{
    /** @test */
    public function testReaderHelperSkipsTextBetweenElements()
    {
        // sabre/xml 4.0.10 and 4.1.3 return the whitespace, older versions do not
        $collection = new ArrayCollection([
            "\n  ",
            ['name' => '{urn:test}ID', 'value' => '1', 'attributes' => []],
            "\n  ",
            ['name' => '{urn:test}Note', 'value' => 'First', 'attributes' => []],
            "\n  ",
            ['name' => '{urn:test}Note', 'value' => 'Second', 'attributes' => []],
            "\n",
        ]);

        $this->assertSame('1', ReaderHelper::getTagValue('{urn:test}ID', $collection));
        $this->assertNull(ReaderHelper::getTag('{urn:test}Name', $collection));
        $this->assertSame(
            ['First', 'Second'],
            array_values(ReaderHelper::getArrayValue('{urn:test}Note', $collection))
        );
    }

    /** @test */
    public function testIndentedDocumentIsReadLikeOneWithoutWhitespace()
    {
        $xml = file_get_contents(__DIR__ . '/../Files/ubl-invoice-simple.xml');
        $withoutWhitespace = preg_replace('/>\s+</', '><', $xml);
        $this->assertNotSame($xml, $withoutWhitespace);

        $invoice = Reader::ubl()->parse($xml);

        $this->assertSame('FA2023-120', $invoice->getId());
        $this->assertNotEmpty($invoice->getInvoiceLines());
        $this->assertSame($this->lines(Reader::ubl()->parse($withoutWhitespace)), $this->lines($invoice));
    }

    private function lines(Invoice $invoice): array
    {
        return array_map(function ($line) {
            return [
                $line->getId(),
                $line->getItem()->getName(),
                $line->getInvoicedQuantity(),
                $line->getLineExtensionAmount(),
                $line->getTaxTotal()->getTaxAmount(),
                count($line->getTaxTotal()->getTaxSubTotals()),
            ];
        }, array_values($invoice->getInvoiceLines()));
    }
}
