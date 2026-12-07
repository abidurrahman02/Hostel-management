<?php
/** Download every room with its occupancy as a CSV file (opens in Excel). */
require_once __DIR__ . '/../includes/bootstrap.php';

require_role('admin');

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="occupancy-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ৳ and Bangla names correctly
fputcsv($out, ['Hostel', 'Room', 'Floor', 'Type', 'Capacity', 'Occupied', 'Monthly fee', 'AC',
    'Attached bath', 'Residents']);
foreach (rows('SELECT id FROM hostels ORDER BY name') as $hostel) {
    foreach (rooms_in_hostel((int) $hostel['id']) as $room) {
        fputcsv($out, [
            $room['hostel_name'], $room['number'], $room['floor'], $room['room_type'],
            $room['capacity'], $room['occupied'], $room['monthly_fee'],
            $room['has_ac'] ? 'yes' : 'no', $room['attached_bath'] ? 'yes' : 'no',
            implode('; ', array_column(room_occupants($room['id']), 'name')),
        ]);
    }
}
fclose($out);
