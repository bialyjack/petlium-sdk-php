# Petlium for PHP

With PHP 8.1+ and cURL, run this command from your Composer project.

```sh
composer require petlium/sdk:0.2.0
```

```php
<?php
require 'vendor/autoload.php';

$client = new Petlium\Client();
$page = $client->listSpecies(['q' => 'dog', 'lang' => 'pl', 'limit' => 5]);
foreach ($page['data'] as $species) {
    echo $species['id'], ' ', $species['name'], PHP_EOL;
}
```

The SDK connects to `https://api.petlium.dev` by default. No API key is required. Optionally set `PETLIUM_API_KEY` on your server to track usage under your partner account. Only override `PETLIUM_API_URL` with a trusted origin.

For regional labels, pass a tag such as `pt-BR` in `lang`. See [localized names and fallback](https://github.com/bialyjack/petlium-sdk#localized-names).
