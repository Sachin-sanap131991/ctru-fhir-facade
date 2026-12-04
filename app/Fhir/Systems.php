<?php

declare(strict_types=1);

namespace App\Fhir;

/**
 * Code system / identifier URIs. HL7 ones are official. The ctru.chakra.example
 * ones are placeholders until NRCeS/ABDM publish real ones.
 */
final class Systems
{
    public const STUDY_PHASE = 'http://terminology.hl7.org/CodeSystem/research-study-phase';

    public const AE_SERIOUSNESS = 'http://terminology.hl7.org/CodeSystem/adverse-event-seriousness';

    public const IDENTIFIER_TYPE = 'http://terminology.hl7.org/CodeSystem/v2-0203';

    private const BASE = 'https://ctru.chakra.example/fhir';

    public const CTRI_REGISTRATION = self::BASE.'/sid/ctri-registration';

    public const ETHICS_APPROVAL = self::BASE.'/sid/ethics-committee-approval';

    public const SCREENING_CODE = self::BASE.'/sid/subject-screening-code';

    // no native R4 element for these
    public const EXT_PARTICIPATING_SITES = self::BASE.'/StructureDefinition/participating-sites-count';

    public const EXT_SITE_INSTITUTION = self::BASE.'/StructureDefinition/site-institution';

    private function __construct() {}
}
