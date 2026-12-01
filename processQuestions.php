#!/usr/bin/php
<?php
include 'vendor/autoload.php';
$model = $argv[2] ?? exit("model not specified\n");

$input = [];
$fh = fopen($argv[1], 'r');
fgetcsv($fh);
$questions = [];
while ($l = fgetcsv($fh)) {
    if (!isset($questions[$l[2]])) {
        $input[] = $l[2];
        $questions[$l[2]] = [
            'question'  => $l[2],
            'model'     => $model,
            'embedding' => null,
            'id'        => [],
            'ids'       => [],
        ];
    }
    $questions[$l[2]]['id'][] = $l[0];
    $questions[$l[2]]['ids'][] = $l[1];
}
$questions = array_values($questions);
fclose($fh);

$body = [
    'model' => $model,
    'input' => $input,
];
$client = new GuzzleHttp\Client();
$headers = [
        'Authorization' => 'Bearer ' . getenv('DHINFRA_API_KEY'),
        'Content-Type'  => 'application/json',
];
$endpoint = 'https://api.dhinfra.uni-graz.at/v1/embeddings';
$response = $client->request('POST', $endpoint, ['body' => json_encode($body), 'headers' => $headers]);
$response = json_decode($response->getBody());
foreach ($response->data as $n => $i) {
    $questions[$i->index]['embedding'] = $i->embedding;
}
file_put_contents(basename($argv[1]) . '.json', json_encode($questions));
