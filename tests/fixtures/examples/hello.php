<?php $this->layout('default'); ?>
<?= $this->snippet('header') ?>
<main>
    <h1><?= $title->esc() ?></h1>
    <p class="lead"><?= $description->excerpt(120)->esc() ?></p>
    <?php $this->start('sidebar'); ?>
        <aside>
            <a href="<?= $this->value($this->url('article', ['slug' => $slug]))->attr() ?>"><?= $heading->esc() ?></a>
        </aside>
    <?php $this->end(); ?>
</main>
