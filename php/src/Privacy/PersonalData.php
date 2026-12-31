<?php

declare(strict_types=1);

namespace Trawis\Base\Privacy;

/** What the app stores about one account. The tables of the base are handled by PersonalDataRequests. */
interface PersonalData
{
    /**
     * Everything about the person, in words that the person understands. Never passwords, tokens or data about others.
     *
     * @return array<string, mixed>
     */
    public function copy(string $account): array;

    /**
     * Deletes or replaces everything that shows who the person is. Records that others need stay, without the name.
     * Runs in a transaction. Throws RequestRefused with a code when the account can't be cleared now.
     */
    public function remove(string $account): void;
}
