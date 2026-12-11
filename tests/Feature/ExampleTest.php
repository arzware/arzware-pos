<?php

it('sends visitors of the home page to the sign-in page', function () {
    $this->get('/')->assertRedirect('/login');
});
