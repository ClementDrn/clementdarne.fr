<?php

function formatAge(array $labels): string {
  $age = (new DateTime())->diff(new DateTime('2002-03-24'));
  return "$age->y " . $labels['years']
      . ", $age->m " . $labels[$age->m > 1 ? 'months' : 'month']
      . " " . $labels['and']
      . " $age->d " . $labels[$age->d > 1 ? 'days' : 'day'];
}
