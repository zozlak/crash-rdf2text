#!/usr/bin/php
<?php
include 'vendor/autoload.php';
use quickRdf\Literal;
use zozlak\RdfConstants as RDF;

$prefLang = 'en';
$datePredicates = [
    'hasCollectedStartDate',
    'hasCollectedEndDate',
    'hasCoverageEndDate',
    'hasCoverageStartDate',
    'hasCreatedEndDate',
    'hasCreatedStartDate',
    'hasCreatedEndDateOriginal',
    'hasCreatedStartDateOriginal',
    'hasStartDate',
    'hasEndDate',
];

if ($argc < 3) {
    exit("Usage: " . $argv[0] . " inputFile outputDir\n");
}
$df = new quickRdf\DataFactory();
$idProp = $df->namedNode('https://vocabs.acdh.oeaw.ac.at/schema#hasIdentifier');
$titleProp = $df->namedNode('https://vocabs.acdh.oeaw.ac.at/schema#hasTitle');

// maps arche API URIs to a path part of identifier in the https://id.acdh.oeaw.ac.at namespace
$uri2title = [];
$uri2acdhi = [];
$iterator = quickRdfIo\Util::parse($argv[1], $df);
foreach ($iterator as $triple) {
    if ($triple->getPredicate()->equals($titleProp)) {
        $uri2title[(string) $triple->getSubject()] = (string) $triple->getObject();
    } elseif ($triple->getPredicate()->equals($idProp)) {
        $id = (string) $triple->getObject();
        if (str_starts_with($id, 'https://id.acdh') && !str_contains($id, '/cmdi/') && !str_contains($id, '/uuid/')) {
            $uri2acdhi[(string) $triple->getSubject()] = str_replace('/', ' ', str_replace('https://id.acdh.oeaw.ac.at/', '', $id));
        }
    }
}

$iterator = quickRdfIo\Util::parse($argv[1], $df);

$mode = $argv[3] ?? '';

$includePredicates = [];
$fh = fopen('properties.csv', 'r');
fgetcsv($fh);
while (!feof($fh)) {
    $line = fgetcsv($fh);
    if (!empty($line[1])) {
        $includePredicates[$line[0]] = $line[1];
    }
}
fclose($fh);

$idBase = str_replace(['arche', '.nt'], '', basename($argv[1]));
$predicates = [];
$unique = [];
$dates = [];
foreach ($iterator as $triple) {
    $subject = (string) $triple->getSubject();
    $id = $uri2acdhi[$subject] ?? '';
    if (!str_starts_with($id, $idBase) && !str_starts_with($id, 'schnitzler ' . $idBase)) {
        continue;
    }
    $topcolFlag = $id === $idBase || $id === 'schnitzler ' . $idBase;

    $predicate = (string) $triple->getPredicate();
    if (!isset($includePredicates[$predicate]) || !$topcolFlag && $includePredicates[$predicate] !== 'all') {
        continue;
    }
    $predicate = parse_url($predicate, PHP_URL_FRAGMENT);
    if (in_array($predicate, $datePredicates)) {
        $dateBase = str_replace(['Start', 'End'], '', $predicate);
        $value = (string) $triple->getObject();
        $negative = str_starts_with($value, '-');
        $value = explode('-', $value);
        $value = $negative ? -((int)$value[1]) : (int) $value[0];
        if (str_contains($predicate, 'Start')) {
            $dates[$dateBase]['start'] = min($dates[$dateBase]['start'] ?? PHP_INT_MAX, $value);
        } else {
            $dates[$dateBase]['end'] = max($dates[$dateBase]['end'] ?? PHP_INT_MIN, $value);
        }
        continue;
    } else if ($predicate === 'hasTitle' && !str_contains((string) $triple->getObject(), ' ')) {
        continue;
    }
    $predicateText = predicate2text($predicate);

    $object = $triple->getObject();
    $object = object2text($triple->getObject());
    if (str_starts_with($object, 'http')) {
        continue;
    }
    if (!isset($unique[$predicateText][$object])) {
        $unique[$predicateText][$object] = '';
    }
}
$basePath = $argv[2] . '/' . preg_replace('/[.].*/', '', str_replace('arche', '', basename($argv[1])));
foreach($dates as $k => $v) {
    $predicate = predicate2text($k);
    file_put_contents($basePath . '__' . $k . '.txt', $predicate . " from " . $v['start'] . " to " . $v['end']); 
    for ($i = (int) ($v['start'] / 100) - 1; $i < (int) ($v['end'] / 100) ; $i++) {
        file_put_contents($basePath . '__' . $k . '_' . $i . '.txt', $predicate . " " . $i . "th century");
    }
}
foreach ($unique as $k => $v) {
    $v = array_keys($v);
    if (count($v) > 10) {
        echo "More than 10 unique values of predicate $k using only top 10\n";
        $v = array_slice($v, 0, 10);
    }
    foreach ($v as $n => $i) {
        file_put_contents($basePath . '__' . str_replace(' ', '', $k) . '_' . $n . '.txt', "$k $i");
    }
}

function object2text($object): string {
    global $uri2title;
    if ($object instanceof Literal) {
        $dt = $object->getDatatype();
        $text = (string) $object;
        if ($dt === RDF::XSD_DATE || $dt === RDF::XSD_DATE_TIME) {
            $text = substr($object, 0, 10);
        }
    } else {
        $text = $uri2title[(string) $object] ?? exit("no key ".$object."\n");
    }
    return (string) $text;
}

function predicate2text($predicate): string {
    static $cache = [];
    if (!isset($cache[$predicate])) {
        $text = str_replace(
            ['has', 'isPart', 'By', 'BinarySize', 'Date', 'RelatedDiscipline', 'Coverage', 'Summary', 'AccessRestriction', 'AlternativeTitle', 'Start', 'End', 'NamingScheme', 'Info'],
            ['has ', 'is part ', ' by', 'binary size', ' date', 'related discipline', ' coverage', ' summary', 'access restriction', 'alternative title', ' start', ' end', 'naming scheme', ' info'], 
            $predicate
        );
        $text = strtolower($text);
        $cache[$predicate] = $text;
    }
    return $cache[$predicate];
}
