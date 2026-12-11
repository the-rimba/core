<?php

test('the application redirects to the lobby', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('filament.lobby.pages.dashboard'));
});
