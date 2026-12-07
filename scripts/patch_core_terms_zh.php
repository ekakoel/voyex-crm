<?php

$targets = [
    'low' => ['hant' => '?', 'hans' => '?'],
    'normal' => ['hant' => '??', 'hans' => '??'],
    'high' => ['hant' => '?', 'hans' => '?'],
    'priority' => ['hant' => '???', 'hans' => '???'],
    'assigned' => ['hant' => '???', 'hans' => '???'],
    'customer' => ['hant' => '??', 'hans' => '??'],
    'filters' => ['hant' => '??', 'hans' => '??'],
    'refine_your_list_quickly.' => ['hant' => '?????????', 'hans' => '?????????'],
    'reset' => ['hant' => '??', 'hans' => '??'],
    'actions' => ['hant' => '??', 'hans' => '??'],
    'active' => ['hant' => '??', 'hans' => '??'],
    'inactive' => ['hant' => '??', 'hans' => '??'],
    'name' => ['hant' => '??', 'hans' => '??'],
    'status' => ['hant' => '??', 'hans' => '??'],
    'code' => ['hant' => '??', 'hans' => '??'],
    'company' => ['hant' => '??', 'hans' => '??'],
    'individual' => ['hant' => '??', 'hans' => '??'],
    'countries' => ['hant' => '??', 'hans' => '??'],
    'total' => ['hant' => '??', 'hans' => '??'],
    'available' => ['hant' => '??', 'hans' => '??'],
    'inquiries' => ['hant' => '??', 'hans' => '??'],
    'manage_inquiry_data' => ['hant' => '??????', 'hans' => '??????'],
    'final' => ['hant' => '??', 'hans' => '??'],
    'processed' => ['hant' => '???', 'hans' => '???'],
    'draft' => ['hant' => '??', 'hans' => '??'],
    'logout' => ['hant' => '??', 'hans' => '????'],
    'search_number_/_customer' => ['hant' => '???? / ??', 'hans' => '???? / ??'],
    'priority_assigned' => ['hant' => '??????', 'hans' => '??????'],
    'deadline' => ['hant' => '????', 'hans' => '????'],
    'itinerary' => ['hant' => '??', 'hans' => '??'],
    'create_itinerary' => ['hant' => '????', 'hans' => '????'],
    'add_inquiry' => ['hant' => '????', 'hans' => '????'],
    'generate_quotation' => ['hant' => '?????', 'hans' => '?????'],
    'preview_pdf' => ['hant' => '?? PDF', 'hans' => '?? PDF'],
    'download_pdf' => ['hant' => '?? PDF', 'hans' => '?? PDF'],
    'edit' => ['hant' => '??', 'hans' => '??'],
    'hotels' => ['hant' => '??', 'hans' => '??'],
    'room' => ['hant' => '??', 'hans' => '??'],
    'schedule_by_day' => ['hant' => '??????', 'hans' => '??????'],
    'display_by_day' => ['hant' => '????', 'hans' => '????'],
    'van' => ['hant' => '???', 'hans' => '???'],
    'bus' => ['hant' => '??', 'hans' => '??'],
    'hotel' => ['hant' => '??', 'hans' => '??'],
    'itinerary_map' => ['hant' => '????', 'hans' => '????'],
    'title' => ['hant' => '??', 'hans' => '??'],
    'duration' => ['hant' => '??', 'hans' => '??'],
];

function patchFile($file, $map, $col)
{
    $arr = include $file;
    foreach ($map as $k => $v) {
        $arr[$k] = $v[$col];
    }
    ksort($arr);
    $exp = "<?php\n\nreturn ".var_export($arr, true).";\n";
    $exp = preg_replace('/array \(/', '[', $exp);
    $exp = preg_replace('/\)(,?)$/m', ']$1', $exp);
    file_put_contents($file, $exp);
}
patchFile(__DIR__.'/../lang/zh_Hant/ui_core.php', $targets, 'hant');
patchFile(__DIR__.'/../lang/zh_Hans/ui_core.php', $targets, 'hans');
echo "patched\n";
