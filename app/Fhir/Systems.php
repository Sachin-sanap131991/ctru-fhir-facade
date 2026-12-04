<?php

declare(strict_types=1);

namespace App\Fhir;

/**
 * Canonical URIs for code systems and identifier namespaces used in the facade.
 *
 * HL7 terminology URIs are the official R4 ones. The `sid` namespaces are owned by
 * this CTRU deployment (".example" is a reserved placeholder domain) and would be
 * replaced by the URIs published by NRCeS / ABDM when they exist.
 */
final class Systems
{
    // HL7 FHIR R4 terminology.
    public const STUDY_PHASE = 'http://terminology.hl7.org/CodeSystem/research-study-phase';

    public const AE_SERIOUSNESS = 'http://terminology.hl7.org/CodeSystem/adverse-event-seriousness';

    public const IDENTIFIER_TYPE = 'http://terminology.hl7.org/CodeSystem/v2-0203';

    // Identifier namespaces owned by the CTRU portal.
    private const BASE = 'https://ctru.chakra.example/fhir';

    public const CTRI_REGISTRATION = self::BASE.'/sid/ctri-registration';

    public const ETHICS_APPROVAL = self::BASE.'/sid/ethics-committee-approval';

    public const SCREENING_CODE = self::BASE.'/sid/subject-screening-code';

    // Extensions for data that has no native R4 element.
    public const EXT_PARTICIPATING_SITES = self::BASE.'/StructureDefinition/participating-sites-count';

    public const EXT_SITE_INSTITUTION = self::BASE.'/StructureDefinition/site-institution';

    private function __construct() {}
}
