<?php

namespace NumNum\UBL\Tests\Read;

use NumNum\UBL\AccountingParty;
use NumNum\UBL\DebitNote;
use NumNum\UBL\DebitNoteLine;
use NumNum\UBL\Generator;
use NumNum\UBL\Item;
use NumNum\UBL\LegalMonetaryTotal;
use NumNum\UBL\Party;
use NumNum\UBL\Reader;
use NumNum\UBL\TaxTotal;
use NumNum\UBL\UnitCode;
use PHPUnit\Framework\TestCase;

/**
 * Test reading a debit note written by the generator
 */
class DebitNoteTest extends TestCase
{
    /** @test */
    public function testRequestedMonetaryTotalIsRead()
    {
        $debitNote = (new DebitNote())
            ->setId('DN-1')
            ->setIssueDate(new \DateTime('2026-01-15'))
            ->setAccountingSupplierParty((new AccountingParty())->setParty((new Party())->setName('Supplier')))
            ->setAccountingCustomerParty((new AccountingParty())->setParty((new Party())->setName('Customer')))
            ->setTaxTotal((new TaxTotal())->setTaxAmount(21))
            ->setLegalMonetaryTotal(
                (new LegalMonetaryTotal())
                    ->setLineExtensionAmount(100)
                    ->setTaxInclusiveAmount(121)
                    ->setPayableAmount(121)
            )
            ->setDebitNoteLines([
                (new DebitNoteLine())
                    ->setId('1')
                    ->setItem((new Item())->setName('Advisory hours'))
                    ->setUnitCode(UnitCode::UNIT)
                    ->setLineExtensionAmount(100)
                    ->setDebitedQuantity(1),
            ]);

        $xml = (new Generator())->debitNote($debitNote);
        $this->assertStringContainsString('<cac:RequestedMonetaryTotal>', $xml);

        $read = Reader::ubl()->parse(preg_replace('/>\s+</', '><', $xml));

        $this->assertInstanceOf(DebitNote::class, $read);
        $this->assertCount(1, $read->getDebitNoteLines());
        $this->assertEquals(100, $read->getLegalMonetaryTotal()->getLineExtensionAmount());
        $this->assertEquals(121, $read->getLegalMonetaryTotal()->getTaxInclusiveAmount());
        $this->assertEquals(121, $read->getLegalMonetaryTotal()->getPayableAmount());
    }
}
