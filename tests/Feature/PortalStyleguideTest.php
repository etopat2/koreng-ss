<?php

declare(strict_types=1);

it('serves the local portal style guide before the SPA catch-all route', function (): void {
    $this->get('/portal/_styleguide')
        ->assertOk()
        ->assertSee('<title>KSS component style guide</title>', false);
});
