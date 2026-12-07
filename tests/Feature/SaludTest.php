<?php

it('responde en /up', function () {
    $this->get('/up')->assertOk();
});
