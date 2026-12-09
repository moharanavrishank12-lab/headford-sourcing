<?php

namespace App\Services;

/**
 * Finds contact details (email, phone, website, chat handles) in free text so that
 * buyers and factories cannot swap contacts and bypass HeadFord Sourcing before an order.
 */
class ContactGuard
{
    private const PATTERNS = [
        '/[A-Z0-9._%+\-]+\s*(@|\(at\)|\[at\]|\sat\s)\s*[A-Z0-9.\-]+\s*(\.|\(dot\)|\[dot\]|\sdot\s)\s*[A-Z]{2,}/i', // emails, incl. "name at gmail dot com"
        '/(https?:\/\/|www\.)\S+/i',                                                               // links
        '/\b[A-Z0-9\-]+\.(com|in|net|org|co|cn|io|shop|store|biz|info)\b/i',                       // bare domains
        '/(\+?\d[\s\-().]*){8,}/',                                                                 // phone numbers (8+ digits)
        '/\b(whats\s*app|wechat|we\s*chat|telegram|skype|signal|viber|instagram|insta|facebook|linkedin)\b/i',
    ];

    public static function has(?string $text): bool
    {
        if (! $text) {
            return false;
        }
        foreach (self::PATTERNS as $p) {
            if (preg_match($p, $text)) {
                return true;
            }
        }

        return false;
    }

    public static function mask(?string $text): ?string
    {
        if (! $text) {
            return $text;
        }
        foreach (self::PATTERNS as $p) {
            $text = preg_replace($p, '[contact removed]', $text);
        }

        return $text;
    }
}
