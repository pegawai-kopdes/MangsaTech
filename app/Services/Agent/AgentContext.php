<?php

namespace App\Services\Agent;

final readonly class AgentContext
{
    public function __construct(
        public int $usahaId,
        public int $penggunaId,
        public int $eksekusiId,
    ) {
    }
}
