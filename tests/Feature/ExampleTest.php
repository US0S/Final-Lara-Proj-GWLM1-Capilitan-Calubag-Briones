<?php

<<<<<<< HEAD
it('redirects guests to the login page', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('login'));
=======
it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
>>>>>>> 5ad025881dfd1e4a6ce8e4154c30edc4762f5553
});
