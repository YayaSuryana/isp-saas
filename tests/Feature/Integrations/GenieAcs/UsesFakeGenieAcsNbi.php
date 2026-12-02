<?php

namespace Tests\Feature\Integrations\GenieAcs;

trait UsesFakeGenieAcsNbi
{
    private FakeGenieAcsNbi $nbi;

    private function installNbi(): FakeGenieAcsNbi
    {
        config([
            'integrations.acs.genieacs.url' => FakeGenieAcsNbi::URL,
            'integrations.acs.genieacs.retry_delay_ms' => 0,
        ]);

        return FakeGenieAcsNbi::install();
    }
}
