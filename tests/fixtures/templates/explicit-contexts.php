<?php if ($showDetails->value() === true): ?>
<p>Private details</p>
<?php endif; ?>
<?php if ($items->isTruthy()): ?>
    <?php foreach ($items->value() as $item): ?>
        <p><?= $this->value($item['name'])->esc(\Point\View\EscapeContext::Html) ?></p>
    <?php endforeach; ?>
<?php endif; ?>
<a href="<?= $this->value($this->url('notes'))->attr() ?>"
   title="<?= $label->attr() ?>"
   data-label="<?= $label->attr() ?>">Notes</a>
