<?php

namespace NumNum\UBL;

use function Sabre\Xml\Deserializer\keyValue;
use function Sabre\Xml\Deserializer\mixedContent;

use Doctrine\Common\Collections\ArrayCollection;
use Sabre\Xml\Reader;
use Sabre\Xml\Writer;
use Sabre\Xml\XmlDeserializable;
use Sabre\Xml\XmlSerializable;

class Party implements XmlSerializable, XmlDeserializable
{
    private ?string $name = null;
    private ?string $partyIdentificationId = null;
    private ?string $partyIdentificationSchemeId = null;
    private ?string $partyIdentificationSchemeName = null;
    private ?Address $postalAddress = null;
    private ?Address $physicalLocation = null;
    private ?Contact $contact = null;
    /** @var PartyTaxScheme[] $partyTaxSchemes */
    private array $partyTaxSchemes = [];
    private ?LegalEntity $legalEntity = null;
    private ?string $endpointID = null;
    private ?string $endpointID_schemeID = null;

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param string|null $name
     * @return static
     */
    public function setName(?string $name)
    {
        $this->name = $name;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getPartyIdentificationId(): ?string
    {
        return $this->partyIdentificationId;
    }

    /**
     * @param string|null $partyIdentificationId
     * @return static
     */
    public function setPartyIdentificationId(?string $partyIdentificationId)
    {
        $this->partyIdentificationId = $partyIdentificationId;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getPartyIdentificationSchemeId(): ?string
    {
        return $this->partyIdentificationSchemeId;
    }

    /**
     * @param string|null $partyIdentificationSchemeId
     * @return static
     */
    public function setPartyIdentificationSchemeId(?string $partyIdentificationSchemeId)
    {
        $this->partyIdentificationSchemeId = $partyIdentificationSchemeId;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getPartyIdentificationSchemeName(): ?string
    {
        return $this->partyIdentificationSchemeName;
    }

    /**
     * @param string|null $partyIdentificationSchemeName
     * @return static
     */
    public function setPartyIdentificationSchemeName(?string $partyIdentificationSchemeName)
    {
        $this->partyIdentificationSchemeName = $partyIdentificationSchemeName;
        return $this;
    }

    /**
     * @return Address|null
     */
    public function getPostalAddress(): ?Address
    {
        return $this->postalAddress;
    }

    /**
     * @param Address|null $postalAddress
     * @return static
     */
    public function setPostalAddress(?Address $postalAddress)
    {
        $this->postalAddress = $postalAddress;
        return $this;
    }

    /**
     * @return LegalEntity|null
     */
    public function getLegalEntity(): ?LegalEntity
    {
        return $this->legalEntity;
    }

    /**
     * @param LegalEntity|null $legalEntity
     * @return static
     */
    public function setLegalEntity(?LegalEntity $legalEntity)
    {
        $this->legalEntity = $legalEntity;
        return $this;
    }

    /**
     * @return Address|null
     */
    public function getPhysicalLocation(): ?Address
    {
        return $this->physicalLocation;
    }

    /**
     * @param Address|null $physicalLocation
     * @return static
     */
    public function setPhysicalLocation(?Address $physicalLocation)
    {
        $this->physicalLocation = $physicalLocation;
        return $this;
    }

    /**
     * Returns the first party tax scheme
     *
     * @return PartyTaxScheme|null
     */
    public function getPartyTaxScheme(): ?PartyTaxScheme
    {
        return $this->partyTaxSchemes[0] ?? null;
    }

    /**
     * Returns all party tax schemes, e.g. the VAT identifier (BT-31) and the tax registration identifier (BT-32)
     *
     * @return array<PartyTaxScheme>
     */
    public function getPartyTaxSchemes(): array
    {
        return $this->partyTaxSchemes;
    }

    /**
     * Replaces all party tax schemes with the given one
     *
     * @param PartyTaxScheme|null $partyTaxScheme
     * @return static
     */
    public function setPartyTaxScheme(?PartyTaxScheme $partyTaxScheme)
    {
        $this->partyTaxSchemes = $partyTaxScheme !== null ? [$partyTaxScheme] : [];
        return $this;
    }

    /**
     * @param PartyTaxScheme[] $partyTaxSchemes
     * @return static
     */
    public function setPartyTaxSchemes(array $partyTaxSchemes)
    {
        $this->partyTaxSchemes = array_values($partyTaxSchemes);
        return $this;
    }

    /**
     * @param PartyTaxScheme $partyTaxScheme
     * @return static
     */
    public function addPartyTaxScheme(PartyTaxScheme $partyTaxScheme)
    {
        $this->partyTaxSchemes[] = $partyTaxScheme;
        return $this;
    }

    /**
     * @return Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * @param Contact|null $contact
     * @return static
     */
    public function setContact(?Contact $contact)
    {
        $this->contact = $contact;
        return $this;
    }

    /**
     * @param $endpointID
     * @param string|int $schemeID See list at https://docs.peppol.eu/poacc/billing/3.0/codelist/eas/ and use \NumNum\UBL\EASCode
     * @return static
     */
    public function setEndpointId($endpointID, $schemeID)
    {
        $this->endpointID = $endpointID;
        $this->endpointID_schemeID = $schemeID;
        return $this;
    }

    /**
     * @return string|null
     */
    public function getEndpointId(): ?string
    {
        return $this->endpointID;
    }

    /**
     * @return string|null
     */
    public function getEndpointIDSchemeId(): ?string
    {
        return $this->endpointID_schemeID;
    }

    /**
     * The xmlSerialize method is called during xml writing.
     *
     * @param Writer $writer
     * @return void
     */
    public function xmlSerialize(Writer $writer): void
    {
        if ($this->endpointID !== null && $this->endpointID_schemeID !== null) {
            $writer->write([
                [
                    'name'       => Schema::CBC . 'EndpointID',
                    'value'      => $this->endpointID,
                    'attributes' => [
                        'schemeID' => is_numeric($this->endpointID_schemeID)
                            ? sprintf('%04d', +$this->endpointID_schemeID)
                            : $this->endpointID_schemeID
                    ]
                ]
            ]);
        }
        if ($this->partyIdentificationId !== null) {
            $partyIdentificationAttributes = [];

            if (!empty($this->getPartyIdentificationSchemeId())) {
                $partyIdentificationAttributes['schemeID'] = $this->getPartyIdentificationSchemeId();
            }

            if (!empty($this->getPartyIdentificationSchemeName())) {
                $partyIdentificationAttributes['schemeName'] = $this->getPartyIdentificationSchemeName();
            }

            $writer->write([
                Schema::CAC . 'PartyIdentification' => [
                    [
                        'name'       => Schema::CBC . 'ID',
                        'value'      => $this->partyIdentificationId,
                        'attributes' => $partyIdentificationAttributes
                    ]
                ],
            ]);
        }
        if ($this->name !== null) {
            $writer->write([
                Schema::CAC . 'PartyName' => [
                    Schema::CBC . 'Name' => $this->name
                ]
            ]);
        }
        if ($this->postalAddress !== null) {
            $writer->write([
                Schema::CAC . 'PostalAddress' => $this->postalAddress
            ]);
        }
        if ($this->physicalLocation !== null) {
            $writer->write([
               Schema::CAC . 'PhysicalLocation' => [Schema::CAC . 'Address' => $this->physicalLocation]
            ]);
        }
        foreach ($this->partyTaxSchemes as $partyTaxScheme) {
            $writer->write([
                Schema::CAC . 'PartyTaxScheme' => $partyTaxScheme
            ]);
        }
        if ($this->legalEntity !== null) {
            $writer->write([
                Schema::CAC . 'PartyLegalEntity' => $this->legalEntity
            ]);
        }
        if ($this->contact !== null) {
            $writer->write([
                Schema::CAC . 'Contact' => $this->contact
            ]);
        }
    }

    /**
     * The xmlDeserialize method is called during xml reading.
     * @param Reader $reader
     * @return static
     */
    public static function xmlDeserialize(Reader $reader)
    {
        $mixedContent = mixedContent($reader);
        $collection = new ArrayCollection($mixedContent);

        $partyName = ReaderHelper::getTag(Schema::CAC . 'PartyName', $collection);
        $partyNameName = ReaderHelper::getTag(Schema::CBC . 'Name', new ArrayCollection($partyName['value'] ?? []));

        $endpointId = ReaderHelper::getTag(Schema::CBC . 'EndpointID', $collection);
        $postalAddress = ReaderHelper::getTag(Schema::CAC . 'PostalAddress', $collection);
        $physicalLocation = ReaderHelper::getTag(Schema::CAC . 'PhysicalLocation', $collection);
        $physicalLocationAddress = ReaderHelper::getTag(
            Schema::CAC . 'Address',
            new ArrayCollection($physicalLocation['value'] ?? [])
        );

        $partyTaxSchemes = ReaderHelper::getArrayValue(Schema::CAC . 'PartyTaxScheme', $collection);
        $partyLegalEntity = ReaderHelper::getTag(Schema::CAC . 'PartyLegalEntity', $collection);
        $partyContact = ReaderHelper::getTag(Schema::CAC . 'Contact', $collection);

        $partyIdentification = ReaderHelper::getTag(Schema::CAC . 'PartyIdentification', $collection);
        $partyIdentificationId = ReaderHelper::getTag(
            Schema::CBC . 'ID',
            new ArrayCollection($partyIdentification['value'] ?? [])
        );

        return (new static())
            ->setName($partyNameName['value'] ?? null)
            ->setPostalAddress($postalAddress['value'] ?? null)
            ->setPhysicalLocation($physicalLocationAddress['value'] ?? null)
            ->setPartyTaxSchemes($partyTaxSchemes)
            ->setLegalEntity($partyLegalEntity['value'] ?? null)
            ->setContact($partyContact['value'] ?? null)
            ->setEndpointId($endpointId['value'] ?? null, $endpointId['attributes']['schemeID'] ?? null)
            ->setPartyIdentificationId($partyIdentificationId['value'] ?? null)
            ->setPartyIdentificationSchemeId($partyIdentificationId['attributes']['schemeID'] ?? null)
            ->setPartyIdentificationSchemeName($partyIdentificationId['attributes']['schemeName'] ?? null);
    }
}
