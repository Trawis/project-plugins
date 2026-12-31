<?php

declare(strict_types=1);

namespace Trawis\Base\Tests\Fixtures;

use Trawis\Base\Privacy\Notice;

final class FixtureNotice extends Notice
{
    protected function details(): array
    {
        return ['controller' => ['setting' => 'PRIVACY_CONTROLLER', 'label' => 'name of the controller'], 'contact' => ['setting' => 'PRIVACY_CONTACT', 'label' => 'e-mail address', 'email' => true]];
    }

    protected function sections(array $details): array
    {
        return [['title' => 'Who', 'paragraphs' => ['Controller: '.$details['controller'].'.', 'Contact: '.$details['contact'].'.']]];
    }
}
