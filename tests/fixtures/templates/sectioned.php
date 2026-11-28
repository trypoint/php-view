<?php $this->layout('two-column'); ?>
<?php $this->start('sidebar'); ?><aside><?= $side->esc() ?></aside><?php $this->end(); ?>
<main><?= $body->esc() ?></main>