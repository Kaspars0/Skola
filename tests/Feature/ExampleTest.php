<?php

it('returns a successful response', function () {
    $response = $this->get('/');

    $response->assertRedirect(route('grades.index'));
});
