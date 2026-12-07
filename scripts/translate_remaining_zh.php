<?php

$en = include __DIR__.'/../lang/en/ui_core.php';
$h = include __DIR__.'/../lang/zh_Hant/ui_core.php';
$s = include __DIR__.'/../lang/zh_Hans/ui_core.php';

$phraseMap = [
    'Actions' => '??', 'Action' => '??', 'Active' => '??', 'Inactive' => '??', 'Status' => '??', 'Code' => '??', 'Name' => '??',
    'Title' => '??', 'Duration' => '??', 'Total' => '??', 'Customer' => '??', 'Customers' => '??', 'Company' => '??', 'Individual' => '??',
    'Countries' => '??', 'Priority' => '???', 'Assigned' => '???', 'Deadline' => '????', 'Itinerary' => '??', 'Inquiry' => '??',
    'Inquiries' => '??', 'Quotation' => '???', 'Quotations' => '???', 'Booking' => '??', 'Bookings' => '??', 'Reservation' => '??',
    'Manager' => '??', 'Marketing' => '??', 'Director' => '??', 'Administrator' => '???', 'Super Admin' => '?????',
    'Dashboard' => '???', 'Filters' => '??', 'Reset' => '??', 'Save' => '??', 'Cancel' => '??', 'Create' => '??', 'Edit' => '??',
    'Delete' => '??', 'View' => '??', 'Back' => '??', 'Notes' => '??', 'Info' => '??', 'Source' => '??', 'Available' => '??',
    'Draft' => '??', 'Processed' => '???', 'Final' => '??', 'Approved' => '???', 'Rejected' => '???', 'Low' => '?', 'Normal' => '??', 'High' => '?',
    'Logout' => '??', 'Search' => '??', 'Add Inquiry' => '????', 'Create Itinerary' => '????', 'Generate Quotation' => '?????',
    'Preview PDF' => '?? PDF', 'Download PDF' => '?? PDF', 'Hotels' => '??', 'Hotel' => '??', 'Room' => '??', 'Van' => '???', 'Bus' => '??',
    'Schedule By Day' => '??????', 'Display By Day' => '????', 'Itinerary Map' => '????', 'Reminder Follow-up' => '????',
    'Inquiry Detail' => '????', 'Inquiry Overview' => '????', 'Activity Log' => '????', 'Login' => '??', 'Password' => '??',
    'Email' => '????', 'Role' => '??', 'Roles' => '??', 'User' => '???', 'Users' => '???', 'Currency' => '??', 'Currencies' => '??',
    'Airport' => '??', 'Airports' => '??', 'Destination' => '???', 'Destinations' => '???', 'Transport' => '??', 'Transports' => '??',
    'Food Beverages' => '??', 'Food Beverage' => '??', 'Services' => '??', 'Service' => '??', 'Module' => '??', 'Modules' => '??',
    'Open' => '??', 'Manage' => '??', 'Yes' => '?', 'No' => '?', 'Unknown' => '??', 'System' => '??', 'Today' => '??', 'Yesterday' => '??',
    'Month' => '??', 'Year' => '??', 'Date' => '??', 'Time' => '??', 'From' => '?', 'To' => '?', 'Per Page' => '??', 'page' => '?',
];

$wordMapH = [
    'add' => '??', 'create' => '??', 'edit' => '??', 'delete' => '??', 'update' => '??', 'save' => '??', 'cancel' => '??', 'reset' => '??',
    'filter' => '??', 'filters' => '??', 'refine' => '??', 'list' => '??', 'quickly' => '??', 'search' => '??', 'number' => '??',
    'customer' => '??', 'customers' => '??', 'company' => '??', 'individual' => '??', 'country' => '??', 'countries' => '??',
    'code' => '??', 'status' => '??', 'active' => '??', 'inactive' => '??', 'priority' => '???', 'assigned' => '???', 'deadline' => '????',
    'inquiry' => '??', 'inquiries' => '??', 'quotation' => '???', 'quotations' => '???', 'booking' => '??', 'bookings' => '??',
    'itinerary' => '??', 'itineraries' => '??', 'dashboard' => '???', 'manager' => '??', 'marketing' => '??', 'director' => '??', 'administrator' => '???',
    'approved' => '???', 'final' => '??', 'processed' => '???', 'draft' => '??', 'available' => '??', 'title' => '??', 'duration' => '??',
    'total' => '??', 'actions' => '??', 'action' => '??', 'name' => '??', 'notes' => '??', 'info' => '??', 'source' => '??',
    'reminder' => '??', 'follow-up' => '??', 'overview' => '??', 'detail' => '??', 'log' => '??', 'activity' => '??',
    'generate' => '??', 'preview' => '??', 'download' => '??', 'pdf' => 'PDF', 'hotel' => '??', 'hotels' => '??', 'room' => '??', 'rooms' => '??',
    'schedule' => '??', 'display' => '??', 'day' => '?', 'map' => '??', 'logout' => '??', 'login' => '??', 'email' => '????', 'password' => '??',
    'role' => '??', 'roles' => '??', 'user' => '???', 'users' => '???', 'currency' => '??', 'currencies' => '??',
    'airport' => '??', 'airports' => '??', 'destination' => '???', 'destinations' => '???', 'transport' => '??', 'transports' => '??',
    'service' => '??', 'services' => '??', 'module' => '??', 'modules' => '??', 'open' => '??', 'manage' => '??', 'system' => '??',
    'create' => '??', 'new' => '?', 'record' => '??', 'data' => '??', 'form' => '??', 'fill' => '??', 'complete' => '??', 'back' => '??',
    'enable' => '??', 'write' => '??', 'here' => '??', 'review' => '??', 'quick' => '??', 'recent' => '??', 'updated' => '??',
    'low' => '?', 'normal' => '??', 'high' => '?', 'pending' => '???', 'closed' => '???', 'converted' => '???', 'revenue' => '??',
    'month' => '?', 'year' => '?', 'date' => '??', 'time' => '??', 'from' => '?', 'to' => '?', 'per' => '?', 'page' => '?',
];
$wordMapS = $wordMapH;
$convertToHans = [
    '??' => '??', '??' => '??', '??' => '??', '???' => '???', '??' => '??', '??' => '??', '??' => '??', '??' => '??',
    '??' => '??', '??' => '??', '???' => '???', '??' => '??', '??' => '??', '??' => '??', '??' => '??', '??' => '??',
    '??' => '??', '??' => '??', '??' => '??', '??' => '??', '??' => '??', '?' => '?', '?' => '?', '?' => '?', '??' => '??',
    '???' => '???', '??' => '??', '??' => '??', '??' => '??', '??' => '??', '??' => '??', '??' => '??', '?' => '?',
];

$translatePhrase = function (string $text, array $wmap, bool $hans = false) use ($phraseMap, $convertToHans): string {
    $t = trim($text);
    if ($t === '') {
        return $t;
    }
    if (isset($phraseMap[$t])) {
        $out = $phraseMap[$t];
        if ($hans) {
            $out = strtr($out, $convertToHans);
        }

        return $out;
    }
    // Preserve placeholders
    $holders = [];
    $i = 0;
    $t = preg_replace_callback('/:[a-zA-Z_]+/', function ($m) use (&$holders, &$i) {
        $k = '__PH'.$i.'__';
        $holders[$k] = $m[0];
        $i++;

        return $k;
    }, $t);

    $parts = preg_split('/(\s+|\/|\-|\(|\)|,|\.|:)/u', $t, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = '';
    foreach ($parts as $p) {
        $lk = strtolower(trim($p));
        if ($lk !== '' && isset($wmap[$lk])) {
            $out .= $wmap[$lk];
        } else {
            $out .= $p;
        }
    }
    foreach ($holders as $k => $v) {
        $out = str_replace($k, $v, $out);
    }
    $out = trim(preg_replace('/\s+/', ' ', $out));
    if ($hans) {
        $out = strtr($out, $convertToHans);
    }

    return $out;
};

$asciiOnly = function (string $v): bool {
    return preg_match('/^[\x00-\x7F\s[:punct:]]*$/', $v) === 1;
};

$hCount = 0;
$sCount = 0;
foreach ($en as $k => $ev) {
    $hv = (string) ($h[$k] ?? '');
    $sv = (string) ($s[$k] ?? '');
    if ($hv === '' || $asciiOnly($hv)) {
        $h[$k] = $translatePhrase((string) $ev, $wordMapH, false);
        $hCount++;
    }
    if ($sv === '' || $asciiOnly($sv)) {
        $s[$k] = $translatePhrase((string) $ev, $wordMapS, true);
        $sCount++;
    }
}

ksort($h, SORT_NATURAL | SORT_FLAG_CASE);
ksort($s, SORT_NATURAL | SORT_FLAG_CASE);
file_put_contents(__DIR__.'/../lang/zh_Hant/ui_core.php', "<?php\n\nreturn ".var_export($h, true).";\n");
file_put_contents(__DIR__.'/../lang/zh_Hans/ui_core.php', "<?php\n\nreturn ".var_export($s, true).";\n");

echo "patched_h={$hCount}\npatched_s={$sCount}\n";
