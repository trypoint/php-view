<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title->esc() ?></title>
</head>
<body>
<?= $content->raw() ?>
<?= $this->section('sidebar') ?>
</body>
</html>
