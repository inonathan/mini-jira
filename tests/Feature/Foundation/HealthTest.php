<?php

use Illuminate\Database\Eloquent\Model;

it('répond sur la route de santé', function () {
    $this->get('/up')->assertOk();
});

it('bloque le chargement paresseux hors production', function () {
    expect(Model::preventsLazyLoading())->toBeTrue();
});
