<?php

$devices = json_decode(file_get_contents('./devices.json'), true);

$values = [];
foreach($devices as $obj) {
    foreach($obj['features'] as $uid => $feature) {
        $obj = [
            "uid" => $uid
        ];
        if(isset($feature['values'])) {
            $obj['values'] = $feature['values'];
        }
        $values[$feature['name']] = $obj;
    }
}

echo json_encode($values);

return;

$events = [];

foreach($devices as $obj) {
    if($obj['name'] !== 'dishwasher') continue;

    foreach($obj['features'] as $uid => $feature) {
        if(strpos($feature['name'], '.Event.') === false) continue;
        
        $events[] = [
            "uid" => $uid,
            "name" => $feature['name'],
            "level" => $feature['level']
        ];
    }
}

$res = "const EVENTS = [\n";
$index = 0;
foreach($events as $event) {
    if($index++ > 0) {
        $res .= ",\n";
    }
    $res .= "\t[\n";
    $res .= "\t\t\"uid\" => " . $event['uid'] . ",\n";
    $res .= "\t\t\"name\" => \"" . $event['name'] . "\",\n";
    $res .= "\t\t\"desc\" => \"" . $event['name'] . "\",\n";
    $res .= "\t\t\"level\" => \"" . $event['level'] . "\"\n";
    $res .= "\t]";
}
$res .= "\n]\n";

echo $res;