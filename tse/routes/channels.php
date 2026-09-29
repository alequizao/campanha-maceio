<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('results',            fn() => true);
Broadcast::channel('results.election.{id}', fn($u, $id) => true);
Broadcast::channel('results.office.{id}',   fn($u, $id) => true);
Broadcast::channel('results.state.{id}',    fn($u, $id) => true);
Broadcast::channel('results.city.{id}',     fn($u, $id) => true);
