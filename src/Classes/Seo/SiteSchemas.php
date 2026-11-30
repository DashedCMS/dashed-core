<?php

namespace Dashed\DashedCore\Classes\Seo;

use Spatie\SchemaOrg\Schema;
use Spatie\SchemaOrg\BaseType;

/**
 * Zet het profiel-array van BusinessProfile om in schema-objecten. Geen
 * database en geen request: alleen het array erin, het schema eruit, zodat
 * dit met een handgemaakt profiel te testen is. Een ontbrekende waarde
 * laat de eigenschap weg; Google rekent een lege string als fout.
 */
class SiteSchemas
{
    public static function organization(array $profile): BaseType
    {
        $type = in_array($profile['type'] ?? null, BusinessProfile::TYPES, true) ? $profile['type'] : 'Organization';

        /** @var BaseType $schema */
        $schema = Schema::{lcfirst($type)}();
        $schema->setProperty('@id', $profile['id']);
        $schema->name($profile['name']);
        $schema->legalName($profile['name']);
        $schema->url($profile['url']);

        if ($logo = $profile['logo'] ?? null) {
            $image = Schema::imageObject()->url($logo['url']);

            if (! empty($logo['width']) && ! empty($logo['height'])) {
                $image->width((int) $logo['width'])->height((int) $logo['height']);
            }

            $schema->logo($image)->image($image);
        }

        // Land als ISO-code en telefoon in E.164: Google en de validators verwachten die vorm. Alleen hier, de
        // instellingen zelf blijven zoals ze zijn ingevuld.
        $country = SchemaValues::countryCode($profile['address']['addressCountry'] ?? null);
        $telephone = SchemaValues::telephone($profile['telephone'] ?? null, $country);

        if ($telephone) {
            $schema->telephone($telephone);
        }

        if ($profile['email'] ?? null) {
            $schema->email($profile['email']);
        }

        if ($profile['foundingDate'] ?? null) {
            $schema->foundingDate($profile['foundingDate']);
        }

        if ($address = $profile['address'] ?? null) {
            $postal = Schema::postalAddress();
            $address['addressCountry'] = $country;

            foreach (['streetAddress', 'postalCode', 'addressLocality', 'addressCountry'] as $property) {
                if (! empty($address[$property])) {
                    $postal->setProperty($property, $address[$property]);
                }
            }

            $schema->address($postal);
        }

        // Een OnlineStore of Organization is geen plaats: openingstijden,
        // prijsklasse en geo bestaan daar niet en de validator meldt ze.
        // Uren horen daar bij de klantenservice (contactPoint.hoursAvailable).
        $isLocal = in_array($type, BusinessProfile::LOCAL_TYPES, true);
        $hours = ! empty($profile['openingHours']) ? array_map(
            fn (array $rule) => Schema::openingHoursSpecification()
                ->dayOfWeek($rule['days'])
                ->opens($rule['opens'])
                ->closes($rule['closes']),
            array_values($profile['openingHours']),
        ) : [];

        if ($telephone || ($profile['email'] ?? null) || (! $isLocal && $hours)) {
            $contact = Schema::contactPoint()->contactType('customer service');

            if ($telephone) {
                $contact->telephone($telephone);
            }

            if ($profile['email'] ?? null) {
                $contact->email($profile['email']);
            }

            if (! $isLocal && $hours) {
                $contact->hoursAvailable($hours);
            }

            $schema->contactPoint($contact);
        }

        if (! empty($profile['sameAs'])) {
            $schema->sameAs(array_values($profile['sameAs']));
        }

        if ($isLocal && $hours) {
            $schema->openingHoursSpecification($hours);
        }

        if ($isLocal && ($profile['priceRange'] ?? null)) {
            $schema->priceRange($profile['priceRange']);
        }

        if ($isLocal && ($geo = $profile['geo'] ?? null)) {
            $schema->geo(Schema::geoCoordinates()->latitude($geo['latitude'])->longitude($geo['longitude']));
        }

        if ($rating = $profile['rating'] ?? null) {
            $schema->aggregateRating(
                Schema::aggregateRating()
                    ->ratingValue($rating['value'])
                    ->bestRating(5)
                    ->worstRating(1)
                    ->reviewCount($rating['count']),
            );
        }

        if (! empty($profile['reviews'])) {
            $schema->review(array_map(function (array $review) {
                $body = static::cleanText($review['body'] ?? '');
                $node = Schema::review()
                    ->name(static::reviewTitle($body))
                    ->author(Schema::person()->name(static::cleanText($review['name'] ?? '') ?: 'Anoniem'))
                    ->reviewBody($body)
                    ->reviewRating(Schema::rating()->ratingValue((int) $review['stars'])->bestRating(5)->worstRating(1));

                if (! empty($review['date'])) {
                    $node->datePublished($review['date']);
                }

                return $node;
            }, array_values($profile['reviews'])));
        }

        return $schema;
    }

    /** Eén regel zonder dubbele spaties: een review-tekst bevat vaak regeleinden. */
    public static function cleanText(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** De eerste 60 tekens van de review, afgekapt op een woordgrens. */
    public static function reviewTitle(string $body): string
    {
        if ($body === '') {
            return 'Review';
        }
        if (mb_strlen($body) <= 60) {
            return $body;
        }

        $cut = mb_substr($body, 0, 57);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space > 30 ? mb_substr($cut, 0, $space) : $cut, " ,.;:-") . '...';
    }

    public static function webSite(array $profile): BaseType
    {
        $schema = Schema::webSite();
        $schema->setProperty('@id', rtrim($profile['url'], '/') . '/#website');
        $schema->name($profile['name']);
        // De url volgt de taal (/en/ op de Engelse site), het @id blijft de
        // taalneutrale root: één WebSite, meerdere talen.
        $schema->url($profile['localizedUrl'] ?? $profile['url']);
        $schema->inLanguage($profile['locale']);
        $schema->publisher(['@id' => $profile['id']]);

        if ($profile['searchUrl'] ?? null) {
            $schema->potentialAction(
                Schema::searchAction()
                    ->target($profile['searchUrl'])
                    ->setProperty('query-input', 'required name=search_term_string'),
            );
        }

        return $schema;
    }
}
