<?php

$count = (int) $remaining->raw();
echo $count > 0 ? $this->snippet('countdown', ['remaining' => $count - 1]) : 'done';
