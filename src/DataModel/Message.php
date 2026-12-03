<?php

declare(strict_types=1);

namespace EugeneErg\MessageFormat2\DataModel;

use JsonSerializable;
use Stringable;

/**
 * A message: a PatternMessage or a SelectMessage.
 *
 * Written back as MessageFormat 2 syntax with __toString(), and as the interchange data model of the
 * specification with json_encode().
 */
interface Message extends JsonSerializable, Stringable
{
    /**
     * @return list<Declaration>
     */
    public function declarations(): array;
}
