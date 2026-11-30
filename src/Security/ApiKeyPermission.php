<?php

declare(strict_types=1);

namespace Lexio\AdminBundle\Security;

/**
 * Security attributes for self-service API key management.
 *
 * The bundle ships no voter for these attributes, so access is denied until the host
 * registers a voter that grants it. The voted subject is the user whose key is managed.
 */
final class ApiKeyPermission
{
    /** Issue, rotate and revoke the current user's own API key from the admin profile. */
    public const string MANAGE_OWN = 'LEXIO_API_KEY_MANAGE';

    private function __construct()
    {
    }
}
