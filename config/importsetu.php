<?php

return [
    // Buyers and suppliers must click the link in their email before using their dashboard.
    'require_email_verification' => env('REQUIRE_EMAIL_VERIFICATION', true),

    // Bump this when the Buyer Terms or Supplier Terms change, so we know who accepted which version.
    'terms_version' => '2026-12',
    // Long random secret for the AI teams' daily report (empty = report switched off).
    'team_report_token' => env('TEAM_REPORT_TOKEN', ''),
    // Test copy only: a password for the whole site (empty on the live site).
    'staging_password' => env('STAGING_PASSWORD', ''),
];
