<?php

namespace App\Dav;

use App\Models\User;
use Sabre\DAV\Exception\Forbidden;
use Sabre\DAV\PropPatch;
use Sabre\DAVACL\PrincipalBackend\AbstractBackend;

/** Exactly one principal: the signed-in account ("principals/u12"). Others do not exist here. */
final class PrincipalBackend extends AbstractBackend
{
    public function __construct(private readonly User $user) {}

    private function uri(): string
    {
        return 'principals/u'.$this->user->id;
    }

    /** @return array<string, mixed> */
    private function principal(): array
    {
        return [
            'uri' => $this->uri(),
            '{DAV:}displayname' => $this->user->name,
            '{http://sabredav.org/ns}email-address' => $this->user->email,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function getPrincipalsByPrefix($prefixPath): array
    {
        return trim((string) $prefixPath, '/') === 'principals' ? [$this->principal()] : [];
    }

    /** @return array<string, mixed>|null */
    public function getPrincipalByPath($path): ?array
    {
        return trim((string) $path, '/') === $this->uri() ? $this->principal() : null;
    }

    public function updatePrincipal($path, PropPatch $propPatch): void
    {
        // Nothing about the account changes over CalDAV.
    }

    /**
     * @param  array<string, mixed>  $searchProperties
     * @return list<string>
     */
    public function searchPrincipals($prefixPath, array $searchProperties, $test = 'allof'): array
    {
        return [];
    }

    /** @return list<string> */
    public function getGroupMemberSet($principal): array
    {
        return [];
    }

    /** @return list<string> */
    public function getGroupMembership($principal): array
    {
        return [];
    }

    /** @param array<string> $members */
    public function setGroupMemberSet($principal, array $members): void
    {
        throw new Forbidden('Nicht möglich.');
    }
}
